<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\FollowStatus;
use App\Enums\Urgency;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\OperationalProblem;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis pembuatan, edit dan keputusan dokumen WO, PR dan OP.
 * Dipakai oleh halaman Filament dan test.
 */
class DocumentWorkflow
{
    /** Kode modul untuk log aktivitas. */
    public static function module(Model $doc): string
    {
        return match (true) {
            $doc instanceof WorkOrder => 'wo',
            $doc instanceof PurchaseRequisition => 'pr',
            default => 'op',
        };
    }

    public static function label(Model $doc): string
    {
        return match (true) {
            $doc instanceof WorkOrder => 'WO',
            $doc instanceof PurchaseRequisition => 'PR',
            default => 'Laporan',
        };
    }

    // ------------------------------------------------------------------ Work order

    /**
     * @param  array{date: mixed, department: string, type: string, description: string, estimated_cost: int, actual_cost?: ?int, photos?: array<int, string>}  $data
     */
    public static function createWorkOrder(User $user, array $data): WorkOrder
    {
        $data = self::scalar($data);
        $branch = self::creationBranch($user, $data);
        self::assertDepartment($branch->id, $data['department'] ?? null);

        $wo = DB::transaction(function () use ($user, $branch, $data): WorkOrder {
            $wo = new WorkOrder(self::only($data, ['date', 'department', 'type', 'description', 'estimated_cost', 'actual_cost']) + ['branch_id' => $branch->id]);
            $wo->number = DocumentNumber::next('WO', $branch, $data['department'], Carbon::parse($data['date']));
            $wo->created_by = $user->id;
            $wo->save();
            PhotoService::sync($wo, $data['photos'] ?? [], $user->id);
            self::autoApproveByManager($wo, $user);

            return $wo;
        });
        ActivityLog::record('create', 'wo', $wo, $user->isManager() ? 'WO baru dibuat manager, otomatis approve manager' : 'WO baru dibuat');

        return $wo;
    }

    /**
     * @return bool true bila approval direset
     */
    public static function updateWorkOrder(WorkOrder $wo, User $user, array $data): bool
    {
        abort_unless($wo->canEdit($user), 403, 'WO ini tidak bisa diedit.');
        self::assertDepartment($wo->branch_id, $data['department'] ?? $wo->department, $wo->department);
        $wo->fill(self::only($data, ['date', 'department', 'type', 'description', 'estimated_cost', 'actual_cost']));

        return self::saveEdited($wo, $user, $data['photos'] ?? null);
    }

    // ------------------------------------------------------------------ Purchase requisition

    /**
     * @param  array{date: mixed, department: string, items: array<int, array<string, mixed>>, photos?: array<int, string>}  $data
     */
    public static function createPurchaseRequisition(User $user, array $data): PurchaseRequisition
    {
        $data = self::scalar($data);
        $branch = self::creationBranch($user, $data);
        self::assertDepartment($branch->id, $data['department'] ?? null);
        $items = self::normalizeItems($data['items'] ?? []);

        $pr = DB::transaction(function () use ($user, $branch, $data, $items): PurchaseRequisition {
            $pr = new PurchaseRequisition(self::only($data, ['date', 'department']) + ['branch_id' => $branch->id]);
            $pr->number = DocumentNumber::next('PR', $branch, $data['department'], Carbon::parse($data['date']));
            $pr->created_by = $user->id;
            self::applyTotals($pr, $items);
            $pr->save();
            $pr->items()->createMany($items);
            PhotoService::sync($pr, $data['photos'] ?? [], $user->id);
            self::autoApproveByManager($pr, $user);

            return $pr;
        });
        ActivityLog::record('create', 'pr', $pr, ($user->isManager() ? 'PR baru dibuat manager, otomatis approve manager' : 'PR baru dibuat')
            .' · '.count($items).' item');

        return $pr;
    }

    public static function updatePurchaseRequisition(PurchaseRequisition $pr, User $user, array $data): bool
    {
        abort_unless($pr->canEdit($user), 403, 'PR ini tidak bisa diedit.');
        self::assertDepartment($pr->branch_id, $data['department'] ?? $pr->department, $pr->department);
        $pr->load('items');
        $items = self::normalizeItems($data['items'] ?? []);

        $core = fn (array $list): array => array_map(fn ($i) => [$i['item'], (float) $i['qty'], $i['unit'], (int) $i['estimated_cost']], array_values($list));
        $actual = fn (array $list): array => array_map(fn ($i) => $i['actual_cost'] === null ? null : (int) $i['actual_cost'], array_values($list));
        $oldItems = $pr->items->map->only(['item', 'qty', 'unit', 'estimated_cost', 'actual_cost'])->all();
        $itemsChanged = $core($oldItems) !== $core($items);
        $actualChanged = $actual($oldItems) !== $actual($items);

        $pr->fill(self::only($data, ['date', 'department']));
        self::applyTotals($pr, $items);

        return self::saveEdited($pr, $user, $data['photos'] ?? null, $itemsChanged, $actualChanged, $oldItems, $items);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{item: string, qty: float, unit: string, estimated_cost: int, actual_cost: ?int, position: int}>
     */
    public static function normalizeItems(array $items): array
    {
        return collect($items)->values()->map(fn ($i, $k) => [
            'item' => trim((string) ($i['item'] ?? '')),
            'qty' => (float) str_replace(',', '.', (string) ($i['qty'] ?? 0)),
            'unit' => trim((string) ($i['unit'] ?? '')),
            'estimated_cost' => (int) money_input($i['estimated_cost'] ?? 0),
            'actual_cost' => money_input($i['actual_cost'] ?? null),
            'position' => $k,
        ])->all();
    }

    private static function applyTotals(PurchaseRequisition $pr, array $items): void
    {
        $pr->total_estimated = (int) collect($items)->sum('estimated_cost');
        $actuals = collect($items)->pluck('actual_cost')->filter(fn ($v) => $v !== null);
        $pr->total_actual = $actuals->isEmpty() ? null : (int) $actuals->sum();
    }

    /**
     * Cabang dokumen baru: operator memakai cabangnya, manager memilih salah satu cabang yang dipegangnya.
     *
     * @param  array<string, mixed>  $data
     */
    private static function creationBranch(User $user, array $data): Branch
    {
        abort_unless($user->isOperator() || $user->isManager(), 403);
        $branch = $user->isManager() ? Branch::find($data['branch_id'] ?? null) : $user->primaryBranch();
        abort_unless($branch && $user->canAccessBranch($branch->id), 403);

        return $branch;
    }

    /**
     * Dokumen yang dibuat (atau diedit ulang) manager langsung berstatus approve manager.
     * Owner tetap perlu approve bila estimasi >= batas; di bawah batas status owner menjadi "Tidak perlu".
     */
    private static function autoApproveByManager(WorkOrder|PurchaseRequisition $doc, User $user): void
    {
        if ($user->isManager()) {
            $doc->managerDecide($user, true, null);
        }
    }

    /**
     * Departemen harus milik cabang dokumen dan aktif. Departemen lama dokumen tetap boleh walau sudah nonaktif.
     */
    private static function assertDepartment(int $branchId, mixed $code, ?string $current = null): void
    {
        if (is_string($code) && $code === $current) {
            return;
        }

        $exists = is_string($code) && Department::query()->active()
            ->where('branch_id', $branchId)->where('code', $code)->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['data.department' => 'Departemen tidak tersedia untuk cabang ini.']);
        }
    }

    // ------------------------------------------------------------------ Operational problem

    /**
     * Operator: laporan menunggu approval manager. Manager: langsung approve dan terkirim ke owner.
     */
    public static function createOperationalProblem(User $user, array $data): OperationalProblem
    {
        $data = self::scalar($data);
        abort_unless($user->isOperator() || $user->isManager(), 403);
        $branch = self::creationBranch($user, $data);
        self::assertDepartment($branch->id, $data['department'] ?? null);

        $op = DB::transaction(function () use ($user, $branch, $data): OperationalProblem {
            $op = new OperationalProblem(self::only($data, ['date', 'department', 'title', 'description']) + ['branch_id' => $branch->id]);
            $op->number = DocumentNumber::next('OP', $branch, $data['department'], Carbon::parse($data['date']));
            $op->created_by = $user->id;
            if ($user->isManager()) {
                $op->manager_status = ApprovalStatus::Approve;
                $op->manager_by = $user->id;
                $op->manager_at = now();
                $op->urgency = $data['urgency'];
                $op->owner_status = FollowStatus::Waiting;
            }
            $op->save();
            PhotoService::sync($op, $data['photos'] ?? [], $user->id);

            return $op;
        });
        ActivityLog::record('create', 'op', $op, 'Laporan baru: '.$op->title);

        return $op;
    }

    public static function updateOperationalProblem(OperationalProblem $op, User $user, array $data): void
    {
        abort_unless($op->canEdit($user), 403, 'Laporan ini sudah tidak bisa diedit.');
        self::assertDepartment($op->branch_id, $data['department'] ?? $op->department, $op->department);
        $op->fill(self::only($data, ['date', 'department', 'title', 'description']));
        $old = array_intersect_key($op->getOriginal(), $op->getDirty());
        $new = $op->getDirty();
        $op->updated_by = $user->id;
        $op->save();
        $photos = isset($data['photos']) ? PhotoService::sync($op, $data['photos'], $user->id) : ['added' => 0, 'removed' => 0];
        ActivityLog::record('update', 'op', $op, 'Laporan diedit'.self::photoNote($photos), $old, $new);
    }

    public static function opManagerDecide(OperationalProblem $op, User $user, bool $approve, ?string $note, Urgency|string|null $urgency): void
    {
        $urgency = $urgency instanceof Urgency ? $urgency->value : $urgency;
        abort_unless($op->canManagerDecide($user), 403);
        $op->managerDecide($user, $approve, $note, $urgency);
        ActivityLog::record($approve ? 'approve' : 'reject', 'op', $op, $approve
            ? 'Approve, urgensi '.$op->urgency->label() : 'Reject: '.$note);
    }

    public static function opFollowUp(OperationalProblem $op, User $user, ?string $note): void
    {
        abort_unless($op->canFollowUp($user), 403);
        $op->forceFill(['owner_status' => FollowStatus::FollowUp, 'owner_note' => $note,
            'owner_by' => $user->id, 'owner_at' => now()])->save();
        ActivityLog::record('follow_up', 'op', $op, $note ?: 'Ditandai follow up');
    }

    // ------------------------------------------------------------------ Aksi bersama WO & PR

    public static function managerDecide(WorkOrder|PurchaseRequisition $doc, User $user, bool $approve, ?string $note): void
    {
        abort_unless($doc->canManagerDecide($user), 403);
        $doc->managerDecide($user, $approve, $note);
        ActivityLog::record($approve ? 'approve' : 'reject', self::module($doc), $doc, 'Keputusan manager'.($note ? ': '.$note : ''));
    }

    public static function ownerDecide(WorkOrder|PurchaseRequisition $doc, User $user, bool $approve, ?string $note): void
    {
        abort_unless($doc->canOwnerDecide($user), 403);
        $doc->ownerDecide($user, $approve, $note);
        ActivityLog::record($approve ? 'approve' : 'reject', self::module($doc), $doc, 'Keputusan owner'.($note ? ': '.$note : ''));
    }

    /** Ubah status pengerjaan (WO) / pembelian (PR). Tidak dihitung sebagai edit. */
    public static function changeProgress(WorkOrder|PurchaseRequisition $doc, User $user, string $status): void
    {
        abort_unless($doc->canChangeProgress($user), 403);
        $field = $doc->progressField();
        $old = $doc->{$field}->value;
        $doc->{$field} = $status;
        $doc->unlocked_until = null;
        $doc->updated_by = $user->id;
        $doc->save();
        ActivityLog::record('status', self::module($doc), $doc,
            $doc instanceof WorkOrder ? 'Status pengerjaan' : 'Status pembelian', [$field => $old], [$field => $status]);
    }

    public static function cancel(Model $doc, User $user, string $reason): void
    {
        abort_unless($doc->canCancel($user), 403);
        $doc->cancel($user, $reason);
        ActivityLog::record('cancel', self::module($doc), $doc, $reason);
    }

    public static function unlock(WorkOrder|PurchaseRequisition $doc, User $user): void
    {
        abort_unless($doc->canUnlock($user), 403);
        $doc->unlocked_until = now()->addDay();
        $doc->save();
        ActivityLog::record('unlock', self::module($doc), $doc, 'Buka kunci edit s/d '.$doc->unlocked_until->format('d M H:i'));
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Simpan dokumen WO/PR yang sudah di-fill, terapkan aturan reset approval, sinkron foto, catat log.
     *
     * @param  array<int, string>|null  $photos
     */
    private static function saveEdited(WorkOrder|PurchaseRequisition $doc, User $user, ?array $photos,
        bool $itemsChanged = false, bool $actualChanged = false, array $oldItems = [], array $newItems = []): bool
    {
        $photosChanged = $photos !== null
            && collect($photos)->filter()->sort()->values()->all() !== $doc->attachments()->pluck('path')->sort()->values()->all();
        if (! $doc->isDirty() && ! $itemsChanged && ! $actualChanged && ! $photosChanged) {
            return false;
        }

        $reset = $doc->shouldResetOnEdit($itemsChanged);
        $old = array_intersect_key($doc->getOriginal(), $doc->getDirty());
        $new = $doc->getDirty();
        if ($itemsChanged || $actualChanged) {
            $old['items'] = $oldItems;
            $new['items'] = $newItems;
        }

        $photoResult = ['added' => 0, 'removed' => 0];
        DB::transaction(function () use ($doc, $user, $photos, $reset, $itemsChanged, $actualChanged, $newItems, &$photoResult): void {
            if ($reset) {
                $doc->resetApproval();
            }
            $doc->updated_by = $user->id;
            $doc->save();
            if ($reset) {
                self::autoApproveByManager($doc, $user);
            }
            if ($doc instanceof PurchaseRequisition && ($itemsChanged || $actualChanged)) {
                $doc->items()->delete();
                $doc->items()->createMany($newItems);
            }
            if ($photos !== null) {
                $photoResult = PhotoService::sync($doc, $photos, $user->id);
            }
        });

        $resetNote = $user->isManager() ? 'Approval direset, otomatis approve manager' : 'Approval direset ke Waiting approval';
        ActivityLog::record('update', self::module($doc), $doc,
            ($reset ? $resetNote : 'Tanpa reset approval').self::photoNote($photoResult), $old, $new);

        return $reset;
    }

    /** @param  array{added: int, removed: int}  $photos */
    private static function photoNote(array $photos): string
    {
        $parts = [];
        if ($photos['added']) {
            $parts[] = 'tambah '.$photos['added'].' foto';
        }
        if ($photos['removed']) {
            $parts[] = 'hapus '.$photos['removed'].' foto';
        }

        return $parts ? ' · '.implode(', ', $parts) : '';
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private static function only(array $data, array $keys): array
    {
        return array_intersect_key(self::scalar($data), array_flip($keys));
    }

    /**
     * Ubah nilai enum dari form (Select/ToggleButtons) menjadi string.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function scalar(array $data): array
    {
        return array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $data);
    }
}
