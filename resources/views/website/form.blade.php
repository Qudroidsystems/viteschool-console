@extends('layouts.console')
@use('App\Support\Icons')
@php $new = $record['id'] === null; $name = $new ? 'Add '.$type['one'] : (filled($record['title'] ?? null) ? $record['title'] : 'Untitled'); @endphp
@section('title', $name)
@section('content')
<p class="crumb"><a href="{{ route('website') }}">Website</a> / <a href="{{ route('website.type', $type['key']) }}">{{ $type['many'] }}</a></p>
<div class="top"><div><h1>{{ $name }}</h1>@unless ($new)<p><span class="state"><span class="dot {{ $record['on'] ? 'online' : '' }}"></span>{{ $record['on'] ? 'Shown on the website' : 'Hidden from the website' }}</span></p>@endunless</div>
@if (! $new && $record['on'] && ($record['public_url'] ?? null))<div class="end"><a class="btn line" href="{{ $record['public_url'] }}" target="_blank" rel="noopener">{{ Icons::svg('external-link', 19) }}See it on the website</a></div>@endif</div>
<div class="box"><form class="form wide" method="post" enctype="multipart/form-data" action="{{ $new ? route('website.store', $type['key']) : route('website.save', [$type['key'], $record['id']]) }}">@csrf
@unless ($new)<input type="hidden" name="title" value="{{ $record['title'] ?? '' }}"><input type="hidden" name="seen" value="{{ session('changed') ? ($record['updated_at'] ?? '') : old('seen', $record['updated_at'] ?? '') }}">@endunless
@foreach ($type['fields'] as $f)@include('website.field', ['value' => $record['values'][$f['name']] ?? null, 'image' => $record['images'][$f['name']] ?? null])@endforeach
<div class="end full"><button class="btn">Save</button><a class="btn line" href="{{ route('website.type', $type['key']) }}">Cancel</a></div></form></div>
@if (! $new && auth()->user()->isOwner() && ($type['can_delete'] ?? false))<section class="box gap"><h2>Delete</h2><p>It goes from the website for good. To take it off for now, hide it instead.</p><form class="gap" method="post" action="{{ route('website.destroy', [$type['key'], $record['id']]) }}">@csrf @method('delete')<button class="btn red" data-sure="Press again to delete it">Delete this {{ $type['one'] }}</button></form></section>@endif
@endsection
