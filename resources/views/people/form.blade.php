@extends('layouts.console')
@php $new = ! $person->exists; @endphp
@section('title', $new ? 'Add person' : $person->name)
@section('content')
<div class="top"><h1>{{ $new ? 'Add person' : $person->name }}</h1></div>
<div class="box"><form class="form" method="post" action="{{ $new ? route('people.store') : route('people.update', $person) }}">@csrf @unless ($new)@method('put')@endunless
<div class="fl"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $person->name) }}" required maxlength="120">@error('name')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $person->email) }}" required autocomplete="off">@error('email')<span class="err">{{ $message }}</span>@enderror</div>
<fieldset style="border:0;padding:0;margin:0"><legend class="lab" style="padding:0">May do</legend>@foreach (\App\Models\User::ROLES as $k => $n)<label class="check"><input type="radio" name="role" value="{{ $k }}" @checked(old('role', $person->role) === $k)>{{ $n }}</label>@endforeach @error('role')<span class="err">{{ $message }}</span>@enderror</fieldset>
<div class="fl"><label for="password">{{ $new ? 'Password' : 'New password' }}</label><input id="password" name="password" type="password" autocomplete="new-password" @if ($new) required @endif><span class="help">At least 10 characters.{{ $new ? '' : ' Leave empty to keep the present one.' }}</span>@error('password')<span class="err">{{ $message }}</span>@enderror</div>
<label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $person->is_active))>Can sign in</label>
<div class="end"><button class="btn">Save</button><a class="btn line" href="{{ route('people') }}">Cancel</a></div></form></div>
@endsection
