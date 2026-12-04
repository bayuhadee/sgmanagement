<?php

namespace App\Filament\Resources\OperationalProblems;

use App\Filament\Resources\OperationalProblems\Pages\CreateOperationalProblem;
use App\Filament\Resources\OperationalProblems\Pages\EditOperationalProblem;
use App\Filament\Resources\OperationalProblems\Pages\ListOperationalProblems;
use App\Filament\Resources\OperationalProblems\Pages\ViewOperationalProblem;
use App\Filament\Resources\OperationalProblems\Schemas\OperationalProblemForm;
use App\Filament\Resources\OperationalProblems\Schemas\OperationalProblemInfolist;
use App\Filament\Resources\OperationalProblems\Tables\OperationalProblemsTable;
use App\Models\OperationalProblem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class OperationalProblemResource extends Resource
{
    protected static ?string $model = OperationalProblem::class;

    protected static ?string $slug = 'op';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'laporan';

    protected static ?string $pluralModelLabel = 'Operational problem';

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return OperationalProblemForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OperationalProblemInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OperationalProblemsTable::configure($table);
    }

    /** Owner hanya melihat laporan yang sudah di-approve manager. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        $q = OperationalProblem::visibleTo($user)->active();
        $count = match (true) {
            $user->isManager() => $q->where('manager_status', 'waiting')->count(),
            $user->isOwner() => $q->where('owner_status', 'waiting')->count(),
            default => 0,
        };

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return ($user->isOperator() && $user->primaryBranch() !== null) || $user->isManager();
    }

    public static function canEdit(Model $record): bool
    {
        return $record->canEdit(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOperationalProblems::route('/'),
            'create' => CreateOperationalProblem::route('/create'),
            'view' => ViewOperationalProblem::route('/{record}'),
            'edit' => EditOperationalProblem::route('/{record}/edit'),
        ];
    }
}
