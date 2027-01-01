@extends('layouts.console')
@use('App\Support\Money')
@section('title', 'Payment history')
@section('content')
<div class="top"><div><h1>Payment history</h1><p>{{ number_format($count) }} {{ Str::plural('payment', $count) }}, {{ Money::show($sum) }} in all. Cancelled ones are listed but not counted.</p></div><a class="btn line" href="{{ route('billing.payments.export', request()->only('school', 'method', 'from', 'to')) }}">Download for Excel</a></div>
<form class="bar-f" method="get"><select name="school" aria-label="School"><option value="">All schools</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected(request('school') == $s->id)>{{ $s->name }}</option>@endforeach</select>
<select name="method" aria-label="How"><option value="">Any method</option>@foreach (\App\Models\Payment::METHODS as $k => $n)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $n }}</option>@endforeach</select>
<label>From <input type="date" name="from" value="{{ request('from') }}"></label><label>To <input type="date" name="to" value="{{ request('to') }}"></label><button class="btn line">Show</button></form>
@if ($payments->isEmpty())<div class="box empty"><h2>No payments to show</h2><p>Record one from a school's Billing page.</p></div>@else @include('billing.table')@endif
{{ $payments->links() }}
@endsection
