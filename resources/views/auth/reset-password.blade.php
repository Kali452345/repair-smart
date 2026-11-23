@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Choose a new password</h1>
    <p id="reset-password-requirements" class="mt-2 text-sm leading-6 text-stone-600">
        Use at least 12 characters that you do not reuse elsewhere.
    </p>

    @if ($errors->any())
        <div id="reset-password-errors" role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-stone-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                inputmode="email"
                autocapitalize="none"
                spellcheck="false"
                enterkeyhint="next"
                value="{{ old('email', request()->query('email')) }}"
                autocomplete="username"
                required
                @if ($errors->has('email')) aria-invalid="true" aria-describedby="reset-password-errors" @endif
                class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
            >
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-stone-700">New password</label>
            <input
                id="password"
                name="password"
                type="password"
                minlength="12"
                enterkeyhint="next"
                autocomplete="new-password"
                required
                aria-describedby="reset-password-requirements{{ $errors->has('password') ? ' reset-password-errors' : '' }}"
                @if ($errors->has('password')) aria-invalid="true" @endif
                class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
            >
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-stone-700">Confirm new password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                minlength="12"
                enterkeyhint="go"
                autocomplete="new-password"
                required
                aria-describedby="reset-password-requirements{{ $errors->has('password') ? ' reset-password-errors' : '' }}"
                @if ($errors->has('password')) aria-invalid="true" @endif
                class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
            >
        </div>

        <button
            type="submit"
            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
        >
            Save new password
        </button>
    </form>
@endsection
