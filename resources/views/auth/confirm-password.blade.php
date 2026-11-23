@extends('layouts.auth')

@section('title', 'Confirm your password')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Confirm your password</h1>
    <p class="mt-2 text-sm leading-6 text-stone-600">
        Enter your current password to continue.
    </p>

    @if ($errors->any())
        <div id="confirm-password-errors" role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-stone-700">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                autofocus
                @if ($errors->any()) aria-invalid="true" aria-describedby="confirm-password-errors" @endif
                class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
            >
        </div>

        <button
            type="submit"
            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
        >
            Confirm password
        </button>
    </form>
@endsection
