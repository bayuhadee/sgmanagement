<?php

namespace App\Filament\Resources\PurchaseRequisitions\Tables;

use App\Enums\ApprovalStatus;
use App\Enums\OwnerStatus;
use App\Enums\PurchaseStatus;
use App\Filament\Resources\WorkOrders\Schemas\WorkOrderInfolist;
use App\Filament\Support\Fields;
use App\Models\PurchaseRequisition;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequisitionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['branch', 'items']))
            ->defaultSort(fn ($query) => $query->orderByDesc('date')->orderByDesc('id'))
            ->columns([
                TextColumn::make('number')->label('No PR')->searchable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('branch.code')->label('Cabang')->badge()->color('gray')
                    ->tooltip(fn (PurchaseRequisition $r): string => $r->branch->name),
                TextColumn::make('department')->label('Dept')
                    ->formatStateUsing(fn (string $state, Model $record): string => $record->departmentName())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('items_summary')->label('Item')->wrap()
                    ->state(fn (PurchaseRequisition $r): string => $r->itemsSummary()),
                TextColumn::make('total_estimated')->label('Estimasi')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state): string => rp($state)),
                TextColumn::make('total_actual')->label('Aktual')->alignEnd()->placeholder('–')
                    ->formatStateUsing(fn ($state): string => rp($state))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('purchase_label')->label('Pembelian')->badge()
                    ->state(fn (PurchaseRequisition $r): string => $r->purchaseLabel()[0])
                    ->color(fn (PurchaseRequisition $r): string => WorkOrderInfolist::badgeColor($r->purchaseLabel()[1])),
                TextColumn::make('manager_status')->label('Manager')->badge(),
                TextColumn::make('owner_status')->label('Owner')->badge(),
            ])
            ->filters([
                Fields::branchFilter(),
                Fields::periodFilter(),
                Fields::statusFilter('owner_status', OwnerStatus::options(), 'Status owner'),
                Fields::statusFilter('manager_status', ApprovalStatus::options(), 'Status manager')
                    ->visible(fn (): bool => ! auth()->user()->isOwner()),
                SelectFilter::make('purchase_status')->label('Status pembelian')->options(PurchaseStatus::class),
                Fields::departmentFilter(),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('Lihat'),
                EditAction::make()->hiddenLabel()->tooltip('Edit'),
            ])
            ->recordClasses(fn (PurchaseRequisition $r): ?string => $r->isCancelled() ? 'opacity-60' : null)
            ->striped()
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Belum ada purchase requisition');
    }
}
