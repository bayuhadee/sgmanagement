<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'module', 'subject_type', 'subject_id', 'subject_label',
        'description', 'old_values', 'new_values', 'ip_address'];

    public const ACTIONS = [
        'login' => 'Login', 'logout' => 'Logout', 'create' => 'Tambah', 'update' => 'Ubah',
        'deactivate' => 'Nonaktifkan', 'cancel' => 'Batalkan', 'approve' => 'Approve', 'reject' => 'Reject',
        'unlock' => 'Buka kunci', 'follow_up' => 'Follow up', 'status' => 'Ubah status', 'delete' => 'Hapus',
    ];

    public const MODULES = [
        'auth' => 'Sistem', 'wo' => 'Work order', 'pr' => 'Purchase requisition', 'op' => 'Operational problem',
        'sales' => 'Penjualan', 'user' => 'User', 'branch' => 'Cabang', 'department' => 'Departemen', 'setting' => 'Setting', 'review' => 'Google review',
    ];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    public function badge(): string
    {
        return match ($this->action) {
            'create' => 'ba', 'update', 'status' => 'bp', 'deactivate', 'cancel', 'reject', 'delete' => 'br',
            'approve', 'follow_up' => 'ba', 'unlock' => 'bo', default => 'bn',
        };
    }

    /** Catat aktivitas. $subject boleh null (mis. login). */
    public static function record(string $action, string $module, ?Model $subject = null, ?string $description = null,
        ?array $old = null, ?array $new = null, ?string $label = null): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $label ?? ($subject->number ?? null),
            'description' => $description,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
