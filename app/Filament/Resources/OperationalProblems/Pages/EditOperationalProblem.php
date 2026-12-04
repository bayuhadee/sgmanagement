<?php

namespace App\Filament\Resources\OperationalProblems\Pages;

use App\Filament\Resources\OperationalProblems\OperationalProblemResource;
use App\Services\DocumentWorkflow;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOperationalProblem extends EditRecord
{
    protected static string $resource = OperationalProblemResource::class;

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
        DocumentWorkflow::updateOperationalProblem($record, auth()->user(), $data);

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Laporan disimpan';
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
