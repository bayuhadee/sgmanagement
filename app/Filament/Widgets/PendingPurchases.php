<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PurchaseRequisitions\PurchaseRequisitionResource;
use App\Filament\Widgets\Concerns\DashboardScope;
use App\Models\PurchaseRequisition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** PR yang menunggu approval atau belum dibeli paling lama (semua periode). */
class PendingPurchases extends TableWidget
{
    use DashboardScope;

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading('PR tertunda paling lama')
            ->query(fn (): Builder => PurchaseRequisition::visibleTo(auth()->user())->with('branch')->whereIn('branch_id', $this->branchIds())->active()
                ->where(fn ($q) => $q->where('manager_status', 'waiting')
                    ->orWhere(fn ($q) => $q->where('manager_status', 'approve')->where('owner_status', 'waiting'))
                    ->orWhere('purchase_status', 'belum_dibeli'))
                ->orderBy('date')->orderBy('id'))
            ->columns([
                TextColumn::make('number')->label('No PR')->weight('medium'),
                TextColumn::make('branch.code')->label('Cabang')->badge()->color('gray'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')
                    ->description(fn (PurchaseRequisition $r): string => $r->date->diffForHumans(short: true)),
                TextColumn::make('waiting')->label('Menunggu')
                    ->state(fn (PurchaseRequisition $r): string => match (true) {
                        $r->manager_status->value === 'waiting' => 'Manager',
                        $r->owner_status->value === 'waiting' => 'Owner',
                        default => 'Pembelian',
                    })
                    ->badge()->color('warning'),
            ])
            ->recordUrl(fn (PurchaseRequisition $r): string => PurchaseRequisitionResource::getUrl('view', ['record' => $r]))
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada PR tertunda');
    }
}
