<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Department: string implements HasColor, HasLabel
{
    case Bar = 'BAR';
    case Kitchen = 'KIT';
    case Service = 'SRV';
    case Other = 'OTH';

    public function label(): string
    {
        return match ($this) {
            self::Bar => 'BAR',
            self::Kitchen => 'Kitchen',
            self::Service => 'Service',
            self::Other => 'Other',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Bar => 'bn',
            self::Kitchen => 'bn',
            self::Service => 'bn',
            self::Other => 'bn',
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
