<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WorkStatus: string implements HasColor, HasLabel
{
    case Waiting = 'waiting';
    case OnProgress = 'on_progress';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting approval',
            self::OnProgress => 'On Progress',
            self::Done => 'Done',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Waiting => 'bw',
            self::OnProgress => 'bp',
            self::Done => 'ba',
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
