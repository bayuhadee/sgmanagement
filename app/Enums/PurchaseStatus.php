<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PurchaseStatus: string implements HasColor, HasLabel
{
    case Waiting = 'waiting';
    case BelumDibeli = 'belum_dibeli';
    case SudahDibeli = 'sudah_dibeli';
    case Diterima = 'diterima';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting approval',
            self::BelumDibeli => 'Belum dibeli',
            self::SudahDibeli => 'Sudah dibeli',
            self::Diterima => 'Barang diterima',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Waiting => 'bw',
            self::BelumDibeli => 'bp',
            self::SudahDibeli => 'bn',
            self::Diterima => 'ba',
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
