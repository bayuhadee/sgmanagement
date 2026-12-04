<?php

namespace App\Filament\Resources\PurchaseRequisitions\Schemas;

use App\Filament\Support\Fields;
use App\Models\PurchaseRequisition;
use App\Models\Setting;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PurchaseRequisitionForm
{
    public static function configure(Schema $schema): Schema
    {
        $threshold = Setting::threshold(Setting::PR_THRESHOLD);

        // Manager yang membuat dokumen memilih cabang; dokumennya otomatis approve manager.
        $asManager = fn (?PurchaseRequisition $record): bool => $record === null && auth()->user()->isManager();

        return $schema
            ->components([
                Callout::make('PR dari manager otomatis di-approve manager')
                    ->description('Bila estimasi ≥ batas approval, PR tetap menunggu approval owner.')
                    ->info()
                    ->visible($asManager)
                    ->columnSpanFull(),
                Callout::make('Approval sudah selesai')
                    ->description('Mengubah departemen, item, qty, unit atau estimasi akan mereset approval. Mengisi harga aktual atau menambah foto tidak mereset approval.')
                    ->info()
                    ->visible(fn (?PurchaseRequisition $record): bool => $record?->isApprovalComplete() ?? false)
                    ->columnSpanFull(),
                Callout::make('Approval akan direset')
                    ->description(fn (): string => auth()->user()->isManager()
                        ? 'Menyimpan perubahan mereset approval owner. Approval manager otomatis diisi lagi atas nama Anda.'
                        : 'Menyimpan perubahan akan mengembalikan status manager dan owner ke Waiting approval.')
                    ->warning()
                    ->visible(fn (?PurchaseRequisition $record): bool => $record !== null && ! $record->isApprovalComplete())
                    ->columnSpanFull(),
                Section::make('Data purchase requisition')
                    ->schema([
                        TextInput::make('number')
                            ->label('No PR')
                            ->placeholder('Dibuat otomatis saat disimpan')
                            ->disabled()
                            ->dehydrated(false),
                        Fields::date(),
                        Fields::branchSelect()->visible($asManager),
                        TextInput::make('branch_label')
                            ->label('Cabang')
                            ->formatStateUsing(fn (?PurchaseRequisition $record): ?string => ($record?->branch ?? auth()->user()->primaryBranch())?->label())
                            ->disabled()
                            ->dehydrated(false)
                            ->hidden($asManager),
                        Fields::departmentSelect(),
                    ])
                    ->columns(['md' => 2, 'xl' => 4])
                    ->columnSpanFull(),
                Section::make('Item')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Item')->markAsRequired(),
                                TableColumn::make('Qty')->markAsRequired()->width('110px'),
                                TableColumn::make('Unit')->markAsRequired()->width('120px'),
                                TableColumn::make('Total estimasi')->markAsRequired()->width('190px'),
                                TableColumn::make('Harga aktual')->width('190px'),
                            ])
                            ->schema([
                                TextInput::make('item')->required()->maxLength(255)->placeholder('Nama barang'),
                                TextInput::make('qty')->required()->numeric()->minValue(0.01)->placeholder('1'),
                                TextInput::make('unit')->required()->maxLength(30)->placeholder('pcs, kg, liter'),
                                Fields::money('estimated_cost', 'Total estimasi')->required()->live(onBlur: true),
                                Fields::money('actual_cost', 'Harga aktual')->live(onBlur: true),
                            ])
                            ->default([['item' => null, 'qty' => null, 'unit' => null, 'estimated_cost' => null, 'actual_cost' => null]])
                            ->minItems(1)
                            ->maxItems(50)
                            ->addActionLabel('Tambah item')
                            ->reorderable(false)
                            ->live()
                            ->validationMessages(['min' => 'Minimal 1 item.']),
                        Text::make(function (Get $get) use ($threshold): string {
                            $items = collect($get('items') ?? []);
                            $est = $items->sum(fn ($i) => (int) money_input($i['estimated_cost'] ?? null));
                            $act = $items->sum(fn ($i) => (int) money_input($i['actual_cost'] ?? null));
                            $line = 'Total estimasi: '.rp($est).'  ·  Total aktual: '.rp($act);

                            return $est >= $threshold ? $line.'  ·  ≥ '.rp($threshold).', perlu approval owner' : $line;
                        })->weight('semibold'),
                    ])
                    ->columnSpanFull(),
                Section::make('Foto')
                    ->schema([
                        Fields::photos('purchase_requisition', 'Upload foto barang dan nota pembelian di sini.')->hiddenLabel(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
