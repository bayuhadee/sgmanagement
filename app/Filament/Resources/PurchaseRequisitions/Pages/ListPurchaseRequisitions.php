<?php

namespace App\Filament\Resources\PurchaseRequisitions\Pages;

use App\Exports\TableExport;
use App\Filament\Resources\PurchaseRequisitions\PurchaseRequisitionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListPurchaseRequisitions extends ListRecords
{
    protected static string $resource = PurchaseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): BinaryFileResponse => $this->export()),
            CreateAction::make()->label('Buat PR')->icon(Heroicon::OutlinedPlus),
        ];
    }

    /** Export satu baris per item, sesuai filter aktif. */
    public function export(): BinaryFileResponse
    {
        $rows = [];
        foreach ($this->getFilteredSortedTableQuery()->with(['branch', 'items', 'creator'])->get() as $p) {
            foreach ($p->items as $it) {
                $rows[] = [$p->number, $p->date->format('Y-m-d'), $p->branch->name, $p->departmentEnum()->label(),
                    $it->item, (float) $it->qty, $it->unit, $it->estimated_cost, $it->actual_cost, $p->total_estimated, $p->total_actual,
                    $p->manager_status->label(), $p->manager_note, $p->owner_status->label(), $p->owner_note,
                    $p->purchaseLabel()[0], $p->creator?->name, $p->cancel_reason];
            }
        }
        $head = ['No PR', 'Tanggal', 'Cabang', 'Departemen', 'Item', 'Qty', 'Unit', 'Estimasi item', 'Aktual item',
            'Total estimasi PR', 'Total aktual PR', 'Status manager', 'Catatan manager', 'Status owner', 'Deskripsi owner',
            'Status pembelian', 'Dibuat oleh', 'Alasan batal'];

        return Excel::download(new TableExport($head, $rows), 'purchase-requisition-'.now()->format('Ymd-His').'.xlsx');
    }
}
