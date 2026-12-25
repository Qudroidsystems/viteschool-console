@extends('school.layout')
@section('page')
@if (! $school->stat('students'))
<div class="box empty"><h2>No numbers yet</h2><p>They appear after the first good answer from the portal.</p></div>
@else
@php
    $s = $school->stat('students'); $g = $s['gender']; $sum = max(1, array_sum($g)); $y = $school->yearChange();
    $classes = $school->stat('classes', []); $most = max([1, ...array_column($classes, 'total')]); $days = $school->stat('attendance', []);
    $names = ['male' => ['Boys', 'c1'], 'female' => ['Girls', 'c2'], 'unknown' => ['Not recorded', 'c0']];
@endphp
<div class="nums">
<div><span>Active students</span><b>{{ number_format($s['active']) }}</b>@if ($y)<small class="{{ $y['percent'] > 0 ? 'up' : ($y['percent'] < 0 ? 'down' : '') }}">{{ $y['percent'] > 0 ? '+' : '' }}{{ $y['percent'] }}% enrolment since {{ $y['session'] }}</small>@endif</div>
<div><span>New this session</span><b>{{ number_format($s['new']) }}</b><small>{{ number_format($s['returning']) }} returning</small></div>
<div><span>Active staff</span><b>{{ number_format($school->stat('staff.active', 0)) }}</b>@if ($school->stat('staff.active'))<small>{{ round($s['active'] / $school->stat('staff.active'), 1) }} students each</small>@endif</div>
<div><span>People using it</span><b>{{ number_format($school->stat('usage.users_7d', 0)) }}</b><small>in the last 7 days</small></div>
</div>
<div class="two">
<section class="box"><h2>Growth</h2><p>Students enrolled each term.</p>
@if (count($growth['terms']) > 1)@include('partials.lines', ['data' => $growth, 'slots' => [0, 1, 2], 'label' => 'Students enrolled each term at '.$school->name])@else<p class="gap">There is not enough history yet to draw this.</p>@endif</section>
<div>
<section class="box"><h2>Boys and girls</h2><p>Active students.</p>
<div class="split tall" role="img" aria-label="@foreach ($names as $k => [$n]){{ $n }} {{ $g[$k] }}. @endforeach">@foreach ($names as $k => [$n, $c])@if ($g[$k])<i class="{{ $c }}" style="flex:{{ $g[$k] }}" data-tip="{{ $n }}: {{ number_format($g[$k]) }} ({{ round($g[$k] / $sum * 100) }}%)">{{ $g[$k] / $sum > .15 ? round($g[$k] / $sum * 100).'%' : '' }}</i>@endif @endforeach</div>
<div class="key">@foreach ($names as $k => [$n, $c])@if ($g[$k])<span><i class="{{ $c }}"></i>{{ $n }}, {{ number_format($g[$k]) }}</span>@endif @endforeach</div></section>
<section class="box gap"><h2>All records</h2><dl class="facts">@foreach ($s['by_status'] as $status => $n)<dt>{{ $status }}</dt><dd>{{ number_format($n) }}</dd>@endforeach<dt>Every student ever registered</dt><dd>{{ number_format($s['registered']) }}</dd></dl>
@if ($s['no_class'])<p class="gap small">{{ number_format($s['no_class']) }} active {{ $s['no_class'] == 1 ? 'student has' : 'students have' }} no class in {{ $school->stat('period.session') }}.</p>@endif</section>
</div></div>
<div class="two">
<section class="box"><h2>Students in each class</h2><p>{{ $school->stat('period.session') }}{{ $school->stat('period.term') ? ', '.$school->stat('period.term') : '' }}.</p>
@if ($classes)<div class="key"><span><i class="c1"></i>Boys</span><span><i class="c2"></i>Girls</span>@if (array_sum(array_column($classes, 'unknown')))<span><i class="c0"></i>Not recorded</span>@endif</div>
<div class="bars">@foreach ($classes as $c)<span>{{ $c['class'] }}</span><div class="bar" data-tip="{{ $c['class'] }}: {{ $c['male'] }} boys, {{ $c['female'] }} girls{{ $c['unknown'] ? ', '.$c['unknown'].' not recorded' : '' }}" tabindex="0"><div class="fill" style="width:{{ round($c['total'] / $most * 88, 2) }}%">@foreach (['male' => 'c1', 'female' => 'c2', 'unknown' => 'c0'] as $k => $col)@if ($c[$k])<i class="{{ $col }}" style="flex:{{ $c[$k] }}"></i>@endif @endforeach</div><em>{{ $c['total'] }}</em></div>@endforeach</div>
<details class="asT"><summary>Show as a table</summary><div class="tw"><table><thead><tr><th>Class</th><th class="n">Boys</th><th class="n">Girls</th><th class="n">Total</th></tr></thead><tbody>@foreach ($classes as $c)<tr><td>{{ $c['class'] }}</td><td class="n">{{ $c['male'] }}</td><td class="n">{{ $c['female'] }}</td><td class="n">{{ $c['total'] }}</td></tr>@endforeach</tbody></table></div></details>
@else<p class="gap">No active student is in a class this session yet.</p>@endif</section>
<div>
<section class="box"><h2>Attendance</h2>
@if (count($days) > 1)<p>Share of students present, the last {{ count($days) }} days marked.</p>
@include('partials.lines', ['first' => 'Day', 'label' => 'Percent of students present each day', 'data' => ['unit' => '%', 'terms' => array_map(fn ($d) => ['label' => \Illuminate\Support\Carbon::parse($d['date'])->format('j M'), 'full' => \Illuminate\Support\Carbon::parse($d['date'])->format('D j M').', '.$d['marked'].' marked'], $days), 'lines' => [['name' => 'Present (%)', 'values' => array_map(fn ($d) => (int) round($d['present'] / max(1, $d['marked']) * 100), $days)]]]])
@else<p>No register was marked in the last 60 days.</p>@endif</section>
<section class="box gap"><h2>Use of the portal</h2><dl class="facts"><dt>Used it in the last day</dt><dd>{{ number_format($school->stat('usage.users_1d', 0)) }}</dd><dt>In 30 days</dt><dd>{{ number_format($school->stat('usage.users_30d', 0)) }}</dd><dt>Of them with the app</dt><dd>{{ number_format($school->stat('usage.app_users_30d', 0)) }}</dd><dt>Parents with an account</dt><dd>{{ number_format($school->stat('usage.parent_accounts', 0)) }}</dd><dt>All accounts</dt><dd>{{ number_format($school->stat('usage.accounts', 0)) }}</dd></dl></section>
</div></div>
@if ($snapshots->count() > 1)<section class="box gap"><h2>Day by day</h2><p>Active students on each day the console looked, the last six months.</p>
@include('partials.lines', ['first' => 'Day', 'label' => 'Active students day by day', 'data' => ['terms' => $snapshots->map(fn ($d) => ['label' => $d->day->format('j M'), 'full' => $d->day->format('D j M Y')])->all(), 'lines' => [['name' => 'Active students', 'values' => $snapshots->pluck('active')->all()]]]])</section>@endif
@endif
@endsection
