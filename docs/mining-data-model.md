# Struktur Data dan Relasi Utama

## 1. Prinsip Desain Data

Sistem ini memakai tiga lapisan data:

1. master data efektif tanggal
2. transaksi sumber harian dan bulanan
3. fakta kalkulasi dan snapshot laporan

Tujuan pemisahan ini:

- perubahan master tidak merusak histori
- perhitungan periodik bisa direkonstruksi
- laporan dapat ditelusuri sampai level data sumber

## 2. Entity Utama

### 2.1 Organisasi dan Scope

- `companies`
- `sites`
- `site_areas`
- `accounting_periods`
- `currencies`

### 2.2 Users dan Security

- `users`
- `roles`
- `permissions`
- `role_permissions`
- `user_site_scopes`

### 2.3 Master Data Bertanggal Efektif

- `reference_price_headers`
- `reference_price_versions`
- `position_headers`
- `position_salary_versions`
- `equipment_headers`
- `equipment_profile_versions`
- `bonus_scheme_headers`
- `bonus_scheme_versions`
- `target_parameter_headers`
- `target_parameter_versions`

Header menyimpan identitas tetap.
Version menyimpan nilai yang berlaku pada rentang tanggal.

### 2.4 Master Pendukung

- `cost_categories`
- `vendors`
- `fuel_types`
- `chemicals`
- `loan_facilities`
- `site_bank_accounts`
- `reason_codes`
- `approval_matrix_rules`

### 2.5 Transaksi Harian

- `daily_operation_headers`
- `daily_production_entries`
- `daily_equipment_usage_entries`
- `daily_fuel_entries`
- `daily_expense_entries`
- `maintenance_events`
- `sparepart_events`
- `fuel_stock_transactions`
- `gold_sales`
- `production_loss_events`
- `daily_notes`

### 2.6 Transaksi Bulanan / Closing

- `monthly_payroll_runs`
- `monthly_payroll_lines`
- `monthly_overhead_entries`
- `monthly_tax_entries`
- `monthly_depreciation_entries`
- `monthly_amortization_entries`
- `monthly_interest_entries`
- `monthly_installment_entries`
- `monthly_bonus_entries`
- `stock_adjustments`
- `production_adjustments`
- `period_closings`
- `period_locks`

### 2.7 Audit, Approval, dan Change Control

- `audit_logs`
- `override_logs`
- `approval_requests`
- `approval_steps`
- `change_batches`
- `soft_delete_logs`

### 2.8 Fact Tables dan Reporting Layer

- `fact_daily_site_finance`
- `fact_daily_equipment_cost`
- `fact_monthly_site_finance`
- `fact_monthly_equipment_efficiency`
- `fact_monthly_payroll`
- `fact_monthly_bonus`
- `report_snapshots`

## 3. Relasi Utama

### 3.1 Company dan Site

- satu company punya banyak site
- satu site punya banyak area kerja
- satu site punya banyak alat
- satu site punya banyak period

### 3.2 Period

- satu period terkait dengan satu site
- semua transaksi harian dan bulanan harus terhubung ke period
- period menentukan status draft, reviewed, approved, closed, locked

### 3.3 Equipment

- satu equipment header punya banyak equipment profile versions
- satu equipment bisa muncul pada banyak transaksi harian
- satu equipment menghasilkan banyak fakta efisiensi

### 3.4 Position dan Salary

- satu position header punya banyak salary versions
- payroll bulanan memilih salary version aktif sesuai tanggal efektif

### 3.5 Reference Price

- harga emas dan BBM memakai header dan version
- transaksi menyimpan reference version yang dipakai
- jika di-override, transaksi menyimpan override value dan reason

## 4. Pola Effective-Dated Master

Setiap master sensitif memakai pola berikut:

- `header_id`
- `effective_from`
- `effective_to`
- `is_current`
- `change_reason`
- `changed_by`
- `approved_by`
- `approved_at`

Aturan:

- tidak boleh ada dua version overlap untuk header yang sama
- transaksi tidak menghitung ulang histori memakai version baru
- transaksi menyimpan snapshot nilai master yang dipakai saat posting

Contoh untuk gaji operator:

`position_headers`

- id
- code
- name
- labor_class
- is_active

`position_salary_versions`

- id
- position_header_id
- default_headcount
- basic_salary
- allowance
- direct_or_overhead
- effective_from
- effective_to
- change_reason
- approved_by

## 5. Struktur Transaksi Harian

### 5.1 daily_operation_headers

Field minimum:

- id
- site_id
- accounting_period_id
- operation_date
- status
- prepared_by
- reviewed_by
- approved_by
- notes

Fungsi:

- menjadi parent untuk seluruh input harian satu site per tanggal

### 5.2 daily_production_entries

- daily_operation_header_id
- production_grams
- gold_price_reference_version_id
- gold_price_override
- pricing_source
- production_loss_grams
- note

### 5.3 daily_equipment_usage_entries

- daily_operation_header_id
- equipment_header_id
- equipment_profile_version_id
- working_hours
- downtime_hours
- effective_hours
- note

### 5.4 daily_fuel_entries

- daily_operation_header_id
- equipment_header_id nullable jika total harian
- fuel_type_id
- liters_actual nullable
- liters_default
- fuel_price_reference_version_id
- price_override
- source_type: default or actual
- override_reason_code_id nullable

### 5.5 daily_expense_entries

- daily_operation_header_id
- cost_category_id
- vendor_id nullable
- amount
- description
- cashflow_class
- pnl_class
- note

## 6. Struktur Closing Bulanan

### 6.1 monthly_payroll_runs

- site_id
- accounting_period_id
- status
- total_direct_labor
- total_overhead_labor
- total_payroll
- prepared_by
- approved_by

### 6.2 monthly_payroll_lines

- monthly_payroll_run_id
- position_header_id
- salary_version_id
- actual_headcount
- actual_basic_salary
- actual_allowance
- adjustment_amount
- direct_or_overhead

### 6.3 monthly_overhead_entries

- site_id
- accounting_period_id
- cost_category_id
- amount
- note

### 6.4 monthly_tax_entries

- site_id
- accounting_period_id
- tax_type
- amount
- note

### 6.5 monthly_bonus_entries

- site_id
- accounting_period_id
- bonus_scheme_header_id
- bonus_scheme_version_id
- basis_value
- calculated_bonus
- adjusted_bonus
- approved_bonus

## 7. Fact Tables

Fact tables berguna untuk dashboard dan laporan cepat.

### 7.1 fact_daily_site_finance

Berisi agregasi harian per site:

- production_grams
- revenue
- fuel_cost
- maintenance_cost
- sparepart_cost
- direct_labor_cost
- overhead_cost
- total_cost
- gross_profit
- operating_profit
- net_profit
- liters_per_gram
- fuel_cost_per_gram

### 7.2 fact_monthly_site_finance

Berisi agregasi bulanan final:

- revenue
- COGS
- gross_profit
- OPEX
- operating_profit
- non_operating_expense
- tax
- net_profit
- cost_per_gram
- burn_rate
- runway

### 7.3 fact_monthly_equipment_efficiency

- total_working_hours
- total_downtime
- utilization_rate
- fuel_liters
- fuel_cost
- maintenance_cost
- sparepart_cost
- total_equipment_cost

## 8. Snapshot Laporan

Untuk menjaga konsistensi laporan setelah closing:

- saat period ditutup, sistem menyimpan snapshot
- snapshot memuat nilai final yang dipakai owner dan auditor
- perubahan setelah close harus melalui reopen period

Entity:

- `report_snapshots`
  - site_id
  - period_id
  - report_type
  - generated_at
  - generated_by
  - payload_json

## 9. Field Audit Wajib

Entity sensitif minimal harus punya:

- `created_at`
- `created_by`
- `updated_at`
- `updated_by`
- `deleted_at`
- `deleted_by`
- `approved_at`
- `approved_by`
- `status`
- `change_reason`

## 10. Struktur Kunci untuk Override

Setiap override harus menyimpan:

- default_value
- override_value
- final_value_used
- override_reason_code
- override_note
- override_by
- override_at

Contoh pemakaian:

- harga emas harian diubah
- BBM aktual berbeda dari hitungan standar
- maintenance aktual lebih tinggi dari standar

## 11. Struktur untuk Approval

`approval_requests`

- module_name
- entity_type
- entity_id
- request_type
- requested_by
- current_step
- status

`approval_steps`

- approval_request_id
- sequence_no
- approver_role
- approver_user_id nullable
- decision
- decision_note
- decided_at

## 12. Struktur untuk Soft Delete dan Reversal

Untuk data transaksi finansial:

- lebih baik gunakan `void` atau `reversal`
- data asli tidak hilang
- reversal mereferensikan record asal

Field tambahan:

- `voided_at`
- `voided_by`
- `void_reason`
- `reversal_of_id`
