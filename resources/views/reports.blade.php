@extends('layouts.console')
@use('App\Support\Icons')
@use('App\Support\Money')
@section('title', $kind ? $kinds[$kind][0] : 'Reports')
@section('content')
@php $keep = array_filter(['kind' => $kind, 'school' => $one?->id, 'session' => $session, 'from' => $from->toDateString(), 'to' => $to->toDateString()]); @endphp
<div class="top noprint"><div><h1>Reports</h1><p>Choose a report, then print it, save it as PDF or open it in Excel.</p></div></div>
<form class="box rep noprint" method="get">
<fieldset><legend class="lab">Report</legend><div class="picks">@foreach ($kinds as $k => [$name, $what])<label class="pick"><input type="radio" name="kind" value="{{ $k }}" required @checked(($kind ?: 'summary') === $k)><span><b>{{ $name }}</b><small>{{ $what }}</small></span></label>@endforeach</div></fieldset>
<div class="opts"><div><label for="rs">School</label><select id="rs" name="school"><option value="">All schools</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected($one?->id === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
@if ($sessions->isNotEmpty())<div data-for="{{ implode(' ', array_keys(array_filter($kinds, fn ($k) => $k[4]))) }}"><label for="rse">Session</label><select id="rse" name="session">@foreach ($sessions as $s)<option @selected($s === $session)>{{ $s }}</option>@endforeach</select></div>@endif
@php $dated = implode(' ', array_keys(array_filter($kinds, fn ($k) => $k[3]))); @endphp
<div data-for="{{ $dated }}"><label for="rf">From</label><input id="rf" type="date" name="from" value="{{ $from->toDateString() }}"></div><div data-for="{{ $dated }}"><label for="rt">To</label><input id="rt" type="date" name="to" value="{{ $to->toDateString() }}"></div>
<button class="btn">Make report</button></div></form>
@if ($kind)
<section class="box paper wide gap" id="report"><div class="phead"><img src="{{ asset('img/logo.png') }}" alt=""><div><h2>{{ $kinds[$kind][0] }}</h2><p>{{ $about }}</p></div><div class="end noprint" style="flex:0 1 auto"><button class="btn line" type="button" data-print>Print or save as PDF</button><a class="btn line" href="{{ route('reports.export', $keep) }}">Download for Excel</a></div></div>
@foreach ($tables as $t)<div class="rept"><h3>{{ $t['title'] }}</h3>
@if (! $t['rows'])<p class="soft">Nothing to show.</p>@else
<div class="tw"><table><thead><tr>@foreach ($t['head'] as $label => $how)<th @class(['n' => $how !== 't'])>{{ $label }}</th>@endforeach</tr></thead><tbody>
@foreach ([...$t['rows'], ...($t['total'] ? [$t['total']] : [])] as $i => $row)<tr @class(['sum' => $i === count($t['rows'])])>@foreach (array_values($t['head']) as $c => $how)<td @class(['n' => $how !== 't'])>{{ $row[$c] === null ? '' : match ($how) { 'm' => Money::show($row[$c]), 'n' => number_format($row[$c]), 'p' => ($row[$c] > 0 ? '+' : '').$row[$c].'%', default => $row[$c] } }}</td>@endforeach</tr>@endforeach
</tbody></table></div>@endif
@if ($t['note'])<p class="small soft">{{ $t['note'] }}</p>@endif</div>@endforeach
@if (! $tables)<p class="soft">Nothing to show.</p>@endif
<p class="small soft gap">Made on {{ now()->format('j M Y, g:i a') }} by {{ auth()->user()->name }}.</p></section>
@endif
@endsection
