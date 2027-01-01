@extends('layouts.console')
@use('App\Support\Money')
@section('title', 'Mark '.$name.' paid')
@section('content')
<div class="top"><div><h1>Mark {{ $name }} paid</h1><p>{{ $school->name }}. Do this after you have confirmed the money.</p></div></div>
@if (! $rows)
<div class="box"><p>{{ $unpriced ? 'No price is set, so there is nothing to mark.' : 'It is marked paid already.' }}</p><div class="end gap"><a class="btn line" href="{{ route('school.billing', $school) }}">Back</a></div></div>
@else
@error('owed')<div class="bad" role="alert">{{ $message }}</div>@enderror
<div class="tw"><table><thead><tr><th>Term</th><th class="n">Amount</th><th class="n">Payments recorded</th><th class="n">Still missing</th></tr></thead><tbody>@foreach ($rows as $r)<tr><td>{{ $r['term']->label() }}</td><td class="n">{{ Money::show($r['charge']) }}</td><td class="n">{{ Money::show($r['paid']) }}</td><td class="n">{{ Money::show($r['owed']) }}</td></tr>@endforeach</tbody></table></div>
<div class="box gap"><form class="form" method="post" action="{{ route('school.confirm.save', $school) }}">@csrf<input type="hidden" name="form_id" value="{{ old('form_id', (string) Str::uuid()) }}"><input type="hidden" name="owed" value="{{ $owed }}">
@if ($session !== '')<input type="hidden" name="session" value="{{ $session }}">@else<input type="hidden" name="term" value="{{ $rows[0]['term']->id }}">@endif
@if ($owed)
<p>{{ Money::show($owed) }} is not recorded yet. It is saved as a payment with these details. If less than that came in, <a href="{{ route('school.payment', $school) }}">record the smaller payment</a> instead.</p>
<div class="fl"><label for="paid_on">Date paid</label><input id="paid_on" name="paid_on" type="date" value="{{ old('paid_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>@error('paid_on')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="method">How</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $k => $n)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $n }}</option>@endforeach</select></div>
<div class="fl"><label for="reference">Bank reference or teller number <span class="soft">(optional)</span></label><input id="reference" name="reference" value="{{ old('reference') }}" maxlength="100" autocomplete="off">@error('reference')<span class="err">{{ $message }}</span>@enderror</div>
@else<p>The recorded payments cover it in full.</p>@endif
<div class="fl"><label for="note">Note <span class="soft">(optional)</span></label><input id="note" name="note" value="{{ old('note') }}" maxlength="200" autocomplete="off"></div>
@if ($ahead)<p class="soft">{{ $ahead === 1 ? 'The term' : 'The '.$ahead.' terms' }} still to come {{ $ahead === 1 ? 'is' : 'are' }} not included. Mark {{ $ahead === 1 ? 'it' : 'them' }} when {{ $ahead === 1 ? 'it starts' : 'they start' }}.</p>@endif
<div class="end"><button class="btn">{{ $owed ? 'Record '.Money::show($owed).' and mark paid' : 'Mark paid' }}</button><a class="btn line" href="{{ route('school.billing', $school) }}">Cancel</a></div></form></div>
@endif
@endsection
