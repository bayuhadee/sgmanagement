<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Filament\Resources\WorkOrders\Schemas\WorkOrderInfolist;
use App\Filament\Support\Fields;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $slug = 'pengaturan/log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'aktivitas';

    protected static ?string $pluralModelLabel = 'Log aktivitas';

    protected static ?string $navigationLabel = 'Log aktivitas';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isOwner() ?? false;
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s'),
                TextEntry::make('user.name')->label('User')->placeholder('Sistem'),
                TextEntry::make('action')->label('Aksi')->badge()
                    ->formatStateUsing(fn (ActivityLog $record): string => $record->actionLabel())
                    ->color(fn (ActivityLog $record): string => WorkOrderInfolist::badgeColor($record->badge())),
                TextEntry::make('module')->label('Modul')->formatStateUsing(fn (string $state): string => ActivityLog::MODULES[$state] ?? $state),
                TextEntry::make('subject_label')->label('Data')->placeholder('–'),
                TextEntry::make('ip_address')->label('IP')->placeholder('–'),
                TextEntry::make('description')->label('Keterangan')->placeholder('–')->columnSpanFull(),
                TextEntry::make('old_values')->label('Sebelum')->columnSpanFull()->placeholder('–')
                    ->state(fn (ActivityLog $record): ?string => self::json($record->old_values))
                    ->fontFamily('mono')->size('xs'),
                TextEntry::make('new_values')->label('Sesudah')->columnSpanFull()->placeholder('–')
                    ->state(fn (ActivityLog $record): ?string => self::json($record->new_values))
                    ->fontFamily('mono')->size('xs'),
            ])
            ->columns(2);
    }

    private static function json(?array $values): ?string
    {
        return $values ? json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('User')->placeholder('Sistem')->searchable(),
                TextColumn::make('action')->label('Aksi')->badge()
                    ->formatStateUsing(fn (ActivityLog $record): string => $record->actionLabel())
                    ->color(fn (ActivityLog $record): string => WorkOrderInfolist::badgeColor($record->badge())),
                TextColumn::make('module')->label('Modul')->formatStateUsing(fn (string $state): string => ActivityLog::MODULES[$state] ?? $state),
                TextColumn::make('subject_label')->label('Data')->placeholder('–')->searchable(),
                TextColumn::make('description')->label('Keterangan')->placeholder('–')->limit(60)->wrap(),
            ])
            ->filters([
                SelectFilter::make('module')->label('Modul')->options(ActivityLog::MODULES),
                SelectFilter::make('action')->label('Aksi')->options(ActivityLog::ACTIONS),
                SelectFilter::make('user_id')->label('User')->relationship('user', 'name')->searchable()->preload(),
                Fields::periodFilter('created_at'),
            ])
            ->filtersFormColumns(2)
            ->recordActions([ViewAction::make()->hiddenLabel()->tooltip('Detail')])
            ->paginated([50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActivityLogs::route('/'),
        ];
    }
}
