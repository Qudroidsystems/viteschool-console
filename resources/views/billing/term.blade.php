@extends('layouts.console')
@use('App\Support\Money')
@section('title', $term->label())
@section('content')
<div class="top"><div><h1>{{ $term->label() }}</h1><p>{{ $school->name }}. The portal counted {{ $term->active !== null ? number_format($term->active).' active students' : 'no active students for this term' }}{{ $term->enrolled !== null ? ' and '.number_format($term->enrolled).' enrolled' : '' }}.</p></div></div>
@if ($term->paid_at)
@error('students_set')<div class="bad" role="alert">{{ $message }}</div>@enderror
<section class="box"><h2>Marked paid</h2><p>{{ Money::show($term->paid_charge) }}, confirmed by {{ $term->confirmer->name ?? 'a former user' }} on {{ $term->paid_at->format('j M Y, g:i a') }}. The amount is fixed, whatever happens to the price or the number of students.</p>
<form class="end gap" method="post" action="{{ route('school.unconfirm', [$school, $term]) }}">@csrf<button class="btn red" data-sure="Press again to take it off">Take the mark off</button><a class="btn line" href="{{ route('school.billing', $school) }}">Back</a></form></section>
@else
<div class="box"><form class="form" method="post" action="{{ route('school.term.save', [$school, $term]) }}">@csrf @method('put')
<div class="fl"><label for="n">Students to charge</label><input id="n" name="students_set" type="number" min="0" value="{{ old('students_set', $term->students_set) }}"><span class="help">Leave empty to use the counted number.</span>@error('students_set')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="a">Discount or extra charge (₦)</label><input id="a" name="adjustment" value="{{ old('adjustment', $term->adjustment ? Money::plain($term->adjustment) : '') }}" maxlength="30" autocomplete="off"><span class="help">For the whole term. Write a discount with a minus: -20000 takes ₦20,000 off.</span>@error('adjustment')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="why3">Reason</label><input id="why3" name="note" value="{{ old('note', $term->note) }}" maxlength="200" autocomplete="off">@error('note')<span class="err">{{ $message }}</span>@enderror</div>
<div class="end"><button class="btn">Save</button><a class="btn line" href="{{ route('school.billing', $school) }}">Cancel</a></div></form></div>
<section class="box gap"><h2>Remove this term</h2><p>For a term that should not be here, for example when the portal was set to the wrong term for a while. Payments for it go to the oldest debt.</p><form class="gap" method="post" action="{{ route('school.term.delete', [$school, $term]) }}">@csrf @method('delete')<button class="btn red" data-sure="Press again to remove it">Remove from the bill</button></form></section>
@endif
@endsection
