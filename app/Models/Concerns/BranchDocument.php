<?php

namespace App\Models\Concerns;

use App\Models\Attachment;
use App\Models\Branch;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Dipakai oleh WO, PR dan OP: dokumen milik satu cabang, punya foto, dan bisa dibatalkan.
 */
trait BranchDocument
{
    public const MAX_PHOTOS = 10;

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function managerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_by');
    }

    public function ownerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('id');
    }

    /**
     * Operator & manager: dokumen dari cabangnya. Owner: hanya dokumen yang sudah di-approve manager.
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isOwner()
            ? $q->where($this->getTable().'.manager_status', 'approve')
            : $q->whereIn($this->getTable().'.branch_id', $user->branchIds());
    }

    public function canView(User $user): bool
    {
        return $user->isOwner() ? $this->managerStatusValue() === 'approve' : $user->canAccessBranch($this->branch_id);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('cancelled_at');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** Nama departemen (kode departemen tersimpan di kolom `department`). */
    public function departmentName(): string
    {
        return Department::nameFor($this->branch_id, $this->department);
    }

    /**
     * Batalkan: operator selama manager masih Waiting approval, owner kapan saja.
     */
    public function canCancel(User $user): bool
    {
        if ($this->isCancelled() || ! $user->canAccessBranch($this->branch_id)) {
            return false;
        }
        if ($user->isOwner()) {
            return true;
        }

        return $user->isOperator() && $this->managerStatusValue() === 'waiting';
    }

    public function cancel(User $user, string $reason): void
    {
        $this->forceFill(['cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => $reason])->save();
    }

    public function photoSlotsLeft(): int
    {
        return max(0, self::MAX_PHOTOS - $this->attachments()->count());
    }

    protected function managerStatusValue(): string
    {
        $v = $this->manager_status;

        return is_string($v) ? $v : $v->value;
    }
}
