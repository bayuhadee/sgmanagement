<?php

namespace App\Filament\Resources\GoogleReviewSnapshots;

use App\Filament\Resources\GoogleReviewSnapshots\Pages\ManageGoogleReviewSnapshots;
use App\Filament\Support\Fields;
use App\Models\GoogleReviewSnapshot;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class GoogleReviewSnapshotResource extends Resource
{
    protected static ?string $model = GoogleReviewSnapshot::class;

    protected static ?string $slug = 'google-review';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'review';

    protected static ?string $pluralModelLabel = 'Google review harian';

    protected static ?string $navigationLabel = 'Google review';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('branch_id', auth()->user()->branchIds());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('branch'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('date')->orderBy('branch_id'))
            ->groups([
                Group::make('date')->label('Tanggal')->date()->collapsible()
                    ->getTitleFromRecordUsing(fn (GoogleReviewSnapshot $r): string => tgl($r->date, true)),
                Group::make('branch.name')->label('Cabang')->collapsible(),
            ])
            ->defaultGroup('date')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('branch.name')->label('Cabang')->description(fn (GoogleReviewSnapshot $r): string => $r->branch->code),
                TextColumn::make('new_reviews')->label('Review baru')->alignCenter()->weight('semibold')
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->summarize(Sum::make()->label('Total')),
                TextColumn::make('total_reviews')->label('Total review')->alignCenter()->numeric(locale: 'id'),
                TextColumn::make('rating')->label('Rating')->alignCenter()
                    ->formatStateUsing(fn ($state): string => $state ? number_format((float) $state, 1, ',', '.').' ★' : '–'),
            ])
            ->filters([
                Fields::branchFilter()->visible(true),
                Filter::make('period')
                    ->label('Periode')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal')->native(false)->displayFormat('d M Y')->default(today()->subDays(14)),
                        DatePicker::make('until')->label('Sampai tanggal')->native(false)->displayFormat('d M Y')->default(today()->subDay()),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '<=', $d))),
            ])
            ->filtersFormColumns(2)
            ->paginated([50, 100, 200])
            ->emptyStateHeading('Belum ada data review')
            ->emptyStateDescription('Data disinkron otomatis dari Google setiap hari jam 06.00 WITA.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGoogleReviewSnapshots::route('/'),
        ];
    }
}
