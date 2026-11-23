@extends('layouts.auth')

@section('title', 'Your account')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Your account</h1>
    <p class="mt-2 text-sm leading-6 text-stone-600">
        You are signed in to Repair Smart.
    </p>

    @if (session('account_destination_notice'))
        <p role="status" class="mt-3 rounded-md border border-teal-100 bg-teal-50 p-3 text-sm text-teal-900">{{ session('account_destination_notice') }}</p>
    @endif

    <dl class="mt-6 space-y-3 text-sm">
        <div>
            <dt class="font-medium text-stone-500">Name</dt>
            <dd class="mt-0.5 text-stone-900">{{ auth()->user()->name }}</dd>
        </div>
        <div>
            <dt class="font-medium text-stone-500">Email</dt>
            <dd class="mt-0.5 break-all text-stone-900">{{ auth()->user()->email }}</dd>
        </div>
    </dl>

    <div class="mt-8 space-y-3">
        <a href="{{ url('/counter') }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2">Open repair counter</a>
        <p class="text-sm text-stone-600">Open your assigned shops, branches and repair tools.</p>
        @if (auth()->user()->is_platform_admin)
            <a
                href="{{ route('filament.platform.pages.settings') }}"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-teal-700 px-5 text-sm font-semibold text-white transition hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
            >
                Open platform settings
            </a>
        @endif

        @if ($ownerShops->isNotEmpty())
            <div>
                <p class="text-sm font-medium text-stone-500">Your shops</p>
                <ul class="mt-2 space-y-2">
                    @foreach ($ownerShops as $shop)
                        <li>
                            <a
                                href="{{ route('filament.shop.pages.dashboard', ['tenant' => $shop->slug]) }}"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-stone-300 bg-white px-5 text-sm font-semibold text-stone-800 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                            >
                                {{ $shop->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! auth()->user()->is_platform_admin && $ownerShops->isEmpty())
            <p class="rounded-md border border-stone-200 bg-stone-50 px-3 py-2 text-sm text-stone-600">
                No shop administration access is assigned to this account.
            </p>
        @endif
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-8">
        @csrf
        <button
            type="submit"
            class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-stone-300 bg-white px-5 text-sm font-semibold text-stone-800 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
        >
            Sign out
        </button>
    </form>

    <p class="mt-5 text-sm">
        <a href="{{ url('/') }}" class="font-medium text-teal-700 hover:text-teal-900">
            Back to the public site
        </a>
    </p>
@endsection
