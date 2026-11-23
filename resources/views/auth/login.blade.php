@extends('layouts.auth')

@section('title', 'Staff sign-in')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Staff sign-in</h1>
    <p class="mt-2 text-sm leading-6 text-stone-600">
        Use the email and password for your shop account.
    </p>

    @if (session('status'))
        <p role="status" class="mt-4 rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-800">
            {{ session('status') }}
        </p>
    @endif

    @if ($errors->any())
        <div id="login-errors" role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
        @csrf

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
                value="{{ old('email') }}"
                autocomplete="username"
                required
                @if ($errors->any()) aria-invalid="true" aria-describedby="login-errors" @endif
                class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
            >
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-stone-700">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                enterkeyhint="go"
                autocomplete="current-password"
                required
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-errors" @endif
                class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
            >
        </div>

        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-stone-300 text-teal-700 focus:ring-teal-600">
            Remember this device
        </label>

        <button
            type="submit"
            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
        >
            Sign in
        </button>
    </form>

    @if (Route::has('password.request'))
        <p class="mt-5 text-sm">
            <a href="{{ route('password.request') }}" class="font-medium text-teal-700 hover:text-teal-900">
                Forgot your password?
            </a>
        </p>
    @endif
@endsection
