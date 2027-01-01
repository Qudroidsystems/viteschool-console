@extends('layouts.console')
@use('App\Support\Icons')
@section('title', 'Website')
@section('content')
@php $own = auth()->user()->isOwner(); $wait = $is['waiting'] ?? []; @endphp
<div class="top"><div><h1>Website</h1><p>Change what visitors see on {{ preg_replace('#^https?://#', '', $site->url) }}. Hidden items stay private until you show them.</p></div>
<div class="end"><a class="btn line" href="{{ $site->url }}" target="_blank" rel="noopener">{{ Icons::svg('external-link', 19) }}Open website</a></div></div>
@if (array_sum(array_map('intval', $wait)))
<section class="box"><h2>Waiting for you</h2><ul class="look">
@if ($n = (int) ($wait['enquiries'] ?? 0))<li>{{ Icons::svg('inbox', 21) }}<div><a href="{{ route('website.enquiries', ['status' => 'new']) }}">{{ $n }} new {{ $n === 1 ? 'enquiry' : 'enquiries' }}</a></div></li>@endif
@if ($n = (int) ($wait['testimonials'] ?? 0))<li>{{ Icons::svg('message-square-quote', 21) }}<div><a href="{{ route('website.type', ['testimonials', 'show' => 'hidden']) }}">{{ $n }} {{ $n === 1 ? 'testimonial' : 'testimonials' }} to read and show</a></div></li>@endif
</ul></section>@endif
@php
    $has = collect($is['settings'] ?? [])->flatMap(fn ($s) => $s['fields'])->pluck('label', 'name');
    $quick = collect($is['types'] ?? [])->contains('key', 'plans') ? [['tag', 'Pricing plans', 'The prices everyone can see.', route('website.type', 'plans')]] : [];
    foreach ($own ? ['company_story' => ['book-open', 'Shown on the About page.'], 'email' => ['mail', 'Where visitors write to you.'], 'whatsapp' => ['phone', 'Opens a chat with you.']] : [] as $k => [$i, $t]) {
        if (isset($has[$k])) {
            $quick[] = [$i, $has[$k], $t, route('website.settings').'#f-'.$k];
        }
    }
@endphp
@if ($quick)<h2 class="gap">Change most often</h2><ul class="tiles four">@foreach ($quick as [$i, $n, $t, $to])<li><a href="{{ $to }}">{{ Icons::svg($i, 24) }}<b>{{ $n }}</b><small>{{ $t }}</small></a></li>@endforeach</ul>
<h2 class="gap">Everything on the website</h2>@endif
<ul class="tiles{{ $quick ? '' : ' gap' }}">
<li><a href="{{ route('website.enquiries') }}">{{ Icons::svg('inbox', 24) }}<b>Enquiries</b><small>Messages and demo requests sent from the website.</small></a></li>
@foreach ($is['types'] ?? [] as $t)<li><a href="{{ route('website.type', $t['key']) }}">{{ Icons::svg($t['icon'] ?? 'file-text', 24) }}<b>{{ $t['many'] }}</b><small>{{ $t['intro'] ?? '' }}</small></a></li>@endforeach
@if ($own)<li><a href="{{ route('website.settings') }}">{{ Icons::svg('settings', 24) }}<b>Settings</b><small>Contact details, company story, home page words and social media.</small></a></li>
<li><a href="{{ route('website.connection') }}">{{ Icons::svg('key-round', 24) }}<b>Connection</b><small>The code that lets this console change the website.</small></a></li>@endif
</ul>
<p class="small soft gap">What each school is charged stays private in Billing. It is never sent to the website.</p>
@endsection
