<?php

namespace App\Filament\Resources\OperationalProblems\Pages;

use App\Filament\Resources\OperationalProblems\OperationalProblemResource;
use App\Filament\Support\DocumentActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOperationalProblem extends ViewRecord
{
    protected static string $resource = OperationalProblemResource::class;

    protected function getHeaderActions(): array
    {
        $actions = DocumentActions::forOperationalProblem();
        $secondary = array_splice($actions, -2);

        return [
            ...$actions,
            EditAction::make(),
            ActionGroup::make($secondary)->icon('heroicon-m-ellipsis-vertical')->color('gray'),
        ];
    }
}
