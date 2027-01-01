@extends('school.layout')
@section('page')
<section class="box"><h2>Name on the console</h2><form class="form gap" method="post" action="{{ route('school.update', $school) }}">@csrf @method('put')
<div class="fl"><label for="name">School name</label><input id="name" name="name" value="{{ old('name', $school->name) }}" required maxlength="150">@error('name')<span class="err">{{ $message }}</span>@enderror</div>
<div><button class="btn">Save</button></div></form></section>
<section class="box gap"><h2>Connection</h2><p>Use this when the portal moved to a new address, its code was changed, or it took back control of its switches.</p>
<form class="form gap" method="post" action="{{ route('school.reconnect', $school) }}">@csrf
<div class="fl"><label for="code">New connection code <span class="soft" style="font-weight:400">(leave empty to use the one we have)</span></label><textarea id="code" name="code" spellcheck="false" autocomplete="off" @error('code') aria-invalid="true" @enderror>{{ old('code') }}</textarea>@error('code')<span class="err" role="alert">{{ $message }}</span>@enderror
<span class="help">On the portal: Module Access, Make a connection code. While the portal still counts itself as connected, first run <code>php artisan console:key</code> there.</span></div>
<div><button class="btn">Connect again</button></div></form></section>
<section class="box gap"><h2>Remove this school</h2><p>The console forgets its numbers, prices and history. Payments stay in the payment history. The portal keeps working, and its switches stay as they are.</p>
<form class="gap" method="post" action="{{ route('school.destroy', $school) }}">@csrf @method('delete')<button class="btn red" data-sure="Press again to remove {{ $school->name }}">Remove from the console</button></form></section>
@endsection
