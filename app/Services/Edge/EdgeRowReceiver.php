<?php

namespace App\Services\Edge;

use App\Models\EdgeNode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Cloud side of the push: merges rows an Edge Node changed into the cloud database (plan 4.5).
 *
 * An update carries the values its columns had on the node before the change. A column the cloud has not
 * touched since takes the node's value; a column both sides changed is settled per table: the further queue
 * or appointment step wins, patient identity keeps the cloud value for review, and anything else follows the
 * node, which serves the patient in front of it.
 */
class EdgeRowReceiver
{
    /** How far along its flow each status is; on a clash the further one wins and a tie goes to the node. */
    private const STATUS_RANK = [
        'queues' => ['BOOKED' => 0, 'CANCELLED' => 1, 'NO_SHOW' => 1, 'WAITING' => 2, 'SKIPPED' => 2, 'CALLED' => 3, 'IN_PROGRESS' => 4, 'PAUSED' => 4, 'INTERRUPTED' => 4, 'COMPLETED' => 5],
        'appointments' => ['BOOKED' => 0, 'CANCELLED' => 1, 'NO_SHOW' => 1, 'INTERRUPTED' => 2, 'COMPLETED' => 3],
    ];

    private const IDENTITY_COLUMNS = ['patients' => ['name', 'nik', 'birth_date']];

    /** Clinical and financial rows are corrected, never deleted, so a delete from a node is refused. */
    private const UNDELETABLE = [
        'medical_records', 'medical_record_revisions', 'vital_signs', 'diagnoses', 'treatments', 'prescriptions',
        'prescription_items', 'issued_prescriptions', 'patient_bills', 'patient_bill_entries', 'patient_transactions',
        'patient_cash_closings', 'patient_billing_documents', 'audit_logs',
    ];

    private const DRAFT_RECORD_CHILDREN = ['vital_signs', 'diagnoses', 'treatments', 'prescriptions', 'prescription_items'];

    public function __construct(private EdgePullApplier $applier, private SyncRowCodec $codec) {}

    /**
     * @param  array{table: string, uuid: string, op: string, data?: array<string, mixed>, previous?: array<string, mixed>|null, pivots?: array<string, list<string>>}  $item
     * @return array{table: string, uuid: string, outcome: string, message: string|null, columns: list<string>}
     */
    public function receive(EdgeNode $node, array $item): array
    {
        $result = fn (string $outcome, ?string $message = null, array $columns = []): array => ['table' => $item['table'], 'uuid' => $item['uuid'], 'outcome' => $outcome, 'message' => $message, 'columns' => $columns];
        $owner = SyncRegistry::TABLES[$item['table']] ?? SyncRegistry::OWNER_CLOUD;

        if ($owner === SyncRegistry::OWNER_CLOUD) {
            return $result('rejected', 'Data ini dikelola di cloud dan tidak diubah dari PC cabang.');
        }

        $existing = DB::table($item['table'])->where('uuid', $item['uuid'])->first();

        if ($existing !== null && SyncRegistry::clinicIdFor($item['table'], (array) $existing) !== $node->clinic_id) {
            return $result('rejected', 'Data ini bukan milik klinik PC cabang.');
        }

        if ($item['op'] === 'delete') {
            return $this->delete($node, $item, $existing, $result);
        }

        [$data, $outcome, $message, $columns] = $this->merge($item, $existing);

        try {
            DB::transaction(function () use ($node, $item, $data): void {
                $stats = $this->applier->apply([['table' => $item['table'], 'uuid' => $item['uuid'], 'op' => 'upsert', 'data' => $data, 'pivots' => $item['pivots'] ?? []]], keepUnsentLocal: false);
                $row = DB::table($item['table'])->where('uuid', $item['uuid'])->first();

                if ($stats['applied'] === 0 || $row === null) {
                    throw new RuntimeException('Data induknya belum ada di cloud.');
                }

                if (SyncRegistry::clinicIdFor($item['table'], (array) $row) !== $node->clinic_id) {
                    throw new RuntimeException('Data ini bukan milik klinik PC cabang.');
                }

                $this->log($node, $item['table'], $item['uuid'], 'upsert');
            });
        } catch (QueryException $exception) {
            Log::error('Edge push: baris tidak bisa disimpan di cloud.', ['table' => $item['table'], 'uuid' => $item['uuid'], 'error' => $exception->getMessage()]);

            return $result('failed', 'Cloud tidak bisa menyimpan data ini. Tim ClinicOS perlu memeriksanya.');
        } catch (RuntimeException $exception) {
            return $result('failed', $exception->getMessage());
        }

        return $result($outcome, $message, $columns);
    }

    /**
     * The row to write: the node's row when the cloud has none, otherwise the cloud row with the node's
     * changed columns laid over it.
     *
     * @return array{0: array<string, mixed>, 1: string, 2: string|null, 3: list<string>}
     */
    private function merge(array $item, ?object $existing): array
    {
        $previous = $item['previous'] ?? null;

        if ($existing === null || $previous === null) {
            return [$item['data'], 'applied', null, []];
        }

        $table = $item['table'];
        $cloud = $this->codec->encode($table, $existing)['data'];
        $merged = $cloud;
        $keptCloud = [];

        foreach (array_intersect_key($previous, $item['data'], $cloud) as $column => $before) {
            $edgeValue = $item['data'][$column];
            $cloudChanged = ! $this->same($cloud[$column], $before);

            if (! $cloudChanged || $this->edgeWins($table, $column, $edgeValue, $cloud[$column])) {
                $merged[$column] = $edgeValue;

                continue;
            }

            if ($column === 'status' && isset(self::STATUS_RANK[$table])) {
                // The cloud's step is further along, so the node's whole change to this row gives way.
                return [$cloud, 'conflict', "Di cloud statusnya sudah {$cloud[$column]}; perubahan dari PC cabang ({$edgeValue}) tidak dipakai.", [$column]];
            }

            $keptCloud[] = $column;
        }

        return $keptCloud === []
            ? [$merged, 'applied', null, []]
            : [$merged, 'conflict', 'Data identitas diubah di cloud dan di PC cabang; versi cloud dipakai, mohon periksa: '.implode(', ', $keptCloud).'.', $keptCloud];
    }

    /** Whether the node's value wins a column both sides changed. */
    private function edgeWins(string $table, string $column, mixed $edgeValue, mixed $cloudValue): bool
    {
        if ($column === 'status' && isset(self::STATUS_RANK[$table])) {
            return (self::STATUS_RANK[$table][$edgeValue] ?? 0) >= (self::STATUS_RANK[$table][$cloudValue] ?? 0);
        }

        return ! in_array($column, self::IDENTITY_COLUMNS[$table] ?? [], true) || $this->same($edgeValue, $cloudValue);
    }

    /**
     * @param  \Closure(string, string|null=, list<string>=): array  $result
     */
    private function delete(EdgeNode $node, array $item, ?object $existing, \Closure $result): array
    {
        if (in_array($item['table'], self::UNDELETABLE, true) && ! $this->isDraftRecordChild($item['table'], $existing)) {
            return $result('rejected', 'Data klinis dan keuangan tidak dihapus lewat sinkron; koreksi lewat revisi.');
        }

        if ($existing !== null) {
            DB::transaction(function () use ($node, $item): void {
                $this->applier->apply([['table' => $item['table'], 'uuid' => $item['uuid'], 'op' => 'delete', 'data' => []]], keepUnsentLocal: false);
                $this->log($node, $item['table'], $item['uuid'], 'delete');
            });
        }

        return $result('applied');
    }

    /**
     * A doctor saving a draft rewrites its vitals, diagnoses, treatments and prescription, so those deletes
     * are allowed until the medical record is finalized; after that corrections go through revisions.
     */
    private function isDraftRecordChild(string $table, ?object $existing): bool
    {
        if ($existing === null) {
            return in_array($table, self::DRAFT_RECORD_CHILDREN, true);
        }

        $recordId = match ($table) {
            'vital_signs', 'diagnoses', 'treatments', 'prescriptions' => $existing->medical_record_id,
            'prescription_items' => DB::table('prescriptions')->where('id', $existing->prescription_id)->value('medical_record_id'),
            default => null,
        };

        return $recordId !== null
            && DB::table('medical_records')->where('id', $recordId)->whereNull('finalized_at')->exists();
    }

    /** Raw writes skip model events, so the change is logged here for the portal and other nodes to see. */
    private function log(EdgeNode $node, string $table, string $uuid, string $operation): void
    {
        DB::table('sync_changes')->insert(['table_name' => $table, 'row_uuid' => $uuid, 'clinic_id' => $node->clinic_id, 'operation' => $operation, 'created_at' => now()]);
    }

    private function same(mixed $a, mixed $b): bool
    {
        return $a === null || $b === null ? $a === $b : (string) $a === (string) $b;
    }
}
