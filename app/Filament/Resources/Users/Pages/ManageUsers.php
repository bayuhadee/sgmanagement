<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    public function getSubheading(): ?string
    {
        return 'Owner mengelola akun owner, manager, dan operator. Lupa password: isi Password baru saat edit.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah user')
                ->icon(Heroicon::OutlinedUserPlus)
                ->after(function (User $record): void {
                    UserResource::detachBranchesIfOwner($record);
                    ActivityLog::record('create', 'user', $record, $record->role->label().' baru', label: $record->name);
                })
                ->successNotificationTitle('User ditambahkan'),
        ];
    }
}
