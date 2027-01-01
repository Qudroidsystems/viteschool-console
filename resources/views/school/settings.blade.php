@extends('school.layout')
@section('page')
<section class="box"><h2>Name on the console</h2><form class="form gap" method="post" action="{{ route('school.update', $school) }}">@csrf @method('put')
<div class="fl"><label for="name">School name</label><input id="name" name="name" value="{{ old('name', $school->name) }}" required maxlength="150">@error('name')<span class="err">{{ $message }}</span>@enderror</div>
<div><button class="btn">Save</button></div></form></section>
@php $site = $school->portalDetails(); @endphp
<section class="box gap"><h2>On the public website</h2><p>Anyone can see these details on the Viteschool website, with the name above, the logo and the portal address. An empty field uses what the portal sends.</p>
<form class="form gap" method="post" action="{{ route('school.website', $school) }}">@csrf @method('put')
<label class="check"><input type="hidden" name="listed" value="0"><input type="checkbox" name="listed" value="1" @checked(old('listed', $school->listed))>Show this school on the website</label>
@foreach (['motto' => ['Motto', 'text', 255], 'town' => ['Town', 'text', 100], 'address' => ['Address', 'text', 255], 'phone' => ['Phone', 'text', 80], 'email' => ['Email', 'email', 255], 'website' => ['School website', 'url', 255]] as $k => [$label, $type, $max])
<div class="fl"><label for="w-{{ $k }}">{{ $label }}</label><input id="w-{{ $k }}" name="{{ $k }}" type="{{ $type }}" maxlength="{{ $max }}" value="{{ old($k, $school->site[$k] ?? '') }}" placeholder="{{ $site[$k] ?? '' }}" autocomplete="off">@error($k)<span class="err">{{ $message }}</span>@enderror</div>
@endforeach
<div><button class="btn">Save</button></div></form></section>
<section class="box gap"><h2>Connection</h2><p>Use this when the portal moved to a new address, its code was changed, or it took back control of its switches.</p>
<form class="form gap" method="post" action="{{ route('school.reconnect', $school) }}">@csrf
<div class="fl"><label for="code">New connection code <span class="soft" style="font-weight:400">(leave empty to use the one we have)</span></label><textarea id="code" name="code" spellcheck="false" autocomplete="off" @error('code') aria-invalid="true" @enderror>{{ old('code') }}</textarea>@error('code')<span class="err" role="alert">{{ $message }}</span>@enderror
<span class="help">On the portal: Module Access, Make a connection code. While the portal still counts itself as connected, first run <code>php artisan console:key</code> there.</span></div>
<div><button class="btn">Connect again</button></div></form></section>
<section class="box gap"><h2>Remove this school</h2><p>The console forgets its numbers, prices and history. Payments stay in the payment history. The portal keeps working, and its switches stay as they are.</p>
<form class="gap" method="post" action="{{ route('school.destroy', $school) }}">@csrf @method('delete')<button class="btn red" data-sure="Press again to remove {{ $school->name }}">Remove from the console</button></form></section>
@endsection
