<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Statement</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1f2937;
            font-size: 11px;
            line-height: 1.45;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #d4a643;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 10px;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: #6b7280;
        }
        .title {
            font-size: 24px;
            font-weight: bold;
            color: #111827;
            margin-top: 8px;
        }
        .subtitle {
            font-size: 11px;
            color: #4b5563;
            margin-top: 6px;
        }
        .meta-table, .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .section {
            margin-top: 20px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: #7c5a15;
            margin-bottom: 10px;
        }
        .kpi-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin: 0 -8px;
        }
        .kpi-cell {
            border: 1px solid #e5e7eb;
            background: #f8fafc;
            padding: 10px 12px;
            width: 25%;
        }
        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: #6b7280;
        }
        .kpi-value {
            font-size: 16px;
            font-weight: bold;
            color: #111827;
            margin-top: 6px;
        }
        .data-table th {
            background: #111827;
            color: #f9fafb;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            padding: 8px 10px;
            text-align: left;
        }
        .data-table td {
            border-bottom: 1px solid #e5e7eb;
            padding: 8px 10px;
            vertical-align: top;
        }
        .muted {
            color: #6b7280;
        }
        .text-right {
            text-align: right;
        }
        .footer {
            margin-top: 24px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            font-size: 10px;
            color: #6b7280;
        }
    </style>
</head>
<body>
@php
    $currency = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $number = fn ($value, $digits = 2) => number_format((float) $value, $digits, ',', '.');
    $date = fn ($value) => $value ? \Carbon\Carbon::parse($value)->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') : '-';
@endphp

<div class="header">
    <div class="brand">Internal Financial Statement</div>
    <div class="title">{{ $context['company']['legal_name'] }}</div>
    <div class="subtitle">
        Site {{ $context['site']['code'] }} - {{ $context['site']['name'] }} | Periode {{ $context['period']['name'] }}
    </div>
    <table class="meta-table" style="margin-top: 12px;">
        <tr>
            <td width="25%"><strong>Lokasi Site</strong></td>
            <td width="25%">{{ $context['site']['location'] ?? '-' }}</td>
            <td width="25%"><strong>Status Periode</strong></td>
            <td width="25%">{{ strtoupper($context['period']['status']) }}</td>
        </tr>
        <tr>
            <td><strong>Periode Laporan</strong></td>
            <td>{{ $context['period']['start_date'] }} s.d. {{ $context['period']['end_date'] }}</td>
            <td><strong>Dibuat Oleh</strong></td>
            <td>{{ $generated_by }}</td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Executive Summary</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Revenue</div>
                <div class="kpi-value">{{ $currency($summary['revenue'] ?? 0) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Gross Profit</div>
                <div class="kpi-value">{{ $currency($summary['gross_profit'] ?? 0) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Operating Profit</div>
                <div class="kpi-value">{{ $currency($summary['operating_profit'] ?? 0) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Net Profit</div>
                <div class="kpi-value">{{ $currency($summary['net_profit'] ?? 0) }}</div>
            </td>
        </tr>
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Cash Balance</div>
                <div class="kpi-value">{{ $currency($summary['cash_balance'] ?? 0) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Cost per Gram</div>
                <div class="kpi-value">{{ $currency($summary['cost_per_gram'] ?? 0) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Fuel per Gram</div>
                <div class="kpi-value">{{ $number($summary['fuel_liters_per_gram'] ?? 0, 4) }} L</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Runway</div>
                <div class="kpi-value">{{ $number($summary['runway_months'] ?? 0, 2) }} bln</div>
            </td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Laba Rugi</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Pos Laporan</th>
                <th class="text-right">Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pnl as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="text-right">{{ $currency($row['amount']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Cashflow</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Pos Cashflow</th>
                <th class="text-right">Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cashflow as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="text-right">{{ $currency($row['amount']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">KPI dan Efisiensi</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Metrik</th>
                <th class="text-right">Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Produksi</td>
                <td class="text-right">{{ $number($summary['production_grams'] ?? 0, 4) }} gram</td>
            </tr>
            <tr>
                <td>Gross Margin</td>
                <td class="text-right">{{ $number($summary['gross_margin'] ?? 0, 2) }}%</td>
            </tr>
            <tr>
                <td>Operating Margin</td>
                <td class="text-right">{{ $number($summary['operating_margin'] ?? 0, 2) }}%</td>
            </tr>
            <tr>
                <td>Net Margin</td>
                <td class="text-right">{{ $number($summary['net_margin'] ?? 0, 2) }}%</td>
            </tr>
            <tr>
                <td>BEP Produksi</td>
                <td class="text-right">{{ $number($summary['bep_grams'] ?? 0, 4) }} gram</td>
            </tr>
            <tr>
                <td>Operating Ratio</td>
                <td class="text-right">{{ $number($summary['operating_ratio'] ?? 0, 2) }}%</td>
            </tr>
            <tr>
                <td>Bonus Ratio</td>
                <td class="text-right">{{ $number($summary['bonus_ratio'] ?? 0, 2) }}%</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Efisiensi Alat</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Unit</th>
                <th class="text-right">Utilisasi</th>
                <th class="text-right">Downtime</th>
                <th class="text-right">Fuel Cost</th>
                <th class="text-right">Total Cost</th>
            </tr>
        </thead>
        <tbody>
            @forelse (collect($equipmentEfficiency)->take(10) as $item)
                <tr>
                    <td>{{ $item['code'] }} - {{ $item['name'] }}</td>
                    <td class="text-right">{{ $number($item['utilization_rate'] ?? 0, 2) }}%</td>
                    <td class="text-right">{{ $number($item['downtime_rate'] ?? 0, 2) }}%</td>
                    <td class="text-right">{{ $currency($item['fuel_cost'] ?? 0) }}</td>
                    <td class="text-right">{{ $currency($item['total_cost'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="muted">Belum ada data alat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Target dan Variance</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Target</th>
                <th>Band</th>
                <th class="text-right">Target</th>
                <th class="text-right">Aktual</th>
                <th class="text-right">Variance</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($targets as $target)
                <tr>
                    <td>{{ $target['name'] }}</td>
                    <td>{{ strtoupper($target['target_band']) }}</td>
                    <td class="text-right">{{ $number($target['target_value'], 4) }}</td>
                    <td class="text-right">{{ $number($target['actual_value'], 4) }}</td>
                    <td class="text-right">{{ $number($target['variance'], 4) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="muted">Belum ada target aktif yang tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Histori Perubahan Penting</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Aksi</th>
                <th>Deskripsi</th>
                <th>User</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($masterChanges as $change)
                <tr>
                    <td>{{ $change['action'] }}</td>
                    <td>{{ $change['description'] }}</td>
                    <td>{{ $change['user_name'] ?? 'System' }}</td>
                    <td>{{ $date($change['created_at']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="muted">Belum ada histori perubahan untuk ditampilkan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="footer">
    Generated at {{ $date($generated_at) }} by {{ $generated_by }}.
</div>
</body>
</html>
