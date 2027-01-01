@extends('layouts.console')
@use('App\Support\Money')
@section('title', 'Record a payment')
@section('content')
<div class="top"><div><h1>Record a payment</h1><p>{{ $school->name }}. {{ $ledger['owed'] ? 'It owes '.Money::show($ledger['owed']).' now.' : 'It owes nothing now.' }}</p></div></div>
<div class="box"><form class="form" method="post" action="{{ route('school.payment.save', $school) }}">@csrf<input type="hidden" name="form_id" value="{{ old('form_id', (string) Str::uuid()) }}">
<div class="fl"><label for="amount">Amount (₦)</label><input id="amount" name="amount" inputmode="decimal" value="{{ old('amount') }}" required maxlength="30" autocomplete="off">@error('amount')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="paid_on">Date paid</label><input id="paid_on" name="paid_on" type="date" value="{{ old('paid_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>@error('paid_on')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="method">How</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $k => $n)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $n }}</option>@endforeach</select>@error('method')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="term">For</label><select id="term" name="school_term_id"><option value="">Oldest debt first</option>@foreach (array_reverse($ledger['sessions']) as $s)@foreach (array_reverse($s['rows']) as $r)<option value="{{ $r['term']->id }}" @selected(old('school_term_id') == $r['term']->id)>{{ $r['term']->label() }}{{ $r['owed'] ? ', owes '.Money::show($r['owed']) : '' }}</option>@endforeach @endforeach</select><span class="help">Anything above what a term owes goes to the oldest debt, then waits for the next term.</span>@error('school_term_id')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="reference">Bank reference or teller number <span class="soft">(optional)</span></label><input id="reference" name="reference" value="{{ old('reference') }}" maxlength="100" autocomplete="off">@error('reference')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="payer">Paid by <span class="soft">(optional)</span></label><input id="payer" name="payer" value="{{ old('payer') }}" maxlength="120" autocomplete="off">@error('payer')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="note">Note <span class="soft">(optional)</span></label><input id="note" name="note" value="{{ old('note') }}" maxlength="200" autocomplete="off">@error('note')<span class="err">{{ $message }}</span>@enderror</div>
@error('form_id')<span class="err">Open this page again and try once more.</span>@enderror
<div class="end"><button class="btn">Record payment</button><a class="btn line" href="{{ route('school.billing', $school) }}">Cancel</a></div></form></div>
@endsection
