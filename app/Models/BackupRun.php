<?php

namespace App\Models;

use App\Services\Consultancy\BookingSlots;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** History of one backup. The archive itself is on the backup disk. */
class BackupRun extends Model
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    /** @var array<string, string> */
    public const STATUSES = [
        self::QUEUED => 'Waiting in the queue',
        self::RUNNING => 'Running',
        self::SUCCEEDED => 'Succeeded',
        self::FAILED => 'Failed',
    ];

    /** @var list<string> */
    protected $fillable = ['status', 'requested_by', 'disk', 'filename', 'size_bytes', 'error', 'started_at', 'finished_at', 'restore_tested_at', 'restore_passed', 'restore_result'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'restore_tested_at' => 'datetime', 'restore_passed' => 'boolean'];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function officeTime(?Carbon $time): string
    {
        return $time?->copy()->setTimezone(BookingSlots::OFFICE_TIMEZONE)->format('Y-m-d H:i') ?? '—';
    }
}
