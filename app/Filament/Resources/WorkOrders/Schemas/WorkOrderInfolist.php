<?php

namespace App\Filament\Resources\WorkOrders\Schemas;

use App\Filament\Support\Fields;
use App\Models\WorkOrder;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make(fn (WorkOrder $record): string => 'Dibatalkan oleh '.($record->canceller?->name ?? '–').' · '.$record->cancelled_at?->format('d M Y H:i'))
                    ->description(fn (WorkOrder $record): ?string => 'Alasan: '.$record->cancel_reason)
                    ->danger()
                    ->visible(fn (WorkOrder $record): bool => $record->isCancelled())
                    ->columnSpanFull(),
                Callout::make('Dokumen terkunci')
                    ->description('Pekerjaan sudah Done. Hanya owner yang bisa membuka kunci edit selama 24 jam.')
                    ->color('gray')
                    ->visible(fn (WorkOrder $record): bool => ! $record->isCancelled() && $record->isFinalLocked())
                    ->columnSpanFull(),
                Callout::make(fn (WorkOrder $record): string => 'Kunci dibuka sampai '.$record->unlocked_until?->format('d M Y H:i'))
                    ->warning()
                    ->visible(fn (WorkOrder $record): bool => $record->isFinished() && $record->isUnlocked())
                    ->columnSpanFull(),
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Section::make('Detail')
                            ->schema([
                                TextEntry::make('number')->label('No WO')->weight('semibold')->copyable(),
                                TextEntry::make('date')->label('Tanggal')->date('d M Y'),
                                TextEntry::make('branch.name')->label('Cabang'),
                                TextEntry::make('department')->label('Departemen')
                                    ->formatStateUsing(fn (WorkOrder $record): string => $record->departmentEnum()->label()),
                                TextEntry::make('type')->label('Jenis')->badge(),
                                TextEntry::make('creator.name')->label('Dibuat oleh'),
                                TextEntry::make('description')->label('Deskripsi')->columnSpanFull()->prose(),
                                TextEntry::make('estimated_cost')->label('Estimasi biaya')->formatStateUsing(fn ($state): string => rp($state)),
                                TextEntry::make('actual_cost')->label('Harga aktual')->formatStateUsing(fn ($state): string => rp($state))->placeholder('–'),
                            ])
                            ->columns(['md' => 3])
                            ->columnSpan(['lg' => 2]),
                        Section::make('Status')
                            ->schema([
                                TextEntry::make('work_label')->label('Status pengerjaan')->badge()
                                    ->state(fn (WorkOrder $record): string => $record->workLabel()[0])
                                    ->color(fn (WorkOrder $record): string => self::badgeColor($record->workLabel()[1])),
                                TextEntry::make('manager_status')->label('Status manager')->badge()
                                    ->helperText(fn (WorkOrder $record): ?string => self::decisionLine($record->managerUser?->name, $record->manager_at)),
                                TextEntry::make('manager_note')->label('Catatan manager')->placeholder('–'),
                                TextEntry::make('owner_status')->label('Status owner')->badge()
                                    ->helperText(fn (WorkOrder $record): ?string => self::decisionLine($record->ownerUser?->name, $record->owner_at)),
                                TextEntry::make('owner_note')->label('Deskripsi owner')->placeholder('–'),
                            ])
                            ->columnSpan(['lg' => 1]),
                    ])
                    ->columnSpanFull(),
                Fields::photoGallery()->columnSpanFull(),
                Fields::history()->columnSpanFull(),
            ]);
    }

    public static function badgeColor(string $badge): string
    {
        return match ($badge) {
            'bw', 'bo' => 'warning',
            'ba' => 'success',
            'br' => 'danger',
            'bp' => 'info',
            default => 'gray',
        };
    }

    public static function decisionLine(?string $name, $at): ?string
    {
        return $name ? $name.' · '.$at?->format('d M Y H:i') : null;
    }
}
