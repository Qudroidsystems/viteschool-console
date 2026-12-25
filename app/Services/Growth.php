<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Collection;

/** Turns the enrolment each portal reports, term by term, into chart lines. */
class Growth
{
    /** Several schools on one time line. At most six lines; the largest schools are drawn. */
    public static function compare(Collection $schools): array
    {
        $drawn = $schools->sortByDesc(fn ($s) => $s->stat('students.active'))->take(6)->sortBy('id')->values();
        $terms = [];
        foreach ($drawn as $s) {
            foreach ($s->stat('growth', []) as $g) {
                $terms[self::order($g)] = ['label' => self::label($g), 'full' => $g['session'].', '.$g['term']];
            }
        }
        ksort($terms);

        return [
            'terms' => array_values($terms),
            'left_out' => $schools->count() - $drawn->count(),
            'lines' => $drawn->map(function (School $s) use ($terms) {
                $by = collect($s->stat('growth', []))->keyBy(fn ($g) => self::order($g));

                return ['name' => $s->name, 'values' => array_map(fn ($k) => $by[$k]['total'] ?? null, array_keys($terms))];
            })->all(),
        ];
    }

    public static function one(School $school): array
    {
        $growth = $school->stat('growth', []);

        return [
            'terms' => array_map(fn ($g) => ['label' => self::label($g), 'full' => $g['session'].', '.$g['term']], $growth),
            'lines' => [
                ['name' => 'All students', 'values' => array_column($growth, 'total')],
                ['name' => 'Boys', 'values' => array_column($growth, 'male')],
                ['name' => 'Girls', 'values' => array_column($growth, 'female')],
            ],
        ];
    }

    private static function order(array $g): string
    {
        return $g['session'].'|'.self::number($g['term']);
    }

    /** "2025/2026, Second Term" becomes "25/26 T2". */
    private static function label(array $g): string
    {
        $session = preg_match('#(\d{2})(\d{2})\D+(\d{2})?(\d{2})#', $g['session'], $m) ? $m[2].'/'.$m[4] : $g['session'];

        return $session.' T'.self::number($g['term']);
    }

    private static function number(string $term): int
    {
        return match (true) {
            (bool) preg_match('/first|1/i', $term) => 1,
            (bool) preg_match('/second|2/i', $term) => 2,
            (bool) preg_match('/third|3/i', $term) => 3,
            default => 9,
        };
    }
}
