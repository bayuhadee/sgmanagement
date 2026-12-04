<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\GoogleReviewSnapshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Ambil jumlah review Google tiap cabang (Places API New) dan simpan snapshot harian.
 * Dijadwalkan tiap hari 06.00 WITA; hasilnya dicatat sebagai tanggal kemarin.
 * Review baru = total hari ini - total snapshot sebelumnya (minimal 0).
 */
class SyncGoogleReviews extends Command
{
    protected $signature = 'reviews:sync {--date= : Tanggal snapshot (default kemarin)}';

    protected $description = 'Sinkron jumlah review Google Business tiap cabang';

    public function handle(): int
    {
        $key = config('services.google_places.key');
        if (! $key) {
            $this->warn('GOOGLE_PLACES_KEY belum diisi di .env. Sinkron dilewati.');

            return self::SUCCESS;
        }
        $date = $this->option('date') ? now()->parse($this->option('date'))->startOfDay() : today()->subDay();

        foreach (Branch::where('is_active', true)->whereNotNull('google_place_id')->get() as $branch) {
            $res = Http::timeout(20)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'rating,userRatingCount',
            ])->get('https://places.googleapis.com/v1/places/'.rawurlencode($branch->google_place_id));

            if (! $res->successful()) {
                $this->error("{$branch->code}: gagal ({$res->status()}) ".$res->json('error.message'));

                continue;
            }
            $total = (int) $res->json('userRatingCount', 0);
            $prev = GoogleReviewSnapshot::where('branch_id', $branch->id)->where('date', '<', $date)->orderByDesc('date')->first();

            GoogleReviewSnapshot::updateOrCreate(
                ['branch_id' => $branch->id, 'date' => $date],
                ['rating' => $res->json('rating'), 'total_reviews' => $total, 'new_reviews' => $prev ? max(0, $total - $prev->total_reviews) : 0],
            );
            $this->info("{$branch->code}: {$total} review");
        }

        return self::SUCCESS;
    }
}
