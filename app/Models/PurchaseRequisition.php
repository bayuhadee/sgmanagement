<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\OwnerStatus;
use App\Enums\PurchaseStatus;
use App\Models\Concerns\BranchDocument;
use App\Models\Concerns\HasApprovalFlow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequisition extends Model
{
    use BranchDocument, HasApprovalFlow;

    protected $attributes = ['manager_status' => 'waiting', 'owner_status' => 'waiting', 'purchase_status' => 'waiting', 'total_estimated' => 0];

    protected $fillable = ['branch_id', 'date', 'department'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'purchase_status' => PurchaseStatus::class,
            'manager_status' => ApprovalStatus::class, 'owner_status' => OwnerStatus::class,
            'total_estimated' => 'integer', 'total_actual' => 'integer',
            'manager_at' => 'datetime', 'owner_at' => 'datetime', 'cancelled_at' => 'datetime', 'unlocked_until' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrItem::class)->orderBy('position');
    }

    public function estimateAmount(): int
    {
        return (int) $this->total_estimated;
    }

    public function thresholdKey(): string
    {
        return Setting::PR_THRESHOLD;
    }

    public function progressField(): string
    {
        return 'purchase_status';
    }

    protected function progressWaitingValue(): mixed
    {
        return PurchaseStatus::Waiting;
    }

    public function progressStartValue(): mixed
    {
        return PurchaseStatus::BelumDibeli;
    }

    public function isFinished(): bool
    {
        return $this->purchase_status === PurchaseStatus::Diterima;
    }

    public function coreFields(): array
    {
        return ['department', 'total_estimated'];
    }

    public function purchaseLabel(): array
    {
        if ($this->isCancelled()) {
            return ['Dibatalkan', 'bx'];
        }

        return [$this->purchase_status->label(), $this->purchase_status->badge()];
    }

    public function itemsSummary(): string
    {
        $names = $this->items->pluck('item');
        $s = $names->take(2)->join(', ');

        return $names->count().' item · '.$s.($names->count() > 2 ? ', …' : '');
    }
}
