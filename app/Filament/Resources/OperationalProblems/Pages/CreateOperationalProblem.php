<?php

namespace App\Filament\Resources\OperationalProblems\Pages;

use App\Filament\Resources\OperationalProblems\OperationalProblemResource;
use App\Services\DocumentWorkflow;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOperationalProblem extends CreateRecord
{
    protected static string $resource = OperationalProblemResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return DocumentWorkflow::createOperationalProblem(auth()->user(), $data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return auth()->user()->isManager()
            ? 'Laporan dikirim ke owner.'
            : 'Laporan dikirim ke manager untuk di-approve.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
