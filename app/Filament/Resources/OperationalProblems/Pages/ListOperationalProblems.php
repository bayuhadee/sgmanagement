<?php

namespace App\Filament\Resources\OperationalProblems\Pages;

use App\Filament\Resources\OperationalProblems\OperationalProblemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListOperationalProblems extends ListRecords
{
    protected static string $resource = OperationalProblemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat laporan')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
