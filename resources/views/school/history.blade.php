@extends('school.layout')
@section('page')
<div class="box">@if ($events->isEmpty())<p>Nothing has happened yet.</p>@else @include('partials.log', ['showSchool' => false])@endif</div>
{{ $events->links() }}
@endsection
