<?php

namespace App\Support;

/** Naira, kept in kobo. */
class Money
{
    public const MOST = 100_000_000_000; // one billion naira; anything above is a typing mistake

    public static function show(int $kobo): string
    {
        $n = abs($kobo);

        return ($kobo < 0 ? '-' : '').'₦'.number_format($n / 100, $n % 100 ? 2 : 0);
    }

    /** For a form field or a spreadsheet: 1500 or 1500.50. */
    public static function plain(?int $kobo): string
    {
        return $kobo === null ? '' : ($kobo < 0 ? '-' : '').intdiv(abs($kobo), 100).(abs($kobo) % 100 ? '.'.str_pad((string) (abs($kobo) % 100), 2, '0', STR_PAD_LEFT) : '');
    }

    /** Reads "₦1,500.50" as 150050. Null when it is not an amount. */
    public static function read(?string $text): ?int
    {
        $text = preg_replace('/[₦,\s]|NGN/iu', '', (string) $text);
        if (! preg_match('/^(-?)(\d{1,10})(?:\.(\d{1,2}))?$/', $text, $m)) {
            return null;
        }
        $kobo = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0');

        return $kobo > self::MOST ? null : ($m[1] ? -$kobo : $kobo);
    }
}
