@extends('layouts.console')
@use('App\Support\Icons')
@section('title', 'Overview')
@section('main')data-refresh="{{ $schools->filter->stale()->map(fn ($s) => route('school.check', $s))->values()->toJson() }}"@endsection
@section('content')
<div class="top"><div><h1>Overview</h1><p>@if ($schools->isNotEmpty()){{ $totals['online'] }} of {{ $schools->count() }} {{ Str::plural('school', $schools->count()) }} online.@else Nothing to watch yet.@endif <span data-refreshing hidden>Getting the latest numbers…</span></p></div>
@if (auth()->user()->isOwner() && $schools->isNotEmpty())<a class="btn line" href="{{ route('school.create') }}">{{ Icons::svg('plus', 20) }}Add school</a>@endif</div>
@if ($schools->isEmpty())
<div class="box empty"><h2>No school is connected yet</h2><p>Connect a portal to see its students, staff and features here.</p>@if (auth()->user()->isOwner())<a class="btn" href="{{ route('school.create') }}">Add the first school</a>@endif</div>
@else
@php $known = $totals['male'] + $totals['female'] + $totals['unknown']; $share = fn ($n) => $known ? round($n / $known * 100).'%' : '0%'; @endphp
<div class="nums">
<div><span>Active students</span><b>{{ number_format($totals['active']) }}</b><small>all schools</small></div>
<div><span>Boys</span><b>{{ number_format($totals['male']) }}</b><small>{{ $share($totals['male']) }}</small></div>
<div><span>Girls</span><b>{{ number_format($totals['female']) }}</b><small>{{ $share($totals['female']) }}</small></div>
<div><span>Active staff</span><b>{{ number_format($totals['staff']) }}</b><small>all schools</small></div>
<div><span>People using it</span><b>{{ number_format($totals['users']) }}</b><small>in the last 7 days</small></div>
</div>
@if ($concerns->isNotEmpty())
<section class="box gap"><h2>Needs a look</h2><ul class="look">@foreach ($schools as $s)@foreach ($concerns[$s->id] ?? [] as [$level, $text])<li><span class="{{ $level }}-i">{{ Icons::svg('triangle-alert', 21) }}</span><div><a href="{{ route('school.health', $s) }}">{{ $s->name }}</a><br>{{ $text }}</div></li>@endforeach @endforeach</ul></section>
@endif
<div class="tw gap"><table class="rows"><thead><tr><th>School</th><th>State</th><th class="n">Active students</th><th>Boys and girls</th><th class="n">Since last year</th><th class="n">Staff</th><th class="n">Features off</th></tr></thead><tbody>
@foreach ($schools as $s)
@php $g = $s->stat('students.gender', ['male' => 0, 'female' => 0, 'unknown' => 0]); $sum = max(1, array_sum($g)); $y = $s->yearChange(); $off = $s->features->where('wanted', false)->count(); @endphp
<tr><td><a class="who" href="{{ route('school', $s) }}">@include('partials.logo', ['school' => $s])<span><b>{{ $s->name }}</b><small>{{ $s->stat('period.session') ? $s->stat('period.session').', '.$s->stat('period.term') : $s->host() }}</small></span></a></td>
<td data-l="State">@include('partials.state', ['school' => $s])</td>
<td class="n" data-l="Active students">{{ $s->stat('students') ? number_format($s->stat('students.active')) : 'Not known' }}</td>
<td data-l="Boys and girls">@if ($s->stat('students'))<div class="split" aria-hidden="true">@foreach (['male' => 'c1', 'female' => 'c2', 'unknown' => 'c0'] as $k => $c)@if ($g[$k])<i class="{{ $c }}" style="flex:{{ $g[$k] }}"></i>@endif @endforeach</div><span class="small soft">{{ number_format($g['male']) }} boys, {{ number_format($g['female']) }} girls</span>@endif</td>
<td class="n" data-l="Since last year">@if ($y)<span class="{{ $y['percent'] > 0 ? 'up' : ($y['percent'] < 0 ? 'down' : '') }}" title="{{ number_format($y['from']) }} in {{ $y['session'] }}, {{ number_format($y['to']) }} now ({{ $y['term'] }})">{{ $y['percent'] > 0 ? '+' : '' }}{{ $y['percent'] }}%</span>@else<span class="soft">No record</span>@endif</td>
<td class="n" data-l="Staff">{{ $s->stat('staff') ? number_format($s->stat('staff.active')) : 'Not known' }}</td>
<td class="n" data-l="Features off"><a href="{{ route('school.features', $s) }}">{{ $off ?: 'None' }}</a></td></tr>
@endforeach</tbody></table></div>
<div class="two">
<section class="box"><h2>Growth</h2><p>Students enrolled each term{{ $growth['left_out'] ? ', the six largest schools' : '' }}.</p>
@if (count($growth['terms']) > 1)@include('partials.lines', ['data' => $growth, 'label' => 'Students enrolled each term, by school'])@else<p class="gap">There is not enough history yet to draw this.</p>@endif</section>
<section class="box"><h2>Latest changes</h2>@if ($events->isEmpty())<p>Nothing yet.</p>@else @include('partials.log')<a href="{{ route('history') }}">All history</a>@endif</section>
</div>
@endif
@endsection
