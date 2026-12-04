<?php

namespace App\Filament\Widgets\Concerns;

use App\Filament\Pages\Dashboard;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

/**
 * Cabang dan bulan yang dipilih di filter dashboard, dibatasi cabang milik user.
 */
trait DashboardScope
{
    use InteractsWithPageFilters;

    /** @return array<int, int> */
    protected function branchIds(): array
    {
        $ids = auth()->user()->accessibleBranches()->pluck('id')->all();
        $picked = (int) ($this->pageFilters['branch_id'] ?? 0);

        return $picked && in_array($picked, $ids, true) ? [$picked] : $ids;
    }

    protected function monthStart(): Carbon
    {
        return Dashboard::parseMonth($this->pageFilters['month'] ?? null);
    }

    protected function monthEnd(): Carbon
    {
        return $this->monthStart()->endOfMonth()->startOfDay();
    }

    protected function monthLabel(): string
    {
        return $this->monthStart()->locale('id')->translatedFormat('F Y');
    }
}
