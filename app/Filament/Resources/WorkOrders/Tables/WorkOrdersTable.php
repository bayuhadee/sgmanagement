<?php

namespace App\Filament\Resources\WorkOrders\Tables;

use App\Enums\ApprovalStatus;
use App\Enums\OwnerStatus;
use App\Enums\WoType;
use App\Filament\Resources\WorkOrders\Schemas\WorkOrderInfolist;
use App\Filament\Support\Fields;
use App\Models\WorkOrder;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WorkOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['branch']))
            ->defaultSort(fn ($query) => $query->orderByDesc('date')->orderByDesc('id'))
            ->columns([
                TextColumn::make('number')->label('No WO')->searchable()->weight('medium')
                    ->description(fn (WorkOrder $r): string => $r->type->label()),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('branch.code')->label('Cabang')->badge()->color('gray')
                    ->tooltip(fn (WorkOrder $r): string => $r->branch->name),
                TextColumn::make('department')->label('Dept')
                    ->formatStateUsing(fn (string $state, Model $record): string => $record->departmentName())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('description')->label('Deskripsi')->limit(70)->wrap()->searchable()
                    ->extraCellAttributes(['style' => 'min-width: 16rem'])
                    ->tooltip(fn (WorkOrder $r): string => $r->description),
                TextColumn::make('estimated_cost')->label('Estimasi')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state): string => rp($state)),
                TextColumn::make('actual_cost')->label('Aktual')->alignEnd()->placeholder('–')
                    ->formatStateUsing(fn ($state): string => rp($state))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('work_label')->label('Pengerjaan')->badge()
                    ->state(fn (WorkOrder $r): string => $r->workLabel()[0])
                    ->color(fn (WorkOrder $r): string => WorkOrderInfolist::badgeColor($r->workLabel()[1])),
                TextColumn::make('manager_status')->label('Manager')->badge(),
                TextColumn::make('owner_status')->label('Owner')->badge(),
            ])
            ->filters([
                Fields::branchFilter(),
                Fields::periodFilter(),
                Fields::statusFilter('owner_status', OwnerStatus::options(), 'Status owner'),
                Fields::statusFilter('manager_status', ApprovalStatus::options(), 'Status manager')
                    ->visible(fn (): bool => ! auth()->user()->isOwner()),
                SelectFilter::make('type')->label('Jenis')->options(WoType::class),
                Fields::departmentFilter(),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('Lihat'),
                EditAction::make()->hiddenLabel()->tooltip('Edit'),
            ])
            ->recordClasses(fn (WorkOrder $r): ?string => $r->isCancelled() ? 'opacity-60' : null)
            ->striped()
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Belum ada work order');
    }
}
