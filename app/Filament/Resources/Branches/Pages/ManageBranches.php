<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Resources\Branches\BranchResource;
use App\Models\ActivityLog;
use App\Models\Branch;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageBranches extends ManageRecords
{
    protected static string $resource = BranchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah cabang')
                ->icon(Heroicon::OutlinedPlus)
                ->after(fn (Branch $record) => ActivityLog::record('create', 'branch', $record, 'Cabang baru', label: $record->label()))
                ->successNotificationTitle('Cabang ditambahkan'),
        ];
    }
}
