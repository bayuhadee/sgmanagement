<?php

use Carbon\CarbonInterface;

if (! function_exists('rp')) {
    /** Format Rupiah: Rp 1.250.000 */
    function rp(?int $n): string
    {
        return $n === null ? '–' : 'Rp '.number_format($n, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Tanggal pendek Indonesia: 30 Nov 2026 */
    function tgl(?CarbonInterface $d, bool $long = false): string
    {
        return $d ? $d->locale('id')->translatedFormat($long ? 'j F Y' : 'j M Y') : '–';
    }
}

if (! function_exists('money_input')) {
    /** "1.250.000" / "Rp 1,250,000" -> 1250000 */
    function money_input(mixed $v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        $digits = preg_replace('/\D/', '', (string) $v);

        return $digits === '' ? null : (int) $digits;
    }
}
