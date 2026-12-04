<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Models\ActivityLog;
use App\Models\Department;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageDepartments extends ManageRecords
{
    protected static string $resource = DepartmentResource::class;

    public function getSubheading(): ?string
    {
        return 'Setiap cabang bisa punya departemen sendiri. Operator hanya melihat departemen aktif di cabangnya.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah departemen')
                ->icon(Heroicon::OutlinedPlus)
                // Cabang otomatis terisi bila list sedang difilter per cabang.
                ->fillForm(fn (): array => ['branch_id' => $this->tableFilters['branch_id']['value'] ?? null, 'is_active' => true])
                ->after(fn (Department $record) => ActivityLog::record('create', 'department', $record,
                    'Departemen baru', label: $record->branch->code.' · '.$record->label()))
                ->successNotificationTitle('Departemen ditambahkan'),
        ];
    }
}
