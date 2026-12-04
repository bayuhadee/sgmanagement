<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\OwnerStatus;
use App\Enums\WorkStatus;
use App\Enums\WoType;
use App\Models\Concerns\BranchDocument;
use App\Models\Concerns\HasApprovalFlow;
use Illuminate\Database\Eloquent\Model;

class WorkOrder extends Model
{
    use BranchDocument, HasApprovalFlow;

    protected $attributes = ['manager_status' => 'waiting', 'owner_status' => 'waiting', 'work_status' => 'waiting'];

    protected $fillable = ['branch_id', 'date', 'department', 'type', 'description', 'estimated_cost', 'actual_cost'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'type' => WoType::class, 'work_status' => WorkStatus::class,
            'manager_status' => ApprovalStatus::class, 'owner_status' => OwnerStatus::class,
            'estimated_cost' => 'integer', 'actual_cost' => 'integer',
            'manager_at' => 'datetime', 'owner_at' => 'datetime', 'cancelled_at' => 'datetime', 'unlocked_until' => 'datetime',
        ];
    }

    public function estimateAmount(): int
    {
        return (int) $this->estimated_cost;
    }

    public function thresholdKey(): string
    {
        return Setting::WO_THRESHOLD;
    }

    public function progressField(): string
    {
        return 'work_status';
    }

    protected function progressWaitingValue(): mixed
    {
        return WorkStatus::Waiting;
    }

    /** WO: setelah approval selesai, operator sendiri yang memilih On Progress. */
    public function progressStartValue(): mixed
    {
        return WorkStatus::Waiting;
    }

    public function isFinished(): bool
    {
        return $this->work_status === WorkStatus::Done;
    }

    public function coreFields(): array
    {
        return ['description', 'estimated_cost', 'department', 'type'];
    }

    /** Label status pengerjaan untuk tampilan. */
    public function workLabel(): array
    {
        if ($this->isCancelled()) {
            return ['Dibatalkan', 'bx'];
        }
        if ($this->work_status === WorkStatus::Waiting && $this->isApprovalComplete()) {
            return ['Siap dikerjakan', 'bp'];
        }

        return [$this->work_status->label(), $this->work_status->badge()];
    }
}
