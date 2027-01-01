@extends('layouts.console')
@section('title', 'Website connection')
@section('content')
<div class="top"><div><h1>{{ $site ? 'Website connection' : 'Connect the website' }}</h1><p>{{ $site ? 'Connected to '.$site->url.'.' : 'Then its pages, apps, news, pricing and enquiries are looked after from here.' }}</p></div></div>
@if (auth()->user()->isOwner())
<div class="box"><ol class="steps" style="margin-top:0;padding:0;list-style:none">
<li><div>Sign in to the website's admin as an owner and open <strong>Settings</strong>.</div></li>
<li><div>Make a <strong>console code</strong> and copy it.</div></li>
<li><div>Paste it here. Keep it private: whoever has it can change the website.</div></li></ol>
<form class="form gap" method="post" action="{{ route('website.connect') }}">@csrf
<div class="fl"><label for="code">{{ $site ? 'New website code' : 'Website code' }}</label><textarea id="code" name="code" required spellcheck="false" autocomplete="off" placeholder="VSW1." @error('code') aria-invalid="true" @enderror>{{ old('code') }}</textarea>@error('code')<span class="err" role="alert">{{ $message }}</span>@enderror</div>
<div class="end"><button class="btn">Connect</button>@if ($site)<a class="btn line" href="{{ route('website') }}">Cancel</a>@endif</div></form></div>
@if ($site)<section class="box gap"><h2>Disconnect</h2><p>The website keeps everything and can still be edited in its own admin.</p><form class="gap" method="post" action="{{ route('website.disconnect') }}">@csrf @method('delete')<button class="btn red" data-sure="Press again to disconnect">Disconnect the website</button></form></section>@endif
@else<div class="box"><p>An owner of the console has to connect it first.</p></div>@endif
@endsection
