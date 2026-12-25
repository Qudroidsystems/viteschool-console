@extends('layouts.console')
@section('title', 'People')
@section('content')
<div class="top"><div><h1>People</h1><p>Who can sign in to this console.</p></div><a class="btn" href="{{ route('people.create') }}">Add person</a></div>
<div class="tw"><table class="rows"><thead><tr><th>Name</th><th>May do</th><th>Last signed in</th></tr></thead><tbody>
@foreach ($people as $p)<tr><td><a class="who" href="{{ route('people.edit', $p) }}"><span><b>{{ $p->name }}</b><small>{{ $p->email }}</small></span></a></td><td data-l="May do">{{ $p->is_active ? \App\Models\User::ROLES[$p->role] ?? $p->role : 'No access' }}</td><td data-l="Last signed in">{{ $p->last_login_at ? $p->last_login_at->diffForHumans() : 'Never' }}</td></tr>@endforeach</tbody></table></div>
@endsection
