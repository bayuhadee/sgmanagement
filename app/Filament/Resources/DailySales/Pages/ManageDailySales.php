<?php

namespace App\Filament\Resources\DailySales\Pages;

use App\Exports\TableExport;
use App\Filament\Resources\DailySales\DailySaleResource;
use App\Models\ActivityLog;
use App\Models\DailySale;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManageDailySales extends ManageRecords
{
    protected static string $resource = DailySaleResource::class;

    public function getSubheading(): ?string
    {
        $user = auth()->user();

        return $user->isOperator() ? $user->primaryBranch()?->label() : 'Hanya lihat. Data diinput oleh operator cabang.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): BinaryFileResponse => $this->export()),
            CreateAction::make()
                ->label('Input penjualan')
                ->icon(Heroicon::OutlinedPlus)
                ->modalHeading('Input penjualan harian')
                ->using(function (array $data): DailySale {
                    $user = auth()->user();
                    $branch = $user->primaryBranch();
                    abort_unless($branch && DailySale::withinEditWindow(Carbon::parse($data['date'])), 422);
                    $sale = DailySale::create([
                        'branch_id' => $branch->id,
                        'date' => $data['date'],
                        'total_sales' => (int) $data['total_sales'],
                        'note' => $data['note'] ?? null,
                        'created_by' => $user->id,
                    ]);
                    ActivityLog::record('create', 'sales', $sale, rp($sale->total_sales), label: $branch->code.' '.$sale->date->format('d M Y'));

                    return $sale;
                })
                ->successNotificationTitle('Penjualan disimpan'),
        ];
    }

    public function export(): BinaryFileResponse
    {
        $rows = $this->getFilteredSortedTableQuery()->with(['branch', 'creator'])->reorder()->orderBy('date')->orderBy('branch_id')->get()
            ->map(fn (DailySale $s) => [$s->date->format('Y-m-d'), $s->branch->code, $s->branch->name, $s->total_sales, $s->note, $s->creator?->name])->all();

        return Excel::download(new TableExport(['Tanggal', 'Kode cabang', 'Cabang', 'Total penjualan', 'Catatan', 'Diinput oleh'], $rows),
            'penjualan-'.now()->format('Ymd-His').'.xlsx');
    }
}
