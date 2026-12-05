<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pengaturan/users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'user';

    protected static ?string $pluralModelLabel = 'Kelola user';

    protected static ?string $navigationLabel = 'User';

    /** @var array<string, mixed>|null data user sebelum diedit, untuk log aktivitas */
    protected static ?array $snapshotBefore = null;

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

    public static function form(Schema $schema): Schema
    {
        // Owner tidak bisa mengubah role / menonaktifkan akunnya sendiri, agar selalu ada owner aktif.
        $isSelf = fn (?User $record): bool => $record !== null && $record->is(auth()->user());
        $isOwnerRole = fn (Get $get): bool => in_array($get('role'), [Role::Owner, Role::Owner->value], true);

        return $schema
            ->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(100),
                TextInput::make('username')
                    ->label('Username')
                    ->required()
                    ->maxLength(50)
                    ->regex('/^[a-z0-9._-]+$/')
                    ->unique(ignoreRecord: true)
                    ->helperText('Huruf kecil, angka, titik, - atau _ (tanpa spasi). Dipakai untuk login.')
                    ->validationMessages(['regex' => 'Username hanya huruf kecil, angka, titik, - atau _ (tanpa spasi).']),
                ToggleButtons::make('role')
                    ->label('Role')
                    ->options(Role::options())
                    ->inline()
                    ->required()
                    ->live()
                    ->helperText(fn (Get $get): ?string => $isOwnerRole($get)
                        ? 'Owner punya akses penuh: semua cabang, approval owner, dan menu Pengaturan.' : null)
                    ->hidden($isSelf),
                Select::make('branches')
                    ->label('Cabang')
                    ->relationship('branches', 'name', fn (Builder $query) => $query->orderBy('code'))
                    ->getOptionLabelFromRecordUsing(fn (Branch $b): string => $b->label())
                    ->multiple()
                    ->preload()
                    ->required()
                    ->helperText(fn (Get $get): string => $get('role') === Role::Operator->value
                        ? 'Operator hanya boleh punya 1 cabang.' : 'Manager bisa memegang lebih dari 1 cabang.')
                    ->rules([
                        fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get): void {
                            if ($get('role') === Role::Operator->value && count((array) $value) !== 1) {
                                $fail('Operator hanya boleh punya 1 cabang.');
                            }
                        },
                    ])
                    ->validationMessages(['required' => 'Pilih minimal 1 cabang.'])
                    ->hidden($isOwnerRole),
                TextInput::make('password')
                    ->label(fn (string $operation): string => $operation === 'create' ? 'Password' : 'Password baru')
                    ->password()
                    ->revealable()
                    ->rule(Password::min(8))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan bila tidak diganti. Isi untuk reset password user.' : null),
                Toggle::make('is_active')
                    ->label('Akun aktif')
                    ->default(true)
                    ->helperText('User nonaktif tidak bisa login.')
                    ->hidden($isSelf),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('branches'))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'manager' THEN 1 ELSE 2 END")->orderBy('name'))
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->weight('medium')
                    ->description(fn (User $u): string => '@'.$u->username),
                TextColumn::make('role')->label('Role')->badge(),
                TextColumn::make('branches.code')->label('Cabang')->badge()->color('gray')->placeholder('Semua cabang'),
                IconColumn::make('is_active')->label('Aktif')->boolean()->alignCenter(),
                TextColumn::make('updated_at')->label('Diubah')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')->label('Role')->options(Role::class),
                TernaryFilter::make('is_active')->label('Status akun')->trueLabel('Aktif')->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make()
                    ->before(function (User $record): void {
                        self::$snapshotBefore = self::snapshot($record);
                    })
                    ->after(function (User $record, array $data): void {
                        self::detachBranchesIfOwner($record);
                        $after = self::snapshot($record->fresh('branches'));
                        $before = self::$snapshotBefore ?? $after;
                        $action = $before['is_active'] && ! $after['is_active'] ? 'deactivate' : 'update';
                        ActivityLog::record($action, 'user', $record, filled($data['password'] ?? null) ? 'Password diatur ulang' : null,
                            $before, $after, $record->name);
                    })
                    ->successNotificationTitle('User disimpan'),
            ])
            ->paginated([25, 50]);
    }

    /** Owner otomatis memegang semua cabang, jadi relasi cabang lamanya dilepas. */
    public static function detachBranchesIfOwner(User $user): void
    {
        if ($user->isOwner()) {
            $user->branches()->detach();
        }
    }

    /** @return array<string, mixed> */
    public static function snapshot(User $user): array
    {
        return ['name' => $user->name, 'username' => $user->username, 'role' => $user->role->value,
            'is_active' => (bool) $user->is_active, 'branches' => $user->branches->pluck('code')->all()];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
