<?php

namespace App\Filament\Resources\OperationalProblems\Tables;

use App\Enums\ApprovalStatus;
use App\Enums\FollowStatus;
use App\Enums\Urgency;
use App\Filament\Resources\WorkOrders\Schemas\WorkOrderInfolist;
use App\Filament\Support\Fields;
use App\Models\OperationalProblem;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OperationalProblemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['branch']))
            ->defaultSort(function (Builder $query): Builder {
                if (auth()->user()->isOwner()) {
                    // Urgensi tinggi dulu, lalu tanggal terlama.
                    return $query->orderByRaw("CASE urgency WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")->orderBy('date')->orderBy('id');
                }

                // Yang menunggu approval manager tampil paling atas.
                return $query->orderByRaw("CASE WHEN manager_status = 'waiting' AND cancelled_at IS NULL THEN 0 ELSE 1 END")
                    ->orderByDesc('date')->orderByDesc('id');
            })
            ->columns([
                TextColumn::make('number')->label('No laporan')->searchable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('branch.code')->label('Cabang')->badge()->color('gray')
                    ->tooltip(fn (OperationalProblem $r): string => $r->branch->name),
                TextColumn::make('department')->label('Dept')
                    ->formatStateUsing(fn (string $state, Model $record): string => $record->departmentName())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('title')->label('Judul')->wrap()->searchable()->limit(60),
                TextColumn::make('urgency')->label('Urgensi')->badge()->placeholder('–'),
                TextColumn::make('status_label')->label('Manager')->badge()
                    ->state(fn (OperationalProblem $r): string => $r->statusLabel()[0])
                    ->color(fn (OperationalProblem $r): string => WorkOrderInfolist::badgeColor($r->statusLabel()[1])),
                TextColumn::make('owner_status')->label('Owner')->badge()->placeholder('–'),
            ])
            ->filters([
                Fields::branchFilter(),
                Fields::periodFilter(),
                Fields::statusFilter('manager_status', ApprovalStatus::options(), 'Status manager')
                    ->visible(fn (): bool => ! auth()->user()->isOwner()),
                Fields::statusFilter('owner_status', FollowStatus::options(), 'Status owner'),
                SelectFilter::make('urgency')->label('Urgensi')->options(Urgency::class),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('Lihat'),
                EditAction::make()->hiddenLabel()->tooltip('Edit'),
            ])
            ->recordClasses(fn (OperationalProblem $r): ?string => $r->isCancelled() || $r->manager_status->value === 'reject' ? 'opacity-60' : null)
            ->striped()
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Belum ada laporan');
    }
}
