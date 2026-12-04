<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Urgency: string implements HasColor, HasLabel
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Rendah',
            self::Medium => 'Sedang',
            self::High => 'Tinggi',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Low => 'bn',
            self::Medium => 'bo',
            self::High => 'br',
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
