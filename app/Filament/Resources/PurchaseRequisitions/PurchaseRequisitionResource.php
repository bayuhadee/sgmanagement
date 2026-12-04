<?php

namespace App\Filament\Resources\PurchaseRequisitions;

use App\Filament\Resources\PurchaseRequisitions\Pages\CreatePurchaseRequisition;
use App\Filament\Resources\PurchaseRequisitions\Pages\EditPurchaseRequisition;
use App\Filament\Resources\PurchaseRequisitions\Pages\ListPurchaseRequisitions;
use App\Filament\Resources\PurchaseRequisitions\Pages\ViewPurchaseRequisition;
use App\Filament\Resources\PurchaseRequisitions\Schemas\PurchaseRequisitionForm;
use App\Filament\Resources\PurchaseRequisitions\Schemas\PurchaseRequisitionInfolist;
use App\Filament\Resources\PurchaseRequisitions\Tables\PurchaseRequisitionsTable;
use App\Models\PurchaseRequisition;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PurchaseRequisitionResource extends Resource
{
    protected static ?string $model = PurchaseRequisition::class;

    protected static ?string $slug = 'pr';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'purchase requisition';

    protected static ?string $pluralModelLabel = 'Purchase requisition';

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return PurchaseRequisitionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PurchaseRequisitionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchaseRequisitionsTable::configure($table);
    }

    /** Hanya WO dari cabang yang boleh diakses user. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        $q = PurchaseRequisition::visibleTo($user)->active();
        $count = match (true) {
            $user->isManager() => $q->where('manager_status', 'waiting')->count(),
            $user->isOwner() => $q->where('manager_status', 'approve')->where('owner_status', 'waiting')->count(),
            default => $q->where(fn ($q) => $q->where('manager_status', 'reject')->orWhere('owner_status', 'reject'))->count(),
        };

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return auth()->user()->isOperator() ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return auth()->user()->isOperator() ? 'PR di-reject, perlu diedit' : 'Menunggu approval Anda';
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return ($user->isOperator() && $user->primaryBranch() !== null)
            || ($user->isManager() && $user->branchIds() !== []);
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
            'index' => ListPurchaseRequisitions::route('/'),
            'create' => CreatePurchaseRequisition::route('/create'),
            'view' => ViewPurchaseRequisition::route('/{record}'),
            'edit' => EditPurchaseRequisition::route('/{record}/edit'),
        ];
    }
}
