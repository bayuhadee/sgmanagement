<?php

namespace App\Filament\Resources\Branches;

use App\Filament\Resources\Branches\Pages\ManageBranches;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\OperationalProblem;
use App\Models\PurchaseRequisition;
use App\Models\WorkOrder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static ?string $slug = 'pengaturan/cabang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'cabang';

    protected static ?string $pluralModelLabel = 'Kelola cabang';

    protected static ?string $navigationLabel = 'Cabang';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function canCreate(): bool
    {
        return self::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** Kode cabang dipakai di nomor dokumen, jadi terkunci setelah ada dokumen. */
    public static function hasDocuments(?Branch $branch): bool
    {
        return $branch !== null && (WorkOrder::where('branch_id', $branch->id)->exists()
            || PurchaseRequisition::where('branch_id', $branch->id)->exists()
            || OperationalProblem::where('branch_id', $branch->id)->exists());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode cabang')
                    ->required()
                    ->alpha()
                    ->minLength(2)
                    ->maxLength(5)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (?string $state): string => strtoupper((string) $state))
                    ->extraInputAttributes(['style' => 'text-transform:uppercase'])
                    ->disabled(fn (?Branch $record): bool => self::hasDocuments($record))
                    ->helperText(fn (?Branch $record): string => self::hasDocuments($record)
                        ? 'Terkunci karena sudah dipakai di nomor dokumen.'
                        : '2–5 huruf, dipakai di nomor dokumen (WO/KODE/...).'),
                TextInput::make('name')->label('Nama cabang')->required()->maxLength(100),
                TextInput::make('google_place_id')
                    ->label('Google Place ID')
                    ->maxLength(255)
                    ->helperText('Untuk sinkron jumlah review harian. Cari di Google Place ID Finder.'),
                Toggle::make('is_active')->label('Cabang aktif')->default(true),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['managers', 'departments']))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->color('primary')->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->weight('medium'),
                TextColumn::make('departments.code')->label('Departemen')->badge()->color('info')
                    ->state(fn (Branch $record): array => $record->departments->where('is_active', true)->pluck('code')->all())
                    ->placeholder('Belum ada'),
                TextColumn::make('managers.name')->label('Manager')->badge()->color('gray')->placeholder('Belum ada'),
                TextColumn::make('google_place_id')->label('Place ID')->placeholder('Belum diisi')->limit(20)->toggleable(),
                IconColumn::make('is_active')->label('Aktif')->boolean()->alignCenter(),
            ])
            ->recordActions([
                Action::make('departments')
                    ->label('Departemen')
                    ->icon(Heroicon::OutlinedRectangleGroup)
                    ->color('gray')
                    ->url(fn (Branch $record): string => DepartmentResource::getUrl('index', ['filters' => ['branch_id' => ['value' => $record->id]]])),
                EditAction::make()
                    ->using(function (Branch $record, array $data): Branch {
                        if (self::hasDocuments($record)) {
                            unset($data['code']);
                        }
                        $record->fill($data);
                        $old = array_intersect_key($record->getOriginal(), $record->getDirty());
                        $new = $record->getDirty();
                        $record->save();
                        ActivityLog::record(isset($new['is_active']) && ! $new['is_active'] ? 'deactivate' : 'update',
                            'branch', $record, null, $old, $new, $record->label());

                        return $record;
                    })
                    ->successNotificationTitle('Cabang disimpan'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBranches::route('/'),
        ];
    }
}
