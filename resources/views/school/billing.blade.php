@extends('school.layout')
@use('App\Support\Money')
@section('page')
@php $now = $ledger['now']; $s = $now ? $ledger['sessions'][$now['term']->session] : null; $own = auth()->user()->isOwner(); $status = $school->stat('students.by_status', []); $live = $now['price'] ?? null; @endphp
@if (! $now)
<div class="box empty"><h2>No terms to bill yet</h2><p>They appear after the next good answer from the portal. Press Check now to ask it.</p></div>
@else
<div class="nums money">
<div><span>Price per student</span><b>{{ $live === null ? 'Not set' : Money::show($live) }}</b><small>{{ $now['term']->name }}</small></div>
<div><span>This term</span><b>{{ Money::show($now['charge'] ?? 0) }}</b><small>{{ number_format($now['count']) }} students</small></div>
<div><span>Whole session</span><b>{{ Money::show($s['total']) }}</b><small>{{ $s['coming'] ? 'with '.Money::show($s['coming']).' still to come' : $now['term']->session }}</small></div>
<div><span>Paid</span><b>{{ Money::show($ledger['received']) }}</b><small>every payment so far</small></div>
<div><span>{{ $ledger['credit'] ? 'Paid ahead' : 'Owed now' }}</span><b class="{{ $ledger['owed'] ? 'down' : '' }}">{{ Money::show($ledger['credit'] ?: $ledger['owed']) }}</b><small>{{ $ledger['credit'] ? 'waits for the next term' : 'every session' }}</small></div>
</div>
<div class="end gap">@if ($own)<a class="btn" href="{{ route('school.payment', $school) }}">Record a payment</a>@endif<a class="btn line" href="{{ route('school.statement', $school) }}">Statement</a></div>
<div class="two bill">
<section class="box" id="price"><h2>Price per student</h2><p>A price counts from its term until a later one takes over. Earlier terms keep theirs.</p>
@if ($school->prices->isNotEmpty())<div class="tw gap"><table><thead><tr><th>From</th><th class="n">Price</th><th>Charged on</th>@if ($own)<th></th>@endif</tr></thead><tbody>@foreach ($school->prices->sortByDesc(fn ($p) => $p->session.'|'.$p->term_no) as $p)<tr><td>{{ $starts[$p->session.'|'.$p->term_no] ?? $p->session.', '.(\App\Services\Billing::TERMS[$p->term_no] ?? 'term '.$p->term_no) }}@if ($p->note)<br><span class="small soft">{{ $p->note }}</span>@endif</td><td class="n">{{ Money::show($p->amount) }}</td><td>{{ \App\Models\Price::CHARGE_ON[$p->charge_on] ?? $p->charge_on }}</td>@if ($own)<td><form method="post" action="{{ route('school.price.delete', [$school, $p]) }}">@csrf @method('delete')<button class="lnk" data-sure="Press again">Remove</button></form></td>@endif</tr>@endforeach</tbody></table></div>@endif
@if ($own)<form class="form gap" method="post" action="{{ route('school.price', $school) }}">@csrf
<div class="fl"><label for="amount">New price (₦ per student, each term)</label><input id="amount" name="amount" inputmode="decimal" value="{{ old('amount') }}" required maxlength="30" autocomplete="off">@error('amount')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="start">From</label><select id="start" name="start">@foreach (array_reverse($starts, true) as $k => $n)<option value="{{ $k }}" @selected(old('start', $now['term']->session.'|'.$now['term']->term_no) === $k)>{{ $n }}</option>@endforeach</select>@error('start')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="on">Charge</label><select id="on" name="charge_on">@foreach (\App\Models\Price::CHARGE_ON as $k => $n)<option value="{{ $k }}" @selected(old('charge_on') === $k)>{{ $n }}</option>@endforeach</select>@error('charge_on')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="pn">Note <span class="soft">(optional)</span></label><input id="pn" name="note" value="{{ old('note') }}" maxlength="200" autocomplete="off">@error('note')<span class="err">{{ $message }}</span>@enderror</div>
<div><button class="btn">Save price</button></div></form>@endif</section>
<section class="box"><h2>Students by status</h2><p>Now, and what each group comes to at {{ $live === null ? 'the price, once it is set' : Money::show($live) }}.</p>
@if ($status)<div class="tw gap"><table><thead><tr><th>Status</th><th class="n">Students</th><th class="n">Amount</th></tr></thead><tbody>@foreach ($status as $k => $n)<tr><td>{{ $k }}</td><td class="n">{{ number_format($n) }}</td><td class="n">{{ $live === null ? '' : Money::show($n * $live) }}</td></tr>@endforeach<tr class="sum"><td>All records</td><td class="n">{{ number_format(array_sum($status)) }}</td><td class="n">{{ $live === null ? '' : Money::show(array_sum($status) * $live) }}</td></tr></tbody></table></div><p class="small soft gap">For comparison only. The bill is in the table below.</p>@else<p class="gap">The portal has not sent them yet.</p>@endif</section>
</div>
@include('billing.terms', ['edit' => $own])
<p class="small soft gap">This term's number follows the portal until the next term starts. Terms from before the console was connected use the number enrolled, because the portal does not keep who was active then.</p>
<h2 class="gap" style="margin-bottom:12px">Payment history</h2>
@if ($school->payments->isEmpty())<div class="box">No payment is recorded yet.</div>@else @include('billing.table', ['payments' => $school->payments->load('term', 'user')->reverse(), 'showSchool' => false])@endif
@endif
@endsection
