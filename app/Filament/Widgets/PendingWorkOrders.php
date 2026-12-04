<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Filament\Widgets\Concerns\DashboardScope;
use App\Models\WorkOrder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** WO yang menunggu approval paling lama (semua periode). */
class PendingWorkOrders extends TableWidget
{
    use DashboardScope;

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->heading('WO tertunda paling lama')
            ->query(fn (): Builder => WorkOrder::visibleTo(auth()->user())->with('branch')->whereIn('branch_id', $this->branchIds())->active()
                ->where(fn ($q) => $q->where('manager_status', 'waiting')
                    ->orWhere(fn ($q) => $q->where('manager_status', 'approve')->where('owner_status', 'waiting')))
                ->orderBy('date')->orderBy('id'))
            ->columns([
                TextColumn::make('number')->label('No WO')->weight('medium'),
                TextColumn::make('branch.code')->label('Cabang')->badge()->color('gray'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')
                    ->description(fn (WorkOrder $r): string => $r->date->diffForHumans(short: true)),
                TextColumn::make('waiting')->label('Menunggu')
                    ->state(fn (WorkOrder $r): string => $r->manager_status->value === 'waiting' ? 'Manager' : 'Owner')
                    ->badge()->color('warning'),
            ])
            ->recordUrl(fn (WorkOrder $r): string => WorkOrderResource::getUrl('view', ['record' => $r]))
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada WO tertunda');
    }
}
