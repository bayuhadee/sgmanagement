<?php

namespace App\Filament\Resources\WorkOrders\Pages;

use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Filament\Support\DocumentActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewWorkOrder extends ViewRecord
{
    protected static string $resource = WorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        $actions = DocumentActions::forApprovalDocument('wo.print');
        $secondary = array_splice($actions, -2);

        return [
            ...$actions,
            EditAction::make(),
            ActionGroup::make($secondary)->icon('heroicon-m-ellipsis-vertical')->color('gray'),
        ];
    }
}
