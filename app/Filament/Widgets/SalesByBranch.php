<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\DashboardScope;
use App\Models\Branch;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Total penjualan per cabang pada bulan terpilih. */
class SalesByBranch extends TableWidget
{
    use DashboardScope;

    protected static ?int $sort = 6;

    public function table(Table $table): Table
    {
        $start = $this->monthStart();
        $end = $this->monthEnd();

        return $table
            ->heading('Total penjualan per cabang · '.$this->monthLabel())
            ->query(fn (): Builder => Branch::query()->whereIn('id', $this->branchIds())
                ->withSum(['dailySales as sales_total' => fn ($q) => $q->whereBetween('date', [$start, $end])], 'total_sales')
                ->withCount(['dailySales as sales_days' => fn ($q) => $q->whereBetween('date', [$start, $end])])
                ->orderByDesc('sales_total'))
            ->columns([
                TextColumn::make('name')->label('Cabang')->description(fn (Branch $b): string => $b->code),
                TextColumn::make('sales_days')->label('Hari terisi')->alignCenter(),
                TextColumn::make('sales_total')->label('Total')->alignEnd()->weight('semibold')
                    ->formatStateUsing(fn ($state): string => rp((int) $state))
                    ->summarize(Sum::make()->label('Semua')->formatStateUsing(fn ($state): string => rp((int) $state))),
            ])
            ->paginated(false);
    }
}
