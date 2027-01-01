@extends('layouts.console')
@use('App\Support\Icons')
@section('title', $school->name)
@section('main')@if ($school->stale())data-refresh="{{ json_encode([route('school.check', $school)]) }}"@endif @endsection
@section('content')
@php $off = $school->features->where('wanted', false)->count(); $look = count($school->concerns()); $here = request()->route()->getName(); @endphp
<div class="top"><div class="who">@include('partials.logo', ['size' => 'big'])<div><h1>{{ $school->name }}</h1><p style="font-weight:400">@include('partials.state') · {{ $school->checked_at ? 'checked '.$school->checked_at->diffForHumans() : 'not checked yet' }} <span data-refreshing hidden>· getting the latest numbers…</span></p></div></div>
<div class="end"><a class="btn line" href="{{ $school->url }}" target="_blank" rel="noopener">{{ Icons::svg('external-link', 19) }}Open portal</a>
<form method="post" action="{{ route('school.check', $school) }}">@csrf<button class="btn line">{{ Icons::svg('refresh-cw', 19) }}Check now</button></form></div></div>
<nav class="tabs" aria-label="{{ $school->name }}">
@foreach (array_filter([['school', 'Numbers', 0], ['school.features', 'Features', $off, 'off'], ['school.health', 'Portal health', $look, 'to look at'], auth()->user()->canSeeMoney() ? ['school.billing', 'Billing', 0] : null, ['school.history', 'History', 0], auth()->user()->isOwner() ? ['school.settings', 'Settings', 0] : null]) as $t)
<a href="{{ route($t[0], $school) }}" @if ($here === $t[0]) aria-current="page" @endif>{{ $t[1] }}@if ($t[2])<span class="count">{{ $t[2] }} {{ $t[3] }}</span>@endif</a>
@endforeach</nav>
@if (in_array($school->state, ['offline', 'problem']))<div class="bad" role="alert">{{ $school->problem }}{{ $school->online_at ? ' You are seeing the numbers from '.$school->online_at->diffForHumans().'.' : '' }}</div>@endif
@yield('page')
@endsection
