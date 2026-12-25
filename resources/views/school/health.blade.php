@extends('school.layout')
@use('App\Support\Icons')
@use('Illuminate\Support\Carbon')
@section('page')
@php $h = fn ($k) => $school->health($k); $ago = fn ($t) => $t ? Str::ucfirst(Carbon::parse($t)->diffForHumans()) : 'Never seen'; @endphp
<div class="two" style="margin-top:0">
<section class="box"><h2>{{ $concerns ? 'Needs a look' : 'All good' }}</h2>
@if ($concerns)<ul class="look">@foreach ($concerns as [$level, $text])<li><span class="{{ $level }}-i">{{ Icons::svg('triangle-alert', 21) }}</span><div>{{ $text }}</div></li>@endforeach</ul>@else<p>{{ $school->state === 'new' ? 'The portal has not been checked yet.' : 'Nothing on this portal needs attention.' }}</p>@endif</section>
<section class="box"><h2>Details</h2><dl class="facts">
<dt>Portal</dt><dd>{{ \App\Models\School::TYPES[$school->portal_type] ?? 'Not known' }}</dd>
<dt>Address</dt><dd>{{ $school->host() }}</dd>
<dt>Last good answer</dt><dd>{{ $school->online_at ? Str::ucfirst($school->online_at->diffForHumans()) : 'Never' }}</dd>
@if ($school->data)
<dt>Scheduled task (cron)</dt><dd>{{ $ago($h('cron_at')) }}</dd>
<dt>Last backup</dt><dd>{{ $ago($h('backup_at')) }}</dd>
<dt>Maintenance mode</dt><dd>{{ $h('maintenance') ? 'On' : 'Off' }}</dd>
<dt>Database updates waiting</dt><dd>{{ $h('pending_updates') ?? 'Not known' }}</dd>
<dt>Failed background jobs</dt><dd>{{ $h('failed_jobs') ?? 'Not known' }}</dd>
<dt>Free disk space</dt><dd>{{ $h('disk_free') ? round($h('disk_free') / 1024 ** 3, 1).' GB' : 'Not known' }}</dd>
<dt>PHP</dt><dd>{{ $h('php') }}</dd>
<dt>Laravel</dt><dd>{{ $h('laravel') }}</dd>
@endif</dl></section></div>
@endsection
