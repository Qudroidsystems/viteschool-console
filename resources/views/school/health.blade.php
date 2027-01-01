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
<section class="box gap" id="access"><h2>Access to the portal</h2>
@error('access')<div class="bad gap" role="alert">{{ $message }}</div>@enderror
@if ($school->closed_wanted)
<p>Closed {{ $school->closed_at ? 'since '.$school->closed_at->format('j M Y, g:i a') : '' }}. {{ $school->closingWaits() ? 'The portal has not taken this yet, so it is still open. The console keeps trying.' : 'Nobody at the school can sign in or use the portal or its app, its admins included.' }}</p>
@if ($school->closed_message)<p class="gap">They see: {{ $school->closed_message }}</p>@endif
@else
<p>{{ $school->closingWaits() ? 'You opened it again, but the portal has not taken this yet, so it is still closed. The console keeps trying.' : 'Open. Closing it shuts out everyone at the school, its admins included, on the web and in the app, even in the middle of an online exam. Nothing is deleted. The public website, online payments already started and checks on issued documents keep working.' }}</p>
@endif
@if (auth()->user()->isOwner())
@if ($school->closed_wanted)
<form class="form gap" method="post" action="{{ route('school.access', $school) }}">@csrf<input type="hidden" name="open" value="1"><div class="fl"><label for="ar">Reason <span class="soft">(optional, kept in the history)</span></label><input id="ar" name="reason" maxlength="200" autocomplete="off"></div><div><button class="btn">Open the portal again</button></div></form>
@elseif ($school->managed && $school->closed_actual !== null)
<form class="form gap" method="post" action="{{ route('school.access', $school) }}">@csrf<input type="hidden" name="open" value="0">
<div class="fl"><label for="am">Message they see <span class="soft">(optional)</span></label><textarea id="am" name="message" maxlength="300" style="min-height:80px" placeholder="The portal is closed for maintenance. Please contact Viteschool.">{{ old('message') }}</textarea>@error('message')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="ar">Reason <span class="soft">(optional, kept in the history, not shown to the school)</span></label><input id="ar" name="reason" value="{{ old('reason') }}" maxlength="200" autocomplete="off"></div>
<div><button class="btn red" data-sure="Press again to close {{ $school->name }}">Close the portal</button></div></form>
@else<p class="soft gap">{{ $school->managed ? 'This portal cannot be closed from here yet. Upload the latest portal update to it, then press Check now.' : 'The portal took back control, so it cannot be closed from here.' }}</p>@endif
@endif</section>
@endsection
