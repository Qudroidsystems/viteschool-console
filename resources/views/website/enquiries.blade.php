@extends('layouts.console')
@section('title', 'Enquiries')
@section('content')
@php $totals = $list['totals'] ?? []; $rows = $list['rows'] ?? []; @endphp
<p class="crumb"><a href="{{ route('website') }}">Website</a></p>
<div class="top"><div><h1>Enquiries</h1><p>Messages and demo requests from the website. They are kept on the website, not in this console.</p></div></div>
<nav class="tabs" aria-label="Status"><a href="{{ route('website.enquiries') }}" @unless (request('status')) aria-current="page" @endunless>All</a>@foreach ($names as $k => $n)<a href="{{ route('website.enquiries', ['status' => $k]) }}" @if (request('status') === $k) aria-current="page" @endif>{{ $n }}@if ($totals[$k] ?? 0)<span class="count">{{ $totals[$k] }}</span>@endif</a>@endforeach</nav>
<form class="bar-f" method="get">@if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif<input type="search" name="q" value="{{ request('q') }}" placeholder="Name, school or phone" aria-label="Search enquiries"><button class="btn line">Find</button></form>
@if (! $rows)<div class="box empty"><h2>No enquiries here</h2></div>
@else<div class="tw"><table class="rows"><thead><tr><th>From</th><th>School</th><th>Phone</th><th>Status</th><th>Sent</th></tr></thead><tbody>
@foreach ($rows as $r)<tr><td><a class="strong" href="{{ route('website.enquiry', $r['id']) }}">{{ $r['name'] ?? 'No name' }}</a></td><td data-l="School">{{ $r['school'] ?? '' }}</td><td data-l="Phone">{{ $r['phone'] ?? '' }}</td><td data-l="Status">{{ $names[$r['status'] ?? ''] ?? $r['status'] ?? '' }}</td><td data-l="Sent">{{ \App\Support\Enquiry::when($r['created_at'] ?? null) }}</td></tr>@endforeach</tbody></table></div>
@include('website.pages')@endif
@endsection
