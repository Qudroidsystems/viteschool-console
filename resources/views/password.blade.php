@extends('layouts.console')
@section('title', 'Change password')
@section('content')
<div class="top"><h1>Change password</h1></div>
<div class="box"><form class="form" method="post">@csrf
<div class="fl"><label for="c">Present password</label><input id="c" name="current_password" type="password" required autocomplete="current-password">@error('current_password')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="p">New password</label><input id="p" name="password" type="password" required autocomplete="new-password"><span class="help">At least 10 characters.</span>@error('password')<span class="err">{{ $message }}</span>@enderror</div>
<div class="fl"><label for="p2">New password again</label><input id="p2" name="password_confirmation" type="password" required autocomplete="new-password"></div>
<div><button class="btn">Change it</button></div></form></div>
@endsection
