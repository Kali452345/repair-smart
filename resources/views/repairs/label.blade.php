<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Device label · {{ $label['reference'] }}</title>
    @vite(['resources/css/device-label.css', 'resources/js/public.js'])
</head>
<body data-label-format="{{ $format }}">
    <main>
        <header class="screen-only">
            <p class="eyebrow">REPAIR SMART · TECHNICIAN HANDOFF</p>
            <h1>Device label</h1>
            <p>Attach the label to the device. Staff enter the reference in the technician desk after signing in.</p>
            <form method="GET">
                <label>Paper / label size
                    <select name="format" data-label-format-select>
                        @foreach (['58' => '58 mm thermal · 58 × 40 mm', '80' => '80 mm thermal · 80 × 45 mm', '50' => 'Small label · 50 × 30 mm', 'a4' => 'A4 · cut and tape'] as $value => $text)
                            <option value="{{ $value }}" @selected((string) $value === $format)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="secondary" data-label-apply>Apply size</button>
            </form>
        </header>
        <div class="label-stage">
            <article class="device-label" data-device-label aria-label="Device label preview">
                <p class="label-shop">{{ $label['shop_name'] }}</p>
                <p class="label-branch">{{ $label['branch_name'] }}</p>
                <p class="label-reference">{{ $label['reference'] }}</p>
                <p class="label-device">{{ $label['device_summary'] }}</p>
                @if ($label['model_code'])
                    <p class="label-model-code">Model: {{ $label['model_code'] }}</p>
                @endif
                <p class="label-date">Received {{ $label['received_at'] }}</p>
            </article>
        </div>
        <section class="screen-only controls">
            <div class="label-actions">
                <button type="button" data-print-label>Print device label</button>
            </div>
            <div data-label-feedback class="label-feedback">
                <p data-label-overflow-feedback class="label-alert" role="alert" hidden></p>
                <p data-label-copy-feedback class="hint" role="status" hidden></p>
            </div>
            <p class="hint">Use the matching paper size, 100% scale, and turn off browser headers/footers. Your printer controls the final output.{{ $format === 'a4' ? ' Cut along the dashed border.' : '' }}</p>
            <h2>No printer?</h2>
            <p>Write this reference and <strong>{{ $label['branch_name'] }}</strong> on tape or a tag. The technician can type it to open the same repair.</p>
            <label>Repair reference<input id="label-reference" value="{{ $label['reference'] }}" readonly></label>
            <div class="label-actions">
                <button type="button" class="secondary" data-copy-label-reference>Copy reference</button>
                <a class="secondary" href="{{ route('counter.shell', absolute: false) }}">Open repair counter</a>
            </div>
            <noscript><p>Use your browser’s Print menu to print this label.</p></noscript>
        </section>
    </main>
</body>
</html>
