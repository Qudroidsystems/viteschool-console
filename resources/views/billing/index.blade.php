@extends('layouts.console')
@use('App\Support\Icons')
@use('App\Support\Money')
@section('title', 'Billing')
@section('content')
@php
    $sum = fn ($k) => $rows->sum(fn ($r) => $r['session'][$k] ?? 0);
    $term = $rows->sum(fn ($r) => $r['term']['charge'] ?? 0); $owed = $rows->sum(fn ($r) => $r['ledger']['owed']); $credit = $rows->sum(fn ($r) => $r['ledger']['credit']);
    $check = $rows->flatMap(fn ($r) => collect($r['ledger']['sessions'])->flatMap(fn ($s) => $s['rows'])->where('state', 'covered')->map(fn ($t) => [$r['school'], $t]));
    $missing = $rows->filter(fn ($r) => $r['term'] && $r['term']['state'] === 'none');
@endphp
<div class="top"><div><h1>Billing</h1><p>What each school should pay for its students, and what it has paid.</p></div>
<div class="end"><a class="btn line" href="{{ route('billing.payments') }}">Payment history</a>@if ($session)<a class="btn line" href="{{ route('billing.export', ['session' => $session]) }}">Download for Excel</a>@endif</div></div>
@if (! $session)
<div class="box empty"><h2>No terms to bill yet</h2><p>They appear after the next good answer from a connected portal.</p></div>
@else
@if ($sessions->count() > 1)<form class="bar-f" method="get"><select name="session" aria-label="Session">@foreach ($sessions as $s)<option @selected($s === $session)>{{ $s }}</option>@endforeach</select><button class="btn line">Show</button></form>@endif
<div class="nums money">
<div><span>Latest term</span><b>{{ Money::show($term) }}</b><small>expected, all schools</small></div>
<div><span>Whole session</span><b>{{ Money::show($sum('total')) }}</b><small>{{ $sum('coming') ? 'with '.Money::show($sum('coming')).' still to come' : $session }}</small></div>
<div><span>Paid</span><b>{{ Money::show($sum('paid')) }}</b><small>on {{ $session }}</small></div>
<div><span>Owed now</span><b class="{{ $owed ? 'down' : '' }}">{{ Money::show($owed) }}</b><small>every session{{ $credit ? ', after '.Money::show($credit).' paid ahead is set aside' : '' }}</small></div>
</div>
@if ($check->isNotEmpty())
<section class="box gap"><h2>Waiting for your confirmation</h2><p>Payments cover these in full. Mark them paid once you have seen the money.</p><ul class="look">@foreach ($check as [$s, $t])<li><div><a href="{{ auth()->user()->isOwner() ? route('school.confirm', [$s, 'term' => $t['term']->id]) : route('school.billing', $s) }}">{{ $s->name }}</a><br>{{ $t['term']->label() }}, {{ Money::show($t['charge']) }}</div></li>@endforeach</ul></section>
@endif
@if ($missing->isNotEmpty())
<section class="box gap"><h2>Needs a price</h2><ul class="look">@foreach ($missing as $r)<li><span class="warn-i">{{ Icons::svg('triangle-alert', 21) }}</span><div><a href="{{ route('school.billing', $r['school']) }}">{{ $r['school']->name }}</a><br>No price per student is set for {{ $r['term']['term']->label() }}, so nothing is expected from it.</div></li>@endforeach</ul></section>
@endif
<div class="tw gap"><table class="rows bill"><thead><tr><th>School</th><th>Students</th><th class="n">Latest term</th><th class="n">Whole session</th><th class="n">Paid</th><th class="n">Owed in all</th></tr></thead><tbody>
@foreach ($rows as $r)
@php $s = $r['school']; $t = $r['term']; @endphp
<tr><td><a class="who" href="{{ route('school.billing', $s) }}">@include('partials.logo', ['school' => $s])<span><b>{{ $s->name }}</b><small>{{ $t ? $t['term']->label() : 'Nothing in '.$session }}</small></span></a></td>
<td data-l="Students">@if ($t){{ number_format($t['count']) }} charged{{ isset($t['price']) ? ' at '.Money::show($t['price']) : ', no price set' }}@if (auth()->user()->isOwner()) <a class="small" href="{{ route('school.billing', $s) }}#price" aria-label="{{ isset($t['price']) ? 'Change' : 'Set' }} the price for {{ $s->name }}">{{ isset($t['price']) ? 'Change price' : 'Set price' }}</a>@endif<br>@endif @if ($s->stat('students'))<span class="small soft">{{ number_format($s->stat('students.active', 0)) }} active, {{ number_format($s->stat('students.inactive', 0)) }} not active, {{ number_format($s->stat('students.left', 0)) }} left</span>@endif</td>
<td class="n" data-l="Latest term">{{ isset($t['charge']) ? Money::show($t['charge']) : 'None' }}@if ($t)<br><span class="small">@include('billing.paid', ['state' => $t['state']])</span>@endif</td>
<td class="n" data-l="Whole session">{{ Money::show($r['session']['total'] ?? 0) }}</td>
<td class="n" data-l="Paid">{{ Money::show($r['session']['paid'] ?? 0) }}</td>
<td class="n" data-l="Owed in all">{{ Money::show($r['ledger']['owed']) }}@if ($r['ledger']['credit'])<br><span class="small up">{{ Money::show($r['ledger']['credit']) }} ahead</span>@endif</td></tr>
@endforeach</tbody></table></div>
<p class="small soft gap">Whole session adds the terms still to come, if each school keeps the students it has now.</p>
<div class="two">
<section class="box"><h2>Money received</h2><p>Each month, all schools.</p>@if ($months)@include('partials.lines', ['data' => $months, 'first' => 'Month', 'label' => 'Money received each month in naira'])@else<p class="gap">No payment in the last 12 months.</p>@endif</section>
<section class="box"><h2>Latest payments</h2>@if ($payments->isEmpty())<p>Nothing recorded yet.</p>@else<ul class="log pay">@foreach ($payments as $p)<li><time>{{ $p->paid_on->format('j M Y') }}</time><div><a href="{{ route('billing.receipt', $p) }}">{{ Money::show($p->amount) }}</a>{{ $p->cancelled_at ? ' (cancelled)' : '' }}<small>{{ $p->school->name ?? $p->school_name }}</small></div></li>@endforeach</ul>@endif</section>
</div>
@endif
@endsection
