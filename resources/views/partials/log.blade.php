{{-- $events, $showSchool --}}
<ul class="log">@foreach ($events as $e)<li><time datetime="{{ $e->created_at->toIso8601String() }}" title="{{ $e->created_at->format('j M Y, g:i a') }}">{{ $e->created_at->isToday() ? 'Today, '.$e->created_at->format('g:i a') : $e->created_at->format('j M Y, g:i a') }}</time>
<div>@if (($showSchool ?? true) && $e->school)<a href="{{ route('school', $e->school_id) }}">{{ $e->school->name }}</a>: @endif{{ $e->text }}@if ($e->note)<small>{{ $e->note }}</small>@endif<small>{{ $e->user->name ?? 'Automatic check' }}</small></div></li>@endforeach</ul>
