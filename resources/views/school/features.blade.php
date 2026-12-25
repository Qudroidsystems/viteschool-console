@extends('school.layout')
@section('page')
@if (! $school->managed)<div class="bad" role="alert">The portal took back control of its switches, so they can only be changed there.@if (auth()->user()->isOwner()) To control them from here again, open <a href="{{ route('school.settings', $school) }}">Settings</a> and connect again.@endif</div>@endif
<p class="soft" style="max-width:68ch">A feature that is off disappears from the menu and its pages stop opening, on the web and in the app. Nothing is deleted, and it all comes back when you switch it on.</p>
@forelse ($groups as $group => $items)
<section class="box gap"><h2>{{ $group }}</h2>
@foreach ($items as $f)<div class="feat"><div><b id="f-{{ $f->key }}">{{ $f->label }}</b><p>{{ $f->about }}</p></div>
<label class="swl"><span data-word class="{{ $f->waiting() ? 'wait' : '' }}">{{ $f->waiting() ? 'Waiting' : ($f->wanted ? 'On' : 'Off') }}</span><input class="sw" type="checkbox" role="switch" aria-labelledby="f-{{ $f->key }}" data-switch="{{ $f->key }}" data-school="{{ $school->id }}" data-name="{{ $f->label }}" data-where="{{ $school->name }}" @checked($f->wanted) @disabled(! $school->managed || ! auth()->user()->canSwitch())></label></div>@endforeach</section>
@empty<div class="box empty gap">The portal has not sent its features yet.</div>@endforelse
@endsection
