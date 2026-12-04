<?php

namespace App\Filament\Resources\WorkOrders\Pages;

use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Services\DocumentWorkflow;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditWorkOrder extends EditRecord
{
    protected static string $resource = WorkOrderResource::class;

    public bool $approvalWasReset = false;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['photos'] = $this->record->attachments()->pluck('path')->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->approvalWasReset = DocumentWorkflow::updateWorkOrder($record, auth()->user(), $data);

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->approvalWasReset
            ? 'WO disimpan. Status approval kembali ke Waiting approval.'
            : 'WO disimpan. Approval tetap berlaku.';
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
