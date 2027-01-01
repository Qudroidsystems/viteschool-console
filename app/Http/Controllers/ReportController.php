<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\Billing;
use App\Services\Reports;
use App\Support\Csv;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports', $this->report($request));
    }

    public function export(Request $request)
    {
        $r = $this->report($request);
        abort_unless($r['kind'], 404);
        $lines = [[$r['kinds'][$r['kind']][0]], [$r['about']], ['Made on '.now()->format('j M Y, g:i a')]];
        foreach ($r['tables'] as $t) {
            array_push($lines, [], [$t['title']], array_map('strval', array_keys($t['head'])));
            foreach ([...$t['rows'], ...($t['total'] ? [$t['total']] : [])] as $row) {
                $lines[] = array_map(fn ($v, $k) => $k === 'm' ? Money::plain($v) : $v, $row, array_values($t['head']));
            }
            if ($t['note']) {
                $lines[] = [$t['note']];
            }
        }

        return Csv::download(Str::slug($r['kinds'][$r['kind']][0]).'-'.now()->format('Y-m-d').'.csv', $lines);
    }

    private function report(Request $request): array
    {
        $kinds = Reports::allowed($request->user()->canSeeMoney());
        $kind = (string) $request->string('kind');
        abort_if($kind !== '' && ! isset($kinds[$kind]), isset(Reports::KINDS[$kind]) ? 403 : 404);

        $with = $request->user()->canSeeMoney() ? ['features', 'prices', 'terms', 'payments'] : ['features'];
        $schools = School::with($with)->orderBy('name')->get();
        $one = $schools->firstWhere('id', (int) $request->query('school'));
        $chosen = $one ? $schools->where('id', $one->id)->values() : $schools;

        $sessions = $request->user()->canSeeMoney() ? $schools->flatMap(fn ($s) => $s->terms->pluck('session'))->unique()->sortDesc()->values() : collect();
        $session = $sessions->contains($request->query('session')) ? $request->query('session') : $sessions->first();
        $to = $this->day($request->query('to')) ?? today();
        $from = $this->day($request->query('from')) ?? $to->copy()->subYear()->addDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $about = '';
        if ($kind) {
            $about = implode(', ', array_filter([$one?->name ?? 'All schools', $kinds[$kind][4] ? $session : null, $kinds[$kind][3] ? $from->format('j M Y').' to '.$to->format('j M Y') : null]));
        }

        return compact('kinds', 'kind', 'schools', 'one', 'sessions', 'session', 'from', 'to', 'about')
            + ['tables' => $kind ? Reports::make($kind, $chosen, $from, $to, $session, ! $one) : []];
    }

    private function day($v): ?Carbon
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? Carbon::createFromFormat('!Y-m-d', $v) : null;
    }
}
