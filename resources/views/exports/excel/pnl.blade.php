@php
    $currency = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
@endphp

<table>
    <tr>
        <td colspan="2" style="font-size: 16px; font-weight: bold;">Laporan Laba Rugi</td>
    </tr>
    <tr>
        <td colspan="2">{{ $context['site']['code'] }} {{ $context['site']['name'] }} - {{ $context['period']['name'] }}</td>
    </tr>
    <tr><td colspan="2"></td></tr>
    <tr>
        <td style="font-weight: bold;">Pos Laporan</td>
        <td style="font-weight: bold;">Nilai</td>
    </tr>
    @foreach ($pnl as $row)
        <tr>
            <td>{{ $row['label'] }}</td>
            <td>{{ $currency($row['amount']) }}</td>
        </tr>
    @endforeach
</table>
