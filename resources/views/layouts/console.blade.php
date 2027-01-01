@use('App\Support\Icons')
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf" content="{{ csrf_token() }}"><title>@yield('title') | {{ config('app.name') }}</title>
<link rel="icon" href="{{ asset('favicon.png') }}"><link rel="stylesheet" href="{{ asset('css/console.css') }}?v={{ filemtime(public_path('css/console.css')) }}"></head>
<body><div class="app">
<aside class="side"><a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="">Console</a>
<button class="menu" type="button" aria-label="Menu" aria-expanded="false">{{ Icons::svg('menu', 26) }}</button>
<nav class="inner"><ul>
<li><a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ Icons::svg('chart-column', 20) }}Overview</a></li>
<li><a href="{{ route('features') }}" @if (request()->routeIs('features')) aria-current="page" @endif>{{ Icons::svg('list-checks', 20) }}Features</a></li>
@if (auth()->user()->canSeeMoney())<li><a href="{{ route('billing') }}" @if (request()->routeIs('billing*')) aria-current="page" @endif>{{ Icons::svg('wallet', 20) }}Billing</a></li>@endif
@if (auth()->user()->canEditSite())<li><a href="{{ route('website') }}" @if (request()->routeIs('website*')) aria-current="page" @endif>{{ Icons::svg('globe', 20) }}Website</a></li>@endif
<li><a href="{{ route('reports') }}" @if (request()->routeIs('reports*')) aria-current="page" @endif>{{ Icons::svg('file-text', 20) }}Reports</a></li>
<li><a href="{{ route('history') }}" @if (request()->routeIs('history')) aria-current="page" @endif>{{ Icons::svg('clock', 20) }}History</a></li></ul>
<h2>Schools</h2><ul>
@foreach ($menuSchools as $s)<li><a href="{{ route('school', $s->id) }}" @if (optional(request()->route('school'))->id === $s->id) aria-current="page" @endif><span class="dot {{ $s->state }}"></span>{{ $s->name }}</a></li>@endforeach
@if (auth()->user()->isOwner())<li><a href="{{ route('school.create') }}" @if (request()->routeIs('school.create')) aria-current="page" @endif>{{ Icons::svg('plus', 20) }}Add school</a></li>@endif</ul>
<hr><ul>
@if (auth()->user()->isOwner())<li><a href="{{ route('people') }}" @if (request()->routeIs('people*')) aria-current="page" @endif>{{ Icons::svg('users', 20) }}People</a></li>@endif
<li><a href="{{ route('password') }}" @if (request()->routeIs('password')) aria-current="page" @endif>{{ Icons::svg('key-round', 20) }}Change password</a></li></ul>
<form method="post" action="{{ route('logout') }}">@csrf<button>{{ Icons::svg('log-out', 20) }}Sign out</button></form></nav></aside>
<main class="main" @yield('main')>
@if (session('ok'))<div class="ok" role="status">{{ session('ok') }}</div>@endif
@if (session('bad'))<div class="bad" role="alert">{{ session('bad') }}</div>@endif
@yield('content')
</main></div>
<dialog id="ask"><form method="dialog"><h2></h2><p></p><div class="fl"><label for="why">Reason <span class="soft">(optional, kept in the history)</span></label><input id="why" maxlength="200" autocomplete="off"></div>
<div class="end"><button class="btn stop" value="yes">Switch off</button><button class="btn line" value="no">Cancel</button></div></form></dialog>
<div class="note" role="status" hidden></div>
<script src="{{ asset('js/console.js') }}?v={{ filemtime(public_path('js/console.js')) }}"></script></body></html>
