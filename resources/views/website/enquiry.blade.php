@extends('layouts.console')
@section('title', 'Enquiry')
@section('content')
@php $now = old('status', $e['status'] ?? 'new'); $tel = preg_replace('/[^+\d]/', '', (string) ($e['phone'] ?? '')); @endphp
<p class="crumb"><a href="{{ route('website') }}">Website</a> / <a href="{{ route('website.enquiries') }}">Enquiries</a></p>
<div class="top"><div><h1>{{ $e['name'] ?? 'No name' }}</h1><p>{{ \App\Support\Enquiry::when($e['created_at'] ?? null) }}</p></div>
<div class="end">@if ($tel)<a class="btn line" href="tel:{{ $tel }}">Call</a>@endif @if (filter_var($e['email'] ?? '', FILTER_VALIDATE_EMAIL))<a class="btn line" href="mailto:{{ $e['email'] }}">Email</a>@endif</div></div>
<div class="two"><section class="box"><h2>What they sent</h2><dl class="facts">@foreach (['kind' => 'About', 'school' => 'School', 'role' => 'Role', 'phone' => 'Phone', 'email' => 'Email', 'location' => 'Town', 'students' => 'Students'] as $k => $n)@if (filled($e[$k] ?? null))<dt>{{ $n }}</dt><dd>{{ $e[$k] }}</dd>@endif @endforeach</dl>@if (filled($e['message'] ?? null))<p class="said">{{ $e['message'] }}</p>@endif</section>
<section class="box"><h2>Follow-up</h2><form class="form gap" method="post" action="{{ route('website.enquiry.save', $id) }}">@csrf
<div class="fl"><label for="status">Status</label><select id="status" name="status">@foreach ($names + (isset($names[$now]) ? [] : [$now => $now]) as $k => $n)<option value="{{ $k }}" @selected($now === $k)>{{ $n }}</option>@endforeach</select>@error('status')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="5000">{{ old('notes', $e['notes'] ?? '') }}</textarea>@error('notes')<span class="err">{{ $message }}</span>@enderror</div><div><button class="btn">Save</button></div></form></section></div>
@if (auth()->user()->isOwner())<form class="gap" method="post" action="{{ route('website.enquiry.delete', $id) }}">@csrf @method('delete')<button class="btn red" data-sure="Press again to delete it">Delete this enquiry</button></form>@endif
@endsection
