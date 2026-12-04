<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Filament\Widgets\Concerns\DashboardScope;
use App\Models\WorkOrder;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Jumlah WO per status pada bulan terpilih (tanpa yang dibatalkan). */
class WorkOrderStats extends StatsOverviewWidget
{
    use DashboardScope;

    protected static ?int $sort = 1;

    protected int|array|null $columns = 5;

    protected function getHeading(): ?string
    {
        return 'Work order · '.$this->monthLabel();
    }

    protected function getStats(): array
    {
        $wo = WorkOrder::visibleTo(auth()->user())->whereIn('branch_id', $this->branchIds())->active()
            ->whereBetween('date', [$this->monthStart(), $this->monthEnd()])->get();
        $url = WorkOrderResource::getUrl();

        return [
            Stat::make('Waiting approval', $wo->filter(fn ($w) => ! $w->isApprovalComplete() && ! $w->isRejected())->count())
                ->icon(Heroicon::OutlinedClock)->color('warning')->url($url),
            Stat::make('Siap dikerjakan', $wo->filter(fn ($w) => $w->isApprovalComplete() && $w->work_status->value === 'waiting')->count())
                ->icon(Heroicon::OutlinedPlayCircle)->color('info')->url($url),
            Stat::make('On Progress', $wo->where('work_status.value', 'on_progress')->count())
                ->icon(Heroicon::OutlinedWrenchScrewdriver)->color('info')->url($url),
            Stat::make('Done', $wo->where('work_status.value', 'done')->count())
                ->icon(Heroicon::OutlinedCheckCircle)->color('success')->url($url),
            Stat::make('Reject', $wo->filter->isRejected()->count())
                ->icon(Heroicon::OutlinedXCircle)->color('danger')->url($url),
        ];
    }
}
