<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum FollowStatus: string implements HasColor, HasLabel
{
    case Waiting = 'waiting';
    case FollowUp = 'follow_up';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting follow up',
            self::FollowUp => 'Follow up',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Waiting => 'bw',
            self::FollowUp => 'ba',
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
