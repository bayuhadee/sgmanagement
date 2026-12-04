<x-filament-widgets::widget>
    <x-filament::callout
        icon="heroicon-o-banknotes"
        color="warning"
        heading="Penjualan hari ini belum diinput"
        description="Input total penjualan harian cabang Anda sebelum tutup toko."
    >
        <x-slot name="footer">
            <x-filament::button tag="a" :href="\App\Filament\Resources\DailySales\DailySaleResource::getUrl()" size="sm">
                Input penjualan
            </x-filament::button>
        </x-slot>
    </x-filament::callout>
</x-filament-widgets::widget>
