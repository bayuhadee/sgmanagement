<?php

namespace App\Filament\Resources\WorkOrders\Pages;

use App\Exports\TableExport;
use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Models\WorkOrder;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListWorkOrders extends ListRecords
{
    protected static string $resource = WorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): BinaryFileResponse => $this->export()),
            CreateAction::make()->label('Buat WO')->icon(Heroicon::OutlinedPlus),
        ];
    }

    /** Export semua baris sesuai filter aktif. */
    public function export(): BinaryFileResponse
    {
        $rows = $this->getFilteredSortedTableQuery()->with(['branch', 'creator'])->get()->map(fn (WorkOrder $w) => [
            $w->number, $w->date->format('Y-m-d'), $w->branch->name, $w->departmentEnum()->label(), $w->type->label(),
            $w->description, $w->estimated_cost, $w->actual_cost, $w->workLabel()[0], $w->manager_status->label(),
            $w->manager_note, $w->owner_status->label(), $w->owner_note, $w->creator?->name, $w->cancel_reason,
        ])->all();
        $head = ['No WO', 'Tanggal', 'Cabang', 'Departemen', 'Jenis', 'Deskripsi', 'Estimasi biaya', 'Harga aktual',
            'Status pengerjaan', 'Status manager', 'Catatan manager', 'Status owner', 'Deskripsi owner', 'Dibuat oleh', 'Alasan batal'];

        return Excel::download(new TableExport($head, $rows), 'work-order-'.now()->format('Ymd-His').'.xlsx');
    }
}
