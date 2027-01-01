@extends('layouts.console')
@section('title', 'Website')
@section('content')
<div class="top"><div><h1>Website</h1></div></div>
<div class="box empty"><h2>{{ $missing ? 'Not found' : 'The website did not answer as expected' }}</h2><p>{{ $message }}</p><div class="end" style="justify-content:center"><a class="btn" href="{{ $missing ? route('website') : request()->fullUrl() }}">{{ $missing ? 'Back to Website' : 'Try again' }}</a>@if (auth()->user()->isOwner() && ! $missing)<a class="btn line" href="{{ route('website.connection') }}">Connection</a>@endif</div></div>
@endsection
