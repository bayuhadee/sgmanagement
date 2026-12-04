<?php

namespace App\Filament\Resources\GoogleReviewSnapshots\Pages;

use App\Filament\Resources\GoogleReviewSnapshots\GoogleReviewSnapshotResource;
use App\Models\GoogleReviewSnapshot;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Carbon;

class ManageGoogleReviewSnapshots extends ManageRecords
{
    protected static string $resource = GoogleReviewSnapshotResource::class;

    public function getSubheading(): ?string
    {
        $last = GoogleReviewSnapshot::max('updated_at');

        return 'Jumlah review baru per cabang per hari. Sinkron otomatis jam 06.00 WITA'
            .($last ? ' · terakhir '.Carbon::parse($last)->format('d M Y H:i') : '').'.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
