@extends('layouts.console')
@section('title', 'Features')
@section('content')
@php $may = auth()->user()->canSwitch(); @endphp
<div class="top"><div><h1>Features</h1><p>What each school can use. A feature that is off disappears from that portal and its app. Nothing is deleted.</p></div></div>
@if ($groups->isEmpty())<div class="box empty"><h2>No features to show</h2><p>They appear when a school is connected.</p></div>
@else
<div class="tw"><table class="grid"><thead><tr><th>Feature</th>@foreach ($schools as $s)<th class="s"><a href="{{ route('school.features', $s) }}" style="color:inherit">{{ $s->name }}</a>@unless ($s->managed)<small>controls its own</small>@endunless</th>@endforeach @if ($may && $schools->count() > 1)<th>All schools</th>@endif</tr></thead><tbody>
@foreach ($groups as $group => $items)<tr class="g"><th colspan="{{ $schools->count() + 2 }}">{{ $group }}</th></tr>
@foreach ($items as $f)<tr><td><b>{{ $f->label }}</b><small>{{ $f->about }}</small></td>
@foreach ($schools as $s)@php $c = $cells[$f->key][$s->id] ?? null; @endphp<td class="s">@if ($c)<input class="sw" type="checkbox" role="switch" aria-label="{{ $f->label }}, {{ $s->name }}" data-switch="{{ $f->key }}" data-school="{{ $s->id }}" data-name="{{ $f->label }}" data-where="{{ $s->name }}" @checked($c->wanted) @disabled(! $may || ! $s->managed)><small data-word class="{{ $c->waiting() ? 'wait' : '' }}">{{ $c->waiting() ? 'Waiting' : ($c->wanted ? 'On' : 'Off') }}</small>@else<small>Not in this portal</small>@endif</td>@endforeach
@if ($may && $schools->count() > 1)<td><button class="lnk" type="button" data-all="{{ $f->key }}" data-on="1" data-name="{{ $f->label }}">All on</button> <button class="lnk" type="button" data-all="{{ $f->key }}" data-on="0" data-name="{{ $f->label }}">All off</button></td>@endif</tr>@endforeach @endforeach
</tbody></table></div>@endif
@endsection
