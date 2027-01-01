@extends('layouts.console')
@section('title', 'History')
@section('content')
<div class="top"><div><h1>History</h1><p>Who switched what, and when a portal dropped off or came back.</p></div></div>
<form class="bar-f" method="get"><select name="school" aria-label="School"><option value="">All schools</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected(request('school') == $s->id)>{{ $s->name }}</option>@endforeach</select>
<select name="kind" aria-label="What"><option value="">Everything</option>@foreach (['feature' => 'Switches', 'connection' => 'Connections', 'access' => 'Closed and opened', 'people' => 'People'] + (auth()->user()->canSeeMoney() ? ['billing' => 'Billing', 'website' => 'Website'] : []) as $k => $n)<option value="{{ $k }}" @selected(request('kind') === $k)>{{ $n }}</option>@endforeach</select><button class="btn line">Show</button></form>
<div class="box">@if ($events->isEmpty())<p>Nothing to show.</p>@else @include('partials.log')@endif</div>
{{ $events->links() }}
@endsection
