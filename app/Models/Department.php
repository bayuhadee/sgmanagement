<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Departemen milik satu cabang. Kodenya (2–3 karakter) dipakai di nomor dokumen: WO/SGW/{KODE}/2026/12/0001.
 */
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    protected $fillable = ['branch_id', 'code', 'name', 'is_active'];

    /** @var array<string, string>|null nama per "branch_id|code", dicache selama satu request */
    private static ?array $nameMap = null;

    /** Hasil isUsed() dicache per instance (dipanggil beberapa kali per baris tabel). */
    private ?bool $usedCache = null;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::$nameMap = null);
        static::deleted(fn () => self::$nameMap = null);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function label(): string
    {
        return $this->code.' · '.$this->name;
    }

    /** Nama departemen dari kode yang tersimpan di dokumen; kembali ke kode bila tidak ditemukan. */
    public static function nameFor(int $branchId, string $code): string
    {
        self::$nameMap ??= self::query()->get(['branch_id', 'code', 'name'])
            ->mapWithKeys(fn (Department $d): array => [$d->branch_id.'|'.$d->code => $d->name])
            ->all();

        return self::$nameMap[$branchId.'|'.$code] ?? $code;
    }

    /**
     * Pilihan departemen untuk form dokumen: departemen aktif cabang itu,
     * ditambah departemen dokumen saat ini walau sudah nonaktif.
     *
     * @return array<string, string> code => label
     */
    public static function optionsFor(?int $branchId, ?string $currentCode = null): array
    {
        if ($branchId === null) {
            return [];
        }

        return self::query()
            ->where('branch_id', $branchId)
            ->where(fn (Builder $query) => $query->where('is_active', true)
                ->when($currentCode, fn (Builder $query) => $query->orWhere('code', $currentCode)))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Department $d): array => [$d->code => $d->label()])
            ->all();
    }

    /**
     * Pilihan filter tabel: semua kode departemen di cabang yang boleh diakses user.
     *
     * @param  array<int, int>|null  $branchIds  null = semua cabang
     * @return array<string, string> code => label
     */
    public static function filterOptions(?array $branchIds): array
    {
        return self::query()
            ->when($branchIds !== null, fn (Builder $query) => $query->whereIn('branch_id', $branchIds))
            ->orderBy('code')
            ->get(['code', 'name'])
            ->groupBy('code')
            ->map(fn ($group, string $code): string => $code.' · '.$group->pluck('name')->unique()->implode(' / '))
            ->all();
    }

    /** Kode dipakai di nomor dokumen, jadi terkunci (dan tidak bisa dihapus) setelah dipakai. */
    public function isUsed(): bool
    {
        return $this->usedCache ??= $this->queryIsUsed();
    }

    private function queryIsUsed(): bool
    {
        foreach ([WorkOrder::class, PurchaseRequisition::class, OperationalProblem::class] as $model) {
            if ($model::where('branch_id', $this->branch_id)->where('department', $this->code)->exists()) {
                return true;
            }
        }

        return false;
    }
}
