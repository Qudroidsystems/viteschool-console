@extends('layouts.console')
@use('App\Support\Money')
@section('title', 'Receipt '.$payment->receipt())
@section('content')
<div class="top noprint"><h1>Payment {{ $payment->receipt() }}</h1><div class="end"><button class="btn line" type="button" data-print>Print or save as PDF</button>@if ($payment->school)<a class="btn line" href="{{ route('school.billing', $payment->school) }}">School's billing</a>@endif</div></div>
<div class="box paper"><div class="phead"><img src="{{ asset('img/logo.png') }}" alt=""><div><h2>Viteschool</h2><p>{{ $payment->cancelled_at ? 'Cancelled payment' : 'Payment receipt' }}</p></div><b>{{ $payment->receipt() }}</b></div>
@if ($payment->cancelled_at)<div class="bad">Cancelled on {{ $payment->cancelled_at->format('j M Y') }}{{ $payment->canceller ? ' by '.$payment->canceller->name : '' }}. {{ $payment->cancel_reason }}</div>@endif
<p class="big">{{ Money::show($payment->amount) }}</p>
<dl class="facts"><dt>Received for</dt><dd>{{ $payment->school->name ?? $payment->school_name }}</dd><dt>Date paid</dt><dd>{{ $payment->paid_on->format('j F Y') }}</dd><dt>How</dt><dd>{{ \App\Models\Payment::METHODS[$payment->method] ?? $payment->method }}</dd>
@if ($payment->reference)<dt>Reference</dt><dd>{{ $payment->reference }}</dd>@endif @if ($payment->payer)<dt>Paid by</dt><dd>{{ $payment->payer }}</dd>@endif
<dt>For</dt><dd>{{ $payment->term?->label() ?? 'Portal charges' }}</dd>@if ($payment->note)<dt>Note</dt><dd>{{ $payment->note }}</dd>@endif
@if ($ledger && ! $payment->cancelled_at)<dt>Balance on {{ now()->format('j M Y') }}</dt><dd>{{ $ledger['credit'] ? Money::show($ledger['credit']).' paid ahead' : Money::show($ledger['owed']).' owed' }}</dd>@endif</dl>
<p class="small soft gap">Recorded by {{ $payment->user->name ?? 'a former user' }} on {{ $payment->created_at->format('j M Y, g:i a') }}.</p></div>
@if (! $payment->cancelled_at && auth()->user()->isOwner())
<section class="box gap noprint"><h2>Recorded by mistake?</h2><p>A payment is never deleted. Cancel it, then record the right one.</p><form class="form gap" method="post" action="{{ route('billing.cancel', $payment) }}">@csrf
<div class="fl"><label for="why2">Reason</label><input id="why2" name="cancel_reason" value="{{ old('cancel_reason') }}" required maxlength="200" autocomplete="off">@error('cancel_reason')<span class="err">{{ $message }}</span>@enderror</div><div><button class="btn red" data-sure="Press again to cancel it">Cancel this payment</button></div></form></section>
@endif
@endsection
