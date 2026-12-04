<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard';

    public function filtersForm(Schema $schema): Schema
    {
        $user = auth()->user();

        return $schema->components([
            Select::make('branch_id')
                ->label('Cabang')
                ->placeholder($user->isOwner() ? 'Semua cabang' : 'Semua cabang saya')
                ->options($user->accessibleBranches()->mapWithKeys(fn ($b) => [$b->id => $b->label()])->all())
                ->native(false)
                ->hidden($user->isOperator()),
            Select::make('month')
                ->label('Bulan')
                ->options(self::monthOptions())
                ->default(today()->format('Y-m'))
                ->selectablePlaceholder(false)
                ->native(false),
        ]);
    }

    /** @return array<string, string> 12 bulan terakhir */
    public static function monthOptions(): array
    {
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $m = today()->startOfMonth()->subMonths($i);
            $out[$m->format('Y-m')] = $m->locale('id')->translatedFormat('F Y');
        }

        return $out;
    }

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 2];
    }

    public static function parseMonth(?string $value): Carbon
    {
        return preg_match('/^\d{4}-\d{2}$/', (string) $value)
            ? Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay()
            : today()->startOfMonth();
    }
}
