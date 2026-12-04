<?php

namespace App\Filament\Resources\DailySales;

use App\Filament\Resources\DailySales\Pages\ManageDailySales;
use App\Filament\Support\Fields;
use App\Models\ActivityLog;
use App\Models\DailySale;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use UnitEnum;

class DailySaleResource extends Resource
{
    protected static ?string $model = DailySale::class;

    protected static ?string $slug = 'penjualan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'penjualan';

    protected static ?string $pluralModelLabel = 'Penjualan harian';

    protected static ?string $navigationLabel = 'Penjualan';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('branch_id', auth()->user()->branchIds());
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user->isOperator() && $user->primaryBranch() !== null;
    }

    public static function canEdit(Model $record): bool
    {
        return $record->canEdit(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->native(false)
                    ->displayFormat('d M Y')
                    ->default(today())
                    ->minDate(fn (string $operation) => $operation === 'create' ? today()->subDays(DailySale::EDIT_DAYS) : null)
                    ->maxDate(fn (string $operation) => $operation === 'create' ? today() : null)
                    ->closeOnDateSelection()
                    ->required()
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText('Bisa diinput dan diedit sampai '.DailySale::EDIT_DAYS.' hari ke belakang.')
                    ->rules([
                        fn (string $operation): \Closure => function (string $attribute, $value, \Closure $fail) use ($operation): void {
                            if ($operation !== 'create') {
                                return;
                            }
                            $branch = auth()->user()->primaryBranch();
                            if ($branch && DailySale::where('branch_id', $branch->id)->whereDate('date', $value)->exists()) {
                                $fail('Penjualan tanggal ini sudah diinput. Gunakan tombol Edit di list.');
                            }
                        },
                    ])
                    ->validationMessages([
                        'before_or_equal' => 'Tanggal ke depan tidak bisa diinput.',
                        'after_or_equal' => 'Tanggal lebih dari '.DailySale::EDIT_DAYS.' hari ke belakang. Minta owner membuka kunci.',
                    ]),
                Fields::money('total_sales', 'Total penjualan harian')->required(),
                Textarea::make('note')->label('Catatan')->rows(2)->maxLength(500),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['branch', 'creator']))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('date')->orderBy('branch_id'))
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, d M Y')->sortable(),
                TextColumn::make('branch.name')->label('Cabang')
                    ->description(fn (DailySale $r): string => $r->branch->code)
                    ->hidden(fn (): bool => auth()->user()->isOperator()),
                TextColumn::make('total_sales')->label('Total penjualan')->alignEnd()->weight('semibold')->sortable()
                    ->formatStateUsing(fn ($state): string => rp($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => rp((int) $state))),
                TextColumn::make('note')->label('Catatan')->placeholder('–')->wrap()->limit(60),
                TextColumn::make('creator.name')->label('Diinput oleh')->toggleable(),
                TextColumn::make('lock')->label('Edit')
                    ->state(fn (DailySale $r): string => match (true) {
                        $r->isUnlocked() => 'Dibuka s/d '.$r->unlocked_until->format('d M H:i'),
                        DailySale::withinEditWindow($r->date) => 'Bisa diedit',
                        default => 'Terkunci',
                    })
                    ->badge()
                    ->color(fn (DailySale $r): string => $r->isUnlocked() ? 'warning' : (DailySale::withinEditWindow($r->date) ? 'success' : 'gray')),
            ])
            ->filters([
                Fields::branchFilter(),
                Filter::make('period')
                    ->label('Periode')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal')->native(false)->displayFormat('d M Y')->default(today()->startOfMonth()),
                        DatePicker::make('until')->label('Sampai tanggal')->native(false)->displayFormat('d M Y')->default(today()),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '<=', $d)))
                    ->indicateUsing(fn (array $data): ?string => ($data['from'] ?? null) || ($data['until'] ?? null)
                        ? 'Periode '.tgl($data['from'] ? Carbon::parse($data['from']) : null).' – '.tgl($data['until'] ? Carbon::parse($data['until']) : null)
                        : null),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make()
                    ->using(function (DailySale $record, array $data): DailySale {
                        abort_unless($record->canEdit(auth()->user()), 403, 'Data ini sudah terkunci (lebih dari 7 hari).');
                        $record->fill(['total_sales' => (int) $data['total_sales'], 'note' => $data['note'] ?? null]);
                        $old = array_intersect_key($record->getOriginal(), $record->getDirty());
                        $new = $record->getDirty();
                        $record->updated_by = auth()->id();
                        $record->unlocked_until = null;
                        $record->save();
                        ActivityLog::record('update', 'sales', $record, 'Edit penjualan', $old, $new, $record->branch->code.' '.$record->date->format('d M Y'));

                        return $record;
                    })
                    ->successNotificationTitle('Penjualan diperbarui'),
                Action::make('unlock')
                    ->label('Buka kunci')
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->color('warning')
                    ->visible(fn (DailySale $r): bool => auth()->user()->isOwner() && ! DailySale::withinEditWindow($r->date) && ! $r->isUnlocked())
                    ->requiresConfirmation()
                    ->modalDescription('Operator cabang bisa mengedit data ini selama 24 jam.')
                    ->action(function (DailySale $record): void {
                        $record->unlocked_until = now()->addDay();
                        $record->save();
                        ActivityLog::record('unlock', 'sales', $record, 'Buka kunci edit s/d '.$record->unlocked_until->format('d M H:i'),
                            label: $record->branch->code.' '.$record->date->format('d M Y'));
                        Notification::make()->title('Kunci edit dibuka 24 jam')->success()->send();
                    }),
            ])
            ->striped()
            ->paginated([31, 62, 100])
            ->emptyStateHeading('Belum ada data penjualan pada periode ini');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDailySales::route('/'),
        ];
    }
}
