<?php

namespace App\Services;

use App\Models\Branch;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Nomor dokumen: {TYPE}/{CABANG}/{DEPT}/{YYYY}/{MM}/{NNNN}
 * Urutan reset tiap bulan, per cabang, per departemen. Aman dari nomor dobel (lockForUpdate).
 */
class DocumentNumber
{
    public static function next(string $type, Branch $branch, string $department, CarbonInterface $date): string
    {
        return DB::transaction(function () use ($type, $branch, $department, $date) {
            $key = ['branch_id' => $branch->id, 'doc_type' => $type, 'department' => $department,
                'year' => $date->year, 'month' => $date->month];

            $row = DB::table('document_sequences')->where($key)->lockForUpdate()->first();
            if ($row) {
                $n = $row->last_number + 1;
                DB::table('document_sequences')->where('id', $row->id)->update(['last_number' => $n]);
            } else {
                $n = 1;
                DB::table('document_sequences')->insert($key + ['last_number' => $n]);
            }

            return sprintf('%s/%s/%s/%04d/%02d/%04d', $type, $branch->code, $department, $date->year, $date->month, $n);
        });
    }
}
