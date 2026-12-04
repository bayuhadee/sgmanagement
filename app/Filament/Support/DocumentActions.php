<?php

namespace App\Filament\Support;

use App\Enums\PurchaseStatus;
use App\Enums\Urgency;
use App\Enums\WorkStatus;
use App\Models\OperationalProblem;
use App\Models\PurchaseRequisition;
use App\Models\WorkOrder;
use App\Services\DocumentWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Tombol aksi dokumen (approve, reject, status, batal, buka kunci, cetak) untuk WO, PR dan OP.
 */
class DocumentActions
{
    /** @return array<int, Action> */
    public static function forApprovalDocument(string $printRoute): array
    {
        return [
            self::managerApprove(),
            self::managerReject(),
            self::ownerApprove(),
            self::ownerReject(),
            self::progress(),
            self::unlock(),
            self::print($printRoute),
            self::cancel(),
        ];
    }

    /** @return array<int, Action> */
    public static function forOperationalProblem(): array
    {
        return [
            self::opApprove(),
            self::opReject(),
            self::followUp(),
            self::print('op.print'),
            self::cancel(),
        ];
    }

    // ------------------------------------------------------------------ WO & PR

    public static function managerApprove(): Action
    {
        return Action::make('managerApprove')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->visible(fn (Model $record): bool => $record->canManagerDecide(auth()->user()))
            ->modalHeading('Approve sebagai manager')
            ->modalDescription(fn (WorkOrder|PurchaseRequisition $record): string => $record->needsOwnerApproval()
                ? 'Estimasi di atas batas, setelah ini dokumen menunggu approval owner.'
                : 'Estimasi di bawah batas, approval owner tidak diperlukan.')
            ->schema([Textarea::make('note')->label('Catatan manager (opsional)')->rows(3)->maxLength(2000)])
            ->action(function (WorkOrder|PurchaseRequisition $record, array $data): void {
                DocumentWorkflow::managerDecide($record, auth()->user(), true, $data['note'] ?: null);
                Notification::make()->title(DocumentWorkflow::label($record).' di-approve')->success()->send();
            });
    }

    public static function managerReject(): Action
    {
        return Action::make('managerReject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->visible(fn (Model $record): bool => $record->canManagerDecide(auth()->user()))
            ->modalHeading('Reject sebagai manager')
            ->modalDescription('Operator perlu mengedit dokumen, lalu status kembali ke Waiting approval.')
            ->schema([self::requiredNote('Alasan reject')])
            ->action(function (WorkOrder|PurchaseRequisition $record, array $data): void {
                DocumentWorkflow::managerDecide($record, auth()->user(), false, $data['note']);
                Notification::make()->title(DocumentWorkflow::label($record).' di-reject')->warning()->send();
            });
    }

    public static function ownerApprove(): Action
    {
        return Action::make('ownerApprove')
            ->label('Approve owner')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Model $record): bool => method_exists($record, 'canOwnerDecide') && $record->canOwnerDecide(auth()->user()))
            ->modalHeading('Approve sebagai owner')
            ->schema([Textarea::make('note')->label('Deskripsi owner (opsional)')->rows(3)->maxLength(2000)])
            ->action(function (WorkOrder|PurchaseRequisition $record, array $data): void {
                DocumentWorkflow::ownerDecide($record, auth()->user(), true, $data['note'] ?: null);
                Notification::make()->title(DocumentWorkflow::label($record).' di-approve')->success()->send();
            });
    }

    public static function ownerReject(): Action
    {
        return Action::make('ownerReject')
            ->label('Reject owner')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->visible(fn (Model $record): bool => method_exists($record, 'canOwnerDecide') && $record->canOwnerDecide(auth()->user()))
            ->modalHeading('Reject sebagai owner')
            ->modalDescription('Operator perlu mengedit dokumen, lalu status kembali ke Waiting approval.')
            ->schema([self::requiredNote('Deskripsi owner')])
            ->action(function (WorkOrder|PurchaseRequisition $record, array $data): void {
                DocumentWorkflow::ownerDecide($record, auth()->user(), false, $data['note']);
                Notification::make()->title(DocumentWorkflow::label($record).' di-reject')->warning()->send();
            });
    }

    /** Status pengerjaan (WO) atau pembelian (PR). Tidak dihitung sebagai edit. */
    public static function progress(): Action
    {
        return Action::make('progress')
            ->label(fn (Model $record): string => $record instanceof WorkOrder ? 'Status pengerjaan' : 'Status pembelian')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('info')
            ->visible(fn (Model $record): bool => method_exists($record, 'canChangeProgress') && $record->canChangeProgress(auth()->user()))
            ->modalWidth('lg')
            ->fillForm(fn (WorkOrder|PurchaseRequisition $record): array => ['status' => $record->{$record->progressField()}->value])
            ->schema(fn (WorkOrder|PurchaseRequisition $record): array => [
                ToggleButtons::make('status')
                    ->hiddenLabel()
                    ->options($record instanceof WorkOrder
                        ? [WorkStatus::OnProgress->value => 'On Progress', WorkStatus::Done->value => 'Done']
                        : [PurchaseStatus::BelumDibeli->value => 'Belum dibeli', PurchaseStatus::SudahDibeli->value => 'Sudah dibeli',
                            PurchaseStatus::Diterima->value => 'Barang diterima'])
                    ->inline()
                    ->required()
                    ->helperText(($record instanceof WorkOrder ? 'Setelah Done' : 'Setelah Barang diterima')
                        .', dokumen terkunci. Hanya owner yang bisa membuka kunci.'),
            ])
            ->action(function (WorkOrder|PurchaseRequisition $record, array $data): void {
                DocumentWorkflow::changeProgress($record, auth()->user(), $data['status']);
                Notification::make()->title('Status disimpan')->success()->send();
            });
    }

    public static function unlock(): Action
    {
        return Action::make('unlock')
            ->label('Buka kunci 24 jam')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('warning')
            ->visible(fn (Model $record): bool => method_exists($record, 'canUnlock') && $record->canUnlock(auth()->user()))
            ->requiresConfirmation()
            ->modalDescription('Operator bisa mengedit dokumen ini selama 24 jam ke depan.')
            ->action(function (WorkOrder|PurchaseRequisition $record): void {
                DocumentWorkflow::unlock($record, auth()->user());
                Notification::make()->title('Kunci dibuka 24 jam')->success()->send();
            });
    }

    // ------------------------------------------------------------------ OP

    public static function opApprove(): Action
    {
        return Action::make('opApprove')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->visible(fn (OperationalProblem $record): bool => $record->canManagerDecide(auth()->user()))
            ->modalHeading('Approve laporan')
            ->modalDescription('Laporan akan dikirim ke owner sesuai urgensi.')
            ->schema([
                self::urgencyField(),
                Textarea::make('note')->label('Catatan manager (opsional)')->rows(3)->maxLength(2000),
            ])
            ->action(function (OperationalProblem $record, array $data): void {
                DocumentWorkflow::opManagerDecide($record, auth()->user(), true, $data['note'] ?: null, $data['urgency']);
                Notification::make()->title('Laporan di-approve dan dikirim ke owner')->success()->send();
            });
    }

    public static function opReject(): Action
    {
        return Action::make('opReject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->visible(fn (OperationalProblem $record): bool => $record->canManagerDecide(auth()->user()))
            ->modalHeading('Reject laporan')
            ->modalDescription('Laporan yang di-reject menjadi arsip. Operator perlu membuat laporan baru.')
            ->schema([self::requiredNote('Alasan reject')])
            ->action(function (OperationalProblem $record, array $data): void {
                DocumentWorkflow::opManagerDecide($record, auth()->user(), false, $data['note'], null);
                Notification::make()->title('Laporan di-reject')->warning()->send();
            });
    }

    public static function followUp(): Action
    {
        return Action::make('followUp')
            ->label('Tandai follow up')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (OperationalProblem $record): bool => $record->canFollowUp(auth()->user()))
            ->schema([Textarea::make('note')->label('Catatan owner (opsional)')->rows(3)->maxLength(2000)])
            ->action(function (OperationalProblem $record, array $data): void {
                DocumentWorkflow::opFollowUp($record, auth()->user(), $data['note'] ?: null);
                Notification::make()->title('Laporan ditandai follow up')->success()->send();
            });
    }

    public static function urgencyField(): ToggleButtons
    {
        return ToggleButtons::make('urgency')
            ->label('Urgensi')
            ->options(Urgency::class)
            ->inline()
            ->required()
            ->validationMessages(['required' => 'Pilih tingkat urgensi.']);
    }

    // ------------------------------------------------------------------ bersama

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->visible(fn (Model $record): bool => $record->canCancel(auth()->user()))
            ->modalHeading('Batalkan dokumen')
            ->modalDescription('Dokumen tetap ada di list dengan status Dibatalkan dan nomornya tidak dipakai ulang.')
            ->modalSubmitActionLabel('Batalkan dokumen')
            ->schema([self::requiredNote('Alasan pembatalan', 'cancel_reason', 500)])
            ->action(function (Model $record, array $data): void {
                DocumentWorkflow::cancel($record, auth()->user(), $data['cancel_reason']);
                Notification::make()->title(DocumentWorkflow::label($record).' dibatalkan')->success()->send();
            });
    }

    public static function print(string $route): Action
    {
        return Action::make('print')
            ->label('Cetak PDF')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Model $record): string => route($route, $record))
            ->openUrlInNewTab();
    }

    private static function requiredNote(string $label, string $name = 'note', int $max = 2000): Textarea
    {
        return Textarea::make($name)
            ->label($label)
            ->rows(3)
            ->required()
            ->maxLength($max)
            ->validationMessages(['required' => 'Catatan wajib diisi.']);
    }
}
