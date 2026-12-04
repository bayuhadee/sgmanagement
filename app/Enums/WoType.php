<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WoType: string implements HasColor, HasLabel
{
    case Perbaikan = 'perbaikan';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Perbaikan => 'Perbaikan',
            self::Maintenance => 'Maintenance',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Perbaikan => 'bn',
            self::Maintenance => 'bn',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this->badge()) {
            'bw', 'bo' => 'warning',
            'ba' => 'success',
            'br' => 'danger',
            'bp' => 'info',
            'bv' => 'primary',
            default => 'gray',
        };
    }
}
