<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Booking Confirmed') }}</title>
    <style>
        @page { margin: 32px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0c2340; }
        h1 { font-size: 20px; margin: 0 0 8px; }
        h2 { font-size: 14px; margin: 16px 0 6px; padding-bottom: 4px; border-bottom: 2px solid #c9a24a; }
        p { margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 0; vertical-align: top; }
        td.label { width: 34%; font-weight: bold; padding-right: 12px; }
        .section { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>{{ __('Booking Confirmed') }}</h1>
    @foreach ($intro as $line)
        <p>{{ $line }}</p>
    @endforeach
    <p><strong>{{ __('Booking Reference') }}:</strong> {{ $reference }}</p>

    <div class="section">
        <h2>{{ __('Boarding Pass') }}</h2>
        <table>
            <tr>
                @if ($qr)
                    <td style="width: 150px;"><img src="{{ $qr }}" width="140" height="140" alt=""></td>
                @endif
                <td>
                    <p><strong>{{ __('Show this QR code when you board') }}</strong></p>
                    <table>
                        @foreach ($pass as $label => $value)
                            <tr><td class="label">{{ $label }}</td><td>{{ $value }}</td></tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Selected Boat') }}</h2>
        @if ($experience['typeLabel'])
            <p>{{ $experience['typeLabel'] }}</p>
        @endif
        <p><strong>{{ $experience['name'] }}</strong></p>
        <p>{{ $experience['headline'] }}</p>
        <p>{{ $experience['departure'] }}</p>
        <p>{{ $vessel }}</p>
    </div>

    @foreach ($sections as $title => $fields)
        <div class="section">
            <h2>{{ $title }}</h2>
            <table>
                @foreach ($fields as $label => $value)
                    <tr><td class="label">{{ $label }}</td><td>{{ $value }}</td></tr>
                @endforeach
            </table>
        </div>
    @endforeach
</body>
</html>
