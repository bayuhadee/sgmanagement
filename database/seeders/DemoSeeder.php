<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\DailySale;
use App\Models\GoogleReviewSnapshot;
use App\Models\OperationalProblem;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\DocumentNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh untuk development lokal saja (dipanggil otomatis bila APP_ENV=local).
 * Semua akun demo memakai password dari SEED_PASSWORD.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $pw = env('SEED_PASSWORD', 'ganti-password-ini');
        $b = Branch::pluck('id', 'code');

        $users = [
            ['Rina Wulandari', 'rina.mgr', 'manager', ['SGW', 'NGR']],
            ['Kadek Arya', 'kadek.mgr', 'manager', ['KSK']],
            ['Lina Hartono', 'lina.mgr', 'manager', ['SGB', 'GGN', 'SCK', 'SCT']],
            ['Andi Pratama', 'andi.sgw', 'operator', ['SGW']],
            ['Sari Rahma', 'sari.ngr', 'operator', ['NGR']],
            ['Made Wirawan', 'made.ksk', 'operator', ['KSK']],
            ['Putri Ayu', 'putri.sgb', 'operator', ['SGB']],
            ['Rizky Ramadhan', 'rizky.ggn', 'operator', ['GGN']],
            ['Hendra Gunawan', 'hendra.sck', 'operator', ['SCK']],
            ['Yuni Kartika', 'yuni.sct', 'operator', ['SCT']],
        ];
        $u = [];
        foreach ($users as [$name, $username, $role, $codes]) {
            $user = User::updateOrCreate(['username' => $username], ['name' => $name, 'role' => $role, 'is_active' => true, 'password' => $pw]);
            $user->branches()->sync(collect($codes)->map(fn ($c) => $b[$c])->all());
            $u[$username] = $user;
        }
        $owner = User::where('username', 'owner')->first();
        $opOf = fn ($code) => collect($u)->first(fn ($x) => $x->isOperator() && $x->branches->first()?->code === $code);
        $mgrOf = fn ($code) => collect($u)->first(fn ($x) => $x->isManager() && $x->branches->pluck('code')->contains($code));

        if (WorkOrder::exists()) {
            return; // data contoh sudah ada
        }

        $day = fn (int $daysAgo) => Carbon::today()->subDays($daysAgo);

        // ---------------- Work order
        $wos = [
            ['SGW', 'OTH', 2, 'perbaikan', 'Pintu toilet tamu rusak engsel', 350000, 'none'],
            ['NGR', 'KIT', 3, 'maintenance', 'Service rutin chiller 2 pintu', 1200000, 'progress'],
            ['SGB', 'KIT', 3, 'perbaikan', 'Oven deck suhu tidak stabil', 4200000, 'manager'],
            ['SGW', 'BAR', 5, 'perbaikan', 'Mesin es batu tidak keluar es', 2750000, 'mreject'],
            ['SCK', 'KIT', 6, 'maintenance', 'Cuci exhaust dan ducting dapur', 1800000, 'none'],
            ['KSK', 'SRV', 8, 'perbaikan', 'Kursi area outdoor patah 3 unit', 450000, 'done'],
            ['GGN', 'KIT', 9, 'perbaikan', 'Mixer planetary bunyi kasar', 950000, 'progress'],
            ['SGW', 'KIT', 10, 'perbaikan', 'Kompor wok bocor gas', 900000, 'progress'],
            ['SGW', 'BAR', 19, 'perbaikan', 'Coffee machine group head bocor', 3400000, 'manager'],
        ];
        foreach ($wos as [$code, $dept, $ago, $type, $desc, $est, $stage]) {
            $branch = Branch::where('code', $code)->first();
            $wo = new WorkOrder(['branch_id' => $branch->id, 'date' => $day($ago), 'department' => $dept, 'type' => $type,
                'description' => $desc, 'estimated_cost' => $est]);
            $wo->number = DocumentNumber::next('WO', $branch, $dept, $day($ago));
            $wo->created_by = $opOf($code)->id;
            $wo->save();
            if ($stage === 'none') {
                continue;
            }
            if ($stage === 'mreject') {
                $wo->managerDecide($mgrOf($code), false, 'Minta penawaran pembanding dulu.');

                continue;
            }
            $wo->managerDecide($mgrOf($code), true, 'OK');
            if ($stage === 'manager') {
                continue;
            }
            if ($wo->owner_status->value === 'waiting') {
                $wo->ownerDecide($owner, true, null);
            }
            $wo->work_status = $stage === 'done' ? 'done' : 'on_progress';
            $wo->save();
        }

        // ---------------- Purchase requisition
        $prs = [
            ['SGW', 'SRV', 4, [['Tisu', 10, 'pack', 150000], ['Sedotan kertas', 5, 'pack', 120000], ['Napkin', 6, 'pack', 150000]], 'approved'],
            ['SGW', 'BAR', 6, [['Gelas wine', 24, 'pcs', 480000], ['Boston shaker', 4, 'pcs', 300000]], 'none'],
            ['SCT', 'OTH', 7, [['Food container', 200, 'pcs', 900000], ['Plastik wrap', 6, 'roll', 750000]], 'manager'],
            ['SGW', 'KIT', 9, [['Pisau chef 8 inch', 2, 'pcs', 700000], ['Talenan HDPE', 3, 'pcs', 360000], ['Termometer probe', 2, 'pcs', 520000]], 'bought'],
            ['GGN', 'KIT', 14, [['Mentega', 20, 'kg', 1800000], ['Tepung', 25, 'kg', 500000], ['Selai nanas', 15, 'kg', 600000]], 'received'],
        ];
        foreach ($prs as [$code, $dept, $ago, $items, $stage]) {
            $branch = Branch::where('code', $code)->first();
            $pr = new PurchaseRequisition(['branch_id' => $branch->id, 'date' => $day($ago), 'department' => $dept]);
            $pr->number = DocumentNumber::next('PR', $branch, $dept, $day($ago));
            $pr->created_by = $opOf($code)->id;
            $pr->total_estimated = collect($items)->sum(3);
            $pr->save();
            foreach ($items as $i => [$item, $qty, $unit, $est]) {
                $pr->items()->create(['position' => $i, 'item' => $item, 'qty' => $qty, 'unit' => $unit, 'estimated_cost' => $est]);
            }
            if ($stage === 'none') {
                continue;
            }
            $pr->managerDecide($mgrOf($code), true, null);
            if ($stage === 'manager') {
                continue;
            }
            if ($pr->owner_status->value === 'waiting') {
                $pr->ownerDecide($owner, true, null);
            }
            if ($stage === 'bought') {
                $pr->purchase_status = 'sudah_dibeli';
            } elseif ($stage === 'received') {
                $pr->purchase_status = 'diterima';
            }
            $pr->save();
        }

        // ---------------- Operational problem
        $ops = [
            ['SGW', 'KIT', 10, 'Gas LPG sering habis sebelum jadwal', 'medium', 'approve'],
            ['NGR', 'KIT', 12, 'Supplier ayam telat 3 hari berturut-turut', 'high', 'approve'],
            ['SGW', 'BAR', 3, 'Musik area bar terlalu kencang', null, 'none'],
            ['NGR', 'SRV', 2, 'AC area smoking mati', null, 'none'],
            ['SCT', 'OTH', 4, 'Mobil box pengantaran kurang 1 unit', 'medium', 'approve'],
        ];
        foreach ($ops as [$code, $dept, $ago, $title, $urg, $stage]) {
            $branch = Branch::where('code', $code)->first();
            $op = new OperationalProblem(['branch_id' => $branch->id, 'date' => $day($ago), 'department' => $dept,
                'title' => $title, 'description' => $title.'. Detail lengkap ditulis operator di sini.']);
            $op->number = DocumentNumber::next('OP', $branch, $dept, $day($ago));
            $op->created_by = $opOf($code)->id;
            $op->save();
            if ($stage === 'approve') {
                $op->managerDecide($mgrOf($code), true, 'Mohon tindak lanjut.', $urg);
            }
        }

        // ---------------- Penjualan & Google review 30 hari terakhir
        foreach (Branch::all() as $i => $branch) {
            $base = [10800000, 9300000, 9100000, 5100000, 3300000, 6300000, 7600000][$i] ?? 5000000;
            $total = 1000 + $i * 150;
            for ($ago = 30; $ago >= 1; $ago--) {
                $d = $day($ago);
                $amount = (int) round($base * (0.85 + (($ago * ($i + 3)) % 9) / 30) / 10000) * 10000;
                DailySale::create(['branch_id' => $branch->id, 'date' => $d, 'total_sales' => $amount,
                    'note' => $d->isWeekend() ? 'Weekend' : null, 'created_by' => $opOf($branch->code)->id]);
                $new = [3, 2, 4, 2, 1, 0, 1][$i] + (($ago * ($i + 3)) % 4);
                $total += $new;
                GoogleReviewSnapshot::create(['branch_id' => $branch->id, 'date' => $d, 'total_reviews' => $total, 'new_reviews' => $new]);
            }
        }
    }
}
