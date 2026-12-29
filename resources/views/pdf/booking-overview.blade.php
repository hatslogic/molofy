<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Booking Confirmed') }}</title>
    <style>
        @page { margin: 22px 30px 18px; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.45; color: #46546a; }
        h1, h2, h3 { margin: 0; font-family: 'DejaVu Serif', serif; font-weight: normal; color: #0c2340; }
        p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 0; vertical-align: top; }
        .page-title { margin-bottom: 8px; font-size: 16px; }
        .card { border: 1px solid #ebe2d2; border-radius: 12px; page-break-inside: avoid; }
        .label { font-size: 8px; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; color: #856314; }
        .muted { color: #5c6678; }

        .hero { margin-bottom: 10px; padding: 14px 22px 16px; text-align: center; }
        .hero .label { margin-bottom: 6px; }
        .hero h2 { margin-bottom: 8px; font-size: 21px; line-height: 1.25; }
        .hero, .panel, .steps { background: #ffffff; }
        .hero .intro { margin: 0 30px 12px; font-size: 11px; }
        .hero strong { color: #0c2340; }
        .ref { width: auto; margin: 0 auto; border-collapse: separate; border: 1.5px dashed #d4a63c; border-radius: 8px; background: #f8efd9; }
        .ref td { padding: 9px 0; vertical-align: middle; line-height: 1; }
        .ref .label { padding-left: 16px; padding-right: 10px; white-space: nowrap; }
        .ref .code { padding-right: 16px; font-family: 'DejaVu Sans Mono', monospace; font-size: 15px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; color: #0c2340; }

        .pass { margin-bottom: 10px; border-left: 5px solid #d4a63c; }
        .pass td { padding: 12px 18px; vertical-align: middle; }
        .pass .qr { width: 108px; padding-right: 0; }
        .pass .qr div { padding: 6px; border: 1px solid #ebe2d2; border-radius: 8px; }
        .pass img { display: block; width: 96px; height: 96px; }
        .pass h3 { margin: 3px 0 10px; font-size: 15px; }
        .pass-list { border-top: 1px dashed #e7c77c; border-bottom: 1px dashed #e7c77c; }
        .pass-list td { padding: 8px 10px 8px 0; vertical-align: top; }
        .pass-list .label { display: block; letter-spacing: 1px; color: #5c6678; }
        .pass-list strong { font-size: 10.5px; color: #0c2340; }

        .panel { padding: 12px 14px 18px; }
        .panel h3 { margin-bottom: 8px; padding-bottom: 7px; border-bottom: 1px solid #ebe2d2; font-size: 13px; }
        .stack { margin-bottom: 10px; }
        .boat td { vertical-align: middle; }
        .boat-photo { width: 230px; padding-right: 16px; }
        .photo { display: block; width: 230px; border-radius: 8px; }
        .badge { display: inline-block; margin-bottom: 5px; padding: 2px 8px; border-radius: 4px; background: #0c2340; font-size: 8px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #e7c77c; }
        .boat-name { margin-bottom: 2px; font-size: 14px; }
        .meta { margin-top: 6px; color: #5c6678; }
        .meta span { color: #856314; }

        .rows td { padding: 5px 0; border-bottom: 1px solid #f3ebe0; }
        .rows tr:last-child td { padding-bottom: 0; border-bottom: 0; }
        .rows .name { width: 24%; padding-right: 8px; color: #5c6678; }
        .rows .value { font-weight: bold; color: #0c2340; }
        .rows .value span { font-weight: normal; color: #5c6678; }
        .rows .amount { text-align: right; white-space: nowrap; }
        .rows small { display: block; font-size: 8.5px; font-weight: normal; color: #5c6678; }
        .totals { margin-top: 4px; border-top: 1px solid #ddd2c0; }
        .total .value { font-size: 11px; }
        .due .value { color: #856314; }

        .steps { padding: 12px 14px 16px; }
        .steps h3 { margin-bottom: 10px; font-size: 13px; }
        .steps td { width: 33.33%; padding-right: 12px; }
        .steps .number { width: 18px; font-family: 'DejaVu Serif', serif; font-size: 15px; color: #856314; }
        .steps strong { display: block; margin: 5px 0 2px; color: #0c2340; }
        .steps p { font-size: 9px; color: #5c6678; }
    </style>
</head>
<body>
    <h1 class="page-title">{{ __('Booking Confirmed') }}</h1>

    <div class="card hero">
        <p class="label">{{ __('Booking Confirmed') }}</p>
        <h2>{{ $thankYou }}</h2>
        <p class="intro">
            {{ $received }} <strong>{{ $experience['name'] }}</strong> {{ $on }} <strong>{{ $longDate }}</strong>.
            {{ $sentTo }} <strong>{{ $email }}</strong>.
        </p>
        <table class="ref">
            <tr>
                <td class="label">{{ __('Booking Reference') }}</td>
                <td class="code">{{ $reference }}</td>
            </tr>
        </table>
    </div>

    <div class="card pass">
        <table>
            <tr>
                @if ($qr)
                    <td class="qr"><div><img src="{{ $qr }}" alt=""></div></td>
                @endif
                <td>
                    <p class="label">{{ __('Boarding Pass') }}</p>
                    <h3>{{ __('Show this QR code when you board') }}</h3>
                    <table class="pass-list">
                        <tr>
                            @foreach ($pass as $label => $value)
                                <td><span class="label">{{ $label }}</span><strong>{{ $value }}</strong></td>
                            @endforeach
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="card panel stack">
        <h3>{{ __('Selected Boat') }}</h3>
        <table class="boat">
            <tr>
                @if ($image)
                    <td class="boat-photo"><img class="photo" src="{{ $image }}" alt=""></td>
                @endif
                <td>
                    @if ($experience['typeLabel'])
                        <span class="badge">{{ $experience['typeLabel'] }}</span>
                    @endif
                    <p class="boat-name">{{ $experience['name'] }}</p>
                    <p class="muted">{{ $experience['headline'] }}</p>
                    <p class="meta"><span>&#9679;</span> {{ $experience['departure'] }}</p>
                    <p class="meta"><span>&#9679;</span> {{ $vessel }}</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="card panel stack">
        <h3>{{ __('Booking Details') }}</h3>
        <table class="rows">
            @foreach ($details as $label => [$value, $note])
                <tr>
                    <td class="name">{{ $label }}</td>
                    <td class="value">{{ $value }} @if ($note)<span>{{ $note }}</span>@endif</td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="card panel stack">
        <h3>{{ __('Contact Details') }}</h3>
        <table class="rows">
            @foreach ($contact as $label => $value)
                <tr>
                    <td class="name">{{ $label }}</td>
                    <td class="value">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="card panel stack">
        <h3>{{ __('Price Overview') }}</h3>
        <table class="rows">
            @foreach ($prices as $line)
                <tr>
                    <td class="value">{{ $line['label'] }}<small>{{ $line['detail'] }}</small></td>
                    <td class="value amount">{{ $line['amount'] }}</td>
                </tr>
            @endforeach
        </table>
        <table class="rows totals">
            @foreach ($totals as [$label, $amount, $style])
                <tr class="{{ $style }}">
                    <td class="value">{{ $label }}</td>
                    <td class="value amount">{{ $amount }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="card steps">
        <h3>{{ __('What Happens Next?') }}</h3>
        <table>
            <tr>
                @foreach ($steps as $title => $text)
                    <td>
                        <div class="number">{{ $loop->iteration }}.</div>
                        <strong>{{ $title }}</strong>
                        <p>{{ $text }}</p>
                    </td>
                @endforeach
            </tr>
        </table>
    </div>
</body>
</html>
