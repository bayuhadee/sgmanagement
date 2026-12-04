<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OwnerStatus: string implements HasColor, HasLabel
{
    case Waiting = 'waiting';
    case Approve = 'approve';
    case Reject = 'reject';
    case NotRequired = 'not_required';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting approval',
            self::Approve => 'Approve',
            self::Reject => 'Reject',
            self::NotRequired => 'Tidak perlu',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Waiting => 'bw',
            self::Approve => 'ba',
            self::Reject => 'br',
            self::NotRequired => 'bn',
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
