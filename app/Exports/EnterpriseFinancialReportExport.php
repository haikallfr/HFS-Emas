<?php

namespace App\Exports;

use App\Exports\Sheets\BladeViewSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EnterpriseFinancialReportExport implements WithMultipleSheets
{
    public function __construct(
        protected array $payload,
    ) {
    }

    public function sheets(): array
    {
        return [
            new BladeViewSheet('Executive Summary', 'exports.excel.summary', $this->payload),
            new BladeViewSheet('Laba Rugi', 'exports.excel.pnl', $this->payload),
            new BladeViewSheet('Cashflow', 'exports.excel.cashflow', $this->payload),
            new BladeViewSheet('KPI', 'exports.excel.kpi', $this->payload),
            new BladeViewSheet('Efisiensi Alat', 'exports.excel.equipment', $this->payload),
        ];
    }
}
