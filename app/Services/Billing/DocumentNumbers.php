<?php

namespace App\Services\Billing;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Hands out unique, continuous numbers such as INV-2026-0001.
 */
class DocumentNumbers
{
    public const QUOTATION = 'QT';

    public const INVOICE = 'INV';

    public const RECEIPT = 'MR';

    /**
     * Call it inside the transaction that saves the document: the row lock makes
     * a second person wait, and a failed save gives the number back.
     */
    public function next(string $series): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A document number must be taken inside a database transaction.');
        }

        $year = (int) substr(OfficeDate::today(), 0, 4);
        $find = fn (): ?object => DB::table('document_sequences')->where(['series' => $series, 'year' => $year])->lockForUpdate()->first();
        $row = $find();
        if ($row === null) {
            // First document of the year. Two people at once: one insert is ignored, then both queue on the row.
            DB::table('document_sequences')->insertOrIgnore([
                'series' => $series, 'year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $row = $find();
        }
        $number = (int) $row->last_number + 1;
        DB::table('document_sequences')->where('id', $row->id)->update(['last_number' => $number, 'updated_at' => now()]);

        return sprintf('%s-%d-%04d', $series, $year, $number);
    }
}
