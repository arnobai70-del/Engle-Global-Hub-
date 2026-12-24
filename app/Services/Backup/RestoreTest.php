<?php

namespace App\Services\Backup;

use App\Models\BackupRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Proves that a backup can be used: reads every file in the archive, restores the
 * database into a separate empty database and compares the row counts. It never
 * writes to the live database or the live files.
 */
class RestoreTest
{
    public const CONNECTION = 'backup_restore';

    /**
     * @return array{filename: string, files: int, tables: int, rows: int, differences: list<string>}
     */
    public function run(?string $localArchive = null, bool $keep = false): array
    {
        $this->guardTarget();
        $folder = storage_path('app/backup-temp/restore-'.Str::lower(Str::random(12)));
        $umask = umask(0077);

        try {
            // An interrupted test may have left an unpacked database behind.
            array_map(File::deleteDirectory(...), File::glob(dirname($folder).'/restore-*'));
            File::makeDirectory($folder, 0700, true);
            $filename = $localArchive === null ? $this->download($folder.'/archive.zip') : basename($localArchive);
            if ($localArchive !== null && ! is_file($localArchive)) {
                throw new RuntimeException('The archive file was not found.');
            }
            [$files, $info] = $this->unpack($localArchive ?? $folder.'/archive.zip', $folder);
            $this->import($folder.'/database.sql', $folder.'/client.cnf');
            $result = ['filename' => $filename, 'files' => $files, ...$this->compare($info)];
            if (! $keep) {
                Schema::connection(self::CONNECTION)->dropAllTables();
            }

            return $result;
        } finally {
            File::deleteDirectory($folder);
            umask($umask);
        }
    }

    public function record(string $filename, bool $passed, string $result): void
    {
        BackupRun::query()->where('filename', $filename)->where('status', BackupRun::SUCCEEDED)
            ->update(['restore_tested_at' => now(), 'restore_passed' => $passed, 'restore_result' => Str::limit($result, 450)]);
    }

    private function guardTarget(): void
    {
        $target = trim((string) config('database.connections.'.self::CONNECTION.'.database'));
        if ($target === '') {
            throw new RuntimeException('Set BACKUP_RESTORE_DB_DATABASE, BACKUP_RESTORE_DB_USERNAME and BACKUP_RESTORE_DB_PASSWORD to a separate, empty MySQL or MariaDB database first.');
        }
        $live = DB::connection()->getDriverName() === 'sqlite' ? null : (string) DB::connection()->selectOne('select database() as name')->name;
        $actual = (string) DB::connection(self::CONNECTION)->selectOne('select database() as name')->name;
        foreach ([$target, $actual] as $name) {
            if ($live !== null && strcasecmp($name, $live) === 0) {
                throw new RuntimeException('Refused: the restore database has the same name as the live database.');
            }
        }
        if ($this->targetTables() !== []) {
            throw new RuntimeException("Refused: the database {$actual} is not empty. Use an empty database.");
        }
    }

    /** @return list<string> */
    private function targetTables(): array
    {
        $connection = DB::connection(self::CONNECTION);

        return array_column($connection->getSchemaBuilder()->getTables($connection->getDatabaseName()), 'name');
    }

    private function download(string $path): string
    {
        $disk = Storage::disk((string) config('backup.backup.destination.disks.0'));
        $latest = collect($disk->files((string) config('backup.backup.name')))->filter(fn (string $file): bool => str_ends_with($file, '.zip'))->sort()->last();
        if ($latest === null) {
            throw new RuntimeException('There is no backup in the backup storage yet.');
        }
        $source = $disk->readStream($latest);
        $target = fopen($path, 'wb');
        stream_copy_to_stream($source, $target);
        fclose($target);
        fclose($source);

        return basename($latest);
    }

    /** @return array{0: int, 1: array<string, int>} Number of readable files and the row counts saved with the backup. */
    private function unpack(string $archive, string $folder): array
    {
        $zip = new ZipArchive;
        if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The archive could not be opened.');
        }
        $zip->setPassword((string) config('backup.backup.password'));
        $files = 0;
        $info = null;
        $hasDump = false;

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                if (str_ends_with($entry['name'], '/')) {
                    continue;
                }
                if (($entry['encryption_method'] ?? ZipArchive::EM_NONE) === ZipArchive::EM_NONE) {
                    throw new RuntimeException('The archive contains a file that is not encrypted.');
                }
                $isDump = preg_match('#^db-dumps[\\\\/].+\.sql$#', $entry['name']) === 1;
                $target = $isDump ? $folder.'/database.sql' : ($entry['name'] === BackupContents::INFO_FILE ? $folder.'/info.json' : null);
                $this->readEntry($zip, $index, (int) $entry['size'], $target);
                $hasDump = $hasDump || $isDump;
                $info = $entry['name'] === BackupContents::INFO_FILE ? json_decode((string) file_get_contents($target), true, 8, JSON_THROW_ON_ERROR) : $info;
                $files++;
            }
        } finally {
            $zip->close();
        }
        if (! $hasDump || ! is_array($info['rows'] ?? null)) {
            throw new RuntimeException('The archive has no database dump or no row counts.');
        }

        return [$files, $info['rows']];
    }

    /** Reads the whole entry, so a wrong password or a damaged file is noticed. */
    private function readEntry(ZipArchive $zip, int $index, int $size, ?string $target): void
    {
        $source = $zip->getStreamIndex($index);
        if ($source === false) {
            throw new RuntimeException('A file in the archive could not be decrypted. Is BACKUP_ARCHIVE_PASSWORD the password of that day?');
        }
        $output = fopen($target ?? 'php://temp/maxmemory:0', 'wb');
        $read = 0;
        while (! feof($source)) {
            $chunk = fread($source, 1048576);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $read += strlen($chunk);
            if ($target !== null) {
                fwrite($output, $chunk);
            }
        }
        fclose($output);
        fclose($source);
        if ($read !== $size) {
            throw new RuntimeException('A file in the archive is damaged.');
        }
    }

    private function import(string $dump, string $credentials): void
    {
        $config = config('database.connections.'.self::CONNECTION);
        $quote = fn (string $value): string => '"'.addcslashes($value, '\\"').'"';
        file_put_contents($credentials, "[client]\nuser=".$quote((string) $config['username'])."\npassword=".$quote((string) $config['password'])."\nhost=".$quote((string) $config['host'])."\nport=".(int) $config['port']."\n");
        $folder = (string) config('database.connections.mysql.dump.dump_binary_path');
        $program = ($folder === '' ? '' : rtrim($folder, '/\\').'/').(config('database.default') === 'mariadb' ? 'mariadb' : 'mysql');

        $input = fopen($dump, 'rb');
        $result = Process::timeout(3600)->input($input)->run([$program, '--defaults-extra-file='.$credentials, '--default-character-set=utf8mb4', (string) $config['database']]);
        if (is_resource($input)) {
            fclose($input);
        }
        if ($result->failed()) {
            throw new RuntimeException('The database could not be restored: '.Str::limit(trim($result->errorOutput()), 300));
        }
    }

    /**
     * @param  array<string, int>  $expected
     * @return array{tables: int, rows: int, differences: list<string>}
     */
    private function compare(array $expected): array
    {
        $restored = BackupContents::rowCounts(self::CONNECTION);
        $missing = array_keys(array_diff_key($expected, $restored));
        $empty = array_keys(array_filter($expected, fn (int $rows, string $table): bool => $rows > 5 && ($restored[$table] ?? 0) === 0, ARRAY_FILTER_USE_BOTH));
        if ($missing !== [] || $empty !== []) {
            throw new RuntimeException('Restored database is incomplete. Missing or empty: '.implode(', ', array_unique([...$missing, ...$empty])));
        }

        $differences = [];
        foreach ($expected as $table => $rows) {
            if ($restored[$table] !== $rows) {
                $differences[] = "{$table}: {$rows} at backup time, {$restored[$table]} restored";
            }
        }

        return ['tables' => count($restored), 'rows' => array_sum($restored), 'differences' => $differences];
    }
}
