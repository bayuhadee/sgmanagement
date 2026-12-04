<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\DashboardScope;
use App\Models\DailySale;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/** Grafik penjualan harian pada bulan terpilih. */
class DailySalesChart extends ChartWidget
{
    use DashboardScope;

    protected static ?int $sort = 5;

    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return 'Penjualan harian · '.$this->monthLabel();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $start = $this->monthStart();
        $end = $this->monthEnd();
        $daily = DailySale::whereIn('branch_id', $this->branchIds())->whereBetween('date', [$start, $end])
            ->selectRaw('date, SUM(total_sales) as total')->groupBy('date')->pluck('total', 'date')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->day => (int) $v]);
        $lastDay = $start->isSameMonth(today()) ? today()->day : $end->day;
        $days = range(1, $lastDay);

        return [
            'datasets' => [[
                'label' => 'Penjualan',
                'data' => array_map(fn ($d) => $daily[$d] ?? 0, $days),
                'backgroundColor' => '#1F4E79',
                'borderRadius' => 4,
            ]],
            'labels' => $days,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                plugins: { legend: { display: false },
                    tooltip: { callbacks: { label: (c) => 'Rp ' + c.parsed.y.toLocaleString('id-ID') } } },
                scales: { y: { ticks: { callback: (v) => v >= 1e6 ? (v / 1e6).toLocaleString('id-ID') + ' jt' : v.toLocaleString('id-ID') } } }
            }
        JS);
    }
}
