# Mapping Input ke Output

## 1. Tujuan Dokumen

Dokumen ini memetakan setiap field sumber utama ke laporan, KPI, dan kalkulasi yang dipengaruhi. Tujuannya agar desain input tetap minimal, tetapi pengaruh bisnisnya tetap lengkap dan terkontrol.

## 2. Mapping Harian

| Input Sumber | Wajib/Opsional | Output yang Dipengaruhi |
| --- | --- | --- |
| tanggal | wajib | grouping laporan, period assignment, dashboard harian |
| site | wajib | segmentasi laporan per site |
| produksi emas harian | wajib | revenue, profit, margin, cost per gram, KPI produksi, bonus basis |
| harga emas harian override | opsional | revenue, margin, BEP, forecast |
| jenis harga yang dipakai | opsional | pricing source, audit pricing |
| jam kerja alat | wajib | BBM default, efisiensi alat, utilisasi, biaya alat |
| downtime alat | wajib | downtime rate, utilisasi, KPI alat, alert |
| BBM aktual liter | opsional | biaya BBM, COGS, efisiensi BBM |
| biaya BBM aktual | opsional | COGS, cash out, fuel ratio |
| maintenance aktual | opsional | maintenance cost, COGS, cost alat, cost per gram |
| sparepart aktual | opsional | sparepart cost, COGS, cost alat, cost per gram |
| biaya harian lain | opsional | OPEX atau COGS, operating profit, burn rate, cash out |
| stok BBM masuk | opsional | cash out, saldo stok, costing BBM |
| stok BBM keluar | opsional | saldo stok, costing BBM |
| penjualan emas | opsional | realized revenue, cash in, saldo kas |
| loss produksi | opsional | produksi bersih, revenue, variance target |
| catatan harian | opsional | audit operasional, review harian |

## 3. Mapping Bulanan

| Input Sumber | Wajib/Opsional | Output yang Dipengaruhi |
| --- | --- | --- |
| payroll final per jabatan | wajib | direct labor, overhead labor, payroll ratio, COGS, OPEX |
| jumlah aktual personel | wajib | total payroll, manpower analytics |
| tunjangan tambahan | opsional | payroll total, cost per gram |
| biaya camp | wajib saat closing jika dipakai | OPEX, operating profit |
| biaya keamanan | wajib saat closing jika dipakai | OPEX, operating profit |
| biaya logistik | wajib saat closing jika dipakai | OPEX, operating profit |
| biaya kantor | wajib saat closing jika dipakai | OPEX, operating profit |
| biaya komunikasi | wajib saat closing jika dipakai | OPEX, operating ratio |
| pajak | wajib jika berlaku | net profit, cash out |
| depresiasi | wajib jika diakui | operating or non-operating expense |
| amortisasi | opsional | net profit |
| bunga pinjaman | wajib jika ada | non-operating expense, financing cashflow |
| cicilan pinjaman | wajib jika ada | financing cashflow, saldo kas |
| bonus final | opsional tergantung policy | bonus ratio, net profit, SDM analytics |
| koreksi stok | opsional | cashflow, biaya BBM atau persediaan |
| koreksi produksi | opsional | revenue, KPI produksi, profit |

## 4. Mapping Master Data

| Master Data | Dipakai Oleh | Pengaruh |
| --- | --- | --- |
| harga emas default | produksi harian, penjualan | revenue, margin, BEP |
| harga BBM default | alat dan BBM | biaya BBM, COGS, efisiensi BBM |
| gaji jabatan | payroll | direct labor, overhead labor, payroll ratio |
| konsumsi BBM standar alat | input alat | liter default, biaya BBM, efisiensi |
| jam kerja standar alat | input alat | utilisasi, downtime analysis |
| maintenance standar alat | biaya alat | maintenance cost default |
| sparepart standar alat | biaya alat | sparepart cost default |
| bonus scheme | closing bonus | bonus ratio, net profit |
| target produksi | dashboard KPI | variance, forecast, alerts |
| target cash minimum | dashboard cash | burn rate alert, runway alert |

## 5. Output Utama per Sumber

### 5.1 Dari Produksi

Menghasilkan:

- revenue
- revenue per gram
- gross profit
- gross margin
- net margin
- bonus basis
- target variance

### 5.2 Dari Alat dan BBM

Menghasilkan:

- fuel cost
- liters per gram
- fuel cost per gram
- utilization rate
- downtime rate
- cost alat

### 5.3 Dari Payroll

Menghasilkan:

- direct labor
- overhead labor
- total payroll
- payroll per gram
- payroll ratio terhadap revenue

### 5.4 Dari Overhead

Menghasilkan:

- OPEX
- operating profit
- operating margin
- operating ratio

### 5.5 Dari Pajak dan Bunga

Menghasilkan:

- net profit
- net margin
- financing cashflow

## 6. Field yang Sebaiknya Read-Only

Field berikut sebaiknya tidak bisa diedit manual di form transaksi:

- revenue
- total cost
- COGS
- gross profit
- gross margin
- operating profit
- operating margin
- net profit
- net margin
- cost per gram
- COGS per gram
- operating cost per gram
- BEP gram
- burn rate
- runway

## 7. Field yang Harus Menyimpan Sumber Nilai

Setiap field berikut harus punya indikator source:

- harga emas
- harga BBM
- konsumsi BBM
- maintenance
- sparepart
- bonus final
- payroll adjustment

Pilihan source:

- `master_default`
- `actual_input`
- `manual_override`
- `closing_adjustment`
