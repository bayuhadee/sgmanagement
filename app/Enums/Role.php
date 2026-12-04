<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasColor, HasLabel
{
    case Operator = 'operator';
    case Manager = 'manager';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Operator => 'Operator',
            self::Manager => 'Manager',
            self::Owner => 'Owner',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Operator => 'bp',
            self::Manager => 'bv',
            self::Owner => 'bn',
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
