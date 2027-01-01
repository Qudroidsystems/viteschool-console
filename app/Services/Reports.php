<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Payment;
use App\Models\School;
use App\Models\Snapshot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Every report is a list of tables, so the page, the print and the Excel file
 * all come from the same numbers. A table is
 * ['title', 'head' => [label => kind], 'rows' => [[...]], 'sum' => bool, 'note'].
 * Kinds: t text, n number, m money in kobo, p percent.
 */
class Reports
{
    /** key => [name, what it shows, needs to see money, uses dates, uses a session] */
    public const KINDS = [
        'summary' => ['Summary', 'Students by status, boys and girls, staff and use of the portal', false, false, false],
        'growth' => ['Enrolment and growth', 'Students enrolled each term, and how active students changed', false, true, false],
        'classes' => ['Class sizes', 'Boys and girls in every class', false, false, false],
        'billing' => ['Expected income', 'What each term and the whole session comes to', true, false, true],
        'payments' => ['Payments received', 'Every payment between two dates, by school and by method', true, true, false],
        'debts' => ['Money owed', 'Every term that is not fully paid, oldest first', true, false, false],
        'health' => ['Portal health and features', 'What needs attention, and which features are off', false, false, false],
        'activity' => ['Activity', 'Who changed what, and when portals went down', false, true, false],
    ];

    public static function allowed(bool $money): array
    {
        return array_filter(self::KINDS, fn ($k) => $money || ! $k[2]);
    }

    /** @return list<array> the tables of one report */
    public static function make(string $kind, Collection $schools, Carbon $from, Carbon $to, ?string $session, bool $everySchool = true): array
    {
        return self::$kind($schools, $from, $to, $session, $everySchool);
    }

    private static function summary(Collection $schools): array
    {
        $known = $schools->filter(fn ($s) => $s->stat('students'));
        $statuses = $known->flatMap(fn ($s) => array_keys($s->stat('students.by_status', [])))->countBy()->keys()->all();

        return [
            self::table('Students and staff', ['School' => 't', 'Active' => 'n', 'Not active' => 'n', 'Left' => 'n', 'Boys' => 'n', 'Girls' => 'n', 'Staff' => 'n', 'Since last year' => 'p'],
                $schools->map(fn ($s) => [$s->name, $s->stat('students.active'), $s->stat('students.inactive'), $s->stat('students.left'), $s->stat('students.gender.male'), $s->stat('students.gender.female'), $s->stat('staff.active'), $s->yearChange()['percent'] ?? null]),
                true, 'Boys and girls are active students. A school without numbers has not answered yet.'),
            self::table('Every student status', ['School' => 't'] + array_fill_keys($statuses, 'n') + ['All records' => 'n'],
                $known->map(fn ($s) => [$s->name, ...array_map(fn ($k) => $s->stat('students.by_status', [])[$k] ?? 0, $statuses), array_sum($s->stat('students.by_status', []))]), true),
            self::table('Use of the portal', ['School' => 't', 'Last day' => 'n', '7 days' => 'n', '30 days' => 'n', 'With the app, 30 days' => 'n', 'Parents with an account' => 'n', 'All accounts' => 'n'],
                $known->map(fn ($s) => [$s->name, ...array_map(fn ($k) => $s->stat('usage.'.$k), ['users_1d', 'users_7d', 'users_30d', 'app_users_30d', 'parent_accounts', 'accounts'])]), true),
        ];
    }

    private static function growth(Collection $schools, Carbon $from, Carbon $to): array
    {
        $days = Snapshot::whereIn('school_id', $schools->modelKeys())->where('day', '>=', $from->toDateString())->where('day', '<=', $to->toDateString())
            ->orderBy('day')->get()->groupBy('school_id');

        return [
            self::table('Change in active students', ['School' => 't', 'First day counted' => 't', 'Students then' => 'n', 'Last day counted' => 't', 'Students after' => 'n', 'Change' => 'n'],
                $schools->filter(fn ($s) => $days->has($s->id))->map(function ($s) use ($days) {
                    [$a, $b] = [$days[$s->id]->first(), $days[$s->id]->last()];

                    return [$s->name, $a->day->format('j M Y'), $a->active, $b->day->format('j M Y'), $b->active, $b->active - $a->active];
                }), false, 'Counted on the days the console looked, '.$from->format('j M Y').' to '.$to->format('j M Y').'.'),
            self::table('Students enrolled each term', ['School' => 't', 'Session' => 't', 'Term' => 't', 'Boys' => 'n', 'Girls' => 'n', 'All' => 'n', 'Change' => 'n'],
                $schools->flatMap(function ($s) {
                    $was = null;
                    $out = [];
                    foreach ($s->stat('growth', []) as $g) {
                        $out[] = [$s->name, $g['session'], $g['term'], $g['male'] ?? null, $g['female'] ?? null, $g['total'], $was === null ? null : $g['total'] - $was];
                        $was = $g['total'];
                    }

                    return $out;
                }), false, 'Every term the portals hold, whatever the dates above.'),
        ];
    }

    private static function classes(Collection $schools): array
    {
        return $schools->map(fn ($s) => self::table($s->name, ['Class' => 't', 'Boys' => 'n', 'Girls' => 'n', 'Not recorded' => 'n', 'All' => 'n'],
            collect($s->stat('classes', []))->map(fn ($c) => [$c['class'], $c['male'], $c['female'], $c['unknown'], $c['total']]), true, (string) $s->stat('period.session')))->values()->all();
    }

    private static function billing(Collection $schools, Carbon $from, Carbon $to, ?string $session): array
    {
        $terms = [];
        $all = [];
        foreach ($schools as $school) {
            if (! $s = Billing::ledger($school)['sessions'][$session] ?? null) {
                continue;
            }
            foreach ($s['rows'] as $r) {
                $terms[] = [$school->name, $r['term']->name, $r['count'], $r['price'], $r['charge'], $r['paid'], $r['owed'], $r['term']->paid_at?->format('j M Y')];
            }
            foreach ($s['ahead'] as $a) {
                $terms[] = [$school->name, $a['name'].' (estimate)', $a['count'], $a['price'], $a['charge'], null, null, null];
            }
            $all[] = [$school->name, $s['charge'], $s['coming'], $s['total'], $s['paid'], $s['owed']];
        }

        return [
            self::table('Whole session '.$session, ['School' => 't', 'Charged so far' => 'm', 'Still to come' => 'm', 'Whole session' => 'm', 'Paid' => 'm', 'Owed now' => 'm'], $all, true, 'Still to come is an estimate, if each school keeps the students it has now.'),
            self::table('Term by term', ['School' => 't', 'Term' => 't', 'Students charged' => 'n', 'Price each' => 'm', 'Amount' => 'm', 'Paid' => 'm', 'Owed' => 'm', 'Marked paid' => 't'], $terms),
        ];
    }

    private static function payments(Collection $schools, Carbon $from, Carbon $to, ?string $session, bool $everySchool): array
    {
        $list = Payment::good()->with('school', 'term')->where('paid_on', '>=', $from->toDateString())->where('paid_on', '<=', $to->toDateString())
            ->unless($everySchool, fn ($q) => $q->whereIn('school_id', $schools->modelKeys())) // all schools includes removed ones
            ->orderBy('paid_on')->orderBy('id')->get();
        $name = fn ($p) => $p->school->name ?? $p->school_name;
        $by = fn ($how) => $list->groupBy($how)->map(fn ($g, $k) => [$k, $g->count(), (int) $g->sum('amount')])->sortByDesc(2);

        return [
            self::table('By school', ['School' => 't', 'Payments' => 'n', 'Amount' => 'm'], $by($name), true),
            self::table('By method', ['Method' => 't', 'Payments' => 'n', 'Amount' => 'm'], $by(fn ($p) => Payment::METHODS[$p->method] ?? $p->method), true),
            self::table('Every payment', ['Date' => 't', 'Receipt' => 't', 'School' => 't', 'For' => 't', 'Reference' => 't', 'Amount' => 'm'],
                $list->map(fn ($p) => [$p->paid_on->format('j M Y'), $p->receipt(), $name($p), $p->term?->label() ?? 'Oldest debt first', $p->reference, $p->amount]), true, 'Cancelled payments are left out.'),
        ];
    }

    private static function debts(Collection $schools): array
    {
        $rows = [];
        foreach ($schools as $school) {
            foreach (Billing::ledger($school)['sessions'] as $s) {
                foreach ($s['rows'] as $r) {
                    if ($r['owed'] > 0) {
                        $rows[] = [Billing::order($r['term']->session, $r['term']->term_no), [$school->name, $r['term']->label(), $r['charge'], $r['paid'], $r['owed']]];
                    }
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a[0], $a[1][0]] <=> [$b[0], $b[1][0]]);

        return [self::table('Terms not fully paid', ['School' => 't', 'Term' => 't', 'Amount' => 'm', 'Paid' => 'm', 'Owed' => 'm'], array_column($rows, 1), true)];
    }

    private static function health(Collection $schools): array
    {
        return [
            self::table('Portals', ['School' => 't', 'State' => 't', 'Access' => 't', 'Last good answer' => 't', 'Last backup' => 't', 'PHP' => 't', 'Laravel' => 't'],
                $schools->map(fn ($s) => [$s->name, School::STATES[$s->state] ?? $s->state, $s->closed_wanted ? 'Closed' : 'Open', $s->online_at?->format('j M Y, g:i a') ?? 'Never', $s->health('backup_at') ? Carbon::parse($s->health('backup_at'))->format('j M Y') : 'None seen', $s->health('php'), $s->health('laravel')])),
            self::table('Needs a look', ['School' => 't', 'What' => 't'], $schools->flatMap(fn ($s) => array_map(fn ($c) => [$s->name, $c[1]], $s->concerns()))),
            self::table('Features switched off', ['School' => 't', 'Feature' => 't', 'Group' => 't'], $schools->flatMap(fn ($s) => $s->features->where('wanted', false)->map(fn ($f) => [$s->name, $f->label, $f->group])->values())),
        ];
    }

    private static function activity(Collection $schools, Carbon $from, Carbon $to, ?string $session, bool $everySchool): array
    {
        $most = 1000;
        $events = Event::seen()->with('school', 'user')->where('created_at', '>=', $from->copy()->startOfDay())->where('created_at', '<=', $to->copy()->endOfDay())
            ->unless($everySchool, fn ($q) => $q->whereIn('school_id', $schools->modelKeys()))->latest('id')->limit($most + 1)->get();

        return [self::table('What happened', ['When' => 't', 'School' => 't', 'What' => 't', 'Note' => 't', 'Who' => 't'],
            $events->take($most)->map(fn ($e) => [$e->created_at->format('j M Y, g:i a'), $e->school->name ?? '', $e->text, $e->note, $e->user->name ?? 'Automatic check']), false,
            $events->count() > $most ? 'Only the latest '.number_format($most).' are shown. Choose fewer days to see the rest.' : null)];
    }

    private static function table(string $title, array $head, iterable $rows, bool $sum = false, ?string $note = null): array
    {
        $rows = collect($rows)->values()->all();
        $total = null;
        if ($sum && count($rows) > 1) {
            $total = [];
            foreach (array_values($head) as $i => $kind) {
                $known = array_filter(array_column($rows, $i), 'is_int');
                $total[] = $i === 0 ? 'All' : (in_array($kind, ['n', 'm'], true) && $known ? array_sum($known) : null);
            }
        }

        return compact('title', 'head', 'rows', 'total', 'note');
    }
}
