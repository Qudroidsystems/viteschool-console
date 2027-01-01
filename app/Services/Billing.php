<?php

namespace App\Services;

use App\Models\School;
use App\Models\SchoolTerm;

/** Works out what a school should pay, and what its payments have covered. */
class Billing
{
    public const TERMS = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

    /**
     * Keeps the student numbers of each term, from the portal's last answer.
     * The present term follows the portal; an earlier one is written once and then left alone.
     */
    public static function count(School $school): void
    {
        $session = mb_substr(trim((string) $school->stat('period.session')), 0, 40);
        $term = trim((string) $school->stat('period.term'));
        $now = $session !== '' && $term !== '' ? [$session, Growth::number($term)] : null;
        $enrolled = null;

        foreach ($school->stat('growth', []) as $g) {
            $at = [mb_substr(trim($g['session']), 0, 40), Growth::number($g['term'])];
            if ($at === $now) {
                $enrolled = (int) $g['total'];

                continue;
            }
            SchoolTerm::firstOrCreate(
                ['school_id' => $school->id, 'session' => $at[0], 'term_no' => $at[1]],
                ['name' => mb_substr($g['term'], 0, 60), 'enrolled' => (int) $g['total'], 'counted_at' => now()]
            );
        }

        if ($now && $school->stat('students')) {
            SchoolTerm::updateOrCreate(['school_id' => $school->id, 'session' => $now[0], 'term_no' => $now[1]], [
                'name' => mb_substr($term, 0, 60), 'enrolled' => $enrolled, 'active' => (int) $school->stat('students.active'),
                'statuses' => $school->stat('students.by_status', []), 'counted_at' => now(),
            ]);
        }
    }

    /**
     * The whole account of one school: every term with its charge and what was
     * paid on it, each session with the terms still to come, and the balance.
     */
    public static function ledger(School $school): array
    {
        $rows = [];
        foreach ($school->terms->sortBy(fn ($t) => self::order($t->session, $t->term_no)) as $t) {
            $price = self::priceAt($school, $t->session, $t->term_no);
            [$count, $from] = self::students($t, $price?->charge_on ?? 'active');
            $rows[$t->id] = [
                'term' => $t, 'price' => $price?->amount, 'count' => $count, 'from' => $from,
                // Once marked paid, a term keeps the amount that was confirmed.
                'charge' => $t->paid_at ? $t->paid_charge : ($price || $t->adjustment ? max(0, $count * ($price->amount ?? 0) + $t->adjustment) : null), 'paid' => 0,
            ];
        }

        // A payment for a named term goes there first. What is left over, and every other payment, covers the oldest debt.
        $good = $school->payments->whereNull('cancelled_at');
        $pool = 0;
        foreach ($good as $p) {
            $left = $p->amount;
            if (isset($rows[$p->school_term_id])) {
                $row = &$rows[$p->school_term_id];
                $use = min($left, max(0, ($row['charge'] ?? 0) - $row['paid']));
                $row['paid'] += $use;
                $left -= $use;
                unset($row);
            }
            $pool += $left;
        }
        // Terms already marked paid are covered before older debts that came up later.
        foreach ([true, false] as $marked) {
            foreach ($rows as &$row) {
                if ((bool) $row['term']->paid_at !== $marked) {
                    continue;
                }
                $use = min($pool, max(0, ($row['charge'] ?? 0) - $row['paid']));
                $row['paid'] += $use;
                $pool -= $use;
            }
            unset($row);
        }
        foreach ($rows as &$row) {
            $row['owed'] = ($row['charge'] ?? 0) - $row['paid'];
            $row['state'] = match (true) {
                $row['charge'] === null => 'none', $row['owed'] === 0 => $row['term']->paid_at || $row['charge'] === 0 ? 'paid' : 'covered', $row['paid'] > 0 => 'part', default => 'unpaid'
            };
        }
        unset($row);

        $sessions = [];
        foreach ($rows as $row) {
            $s = $row['term']->session;
            $sessions[$s] ??= ['rows' => [], 'ahead' => [], 'charge' => 0, 'coming' => 0, 'paid' => 0, 'owed' => 0];
            $sessions[$s]['rows'][] = $row;
            foreach (['charge', 'paid', 'owed'] as $k) {
                $sessions[$s][$k] += $row[$k] ?? 0;
            }
        }
        $last = $rows ? end($rows) : null;
        if ($last) {
            // Terms still to come this session, if the number of students stays the same.
            foreach (self::TERMS as $no => $name) {
                if ($no > $last['term']->term_no && ($price = self::priceAt($school, $last['term']->session, $no))) {
                    [$count] = self::students($last['term'], $price->charge_on);
                    $sessions[$last['term']->session]['ahead'][] = ['name' => $name, 'price' => $price->amount, 'count' => $count, 'charge' => $count * $price->amount];
                    $sessions[$last['term']->session]['coming'] += $count * $price->amount;
                }
            }
        }
        $charged = array_sum(array_map(fn ($r) => $r['charge'] ?? 0, $rows));
        $received = (int) $good->sum('amount');

        return [
            'sessions' => array_map(fn ($s) => $s + ['total' => $s['charge'] + $s['coming']], $sessions),
            'now' => $last, 'charged' => $charged, 'received' => $received,
            'owed' => array_sum(array_column($rows, 'owed')), 'credit' => $pool,
        ];
    }

    /** Takes the mark off terms whose confirmed money is gone, for example after a payment was cancelled. */
    public static function unmarkUncovered(School $school): array
    {
        $out = [];
        foreach (self::ledger($school)['sessions'] as $s) {
            foreach ($s['rows'] as $r) {
                if ($r['term']->paid_at && $r['owed'] > 0) {
                    $r['term']->update(['paid_at' => null, 'paid_by' => null, 'paid_charge' => null]);
                    $out[] = $r['term']->label();
                }
            }
        }

        return $out;
    }

    /** Terms a price can start from: every known one, the rest of this session and the next session. */
    public static function starts(School $school): array
    {
        $out = [];
        foreach ($school->terms->sortBy(fn ($t) => self::order($t->session, $t->term_no)) as $t) {
            $out[$t->session.'|'.$t->term_no] = $t->label();
        }
        if (! $out) {
            return [];
        }
        $last = $school->terms->sortBy(fn ($t) => self::order($t->session, $t->term_no))->last();
        $next = preg_match('#^(\d{4})(\D+)(\d{4})$#', $last->session, $m) ? ($m[1] + 1).$m[2].($m[3] + 1) : null;
        foreach (self::TERMS as $no => $name) {
            if ($no > $last->term_no) {
                $out[$last->session.'|'.$no] = $last->session.', '.$name;
            }
        }
        foreach ($next ? self::TERMS : [] as $no => $name) {
            $out[$next.'|'.$no] = $next.', '.$name;
        }

        return $out;
    }

    public static function priceAt(School $school, string $session, int $term)
    {
        $at = self::order($session, $term);

        return $school->prices->filter(fn ($p) => self::order($p->session, $p->term_no) <= $at)
            ->sortBy(fn ($p) => self::order($p->session, $p->term_no))->last();
    }

    public static function order(string $session, int $term): string
    {
        return $session.'|'.$term;
    }

    /** @return array{0: int, 1: string} how many students are charged, and where that number comes from */
    private static function students(SchoolTerm $t, string $on): array
    {
        return match (true) {
            $t->students_set !== null => [$t->students_set, 'set'],
            $on === 'active' && $t->active !== null => [$t->active, 'active'],
            $t->enrolled !== null => [$t->enrolled, 'enrolled'],
            default => [(int) $t->active, 'active'],
        };
    }
}
