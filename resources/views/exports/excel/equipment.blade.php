@php
    $currency = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $number = fn ($value, $digits = 2) => number_format((float) $value, $digits, ',', '.');
@endphp

<table>
    <tr>
        <td colspan="6" style="font-size: 16px; font-weight: bold;">Efisiensi Alat</td>
    </tr>
    <tr>
        <td colspan="6">{{ $context['site']['code'] }} {{ $context['site']['name'] }} - {{ $context['period']['name'] }}</td>
    </tr>
    <tr><td colspan="6"></td></tr>
    <tr>
        <td style="font-weight: bold;">Unit</td>
        <td style="font-weight: bold;">Kategori</td>
        <td style="font-weight: bold;">Utilisasi</td>
        <td style="font-weight: bold;">Downtime</td>
        <td style="font-weight: bold;">Fuel Cost</td>
        <td style="font-weight: bold;">Total Cost</td>
    </tr>
    @foreach ($equipmentEfficiency as $item)
        <tr>
            <td>{{ $item['code'] }} - {{ $item['name'] }}</td>
            <td>{{ $item['category'] }}</td>
            <td>{{ $number($item['utilization_rate'] ?? 0, 2) }}%</td>
            <td>{{ $number($item['downtime_rate'] ?? 0, 2) }}%</td>
            <td>{{ $currency($item['fuel_cost'] ?? 0) }}</td>
            <td>{{ $currency($item['total_cost'] ?? 0) }}</td>
        </tr>
    @endforeach
</table>
