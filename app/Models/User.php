<?php

namespace App\Models;

use App\Enums\Role;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use Notifiable;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'username', 'role', 'is_active', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    /** Hanya akun aktif yang boleh masuk aplikasi. */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->orderBy('code');
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner;
    }

    public function isManager(): bool
    {
        return $this->role === Role::Manager;
    }

    public function isOperator(): bool
    {
        return $this->role === Role::Operator;
    }

    /** ID cabang yang boleh diakses user. Owner = semua cabang. */
    public function branchIds(): array
    {
        if ($this->isOwner()) {
            return Branch::pluck('id')->all();
        }

        return $this->branches->pluck('id')->all();
    }

    public function canAccessBranch(int $branchId): bool
    {
        return in_array($branchId, $this->branchIds(), true);
    }

    /** Cabang yang bisa dipilih di filter / form. */
    public function accessibleBranches()
    {
        return $this->isOwner()
            ? Branch::where('is_active', true)->orderBy('code')->get()
            : $this->branches->where('is_active', true)->values();
    }

    /** Cabang utama operator (operator hanya punya 1 cabang). */
    public function primaryBranch(): ?Branch
    {
        return $this->branches->first();
    }

    public function scopeLine(): string
    {
        if ($this->isOwner()) {
            return 'Owner · Semua cabang';
        }
        $b = $this->branches;
        if ($this->isOperator() && $b->count() === 1) {
            return 'Operator · '.$b->first()->name;
        }

        return $this->role->label().' · '.$b->pluck('code')->join(', ');
    }
}
