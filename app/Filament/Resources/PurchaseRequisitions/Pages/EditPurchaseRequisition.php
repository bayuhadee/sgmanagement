<?php

namespace App\Filament\Resources\PurchaseRequisitions\Pages;

use App\Filament\Resources\PurchaseRequisitions\PurchaseRequisitionResource;
use App\Services\DocumentWorkflow;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPurchaseRequisition extends EditRecord
{
    protected static string $resource = PurchaseRequisitionResource::class;

    public bool $approvalWasReset = false;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['photos'] = $this->record->attachments()->pluck('path')->all();
        $data['items'] = $this->record->items->map(fn ($i) => [
            'item' => $i->item,
            'qty' => (float) $i->qty,
            'unit' => $i->unit,
            'estimated_cost' => $i->estimated_cost,
            'actual_cost' => $i->actual_cost,
        ])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->approvalWasReset = DocumentWorkflow::updatePurchaseRequisition($record, auth()->user(), $data);

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->approvalWasReset
            ? 'PR disimpan. Status approval kembali ke Waiting approval.'
            : 'PR disimpan. Approval tetap berlaku.';
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
