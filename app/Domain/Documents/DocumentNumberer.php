<?php

namespace App\Domain\Documents;

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Hands out the next document number (e.g. INV-2026-0007) with no gaps and no duplicates,
 * even when two people issue at the same moment: the sequence row is locked with
 * SELECT ... FOR UPDATE until the surrounding transaction commits. Never MAX(number) + 1.
 */
final class DocumentNumberer
{
    public function next(Company $company, string $docType, string $prefix, int $year): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Document numbers must be taken inside a database transaction.');
        }

        DB::statement(
            'INSERT INTO document_sequences (company_id, doc_type, year, last_value, created_at, updated_at)
             VALUES (?, ?, ?, 0, now(), now())
             ON CONFLICT (company_id, doc_type, year) DO NOTHING',
            [$company->id, $docType, $year],
        );

        $row = DB::selectOne(
            'SELECT id, last_value FROM document_sequences WHERE company_id = ? AND doc_type = ? AND year = ? FOR UPDATE',
            [$company->id, $docType, $year],
        );

        $value = $row->last_value + 1;

        DB::update('UPDATE document_sequences SET last_value = ?, updated_at = now() WHERE id = ?', [$value, $row->id]);

        return sprintf('%s-%d-%04d', $prefix, $year, $value);
    }
}
