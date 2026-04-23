@php
    $currency = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $number = fn ($value, $digits = 2) => number_format((float) $value, $digits, ',', '.');
@endphp

<table>
    <tr>
        <td colspan="4" style="font-size: 16px; font-weight: bold;">KPI dan Target</td>
    </tr>
    <tr>
        <td colspan="4">{{ $context['site']['code'] }} {{ $context['site']['name'] }} - {{ $context['period']['name'] }}</td>
    </tr>
    <tr><td colspan="4"></td></tr>
    <tr>
        <td style="font-weight: bold;">Metrik</td>
        <td style="font-weight: bold;">Nilai</td>
        <td style="font-weight: bold;">Metrik</td>
        <td style="font-weight: bold;">Nilai</td>
    </tr>
    <tr><td>Produksi</td><td>{{ $number($summary['production_grams'] ?? 0, 4) }} gram</td><td>Cost per Gram</td><td>{{ $currency($summary['cost_per_gram'] ?? 0) }}</td></tr>
    <tr><td>COGS per Gram</td><td>{{ $currency($summary['cogs_per_gram'] ?? 0) }}</td><td>OPEX per Gram</td><td>{{ $currency($summary['opex_per_gram'] ?? 0) }}</td></tr>
    <tr><td>Fuel per Gram</td><td>{{ $number($summary['fuel_liters_per_gram'] ?? 0, 4) }} L</td><td>Fuel Cost per Gram</td><td>{{ $currency($summary['fuel_cost_per_gram'] ?? 0) }}</td></tr>
    <tr><td>BEP Gram</td><td>{{ $number($summary['bep_grams'] ?? 0, 4) }}</td><td>Burn Rate</td><td>{{ $currency($summary['burn_rate'] ?? 0) }}</td></tr>
    <tr><td>Runway</td><td>{{ $number($summary['runway_months'] ?? 0, 2) }} bulan</td><td>ROI</td><td>{{ $number($summary['roi'] ?? 0, 2) }}%</td></tr>
    <tr><td colspan="4"></td></tr>
    <tr>
        <td style="font-weight: bold;">Target</td>
        <td style="font-weight: bold;">Target</td>
        <td style="font-weight: bold;">Aktual</td>
        <td style="font-weight: bold;">Variance</td>
    </tr>
    @foreach ($targets as $target)
        <tr>
            <td>{{ $target['name'] }}</td>
            <td>{{ $number($target['target_value'], 4) }}</td>
            <td>{{ $number($target['actual_value'], 4) }}</td>
            <td>{{ $number($target['variance'], 4) }}</td>
        </tr>
    @endforeach
</table>
