@extends('layouts.console')
@use('App\Support\Money')
@section('title', 'Statement, '.$school->name)
@section('content')
<div class="top noprint"><h1>Statement</h1><div class="end"><button class="btn line" type="button" data-print>Print or save as PDF</button><a class="btn line" href="{{ route('school.billing', $school) }}">Back</a></div></div>
<div class="box paper wide"><div class="phead"><img src="{{ asset('img/logo.png') }}" alt=""><div><h2>Viteschool</h2><p>Statement of account</p></div><b>{{ now()->format('j F Y') }}</b></div>
<h2>{{ $school->name }}</h2>@if ($school->stat('school.address'))<p class="soft">{{ $school->stat('school.address') }}</p>@endif
<dl class="facts"><dt>Charged to date</dt><dd>{{ Money::show($ledger['charged']) }}</dd><dt>Received</dt><dd>{{ Money::show($ledger['received']) }}</dd><dt>{{ $ledger['credit'] ? 'Paid ahead' : 'Owed now' }}</dt><dd>{{ Money::show($ledger['credit'] ?: $ledger['owed']) }}</dd></dl>
@include('billing.terms', ['edit' => false, 'paper' => true])
@php $good = $school->payments->whereNull('cancelled_at'); @endphp
@if ($good->isNotEmpty())<h2 class="gap">Payments</h2><div class="tw gap"><table><thead><tr><th>Date</th><th>Receipt</th><th>How</th><th class="n">Amount</th></tr></thead><tbody>@foreach ($good as $p)<tr><td>{{ $p->paid_on->format('j M Y') }}</td><td>{{ $p->receipt() }}</td><td>{{ \App\Models\Payment::METHODS[$p->method] ?? $p->method }}{{ $p->reference ? ', '.$p->reference : '' }}</td><td class="n">{{ Money::show($p->amount) }}</td></tr>@endforeach</tbody></table></div>@endif</div>
@endsection
