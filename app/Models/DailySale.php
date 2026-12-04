<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySale extends Model
{
    public const EDIT_DAYS = 7;

    protected $fillable = ['branch_id', 'date', 'total_sales', 'note', 'unlocked_until', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'unlocked_until' => 'datetime', 'total_sales' => 'integer'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function withinEditWindow($date): bool
    {
        return $date->copy()->startOfDay()->gte(today()->subDays(self::EDIT_DAYS));
    }

    public function isUnlocked(): bool
    {
        return $this->unlocked_until && $this->unlocked_until->isFuture();
    }

    public function canEdit(User $user): bool
    {
        return $user->isOperator() && $user->canAccessBranch($this->branch_id)
            && (self::withinEditWindow($this->date) || $this->isUnlocked());
    }
}
