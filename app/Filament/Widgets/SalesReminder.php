<?php

namespace App\Filament\Widgets;

use App\Models\DailySale;
use Filament\Widgets\Widget;

/** Pengingat operator bila penjualan hari ini belum diinput. */
class SalesReminder extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.sales-reminder';

    public static function canView(): bool
    {
        $user = auth()->user();
        $branch = $user?->isOperator() ? $user->primaryBranch() : null;

        return $branch !== null && ! DailySale::where('branch_id', $branch->id)->whereDate('date', today())->exists();
    }
}
