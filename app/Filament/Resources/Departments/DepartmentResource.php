<?php

namespace App\Filament\Resources\Departments;

use App\Filament\Resources\Departments\Pages\ManageDepartments;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Department;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * Departemen per cabang, dikelola owner. Kode departemen masuk ke nomor dokumen,
 * jadi kode dan cabang terkunci setelah departemen dipakai dokumen.
 */
class DepartmentResource extends Resource
{
    protected static ?string $model = Department::class;

    protected static ?string $slug = 'pengaturan/departemen';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'departemen';

    protected static ?string $pluralModelLabel = 'Kelola departemen';

    protected static ?string $navigationLabel = 'Departemen';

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

    /** Hanya departemen yang belum pernah dipakai dokumen yang bisa dihapus; sisanya dinonaktifkan. */
    public static function canDelete(Model $record): bool
    {
        return self::canViewAny() && ! $record->isUsed();
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Department $record): bool => $record?->isUsed() ?? false;

        return $schema
            ->components([
                Select::make('branch_id')
                    ->label('Cabang')
                    ->options(fn (): array => Branch::orderBy('code')->get()->mapWithKeys(fn (Branch $b): array => [$b->id => $b->label()])->all())
                    ->native(false)
                    ->required()
                    ->live()
                    ->disabled($locked),
                TextInput::make('code')
                    ->label('Kode departemen')
                    ->required()
                    ->alphaNum()
                    ->minLength(2)
                    ->maxLength(3)
                    ->dehydrateStateUsing(fn (?string $state): string => strtoupper((string) $state))
                    ->extraInputAttributes(['style' => 'text-transform:uppercase'])
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('branch_id', $get('branch_id')))
                    ->validationMessages(['unique' => 'Kode ini sudah dipakai departemen lain di cabang yang sama.'])
                    ->disabled($locked)
                    ->helperText(fn (?Department $record): string => $locked($record)
                        ? 'Terkunci karena sudah dipakai di nomor dokumen.'
                        : '2–3 huruf/angka, dipakai di nomor dokumen (WO/SGW/KODE/...).'),
                TextInput::make('name')
                    ->label('Nama departemen')
                    ->required()
                    ->maxLength(100),
                Toggle::make('is_active')
                    ->label('Departemen aktif')
                    ->helperText('Departemen nonaktif tidak bisa dipilih di dokumen baru. Dokumen lama tetap tersimpan.')
                    ->default(true),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('branch'))
            ->defaultSort(fn (Builder $query) => $query
                ->orderBy(Branch::select('code')->whereColumn('branches.id', 'departments.branch_id'))
                ->orderBy('name'))
            ->defaultGroup(Group::make('branch.code')
                ->label('Cabang')
                ->getTitleFromRecordUsing(fn (Department $record): string => $record->branch->label()))
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->color('primary'),
                TextColumn::make('name')->label('Nama')->searchable()->weight('medium'),
                TextColumn::make('branch.code')->label('Cabang')->badge()->color('gray')
                    ->tooltip(fn (Department $record): string => $record->branch->name),
                IconColumn::make('is_active')->label('Aktif')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->options(fn (): array => Branch::orderBy('code')->get()->mapWithKeys(fn (Branch $b): array => [$b->id => $b->label()])->all()),
                TernaryFilter::make('is_active')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (Department $record, array $data): Department {
                        if ($record->isUsed()) {
                            unset($data['code'], $data['branch_id']);
                        }
                        $record->fill($data);
                        $old = array_intersect_key($record->getOriginal(), $record->getDirty());
                        $new = $record->getDirty();
                        $record->save();
                        ActivityLog::record(isset($new['is_active']) && ! $new['is_active'] ? 'deactivate' : 'update',
                            'department', $record, null, $old, $new, $record->branch->code.' · '.$record->label());

                        return $record;
                    })
                    ->successNotificationTitle('Departemen disimpan'),
                DeleteAction::make()
                    ->visible(fn (Department $record): bool => ! $record->isUsed())
                    ->modalDescription('Departemen ini belum pernah dipakai dokumen, jadi bisa dihapus permanen.')
                    ->after(fn (Department $record) => ActivityLog::record('delete', 'department', null,
                        'Departemen dihapus', label: $record->branch->code.' · '.$record->label()))
                    ->successNotificationTitle('Departemen dihapus'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDepartments::route('/'),
        ];
    }
}
