<?php

namespace App\Filament\Resources\WorkOrders\Schemas;

use App\Enums\WoType;
use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Models\WorkOrder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        $threshold = Setting::threshold(Setting::WO_THRESHOLD);

        // Manager yang membuat dokumen memilih cabang; dokumennya otomatis approve manager.
        $asManager = fn (?WorkOrder $record): bool => $record === null && auth()->user()->isManager();

        return $schema
            ->components([
                Callout::make('WO dari manager otomatis di-approve manager')
                    ->description('Bila estimasi ≥ batas approval, WO tetap menunggu approval owner.')
                    ->info()
                    ->visible($asManager)
                    ->columnSpanFull(),
                Callout::make('Approval sudah selesai')
                    ->description('Mengubah deskripsi, estimasi biaya, departemen atau jenis akan mereset approval. Mengisi harga aktual atau menambah foto tidak mereset approval.')
                    ->info()
                    ->visible(fn (?WorkOrder $record): bool => $record?->isApprovalComplete() ?? false)
                    ->columnSpanFull(),
                Callout::make('Approval akan direset')
                    ->description(fn (): string => auth()->user()->isManager()
                        ? 'Menyimpan perubahan mereset approval owner. Approval manager otomatis diisi lagi atas nama Anda.'
                        : 'Menyimpan perubahan akan mengembalikan status manager dan owner ke Waiting approval.')
                    ->warning()
                    ->visible(fn (?WorkOrder $record): bool => $record !== null && ! $record->isApprovalComplete())
                    ->columnSpanFull(),
                Section::make('Data work order')
                    ->schema([
                        TextInput::make('number')
                            ->label('No WO')
                            ->placeholder('Dibuat otomatis saat disimpan')
                            ->disabled()
                            ->dehydrated(false),
                        Fields::date(),
                        Fields::branchSelect()->visible($asManager),
                        TextInput::make('branch_label')
                            ->label('Cabang')
                            ->formatStateUsing(fn (?WorkOrder $record): ?string => ($record?->branch ?? auth()->user()->primaryBranch())?->label())
                            ->disabled()
                            ->dehydrated(false)
                            ->hidden($asManager),
                        Fields::departmentSelect(),
                        ToggleButtons::make('type')
                            ->label('Jenis WO')
                            ->options(WoType::class)
                            ->default(WoType::Perbaikan->value)
                            ->inline()
                            ->required(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->placeholder('Mesin es batu tidak mengeluarkan es sejak pagi')
                            ->rows(4)
                            ->maxLength(5000)
                            ->required()
                            ->columnSpanFull(),
                        Fields::money('estimated_cost', 'Estimasi biaya')
                            ->required()
                            ->helperText('≥ '.rp($threshold).': perlu approval owner'),
                        Fields::money('actual_cost', 'Harga aktual')
                            ->helperText('Boleh diisi kapan saja'),
                    ])
                    ->columns(['md' => 2, 'xl' => 3])
                    ->columnSpanFull(),
                Section::make('Foto')
                    ->schema([
                        Fields::photos('work_order', 'Upload foto sebelum dan sesudah perbaikan di sini.')->hiddenLabel(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
