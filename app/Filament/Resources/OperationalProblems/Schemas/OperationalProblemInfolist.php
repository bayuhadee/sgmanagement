<?php

namespace App\Filament\Resources\OperationalProblems\Schemas;

use App\Filament\Resources\WorkOrders\Schemas\WorkOrderInfolist;
use App\Filament\Support\Fields;
use App\Models\OperationalProblem;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OperationalProblemInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make(fn (OperationalProblem $record): string => 'Dibatalkan oleh '.($record->canceller?->name ?? '–').' · '.$record->cancelled_at?->format('d M Y H:i'))
                    ->description(fn (OperationalProblem $record): ?string => 'Alasan: '.$record->cancel_reason)
                    ->danger()
                    ->visible(fn (OperationalProblem $record): bool => $record->isCancelled())
                    ->columnSpanFull(),
                Callout::make('Laporan di-reject dan menjadi arsip')
                    ->description('Buat laporan baru bila masalah masih terjadi.')
                    ->color('gray')
                    ->visible(fn (OperationalProblem $record): bool => ! $record->isCancelled() && $record->manager_status->value === 'reject')
                    ->columnSpanFull(),
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Section::make('Detail')
                            ->schema([
                                TextEntry::make('number')->label('No laporan')->weight('semibold')->copyable(),
                                TextEntry::make('date')->label('Tanggal')->date('d M Y'),
                                TextEntry::make('branch.name')->label('Cabang'),
                                TextEntry::make('department')->label('Departemen')
                                    ->formatStateUsing(fn (OperationalProblem $record): string => $record->departmentEnum()->label()),
                                TextEntry::make('creator.name')->label('Dilaporkan oleh'),
                                TextEntry::make('urgency')->label('Urgensi')->badge()->placeholder('Belum ditentukan'),
                                TextEntry::make('title')->label('Judul')->weight('semibold')->columnSpanFull(),
                                TextEntry::make('description')->label('Deskripsi')->columnSpanFull()->prose(),
                            ])
                            ->columns(['md' => 3])
                            ->columnSpan(['lg' => 2]),
                        Section::make('Status')
                            ->schema([
                                TextEntry::make('status_label')->label('Status manager')->badge()
                                    ->state(fn (OperationalProblem $record): string => $record->statusLabel()[0])
                                    ->color(fn (OperationalProblem $record): string => WorkOrderInfolist::badgeColor($record->statusLabel()[1]))
                                    ->helperText(fn (OperationalProblem $record): ?string => WorkOrderInfolist::decisionLine($record->managerUser?->name, $record->manager_at)),
                                TextEntry::make('manager_note')->label('Catatan manager')->placeholder('–'),
                                TextEntry::make('owner_status')->label('Status owner')->badge()->placeholder('–')
                                    ->helperText(fn (OperationalProblem $record): ?string => WorkOrderInfolist::decisionLine($record->ownerUser?->name, $record->owner_at)),
                                TextEntry::make('owner_note')->label('Catatan owner')->placeholder('–'),
                            ])
                            ->columnSpan(['lg' => 1]),
                    ])
                    ->columnSpanFull(),
                Fields::photoGallery()->columnSpanFull(),
                Fields::history()->columnSpanFull(),
            ]);
    }
}
