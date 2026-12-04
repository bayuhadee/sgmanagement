<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PurchaseRequisitions\PurchaseRequisitionResource;
use App\Filament\Widgets\Concerns\DashboardScope;
use App\Models\PurchaseRequisition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Jumlah PR per status pada bulan terpilih (tanpa yang dibatalkan). */
class PurchaseStats extends StatsOverviewWidget
{
    use DashboardScope;

    protected static ?int $sort = 2;

    protected int|array|null $columns = 6;

    protected function getHeading(): ?string
    {
        return 'Purchase requisition · '.$this->monthLabel();
    }

    protected function getStats(): array
    {
        $pr = PurchaseRequisition::visibleTo(auth()->user())->whereIn('branch_id', $this->branchIds())->active()
            ->whereBetween('date', [$this->monthStart(), $this->monthEnd()])->get();
        $url = PurchaseRequisitionResource::getUrl();

        return [
            Stat::make('Waiting manager', $pr->where('manager_status.value', 'waiting')->count())
                ->icon(Heroicon::OutlinedClock)->color('warning')->url($url),
            Stat::make('Waiting owner', $pr->filter(fn ($p) => $p->manager_status->value === 'approve' && $p->owner_status->value === 'waiting')->count())
                ->icon(Heroicon::OutlinedClock)->color('warning')->url($url),
            Stat::make('Reject', $pr->filter->isRejected()->count())
                ->icon(Heroicon::OutlinedXCircle)->color('danger')->url($url),
            Stat::make('Belum dibeli', $pr->where('purchase_status.value', 'belum_dibeli')->count())
                ->icon(Heroicon::OutlinedShoppingCart)->color('info')->url($url),
            Stat::make('Sudah dibeli', $pr->where('purchase_status.value', 'sudah_dibeli')->count())
                ->icon(Heroicon::OutlinedTruck)->color('gray')->url($url),
            Stat::make('Barang diterima', $pr->where('purchase_status.value', 'diterima')->count())
                ->icon(Heroicon::OutlinedCheckCircle)->color('success')->url($url),
        ];
    }
}
