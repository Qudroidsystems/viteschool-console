@extends('layouts.console')
@section('title', 'Website settings')
@section('content')
<p class="crumb"><a href="{{ route('website') }}">Website</a></p>
<div class="top"><div><h1>Website settings</h1></div></div>
<form method="post" action="{{ route('website.settings.save') }}">@csrf
@foreach ($sections as $s)<section class="box {{ $loop->first ? '' : 'gap' }}"><h2>{{ $s['title'] }}</h2><div class="form wide gap">@foreach ($s['fields'] as $f)@include('website.field', ['f' => ($f['kind'] ?? '') === 'image' ? ['kind' => 'other'] + $f : $f, 'value' => $values[$f['name']] ?? null, 'image' => null])@endforeach</div></section>@endforeach
<div class="end gap"><button class="btn">Save settings</button></div></form>
@endsection
