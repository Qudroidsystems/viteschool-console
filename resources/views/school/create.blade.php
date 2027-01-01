@extends('layouts.console')
@section('title', 'Add school')
@section('content')
<div class="top"><div><h1>Add school</h1><p>Works for every portal that has the console update, whichever type it is.</p></div></div>
<div class="box"><ol class="steps" style="margin-top:0;padding:0;list-style:none">
<li><div>Sign in to the school's portal as an admin and open <strong>Module Access</strong>.</div></li>
<li><div>Press <strong>Make a connection code</strong> and copy the code.</div></li>
<li><div>Paste it here. From then on the portal's features are switched from this console.</div></li></ol>
<form class="form gap" method="post" action="{{ route('school.store') }}">@csrf
<div class="fl"><label for="code">Connection code</label><textarea id="code" name="code" required spellcheck="false" autocomplete="off" placeholder="VSC1." @error('code') aria-invalid="true" @enderror>{{ old('code') }}</textarea>@error('code')<span class="err" role="alert">{{ $message }}</span>@enderror</div>
<div class="end"><button class="btn">Connect</button><a class="btn line" href="{{ route('home') }}">Cancel</a></div><p class="help">The school then also appears on the public Viteschool website, with its contact details, logo and portal address. To take it off, use its Settings.</p></form></div>
@endsection
