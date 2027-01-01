@php
    use App\Support\Calculator;
    $org = config('seo.organization');
    $from = $estimate['has_from'] ? 'no ' : '';
@endphp
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="utf-8">
    <title>Darbu izmaksu aprēķins | {{ $org['name'] }}</title>
    <style>
        @page { margin: 36px 42px 54px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; line-height: 1.4; color: #12261f; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: middle; }
        .head .contacts { text-align: right; color: #56665f; }
        h1 { font-size: 18px; margin: 18px 0 2px; color: #06402b; }
        .muted { color: #56665f; }
        .lines { margin-top: 14px; }
        .lines thead th { background: #06402b; color: #fff; padding: 6px 5px; text-align: left; }
        .lines td { border-bottom: 1px solid #dfe8e3; padding: 5px; vertical-align: top; }
        .lines tr { page-break-inside: avoid; }
        .lines .category td { background: #f2f6f3; font-weight: bold; }
        .lines .num { text-align: right; white-space: nowrap; }
        .totals { width: 260px; margin: 14px 0 0 auto; }
        .totals td { padding: 4px 5px; }
        .totals .num { text-align: right; white-space: nowrap; }
        .totals .main td { border-top: 2px solid #06402b; font-size: 12px; font-weight: bold; }
        .note { margin-top: 20px; padding: 10px 12px; background: #f7faf7; color: #56665f; }
    </style>
</head>
<body>
    <table class="head"><tr>
        <td><img src="{{ $logo }}" alt="" style="height: 52px"></td>
        <td class="contacts">
            <strong>{{ $org['name'] }}</strong><br>
            Tālr. +371 28 842 265<br>
            {{ $org['email'] }}<br>
            {{ config('seo.host') }}
        </td>
    </tr></table>

    <h1>Darbu izmaksu aprēķins</h1>
    <div class="muted">Sagatavots {{ now()->format('d.m.Y') }} · {{ $settings['vat_note'] }}</div>

    <table class="lines">
        <thead><tr>
            <th style="width: 34px">Nr.</th>
            <th>Darbs</th>
            <th style="width: 28px">Mat.</th>
            <th class="num" style="width: 74px">Apjoms</th>
            <th class="num" style="width: 76px">Cena</th>
            <th class="num" style="width: 82px">Summa</th>
        </tr></thead>
        <tbody>
            @php $category = null; @endphp
            @foreach ([...$estimate['lines'], ...$estimate['on_request']] as $line)
                @if ($line['category'] !== $category)
                    @php $category = $line['category']; @endphp
                    <tr class="category"><td colspan="6">{{ $category }}</td></tr>
                @endif
                <tr>
                    <td>{{ $line['code'] }}</td>
                    <td>{{ $line['title'] }}</td>
                    <td>{{ $line['materials'] ?? '—' }}</td>
                    <td class="num">{{ Calculator::quantity($line['quantity']) }} {{ $line['unit'] }}</td>
                    @if ($line['sum'] !== null)
                        <td class="num">{{ $line['price_type'] === 'from' ? 'no ' : '' }}{{ Calculator::money($line['price']) }}</td>
                        <td class="num">{{ $line['price_type'] === 'from' ? 'no ' : '' }}{{ Calculator::money($line['sum']) }}</td>
                    @else
                        <td class="num muted" colspan="2">{{ $line['price_note'] ?: 'pēc tāmes' }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr class="{{ $withVat ? '' : 'main' }}"><td>Kopā bez PVN</td><td class="num">{{ $from }}{{ Calculator::money($estimate['net']) }}</td></tr>
        @if ($withVat)
            <tr><td>PVN {{ Calculator::quantity($settings['vat_rate']) }}%</td><td class="num">{{ Calculator::money($estimate['vat']) }}</td></tr>
            <tr class="main"><td>Kopā ar PVN</td><td class="num">{{ $from }}{{ Calculator::money($estimate['gross']) }}</td></tr>
        @endif
    </table>

    <div class="note">
        <strong>bez</strong> — cena bez materiāliem (tikai darbs), <strong>ar</strong> — cena ar materiāliem.<br>
        {{ $settings['disclaimer'] }}
    </div>
</body>
</html>
