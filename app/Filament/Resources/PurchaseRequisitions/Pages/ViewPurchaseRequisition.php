<?php

namespace App\Filament\Resources\PurchaseRequisitions\Pages;

use App\Filament\Resources\PurchaseRequisitions\PurchaseRequisitionResource;
use App\Filament\Support\DocumentActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPurchaseRequisition extends ViewRecord
{
    protected static string $resource = PurchaseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        $actions = DocumentActions::forApprovalDocument('pr.print');
        $secondary = array_splice($actions, -2);

        return [
            ...$actions,
            EditAction::make(),
            ActionGroup::make($secondary)->icon('heroicon-m-ellipsis-vertical')->color('gray'),
        ];
    }
}
