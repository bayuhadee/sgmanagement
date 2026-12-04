<?php

namespace App\Models\Concerns;

use App\Enums\ApprovalStatus;
use App\Enums\OwnerStatus;
use App\Models\Setting;
use App\Models\User;

/**
 * Alur approval WO & PR: manager -> (jika estimasi >= batas) owner.
 *
 * Model yang memakai trait ini wajib mendefinisikan:
 *  - estimateAmount(): int           nilai yang dibandingkan dengan batas
 *  - thresholdKey(): string          key setting batas (Setting::WO_THRESHOLD / PR_THRESHOLD)
 *  - progressField(): string         kolom status pengerjaan / pembelian
 *  - progressStartValue(): string    nilai status saat approval selesai
 *  - isFinished(): bool              sudah Done / Barang diterima
 *  - coreFields(): array             field inti yang mereset approval setelah approval selesai
 */
trait HasApprovalFlow
{
    public function needsOwnerApproval(): bool
    {
        return $this->estimateAmount() >= Setting::threshold($this->thresholdKey());
    }

    public function isApprovalComplete(): bool
    {
        return $this->manager_status === ApprovalStatus::Approve
            && in_array($this->owner_status, [OwnerStatus::Approve, OwnerStatus::NotRequired], true);
    }

    public function isRejected(): bool
    {
        return $this->manager_status === ApprovalStatus::Reject || $this->owner_status === OwnerStatus::Reject;
    }

    public function isUnlocked(): bool
    {
        return $this->unlocked_until && $this->unlocked_until->isFuture();
    }

    /** Terkunci karena sudah selesai, kecuali owner membuka kunci. */
    public function isFinalLocked(): bool
    {
        return $this->isFinished() && ! $this->isUnlocked();
    }

    // ---------------------------------------------------------- permissions

    /** Operator cabang, atau manager yang membuat dokumen ini. */
    public function canEdit(User $user): bool
    {
        return $this->isHandledBy($user) && ! $this->isCancelled() && ! $this->isFinalLocked();
    }

    /** Yang mengurus dokumen: operator cabangnya, atau manager pembuatnya. */
    public function isHandledBy(User $user): bool
    {
        if (! $user->canAccessBranch($this->branch_id)) {
            return false;
        }

        return $user->isOperator() || ($user->isManager() && (int) $this->created_by === $user->id);
    }

    public function canManagerDecide(User $user): bool
    {
        return $user->isManager() && $user->canAccessBranch($this->branch_id) && ! $this->isCancelled()
            && $this->manager_status === ApprovalStatus::Waiting;
    }

    public function canOwnerDecide(User $user): bool
    {
        return $user->isOwner() && ! $this->isCancelled()
            && $this->manager_status === ApprovalStatus::Approve && $this->owner_status === OwnerStatus::Waiting;
    }

    public function canChangeProgress(User $user): bool
    {
        return $this->isHandledBy($user) && ! $this->isCancelled()
            && $this->isApprovalComplete() && ! $this->isFinalLocked();
    }

    public function canUnlock(User $user): bool
    {
        return $user->isOwner() && ! $this->isCancelled() && $this->isFinished() && ! $this->isUnlocked();
    }

    // ---------------------------------------------------------- actions

    public function managerDecide(User $user, bool $approve, ?string $note): void
    {
        $this->manager_status = $approve ? ApprovalStatus::Approve : ApprovalStatus::Reject;
        $this->manager_note = $note;
        $this->manager_by = $user->id;
        $this->manager_at = now();
        if ($approve && ! $this->needsOwnerApproval()) {
            $this->owner_status = OwnerStatus::NotRequired;
        }
        $this->syncProgressAfterApproval();
        $this->save();
    }

    public function ownerDecide(User $user, bool $approve, ?string $note): void
    {
        $this->owner_status = $approve ? OwnerStatus::Approve : OwnerStatus::Reject;
        $this->owner_note = $note;
        $this->owner_by = $user->id;
        $this->owner_at = now();
        $this->syncProgressAfterApproval();
        $this->save();
    }

    /** Kembalikan semua status ke Waiting approval (dipanggil saat edit). */
    public function resetApproval(): void
    {
        $this->forceFill([
            'manager_status' => ApprovalStatus::Waiting, 'manager_note' => null, 'manager_by' => null, 'manager_at' => null,
            'owner_status' => OwnerStatus::Waiting, 'owner_note' => null, 'owner_by' => null, 'owner_at' => null,
            $this->progressField() => 'waiting',
        ]);
    }

    /**
     * Aturan reset saat operator mengedit:
     *  - approval belum selesai (termasuk reject) -> selalu reset;
     *  - approval sudah selesai -> reset hanya bila field inti berubah.
     * Harga aktual dan foto tidak mereset setelah approval selesai.
     */
    public function shouldResetOnEdit(bool $itemsChanged = false): bool
    {
        if (! $this->isApprovalComplete()) {
            return true;
        }

        return $itemsChanged || $this->isDirty($this->coreFields());
    }

    protected function syncProgressAfterApproval(): void
    {
        if ($this->isApprovalComplete() && $this->{$this->progressField()} === $this->progressWaitingValue()) {
            $this->{$this->progressField()} = $this->progressStartValue();
        }
    }

    abstract protected function progressWaitingValue(): mixed;
}
