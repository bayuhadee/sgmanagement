<?php

namespace App\Filament\Resources\PurchaseRequisitions\Schemas;

use App\Filament\Resources\WorkOrders\Schemas\WorkOrderInfolist;
use App\Filament\Support\Fields;
use App\Models\PurchaseRequisition;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseRequisitionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make(fn (PurchaseRequisition $record): string => 'Dibatalkan oleh '.($record->canceller?->name ?? '–').' · '.$record->cancelled_at?->format('d M Y H:i'))
                    ->description(fn (PurchaseRequisition $record): ?string => 'Alasan: '.$record->cancel_reason)
                    ->danger()
                    ->visible(fn (PurchaseRequisition $record): bool => $record->isCancelled())
                    ->columnSpanFull(),
                Callout::make('Dokumen terkunci')
                    ->description('Barang sudah diterima. Hanya owner yang bisa membuka kunci edit selama 24 jam.')
                    ->color('gray')
                    ->visible(fn (PurchaseRequisition $record): bool => ! $record->isCancelled() && $record->isFinalLocked())
                    ->columnSpanFull(),
                Callout::make(fn (PurchaseRequisition $record): string => 'Kunci dibuka sampai '.$record->unlocked_until?->format('d M Y H:i'))
                    ->warning()
                    ->visible(fn (PurchaseRequisition $record): bool => $record->isFinished() && $record->isUnlocked())
                    ->columnSpanFull(),
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Section::make('Detail')
                            ->schema([
                                TextEntry::make('number')->label('No PR')->weight('semibold')->copyable(),
                                TextEntry::make('date')->label('Tanggal')->date('d M Y'),
                                TextEntry::make('branch.name')->label('Cabang'),
                                TextEntry::make('department')->label('Departemen')
                                    ->formatStateUsing(fn (PurchaseRequisition $record): string => $record->departmentEnum()->label()),
                                TextEntry::make('creator.name')->label('Dibuat oleh'),
                                TextEntry::make('total_estimated')->label('Total estimasi')->formatStateUsing(fn ($state): string => rp($state))->weight('semibold'),
                                TextEntry::make('total_actual')->label('Total aktual')->formatStateUsing(fn ($state): string => rp($state))->placeholder('–'),
                            ])
                            ->columns(['md' => 3])
                            ->columnSpan(['lg' => 2]),
                        Section::make('Status')
                            ->schema([
                                TextEntry::make('purchase_label')->label('Status pembelian')->badge()
                                    ->state(fn (PurchaseRequisition $record): string => $record->purchaseLabel()[0])
                                    ->color(fn (PurchaseRequisition $record): string => WorkOrderInfolist::badgeColor($record->purchaseLabel()[1])),
                                TextEntry::make('manager_status')->label('Status manager')->badge()
                                    ->helperText(fn (PurchaseRequisition $record): ?string => WorkOrderInfolist::decisionLine($record->managerUser?->name, $record->manager_at)),
                                TextEntry::make('manager_note')->label('Catatan manager')->placeholder('–'),
                                TextEntry::make('owner_status')->label('Status owner')->badge()
                                    ->helperText(fn (PurchaseRequisition $record): ?string => WorkOrderInfolist::decisionLine($record->ownerUser?->name, $record->owner_at)),
                                TextEntry::make('owner_note')->label('Deskripsi owner')->placeholder('–'),
                            ])
                            ->columnSpan(['lg' => 1]),
                    ])
                    ->columnSpanFull(),
                Section::make('Item')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Item'),
                                TableColumn::make('Qty'),
                                TableColumn::make('Unit'),
                                TableColumn::make('Total estimasi'),
                                TableColumn::make('Harga aktual'),
                            ])
                            ->schema([
                                TextEntry::make('item'),
                                TextEntry::make('qty')->numeric(decimalPlaces: 0, locale: 'id'),
                                TextEntry::make('unit'),
                                TextEntry::make('estimated_cost')->formatStateUsing(fn ($state): string => rp($state)),
                                TextEntry::make('actual_cost')->formatStateUsing(fn ($state): string => rp($state))->placeholder('–'),
                            ]),
                    ])
                    ->columnSpanFull(),
                Fields::photoGallery()->columnSpanFull(),
                Fields::history()->columnSpanFull(),
            ]);
    }
}
