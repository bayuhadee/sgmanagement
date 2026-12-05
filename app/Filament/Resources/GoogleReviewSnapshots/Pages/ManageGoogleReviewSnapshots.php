<?php

namespace App\Filament\Resources\GoogleReviewSnapshots\Pages;

use App\Filament\Resources\GoogleReviewSnapshots\GoogleReviewSnapshotResource;
use App\Models\GoogleReviewSnapshot;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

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
        return [
            Action::make('refresh')
                ->label('Refresh dari Google')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()->isOwner() || auth()->user()->isManager())
                ->requiresConfirmation()
                ->modalHeading('Ambil data review terbaru dari Google?')
                ->modalDescription('Data hari ini akan diperbarui untuk semua cabang yang punya Google Place ID. Sinkron jam 06.00 besok tetap berjalan seperti biasa.')
                ->modalSubmitActionLabel('Refresh')
                ->action(fn () => $this->refreshFromGoogle()),
        ];
    }

    /** Jalankan sinkron untuk tanggal hari ini, lalu tampilkan hasilnya per cabang. */
    private function refreshFromGoogle(): void
    {
        if (! config('services.google_places.key')) {
            Notification::make()->danger()->title('GOOGLE_PLACES_KEY belum diisi di .env')->send();

            return;
        }

        Artisan::call('reviews:sync', ['--date' => today()->toDateString()]);
        $output = trim(Artisan::output());
        $hasFailure = Str::contains($output, 'gagal');

        Notification::make()
            ->status($output === '' || $hasFailure ? 'warning' : 'success')
            ->title($hasFailure ? 'Sebagian cabang gagal diambil' : 'Data Google review diperbarui')
            ->body($output !== '' ? new HtmlString(nl2br(e($output))) : 'Belum ada cabang aktif dengan Google Place ID.')
            ->send();
    }
}
