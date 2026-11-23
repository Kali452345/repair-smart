@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    $money = fn (int $amount) => 'GHS '.number_format($amount / 100, 2);
    $quote = $finance['quote'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Repair status — {{ $shop->name }}</title>
    @if ($hasVite)
        @vite(['resources/css/public.css'])
    @endif
</head>
<body class="tracking-page antialiased">
    <main class="customer-repair" style="--shop-brand: {{ $brandColor }}">
        <div class="customer-repair-accent" aria-hidden="true"></div>
        <header class="customer-repair-brand">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="" width="64" height="64">
            @else
                <span class="customer-repair-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($shop->name, 0, 1)) }}</span>
            @endif
            <div><p>Repair status</p><strong>{{ $shop->name }}</strong></div>
            <a href="{{ request()->url() }}" rel="nofollow">Refresh status</a>
        </header>

        <section class="customer-repair-hero">
            <p class="customer-repair-kicker">Repair device</p>
            <h1>{{ $device ?: 'Your device' }}</h1>
            <div class="customer-repair-status">
                <div><p>Current status</p><strong data-public-repair-status>{{ $current['label'] }}</strong></div>
                <p>Updated <time datetime="{{ $current['utc'] }}">{{ $current['local'] }}</time></p>
            </div>
        </section>

        @if ($finance)
            <div class="customer-repair-columns">
                <section class="customer-repair-card">
                    <div class="customer-repair-kicker">{{ $quote ? 'Quote'.($quote['revision'] > 1 ? ' · Revision '.$quote['revision'] : '') : 'Quote' }}</div>
                    @if ($quote)
                        <h2>{{ $money($quote['amount']) }}</h2>
                        <p class="customer-quote-scope">{{ $quote['scope'] }}</p>
                        @if ($quote['state'] === 'pending' && $finance['approved'] !== null)
                            <p class="customer-repair-note">Previously approved {{ $money($finance['approved']) }}. Your balance updates when you accept this quote.</p>
                        @endif
                        @if (session('quote_response'))
                            <p class="customer-repair-note" role="status">{{ session('quote_response') }}</p>
                        @endif
                        @if ($errors->any())
                            <p id="quote-response-error" class="customer-repair-note" role="alert">{{ $errors->first() }}</p>
                        @endif
                        @if ($quote['state'] === 'pending' && ! $finance['closed'])
                            <form method="post" action="{{ request()->url() }}" class="customer-quote-actions">
                                @csrf
                                <input type="hidden" name="quote_id" value="{{ $quote['id'] }}">
                                <details class="customer-response-note" @if (old('note')) open @endif>
                                    <summary>Add a note for the shop</summary>
                                    <label for="quote-response-note">Optional response note</label>
                                    <textarea
                                        id="quote-response-note"
                                        name="note"
                                        rows="2"
                                        maxlength="300"
                                        aria-describedby="quote-note-hint{{ $errors->has('note') ? ' quote-response-error' : '' }}"
                                        @if ($errors->has('note')) aria-invalid="true" @endif
                                    >{{ old('note') }}</textarea>
                                    <p id="quote-note-hint" class="customer-response-note-hint">Up to 300 characters.</p>
                                </details>
                                <button type="submit" name="decision" value="accepted">Accept quote</button>
                                <button type="submit" name="decision" value="declined">Decline quote</button>
                                <p class="customer-quote-hint">Your choice is final once submitted.</p>
                            </form>
                        @else
                            <p class="customer-quote-result">
                                {{ $quote['state'] === 'pending' ? 'Quote closed after collection' : 'Quote '.$quote['state'] }}
                            </p>
                            @if ($quote['response_note'])
                                <p class="customer-repair-note">{{ $quote['response_note'] }}</p>
                            @endif
                        @endif
                    @else
                        <h2>No quote yet</h2>
                    @endif
                </section>
                <section class="customer-repair-card">
                    <div class="customer-repair-kicker">Payment</div>
                    <h2>{{ $finance['outstanding'] === null ? ($quote ? 'Awaiting approval' : 'No quote yet') : ($finance['outstanding'] === 0 ? ($finance['approved'] === 0 ? 'No payment due' : 'Paid in full') : ($finance['received'] > 0 ? 'Part paid' : 'Payment due')) }}</h2>
                    <dl class="customer-repair-amounts">
                        @if ($finance['approved'] !== null)
                            <div><dt>Approved</dt><dd>{{ $money($finance['approved']) }}</dd></div>
                        @endif
                        <div><dt>Received</dt><dd>{{ $money($finance['received']) }}</dd></div>
                        <div><dt>Outstanding</dt><dd>{{ $finance['outstanding'] === null ? ($quote ? 'After approval' : 'Pending quote') : $money($finance['outstanding']) }}</dd></div>
                        @if ($finance['credit'] > 0)
                            <div><dt>Credit</dt><dd>{{ $money($finance['credit']) }}</dd></div>
                        @endif
                    </dl>
                </section>
            </div>
        @endif

        <section class="customer-repair-card">
            <h2>Repair history</h2>
            <ol class="customer-repair-timeline">
                @foreach (array_reverse($events) as $event)
                    <li><strong>{{ $event['label'] }}</strong><time datetime="{{ $event['utc'] }}">{{ $event['local'] }}</time></li>
                @endforeach
            </ol>
        </section>
        <footer>Times shown in {{ config('app.shop_timezone', 'Africa/Accra') }} · Keep this link private</footer>
    </main>
</body>
</html>
