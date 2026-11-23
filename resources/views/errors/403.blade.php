@extends('layouts.auth')

@section('title', 'Access unavailable')

@section('content')
    <h1>Access unavailable</h1>
    <p class="mt-3 text-sm leading-6 text-stone-600">This page is outside the workspaces available to your account.</p>
    <div class="mt-5 flex flex-wrap gap-3">
        <a class="primary-action" href="{{ auth()->check() ? route('account') : route('login') }}">{{ auth()->check() ? 'Your account' : 'Staff sign-in' }}</a>
        <a class="secondary-action" href="{{ url('/counter') }}">Open repair counter</a>
    </div>
@endsection
