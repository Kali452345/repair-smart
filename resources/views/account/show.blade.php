@extends('layouts.auth')

@section('title', 'Your account')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Your account</h1>
    <p class="mt-2 text-sm leading-6 text-stone-600">
        You are signed in to Repair Smart.
    </p>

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
