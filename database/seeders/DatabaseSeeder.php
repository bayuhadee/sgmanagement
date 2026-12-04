<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal: 7 cabang, 1 owner, batas approval.
 * Password awal diambil dari SEED_PASSWORD (.env); WAJIB diganti setelah login pertama.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            'SGW' => 'Sendok Garpu Warung',
            'NGR' => 'Ngaliir Resto',
            'KSK' => 'Kosakota Denpasar',
            'SGB' => 'SG Bakery',
            'GGN' => 'Gigit Nastar',
            'SCK' => 'SG Central Kitchen',
            'SCT' => 'SG Catering',
        ];
        foreach ($branches as $code => $name) {
            Branch::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }

        Setting::put(Setting::WO_THRESHOLD, 500000);
        Setting::put(Setting::PR_THRESHOLD, 500000);

        User::updateOrCreate(['username' => 'owner'], [
            'name' => 'Owner',
            'role' => 'owner',
            'is_active' => true,
            'password' => env('SEED_PASSWORD', 'ganti-password-ini'),
        ]);

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
