# SG Management

Aplikasi web pengajuan **Work Order (WO)**, **Purchase Requisition (PR)**, **Operational Problem (OP)**, laporan **penjualan harian** dan **Google Review** untuk 7 cabang SG Management.

Dibangun dengan Laravel 13 + **Filament 5** (panel admin, Livewire). Panel ada di root URL (`/`), konfigurasinya di `app/Providers/Filament/AppPanelProvider.php`. Tidak perlu build tool frontend: aset Filament sudah ada di `public/`.

Struktur utama:

| Lokasi | Isi |
|---|---|
| `app/Filament/Resources/` | Menu WO, PR, OP, Penjualan, Google review, User, Cabang, Log aktivitas |
| `app/Filament/Pages/` | Dashboard (filter cabang & bulan), Batas approval, Login username |
| `app/Filament/Widgets/` | Widget dashboard (statistik, dokumen tertunda, grafik penjualan) |
| `app/Filament/Support/` | Field bersama (input Rupiah, upload foto) dan tombol aksi approval |
| `app/Services/DocumentWorkflow.php` | Aturan buat/edit/approve/batal dokumen |
| `resources/views/{wo,pr,op}/print.blade.php` | Halaman cetak A4 (`/cetak/...`) |

## Role dan akses

| Role | Akses |
|---|---|
| Operator | 1 cabang. Buat/edit WO, PR, OP; ubah status pengerjaan/pembelian; input penjualan harian (edit maks 7 hari ke belakang). |
| Manager | 1 atau lebih cabang. Approve/reject WO, PR, OP (isi urgensi OP); buat OP sendiri; lihat penjualan & review cabangnya. |
| Owner | Semua cabang. Approve/reject WO & PR di atas batas, follow up OP, buka kunci, kelola user/cabang/batas approval, lihat log. |

Aturan penting ada di `app/Models/Concerns/HasApprovalFlow.php` (approval, reset, kunci), `app/Models/Concerns/BranchDocument.php` (akses cabang, pembatalan) dan `app/Services/DocumentWorkflow.php`.

## Menjalankan di komputer (development)

```bash
composer install
cp .env.example .env
php artisan key:generate
# isi SEED_PASSWORD di .env (password awal semua akun)
php artisan migrate --seed
php artisan storage:link
php artisan serve --port=8077
```

Buka http://localhost:8077. Dengan `APP_ENV=local`, seeder juga membuat data contoh dan akun demo:
`owner`, `rina.mgr`, `kadek.mgr`, `lina.mgr`, `andi.sgw`, `sari.ngr`, `made.ksk`, `putri.sgb`, `rizky.ggn`, `hendra.sck`, `yuni.sct` (password = `SEED_PASSWORD`).

Test otomatis: `php artisan test`

## Deploy ke cPanel

1. **PHP**: di *Select PHP Version* pilih PHP 8.3 atau lebih baru, aktifkan ekstensi `imagick` (wajib untuk foto HEIC dari iPhone), `gd`, `pdo_mysql`, `mbstring`, `zip`, `intl`, `fileinfo`.
2. **Batas upload** (*MultiPHP INI Editor*): `upload_max_filesize = 20M`, `post_max_size = 220M`, `max_file_uploads = 20`, `memory_limit = 256M`. Foto diupload satu per satu lewat Livewire (batas 20 MB di `config/livewire.php`).
3. **Database**: buat database MySQL + user di *MySQL Databases*.
4. **Upload kode** ke folder di luar `public_html`, misal `/home/USER/sgmanagement` (lewat Git Version Control atau zip). Jalankan `composer install --no-dev --optimize-autoloader` (Terminal cPanel).
5. **Document root** domain/subdomain diarahkan ke `/home/USER/sgmanagement/public`.
6. **.env** produksi:
   ```
   APP_NAME="SG Management"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda
   APP_TIMEZONE=Asia/Makassar
   DB_CONNECTION=mysql
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   FILESYSTEM_DISK=public
   SEED_PASSWORD=...   # password awal akun owner, ganti setelah login
   GOOGLE_PLACES_KEY=  # API key Places API (New)
   ```
7. Jalankan:
   ```bash
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan filament:optimize
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
8. **Cron Jobs** (sekali saja, tiap menit):
   ```
   * * * * * cd /home/USER/sgmanagement && php artisan schedule:run >> /dev/null 2>&1
   ```
   Scheduler menjalankan `reviews:sync` tiap hari 06.00 WITA.
9. Login sebagai `owner`, **ganti password** di menu Kelola user, lalu tambahkan manager dan operator.

## Google Review

1. Buat project di Google Cloud, aktifkan billing dan **Places API (New)**.
2. Buat API key, batasi ke Places API (New) dan IP server. Simpan di `.env` sebagai `GOOGLE_PLACES_KEY` (jangan dikirim lewat chat/email).
3. Isi **Google Place ID** tiap cabang di menu Kelola cabang.
4. Uji manual: `php artisan reviews:sync`

Jumlah review baru = total review hari ini − total snapshot sebelumnya. Sinkron jam 06.00 dicatat sebagai tanggal kemarin.
