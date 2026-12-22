<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Printed numbers for patients, bills and documents. The cloud derives them from row ids as before. An Edge Node
 * has its own row ids that would clash with the cloud's, so it numbers from a counter per branch and puts the
 * branch code in the number (RM-0001-C2-000001); a number never changes once printed.
 */
class DocumentNumberGenerator
{
    public function generate(Patient $patient): string
    {
        return $this->number('RM', sprintf('%04d', $patient->clinic_id), $patient->clinic_id, $patient->id, 6);
    }

    /**
     * A number such as BILL-12-00000045 on the cloud or BILL-12-C2-00000045 on an Edge Node.
     */
    public function forRow(string $prefix, int $clinicId, int $rowId): string
    {
        return $this->number($prefix, (string) $clinicId, $clinicId, $rowId, 8);
    }

    private function number(string $prefix, string $clinicPart, int $clinicId, int $rowId, int $pad): string
    {
        if (! config('edge.enabled')) {
            return $prefix.'-'.$clinicPart.'-'.str_pad((string) $rowId, $pad, '0', STR_PAD_LEFT);
        }

        $branchCode = strtoupper((string) config('edge.branch_code'));

        if ($branchCode === '') {
            throw new LogicException('EDGE_BRANCH_CODE belum diisi di .env Edge Node.');
        }

        $next = $this->nextInSeries($clinicId, $branchCode, $prefix);

        return $prefix.'-'.$clinicPart.'-'.$branchCode.'-'.str_pad((string) $next, $pad, '0', STR_PAD_LEFT);
    }

    private function nextInSeries(int $clinicId, string $series, string $kind): int
    {
        return DB::transaction(function () use ($clinicId, $series, $kind): int {
            $scope = ['clinic_id' => $clinicId, 'series' => $series, 'kind' => $kind];
            DB::table('document_number_counters')->insertOrIgnore([...$scope, 'last_number' => 0]);
            $counter = DB::table('document_number_counters')->where($scope)->lockForUpdate()->first();
            DB::table('document_number_counters')->where('id', $counter->id)->update(['last_number' => $counter->last_number + 1]);

            return $counter->last_number + 1;
        });
    }
}
