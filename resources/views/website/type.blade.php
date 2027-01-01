@extends('layouts.console')
@use('App\Support\Icons')
@section('title', $type['many'])
@section('content')
@php $own = auth()->user()->isOwner(); $rows = $list['rows'] ?? []; $cols = $type['columns'] ?? []; @endphp
<p class="crumb"><a href="{{ route('website') }}">Website</a></p>
<div class="top"><div><h1>{{ $type['many'] }}</h1><p>{{ $type['intro'] ?? '' }}</p></div>@if ($type['can_add'] ?? false)<div class="end"><a class="btn" href="{{ route('website.create', $type['key']) }}">{{ Icons::svg('plus', 19) }}Add {{ $type['one'] }}</a></div>@endif</div>
<form class="bar-f" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search" aria-label="Search {{ mb_strtolower($type['many']) }}"><select name="show" aria-label="Which"><option value="">Shown and hidden</option><option value="live" @selected(request('show') === 'live')>Shown</option><option value="hidden" @selected(request('show') === 'hidden')>Hidden</option></select><button class="btn line">Find</button></form>
@if (! $rows)<div class="box empty"><h2>{{ request('q') || request('show') ? 'Nothing matches' : 'Nothing here yet' }}</h2></div>
@else
<div class="tw"><table class="rows"><thead><tr><th>{{ ucfirst($type['one']) }}</th>@foreach ($cols as $label)<th>{{ $label }}</th>@endforeach<th>On the website</th><th></th></tr></thead><tbody>
@foreach ($rows as $r)<tr><td><a class="strong" href="{{ route('website.edit', [$type['key'], $r['id']]) }}">{{ filled($r['title'] ?? null) ? $r['title'] : 'Untitled' }}</a></td>
@foreach ($cols as $c => $label)@php $v = $r['columns'][$c] ?? null; $v = is_array($v) ? implode(', ', array_filter($v, 'is_scalar')) : $v; @endphp<td data-l="{{ $label }}">@if (is_string($v) && preg_match('#^https?://\S+\.(png|jpe?g|webp|gif)(\?\S*)?$#i', $v))<img class="thumb" src="{{ $v }}" alt="" loading="lazy">@else{{ Str::limit((string) $v, 110) }}@endif</td>@endforeach
<td data-l="On the website"><span class="state"><span class="dot {{ $r['on'] ? 'online' : '' }}"></span>{{ $r['on'] ? 'Shown' : 'Hidden' }}</span></td>
<td><div class="acts"><form method="post" action="{{ route('website.switch', [$type['key'], $r['id']]) }}">@csrf<input type="hidden" name="on" value="{{ $r['on'] ? 0 : 1 }}"><button class="lnk" aria-label="{{ $r['on'] ? 'Hide' : 'Show' }} {{ $r['title'] ?? '' }}">{{ $r['on'] ? 'Hide' : 'Show' }}</button></form>
@if ($own && ($type['can_delete'] ?? false))<form method="post" action="{{ route('website.destroy', [$type['key'], $r['id']]) }}">@csrf @method('delete')<button class="lnk red" data-sure="Press again to delete" aria-label="Delete {{ $r['title'] ?? '' }}">Delete</button></form>@endif</div></td></tr>@endforeach
</tbody></table></div>
@include('website.pages')
@endif
@endsection
