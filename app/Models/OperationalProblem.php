<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\FollowStatus;
use App\Enums\Urgency;
use App\Models\Concerns\BranchDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OperationalProblem extends Model
{
    use BranchDocument;

    protected $attributes = ['manager_status' => 'waiting'];

    protected $fillable = ['branch_id', 'date', 'department', 'title', 'description'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'urgency' => Urgency::class, 'manager_status' => ApprovalStatus::class,
            'owner_status' => FollowStatus::class, 'manager_at' => 'datetime', 'owner_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Owner hanya melihat laporan yang sudah di-approve manager. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isOwner()) {
            return $q->where('manager_status', ApprovalStatus::Approve->value);
        }

        return $q->whereIn('operational_problems.branch_id', $user->branchIds());
    }

    public function canView(User $user): bool
    {
        if ($user->isOwner()) {
            return $this->manager_status === ApprovalStatus::Approve;
        }

        return $user->canAccessBranch($this->branch_id);
    }

    /** Operator boleh edit selama manager belum memutuskan. */
    public function canEdit(User $user): bool
    {
        return $user->isOperator() && $user->canAccessBranch($this->branch_id) && ! $this->isCancelled()
            && $this->manager_status === ApprovalStatus::Waiting;
    }

    public function canManagerDecide(User $user): bool
    {
        return $user->isManager() && $user->canAccessBranch($this->branch_id) && ! $this->isCancelled()
            && $this->manager_status === ApprovalStatus::Waiting;
    }

    public function canFollowUp(User $user): bool
    {
        return $user->isOwner() && ! $this->isCancelled() && $this->manager_status === ApprovalStatus::Approve
            && $this->owner_status === FollowStatus::Waiting;
    }

    public function managerDecide(User $user, bool $approve, ?string $note, ?string $urgency): void
    {
        $this->manager_status = $approve ? ApprovalStatus::Approve : ApprovalStatus::Reject;
        $this->manager_note = $note;
        $this->manager_by = $user->id;
        $this->manager_at = now();
        if ($approve) {
            $this->urgency = $urgency;
            $this->owner_status = FollowStatus::Waiting;
        }
        $this->save();
    }

    public function statusLabel(): array
    {
        if ($this->isCancelled()) {
            return ['Dibatalkan', 'bx'];
        }

        return [$this->manager_status->label(), $this->manager_status->badge()];
    }
}
