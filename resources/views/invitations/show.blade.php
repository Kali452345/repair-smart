@extends('layouts.auth')

@section('title', 'Shop invitation')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Shop invitation</h1>
    <p class="mt-2 text-sm leading-6 text-stone-600">
        You have been invited to {{ $shop->name }} as an
        <span class="font-medium text-stone-900">{{ $invitation->role === \App\Enums\MembershipRole::Owner ? 'owner' : 'front-desk team member' }}</span>.
    </p>

    <dl class="mt-6 space-y-3 text-sm">
        <div>
            <dt class="font-medium text-stone-500">Shop</dt>
            <dd class="mt-0.5 text-stone-900">{{ $shop->name }}</dd>
        </div>
        <div>
            <dt class="font-medium text-stone-500">Invited email</dt>
            <dd class="mt-0.5 break-all text-stone-900">{{ $invitation->email }}</dd>
        </div>
        <div>
            <dt class="font-medium text-stone-500">Expires</dt>
            <dd class="mt-0.5 text-stone-900">{{ $invitation->expires_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}</dd>
        </div>
    </dl>

    @if ($errors->any())
        <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($existingUser && $canRedeem)
        <form method="POST" action="{{ route('invite.redeem', ['token' => request()->route('token')]) }}" class="mt-6">
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
            >
                Accept invitation
            </button>
        </form>
    @elseif ($existingUser && $authenticatedUser)
        <div class="mt-6 rounded-md border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">
            You are signed in as {{ $authenticatedUser->email }}. Sign out and sign in as {{ $invitation->email }} to accept this invitation.
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-stone-300 bg-white px-5 text-sm font-semibold text-stone-800 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
            >
                Sign out
            </button>
        </form>
    @elseif ($existingUser)
        <p class="mt-6 text-sm leading-6 text-stone-600">
            Sign in with the invited email address to accept this invitation.
        </p>

        <form method="POST" action="{{ route('invite.authenticate', ['token' => request()->route('token')]) }}" class="mt-4">
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
            >
                Sign in to accept
            </button>
        </form>
    @else
        <p class="mt-6 text-sm leading-6 text-stone-600">
            Create your account for {{ $invitation->email }}. Use at least 12 characters for the password.
        </p>

        <form method="POST" action="{{ route('invite.redeem', ['token' => request()->route('token')]) }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-stone-700">Your name</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    autocomplete="name"
                    required
                    autofocus
                    class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-stone-700">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
                >
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-stone-700">Confirm password</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
                >
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
            >
                Create account and accept
            </button>
        </form>
    @endif
@endsection
