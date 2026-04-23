<?php

namespace Database\Seeders;

use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\BonusSchemeHeader;
use App\Models\Company;
use App\Models\CostCategory;
use App\Models\DailyEquipmentUsageEntry;
use App\Models\DailyExpenseEntry;
use App\Models\DailyFuelEntry;
use App\Models\DailyOperationHeader;
use App\Models\DailyProductionEntry;
use App\Models\EquipmentHeader;
use App\Models\GoldSale;
use App\Models\MaintenanceEvent;
use App\Models\MonthlyBonusEntry;
use App\Models\MonthlyDepreciationEntry;
use App\Models\MonthlyInterestEntry;
use App\Models\MonthlyOverheadEntry;
use App\Models\MonthlyPayrollLine;
use App\Models\MonthlyPayrollRun;
use App\Models\MonthlyTaxEntry;
use App\Models\PositionHeader;
use App\Models\ReferencePriceHeader;
use App\Models\Site;
use App\Models\SparepartEvent;
use App\Models\TargetParameterHeader;
use App\Models\User;
use App\Services\EnterpriseMetricsService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EnterpriseHealthyDatasetSeeder extends Seeder
{
    use WithoutModelEvents;

    protected EnterpriseMetricsService $metrics;

    protected string $timezone = 'Asia/Makassar';

    public function run(): void
    {
        $this->metrics = app(EnterpriseMetricsService::class);

        $now = CarbonImmutable::now($this->timezone);
        $currentMonth = $now->startOfMonth();
        $previousMonth = $currentMonth->subMonthNoOverflow()->startOfMonth();

        $users = $this->seedUsers();
        [$company, $site] = $this->seedOrganization();
        $periods = $this->seedPeriods($site, $previousMonth, $currentMonth);
        $masterData = $this->seedMasterData($site, $users['super_admin'], $previousMonth, $currentMonth);

        $marchTotals = $this->seedOperationalPeriod(
            site: $site,
            period: $periods['previous'],
            users: $users,
            masterData: $masterData,
            config: [
                'production_base' => 23.8,
                'chemical_base' => 1_180_000,
                'logistic_base' => 335_000,
                'office_base' => 155_000,
                'security_base' => 225_000,
                'sale_markup' => 18_000,
                'sale_realization_ratio' => 0.965,
                'bonus_rate' => 0.026,
                'tax_amount' => 52_000_000,
                'depreciation_amount' => 18_500_000,
                'interest_amount' => 6_500_000,
                'installment_amount' => 12_500_000,
                'payroll_adjustments' => [
                    'OPERATOR' => 1_200_000,
                    'HELPER' => 500_000,
                    'MANDOR' => 650_000,
                ],
                'monthly_overheads' => [
                    'CAMP' => 15_500_000,
                    'LOGISTIK' => 8_750_000,
                    'KANTOR' => 3_200_000,
                    'KOMUNIKASI' => 1_850_000,
                    'IZIN' => 2_600_000,
                    'CHEMICAL' => 6_250_000,
                    'CAPEX_SITE' => 25_000_000,
                ],
                'fuel_opening_stock' => 5_500,
                'fuel_purchase_lots' => [
                    ['day' => 1, 'liters' => 4_500, 'price_delta' => -150],
                    ['day' => 9, 'liters' => 4_250, 'price_delta' => 0],
                    ['day' => 17, 'liters' => 4_750, 'price_delta' => 75],
                    ['day' => 25, 'liters' => 4_200, 'price_delta' => 120],
                ],
            ],
        );

        $aprilTotals = $this->seedOperationalPeriod(
            site: $site,
            period: $periods['current'],
            users: $users,
            masterData: $masterData,
            config: [
                'production_base' => 26.4,
                'chemical_base' => 1_265_000,
                'logistic_base' => 365_000,
                'office_base' => 170_000,
                'security_base' => 235_000,
                'sale_markup' => 21_000,
                'sale_realization_ratio' => 0.972,
                'bonus_rate' => 0.030,
                'tax_amount' => 61_000_000,
                'depreciation_amount' => 19_000_000,
                'interest_amount' => 6_400_000,
                'installment_amount' => 11_800_000,
                'payroll_adjustments' => [
                    'OPERATOR' => 1_650_000,
                    'MEKANIK' => 750_000,
                    'MANDOR' => 900_000,
                ],
                'monthly_overheads' => [
                    'CAMP' => 16_250_000,
                    'LOGISTIK' => 9_400_000,
                    'KANTOR' => 3_650_000,
                    'KOMUNIKASI' => 2_050_000,
                    'IZIN' => 2_950_000,
                    'CHEMICAL' => 6_900_000,
                    'CAPEX_SITE' => 18_000_000,
                ],
                'fuel_opening_stock' => 6_250,
                'fuel_purchase_lots' => [
                    ['day' => 1, 'liters' => 4_800, 'price_delta' => -100],
                    ['day' => 8, 'liters' => 4_500, 'price_delta' => 0],
                    ['day' => 15, 'liters' => 4_650, 'price_delta' => 80],
                    ['day' => 22, 'liters' => 4_700, 'price_delta' => 140],
                    ['day' => 28, 'liters' => 4_200, 'price_delta' => 95],
                ],
            ],
        );

        $this->seedAuditLogs($users, $site, $periods, $masterData, $currentMonth, $previousMonth, $marchTotals, $aprilTotals);
        $this->seedReportSnapshots($users['finance'], $periods['previous'], $periods['current']);
    }

    protected function seedUsers(): array
    {
        $roleUsers = [
            'super_admin' => ['email' => 'haikal@local.test', 'name' => 'haikal', 'role' => 'super_admin', 'password' => 'haikal123'],
            'owner' => ['email' => 'owner@local.test', 'name' => 'owner', 'role' => 'owner', 'password' => 'owner123'],
            'director' => ['email' => 'director@local.test', 'name' => 'director', 'role' => 'director', 'password' => 'director123'],
            'finance' => ['email' => 'finance@local.test', 'name' => 'finance', 'role' => 'finance', 'password' => 'finance123'],
            'site_admin' => ['email' => 'siteadmin@local.test', 'name' => 'siteadmin', 'role' => 'site_admin', 'password' => 'siteadmin123'],
            'supervisor' => ['email' => 'supervisor@local.test', 'name' => 'supervisor', 'role' => 'supervisor', 'password' => 'supervisor123'],
            'operator' => ['email' => 'operator@local.test', 'name' => 'operator', 'role' => 'operator', 'password' => 'operator123'],
        ];

        $users = [];

        foreach ($roleUsers as $key => $item) {
            $users[$key] = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'role' => $item['role'],
                    'equipment_model' => $item['role'] === 'operator' ? 'PC200' : null,
                    'email_verified_at' => now(),
                    'password' => Hash::make($item['password']),
                ],
            );
        }

        return $users;
    }

    protected function seedOrganization(): array
    {
        $company = Company::query()->updateOrCreate(
            ['code' => 'HFS'],
            [
                'name' => 'HFS Emas',
                'legal_name' => 'PT HFS Emas Nusantara',
                'is_active' => true,
            ],
        );

        $site = Site::query()->updateOrCreate(
            ['code' => 'MKS-01'],
            [
                'company_id' => $company->id,
                'name' => 'Makassar Gold Site',
                'location' => 'Sulawesi Selatan',
                'timezone' => $this->timezone,
                'is_active' => true,
            ],
        );

        User::query()->where('role', '!=', 'super_admin')->update(['site_id' => $site->id]);

        return [$company, $site];
    }

    protected function seedPeriods(Site $site, CarbonImmutable $previousMonth, CarbonImmutable $currentMonth): array
    {
        $sandboxMonth = $previousMonth->subMonthNoOverflow()->startOfMonth();

        $sandbox = AccountingPeriod::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'period_year' => (int) $sandboxMonth->format('Y'),
                'period_month' => (int) $sandboxMonth->format('m'),
            ],
            [
                'name' => $sandboxMonth->translatedFormat('F Y').' Sandbox',
                'start_date' => $sandboxMonth->startOfMonth()->toDateString(),
                'end_date' => $sandboxMonth->endOfMonth()->toDateString(),
                'status' => 'draft',
                'closed_at' => null,
                'locked_at' => null,
            ],
        );

        $previous = AccountingPeriod::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'period_year' => (int) $previousMonth->format('Y'),
                'period_month' => (int) $previousMonth->format('m'),
            ],
            [
                'name' => $previousMonth->translatedFormat('F Y'),
                'start_date' => $previousMonth->startOfMonth()->toDateString(),
                'end_date' => $previousMonth->endOfMonth()->toDateString(),
                'status' => 'locked',
                'closed_at' => $previousMonth->endOfMonth()->setTime(18, 30),
                'locked_at' => $previousMonth->endOfMonth()->addDay()->setTime(9, 0),
            ],
        );

        $current = AccountingPeriod::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'period_year' => (int) $currentMonth->format('Y'),
                'period_month' => (int) $currentMonth->format('m'),
            ],
            [
                'name' => $currentMonth->translatedFormat('F Y'),
                'start_date' => $currentMonth->startOfMonth()->toDateString(),
                'end_date' => $currentMonth->endOfMonth()->toDateString(),
                'status' => 'approved',
                'closed_at' => null,
                'locked_at' => null,
            ],
        );

        return [
            'sandbox' => $sandbox,
            'previous' => $previous,
            'current' => $current,
        ];
    }

    protected function seedMasterData(Site $site, User $approver, CarbonImmutable $previousMonth, CarbonImmutable $currentMonth): array
    {
        $priceHeaders = [
            [
                'code' => 'PRICE-GOLD-BIJIAN',
                'name' => 'Harga Emas Bijian Default',
                'price_type' => 'gold_bijian',
                'unit' => 'IDR/GRAM',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'price' => 1_485_000, 'is_current' => false, 'reason' => 'Harga patokan Q1'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'price' => 1_525_000, 'is_current' => true, 'reason' => 'Penyesuaian harga pasar awal bulan'],
                ],
            ],
            [
                'code' => 'PRICE-GOLD-BATANGAN',
                'name' => 'Harga Emas Batangan Default',
                'price_type' => 'gold_batangan',
                'unit' => 'IDR/GRAM',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'price' => 1_585_000, 'is_current' => false, 'reason' => 'Harga patokan Q1'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'price' => 1_635_000, 'is_current' => true, 'reason' => 'Penyesuaian harga pasar awal bulan'],
                ],
            ],
            [
                'code' => 'PRICE-FUEL',
                'name' => 'Harga BBM Default',
                'price_type' => 'fuel',
                'unit' => 'IDR/LITER',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'price' => 14_250, 'is_current' => false, 'reason' => 'Kontrak BBM Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'price' => 14_500, 'is_current' => true, 'reason' => 'Harga BBM kontrak April'],
                ],
            ],
        ];

        $priceMap = [];

        foreach ($priceHeaders as $item) {
            $header = ReferencePriceHeader::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'site_id' => $site->id,
                    'name' => $item['name'],
                    'price_type' => $item['price_type'],
                    'unit' => $item['unit'],
                    'notes' => 'Master harga acuan dataset sehat HFS.',
                    'is_active' => true,
                ],
            );

            foreach ($item['versions'] as $version) {
                $this->seedEffectiveVersion($header->versions(), $version['effective_from'], [
                    'price' => $version['price'],
                    'effective_to' => $version['effective_to'],
                    'is_current' => $version['is_current'],
                    'change_reason' => $version['reason'],
                    'approved_by' => $approver->id,
                ]);
            }

            $priceMap[$item['price_type']] = $header;
        }

        $positions = [
            [
                'code' => 'OPERATOR',
                'name' => 'Operator',
                'job_type' => 'Operasional',
                'labor_class' => 'direct',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 4, 'basic' => 5_300_000, 'allowance' => 450_000, 'reason' => 'Komposisi tenaga kerja Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 4, 'basic' => 5_500_000, 'allowance' => 500_000, 'reason' => 'Penyesuaian insentif operator April'],
                ],
            ],
            [
                'code' => 'HELPER',
                'name' => 'Helper',
                'job_type' => 'Operasional',
                'labor_class' => 'direct',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 3, 'basic' => 3_900_000, 'allowance' => 250_000, 'reason' => 'Standar helper Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 3, 'basic' => 4_000_000, 'allowance' => 300_000, 'reason' => 'Penyesuaian tunjangan helper April'],
                ],
            ],
            [
                'code' => 'MEKANIK',
                'name' => 'Mekanik',
                'job_type' => 'Maintenance',
                'labor_class' => 'direct',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 2, 'basic' => 6_200_000, 'allowance' => 400_000, 'reason' => 'Standar mekanik Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 2, 'basic' => 6_500_000, 'allowance' => 500_000, 'reason' => 'Penyesuaian mekanik April'],
                ],
            ],
            [
                'code' => 'PROCESSING',
                'name' => 'Processing Team',
                'job_type' => 'Processing',
                'labor_class' => 'direct',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 2, 'basic' => 5_000_000, 'allowance' => 350_000, 'reason' => 'Standar processing Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 2, 'basic' => 5_200_000, 'allowance' => 450_000, 'reason' => 'Penyesuaian processing April'],
                ],
            ],
            [
                'code' => 'ADMIN',
                'name' => 'Admin',
                'job_type' => 'Administrasi',
                'labor_class' => 'overhead',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 1, 'basic' => 4_800_000, 'allowance' => 350_000, 'reason' => 'Standar admin Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 1, 'basic' => 5_000_000, 'allowance' => 400_000, 'reason' => 'Penyesuaian admin April'],
                ],
            ],
            [
                'code' => 'MANDOR',
                'name' => 'Mandor',
                'job_type' => 'Supervisi',
                'labor_class' => 'overhead',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 1, 'basic' => 6_800_000, 'allowance' => 650_000, 'reason' => 'Standar mandor Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 1, 'basic' => 7_000_000, 'allowance' => 750_000, 'reason' => 'Penyesuaian mandor April'],
                ],
            ],
            [
                'code' => 'SECURITY_TEAM',
                'name' => 'Security',
                'job_type' => 'Keamanan',
                'labor_class' => 'overhead',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'headcount' => 2, 'basic' => 3_800_000, 'allowance' => 200_000, 'reason' => 'Standar security Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'headcount' => 2, 'basic' => 4_000_000, 'allowance' => 250_000, 'reason' => 'Penyesuaian security April'],
                ],
            ],
        ];

        $positionMap = [];

        foreach ($positions as $item) {
            $header = PositionHeader::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'job_type' => $item['job_type'],
                    'labor_class' => $item['labor_class'],
                    'is_active' => true,
                ],
            );

            foreach ($item['versions'] as $version) {
                $this->seedEffectiveVersion($header->salaryVersions(), $version['effective_from'], [
                    'default_headcount' => $version['headcount'],
                    'basic_salary' => $version['basic'],
                    'allowance' => $version['allowance'],
                    'effective_to' => $version['effective_to'],
                    'is_current' => $version['effective_to'] === null,
                    'change_reason' => $version['reason'],
                    'approved_by' => $approver->id,
                ]);
            }

            $positionMap[$item['code']] = $header;
        }

        $equipmentProfiles = [
            [
                'code' => 'PC200-01',
                'name' => 'Komatsu PC200 Unit 01',
                'equipment_type' => 'Excavator',
                'category' => 'Primary Excavator',
                'capacity' => '0.9 m3',
                'ownership_status' => 'owned',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'fuel' => 16.20, 'hours' => 8.20, 'maintenance' => 820_000, 'sparepart' => 430_000, 'reason' => 'Profil alat Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'fuel' => 16.00, 'hours' => 8.40, 'maintenance' => 850_000, 'sparepart' => 450_000, 'reason' => 'Optimasi unit PC200 April'],
                ],
            ],
            [
                'code' => 'ZX200-02',
                'name' => 'Hitachi ZX200 Unit 02',
                'equipment_type' => 'Excavator',
                'category' => 'Production Excavator',
                'capacity' => '0.9 m3',
                'ownership_status' => 'owned',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'fuel' => 16.80, 'hours' => 7.90, 'maintenance' => 790_000, 'sparepart' => 410_000, 'reason' => 'Profil alat Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'fuel' => 16.50, 'hours' => 8.10, 'maintenance' => 810_000, 'sparepart' => 420_000, 'reason' => 'Optimasi unit ZX200 April'],
                ],
            ],
            [
                'code' => 'PC130-03',
                'name' => 'Komatsu PC130 Support',
                'equipment_type' => 'Excavator',
                'category' => 'Support Excavator',
                'capacity' => '0.6 m3',
                'ownership_status' => 'owned',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'fuel' => 10.40, 'hours' => 7.20, 'maintenance' => 590_000, 'sparepart' => 280_000, 'reason' => 'Profil alat Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'fuel' => 10.00, 'hours' => 7.50, 'maintenance' => 610_000, 'sparepart' => 300_000, 'reason' => 'Optimasi unit PC130 April'],
                ],
            ],
            [
                'code' => 'CAT320-04',
                'name' => 'CAT 320 Unit 04',
                'equipment_type' => 'Excavator',
                'category' => 'Haul Support',
                'capacity' => '1.0 m3',
                'ownership_status' => 'owned',
                'versions' => [
                    ['effective_from' => $previousMonth->toDateString(), 'effective_to' => $currentMonth->subDay()->toDateString(), 'fuel' => 16.30, 'hours' => 7.80, 'maintenance' => 760_000, 'sparepart' => 390_000, 'reason' => 'Profil alat Maret'],
                    ['effective_from' => $currentMonth->toDateString(), 'effective_to' => null, 'fuel' => 16.00, 'hours' => 8.00, 'maintenance' => 780_000, 'sparepart' => 400_000, 'reason' => 'Optimasi unit CAT320 April'],
                ],
            ],
        ];

        $equipmentMap = [];

        foreach ($equipmentProfiles as $item) {
            $header = EquipmentHeader::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'site_id' => $site->id,
                    'name' => $item['name'],
                    'equipment_type' => $item['equipment_type'],
                    'category' => $item['category'],
                    'capacity' => $item['capacity'],
                    'ownership_status' => $item['ownership_status'],
                    'is_active' => true,
                ],
            );

            foreach ($item['versions'] as $version) {
                $this->seedEffectiveVersion($header->profileVersions(), $version['effective_from'], [
                    'fuel_liters_per_hour' => $version['fuel'],
                    'standard_hours_per_day' => $version['hours'],
                    'maintenance_standard_amount' => $version['maintenance'],
                    'maintenance_standard_basis' => 'per_day',
                    'sparepart_standard_amount' => $version['sparepart'],
                    'sparepart_standard_basis' => 'per_day',
                    'effective_to' => $version['effective_to'],
                    'is_current' => $version['effective_to'] === null,
                    'change_reason' => $version['reason'],
                    'approved_by' => $approver->id,
                ]);
            }

            $equipmentMap[$item['code']] = $header;
        }

        $costCategories = [
            ['code' => 'BBM', 'name' => 'BBM', 'group_name' => 'Operasional Langsung', 'pnl_class' => 'cogs', 'cashflow_class' => 'operating'],
            ['code' => 'MAINT', 'name' => 'Maintenance', 'group_name' => 'Operasional Langsung', 'pnl_class' => 'cogs', 'cashflow_class' => 'operating'],
            ['code' => 'SPAREPART', 'name' => 'Sparepart', 'group_name' => 'Operasional Langsung', 'pnl_class' => 'cogs', 'cashflow_class' => 'operating'],
            ['code' => 'CHEMICAL', 'name' => 'Chemical / Processing', 'group_name' => 'Operasional Langsung', 'pnl_class' => 'cogs', 'cashflow_class' => 'operating'],
            ['code' => 'CAMP', 'name' => 'Camp', 'group_name' => 'Overhead', 'pnl_class' => 'opex', 'cashflow_class' => 'operating'],
            ['code' => 'LOGISTIK', 'name' => 'Logistik', 'group_name' => 'Overhead', 'pnl_class' => 'opex', 'cashflow_class' => 'operating'],
            ['code' => 'SECURITY', 'name' => 'Keamanan', 'group_name' => 'Overhead', 'pnl_class' => 'opex', 'cashflow_class' => 'operating'],
            ['code' => 'KANTOR', 'name' => 'Biaya Kantor', 'group_name' => 'Overhead', 'pnl_class' => 'opex', 'cashflow_class' => 'operating'],
            ['code' => 'KOMUNIKASI', 'name' => 'Komunikasi', 'group_name' => 'Overhead', 'pnl_class' => 'opex', 'cashflow_class' => 'operating'],
            ['code' => 'IZIN', 'name' => 'Izin & Legal', 'group_name' => 'Overhead', 'pnl_class' => 'opex', 'cashflow_class' => 'operating'],
            ['code' => 'PAJAK', 'name' => 'Pajak', 'group_name' => 'Kewajiban', 'pnl_class' => 'non_operating', 'cashflow_class' => 'operating'],
            ['code' => 'BUNGA', 'name' => 'Bunga', 'group_name' => 'Pendanaan', 'pnl_class' => 'non_operating', 'cashflow_class' => 'financing'],
            ['code' => 'CAPEX_SITE', 'name' => 'Capex Site', 'group_name' => 'Investasi', 'pnl_class' => 'capex', 'cashflow_class' => 'investing'],
        ];

        $categoryMap = [];

        foreach ($costCategories as $item) {
            $categoryMap[$item['code']] = CostCategory::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    ...$item,
                    'approval_level' => in_array($item['pnl_class'], ['non_operating', 'capex'], true) ? 'director' : 'manager',
                    'note' => 'Master kategori biaya dataset sehat HFS.',
                    'is_active' => true,
                ],
            );
        }

        $bonusHeader = BonusSchemeHeader::query()->updateOrCreate(
            ['code' => 'BONUS-PROD-HEALTHY'],
            [
                'name' => 'Bonus Produksi Sehat',
                'basis_type' => 'gram',
                'is_active' => true,
            ],
        );

        $this->seedEffectiveVersion($bonusHeader->versions(), $previousMonth->toDateString(), [
            'default_percentage' => 2.60,
            'minimum_target' => 650,
            'distribution' => ['operator', 'helper', 'mekanik', 'mandor'],
            'effective_to' => $currentMonth->subDay()->toDateString(),
            'is_current' => false,
            'change_reason' => 'Skema bonus Maret',
            'approved_by' => $approver->id,
        ]);
        $this->seedEffectiveVersion($bonusHeader->versions(), $currentMonth->toDateString(), [
            'default_percentage' => 3.00,
            'minimum_target' => 720,
            'distribution' => ['operator', 'helper', 'mekanik', 'processing', 'mandor'],
            'effective_to' => null,
            'is_current' => true,
            'change_reason' => 'Skema bonus April',
            'approved_by' => $approver->id,
        ]);

        $targets = [
            ['code' => 'TARGET-PROD-MIN', 'name' => 'Target Produksi Minimum', 'metric_key' => 'production_minimum', 'previous' => 650, 'current' => 700, 'band' => 'minimum'],
            ['code' => 'TARGET-PROD-SAFE', 'name' => 'Target Produksi Aman', 'metric_key' => 'production_safe', 'previous' => 760, 'current' => 800, 'band' => 'safe'],
            ['code' => 'TARGET-CASH-MIN', 'name' => 'Target Cash Minimum', 'metric_key' => 'cash_minimum', 'previous' => 450_000_000, 'current' => 550_000_000, 'band' => 'minimum'],
            ['code' => 'TARGET-FUEL-EFF', 'name' => 'Target Efisiensi BBM', 'metric_key' => 'fuel_efficiency', 'previous' => 19.50, 'current' => 18.00, 'band' => 'safe'],
            ['code' => 'TARGET-BEP', 'name' => 'Target BEP Produksi', 'metric_key' => 'bep_production', 'previous' => 430, 'current' => 460, 'band' => 'minimum'],
            ['code' => 'TARGET-DOWNTIME', 'name' => 'Target Downtime Maksimum', 'metric_key' => 'downtime_maximum', 'previous' => 45, 'current' => 42, 'band' => 'safe'],
        ];

        $targetMap = [];

        foreach ($targets as $item) {
            $header = TargetParameterHeader::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'site_id' => $site->id,
                    'name' => $item['name'],
                    'metric_key' => $item['metric_key'],
                    'is_active' => true,
                ],
            );

            $this->seedEffectiveVersion($header->versions(), $previousMonth->toDateString(), [
                'target_value' => $item['previous'],
                'target_band' => $item['band'],
                'effective_to' => $currentMonth->subDay()->toDateString(),
                'is_current' => false,
                'change_reason' => 'Parameter target Maret',
                'approved_by' => $approver->id,
            ]);
            $this->seedEffectiveVersion($header->versions(), $currentMonth->toDateString(), [
                'target_value' => $item['current'],
                'target_band' => $item['band'],
                'effective_to' => null,
                'is_current' => true,
                'change_reason' => 'Parameter target April',
                'approved_by' => $approver->id,
            ]);

            $targetMap[$item['code']] = $header;
        }

        return [
            'prices' => $priceMap,
            'positions' => $positionMap,
            'equipments' => $equipmentMap,
            'cost_categories' => $categoryMap,
            'bonus_scheme' => $bonusHeader,
            'targets' => $targetMap,
        ];
    }

    protected function seedOperationalPeriod(
        Site $site,
        AccountingPeriod $period,
        array $users,
        array $masterData,
        array $config,
    ): array {
        $equipmentHeaders = collect($masterData['equipments'])->values();
        $chemicalCategory = $masterData['cost_categories']['CHEMICAL'];
        $logisticCategory = $masterData['cost_categories']['LOGISTIK'];
        $officeCategory = $masterData['cost_categories']['KANTOR'];
        $securityCategory = $masterData['cost_categories']['SECURITY'];
        $fuelPriceVersion = $this->metrics->resolveReferencePrice('fuel', $site->id, $period->start_date);
        $goldPriceVersion = $this->metrics->resolveReferencePrice('gold_bijian', $site->id, $period->start_date);

        $dailyFuelUsage = [];
        $productionTotals = 0.0;
        $revenueProjection = 0.0;

        foreach (CarbonPeriod::create($period->start_date, $period->end_date) as $dayIndex => $date) {
            $date = CarbonImmutable::parse($date, $this->timezone);

            $header = DailyOperationHeader::query()->create([
                'site_id' => $site->id,
                'accounting_period_id' => $period->id,
                'operation_date' => $date->toDateString(),
                'status' => 'approved',
                'prepared_by' => $users['site_admin']->id,
                'reviewed_by' => $users['supervisor']->id,
                'approved_by' => $users['finance']->id,
                'notes' => $this->dayNote($dayIndex),
            ]);

            $productionGrams = round($config['production_base'] + $this->pattern([0.0, 0.8, -0.6, 1.2, -0.3, 0.5, 0.9], $dayIndex), 4);
            $productionLoss = round(0.12 + ($dayIndex % 5) * 0.04, 4);

            DailyProductionEntry::query()->create([
                'daily_operation_header_id' => $header->id,
                'production_grams' => $productionGrams,
                'gold_price_reference_version_id' => $goldPriceVersion?->id,
                'gold_price_override' => null,
                'pricing_source' => 'master_default',
                'production_loss_grams' => $productionLoss,
                'note' => 'Produksi harian tervalidasi supervisor site.',
            ]);

            DB::table('production_loss_events')->insert([
                'daily_operation_header_id' => $header->id,
                'loss_grams' => $productionLoss,
                'reason' => 'Loss proses pencucian dan handling.',
                'note' => 'Loss masih dalam batas wajar operasi.',
                'created_at' => $date->setTime(18, 10),
                'updated_at' => $date->setTime(18, 10),
            ]);

            $dailyFuelTotal = 0.0;

            foreach ($equipmentHeaders as $equipmentIndex => $equipment) {
                $profile = $this->metrics->resolveEquipmentProfile($equipment, $date);
                $workingHours = round(max(5.8, (float) ($profile?->standard_hours_per_day ?? 7.5) - 0.25 + $this->pattern([0.00, 0.18, -0.12, 0.24, -0.08], $dayIndex + $equipmentIndex)), 2);
                $downtimeHours = round(max(0.10, 0.28 + $this->pattern([0.00, 0.15, 0.07, -0.03, 0.12], $dayIndex + $equipmentIndex)), 2);

                DailyEquipmentUsageEntry::query()->create([
                    'daily_operation_header_id' => $header->id,
                    'equipment_header_id' => $equipment->id,
                    'equipment_profile_version_id' => $profile?->id,
                    'working_hours' => $workingHours,
                    'downtime_hours' => $downtimeHours,
                    'note' => 'Unit beroperasi stabil pada blok produksi.',
                ]);

                $defaultLiters = round($workingHours * (float) ($profile?->fuel_liters_per_hour ?? 0), 2);
                $actualLiters = ($dayIndex + $equipmentIndex) % 3 === 0
                    ? round($defaultLiters * (0.985 + (($equipmentIndex % 2) * 0.01)), 2)
                    : null;
                $finalLiters = $actualLiters ?? $defaultLiters;

                DailyFuelEntry::query()->create([
                    'daily_operation_header_id' => $header->id,
                    'equipment_header_id' => $equipment->id,
                    'fuel_price_reference_version_id' => $fuelPriceVersion?->id,
                    'liters_actual' => $actualLiters,
                    'liters_default' => $defaultLiters,
                    'final_liters_used' => $finalLiters,
                    'price_override' => null,
                    'final_price_used' => (float) ($fuelPriceVersion?->price ?? 0),
                    'source_type' => $actualLiters === null ? 'master_default' : 'actual_input',
                    'override_reason' => null,
                    'note' => 'Penggunaan BBM tervalidasi logsheet alat.',
                ]);

                $dailyFuelTotal += $finalLiters;

                if (($dayIndex + $equipmentIndex) % 11 === 0) {
                    MaintenanceEvent::query()->create([
                        'daily_operation_header_id' => $header->id,
                        'equipment_header_id' => $equipment->id,
                        'vendor_label' => 'PT Sumber Teknik Tambang',
                        'amount_actual' => round((float) ($profile?->maintenance_standard_amount ?? 0) * 1.12, 2),
                        'source_type' => 'actual_input',
                        'description' => 'Preventive check dan pengencangan hidrolik.',
                        'note' => 'Pekerjaan rutin untuk menjaga kesiapan unit.',
                    ]);
                }

                if (($dayIndex + $equipmentIndex) % 13 === 0) {
                    SparepartEvent::query()->create([
                        'daily_operation_header_id' => $header->id,
                        'equipment_header_id' => $equipment->id,
                        'part_name' => $equipmentIndex % 2 === 0 ? 'Filter hydraulic' : 'Grease kit',
                        'quantity' => 1,
                        'amount_actual' => round((float) ($profile?->sparepart_standard_amount ?? 0) * 1.08, 2),
                        'vendor_label' => 'CV Mitra Sparepart Nusantara',
                        'note' => 'Penggantian minor terjadwal.',
                    ]);
                }
            }

            DailyExpenseEntry::query()->create([
                'daily_operation_header_id' => $header->id,
                'cost_category_id' => $chemicalCategory->id,
                'vendor_label' => 'PT Kimia Tambang Makmur',
                'amount' => round($config['chemical_base'] + $this->pattern([0, 95_000, -55_000, 125_000, 40_000], $dayIndex), 2),
                'source_type' => 'actual_input',
                'override_reason' => null,
                'description' => 'Pemakaian chemical proses harian.',
                'note' => 'Konsumsi menyesuaikan throughput harian.',
            ]);

            DailyExpenseEntry::query()->create([
                'daily_operation_header_id' => $header->id,
                'cost_category_id' => $logisticCategory->id,
                'vendor_label' => 'PT Logistik Site Nusantara',
                'amount' => round($config['logistic_base'] + $this->pattern([0, 35_000, -20_000, 45_000], $dayIndex), 2),
                'source_type' => 'actual_input',
                'override_reason' => null,
                'description' => 'Transport antar blok dan pengiriman site.',
                'note' => 'Biaya logistik harian site.',
            ]);

            if ($dayIndex % 2 === 0) {
                DailyExpenseEntry::query()->create([
                    'daily_operation_header_id' => $header->id,
                    'cost_category_id' => $securityCategory->id,
                    'vendor_label' => 'PT Garda Tambang',
                    'amount' => round($config['security_base'] + $this->pattern([0, 15_000, -10_000], $dayIndex), 2),
                    'source_type' => 'actual_input',
                    'override_reason' => null,
                    'description' => 'Patroli perimeter dan penjagaan gate site.',
                    'note' => 'Biaya keamanan harian tambahan.',
                ]);
            }

            if ($dayIndex % 3 === 0) {
                DailyExpenseEntry::query()->create([
                    'daily_operation_header_id' => $header->id,
                    'cost_category_id' => $officeCategory->id,
                    'vendor_label' => 'Toko Office Site',
                    'amount' => round($config['office_base'] + $this->pattern([0, 20_000, -12_500], $dayIndex), 2),
                    'source_type' => 'actual_input',
                    'override_reason' => null,
                    'description' => 'ATK, print sheet, dan kebutuhan office harian.',
                    'note' => 'Biaya kantor harian.',
                ]);
            }

            $dailyFuelUsage[$date->toDateString()] = round($dailyFuelTotal, 2);
            $productionTotals += $productionGrams;
            $revenueProjection += $productionGrams * (float) ($goldPriceVersion?->price ?? 0);
        }

        $this->seedFuelStockTransactions($site, $period, $fuelPriceVersion, $dailyFuelUsage, $config);
        $this->seedGoldSales($site, $period, $config, $productionTotals, (float) ($goldPriceVersion?->price ?? 0));
        $payrollTotals = $this->seedPayroll($period, $users, $masterData['positions'], $config['payroll_adjustments']);
        $this->seedMonthlyClosings($site, $period, $masterData, $config, $productionTotals, $revenueProjection);
        $this->seedAdjustments($site, $period);

        return [
            'production_grams' => round($productionTotals, 4),
            'revenue_projection' => round($revenueProjection, 2),
            'payroll_total' => $payrollTotals['total_payroll'],
        ];
    }

    protected function seedFuelStockTransactions(
        Site $site,
        AccountingPeriod $period,
        mixed $fuelPriceVersion,
        array $dailyFuelUsage,
        array $config,
    ): void {
        DB::table('fuel_stock_transactions')->insert([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'transaction_date' => $period->start_date->toDateString(),
            'transaction_type' => 'opening_balance',
            'liters' => $config['fuel_opening_stock'],
            'price_per_liter' => (float) ($fuelPriceVersion?->price ?? 0),
            'vendor_label' => 'Saldo Awal Gudang BBM',
            'reference_note' => 'Saldo awal periode',
            'created_at' => $period->start_date->copy()->setTime(8, 0),
            'updated_at' => $period->start_date->copy()->setTime(8, 0),
        ]);

        foreach ($config['fuel_purchase_lots'] as $purchase) {
            $purchaseDate = $period->start_date->copy()->addDays($purchase['day'] - 1);

            DB::table('fuel_stock_transactions')->insert([
                'site_id' => $site->id,
                'accounting_period_id' => $period->id,
                'transaction_date' => $purchaseDate->toDateString(),
                'transaction_type' => 'purchase',
                'liters' => $purchase['liters'],
                'price_per_liter' => (float) ($fuelPriceVersion?->price ?? 0) + $purchase['price_delta'],
                'vendor_label' => 'PT Energi Tambang Sulawesi',
                'reference_note' => 'Pembelian stok BBM periodik',
                'created_at' => $purchaseDate->copy()->setTime(11, 0),
                'updated_at' => $purchaseDate->copy()->setTime(11, 0),
            ]);
        }

        foreach ($dailyFuelUsage as $date => $liters) {
            DB::table('fuel_stock_transactions')->insert([
                'site_id' => $site->id,
                'accounting_period_id' => $period->id,
                'transaction_date' => $date,
                'transaction_type' => 'usage',
                'liters' => $liters,
                'price_per_liter' => (float) ($fuelPriceVersion?->price ?? 0),
                'vendor_label' => null,
                'reference_note' => 'Pemakaian harian alat produksi',
                'created_at' => CarbonImmutable::parse($date, $this->timezone)->setTime(19, 0),
                'updated_at' => CarbonImmutable::parse($date, $this->timezone)->setTime(19, 0),
            ]);
        }
    }

    protected function seedGoldSales(
        Site $site,
        AccountingPeriod $period,
        array $config,
        float $productionTotals,
        float $goldPrice,
    ): void {
        $saleDates = [
            $period->start_date->copy()->addDays(7),
            $period->start_date->copy()->addDays(14),
            $period->start_date->copy()->addDays(21),
            $period->end_date->copy(),
        ];
        $ratios = [0.22, 0.26, 0.24, 0.28];
        $totalSaleQuantity = round($productionTotals * $config['sale_realization_ratio'], 4);

        foreach ($saleDates as $index => $saleDate) {
            $quantity = $index === array_key_last($saleDates)
                ? round($totalSaleQuantity - GoldSale::query()
                    ->where('site_id', $site->id)
                    ->where('accounting_period_id', $period->id)
                    ->sum('quantity_grams'), 4)
                : round($totalSaleQuantity * $ratios[$index], 4);

            $pricePerGram = $goldPrice + $config['sale_markup'] + ($index * 2_500);

            GoldSale::query()->create([
                'site_id' => $site->id,
                'accounting_period_id' => $period->id,
                'sale_date' => $saleDate->toDateString(),
                'quantity_grams' => $quantity,
                'price_per_gram' => $pricePerGram,
                'total_amount' => round($quantity * $pricePerGram, 2),
                'buyer_name' => 'PT Bullion Makmur Indonesia',
                'note' => 'Realisasi penjualan batch '.($index + 1).' periode '.$period->name.'.',
            ]);
        }
    }

    protected function seedPayroll(
        AccountingPeriod $period,
        array $users,
        array $positionMap,
        array $adjustments,
    ): array {
        $payrollRun = MonthlyPayrollRun::query()->create([
            'site_id' => $period->site_id,
            'accounting_period_id' => $period->id,
            'status' => $period->status === 'locked' ? 'approved' : 'draft',
            'total_direct_labor' => 0,
            'total_overhead_labor' => 0,
            'total_payroll' => 0,
            'prepared_by' => $users['finance']->id,
            'approved_by' => in_array($period->status, ['approved', 'locked'], true) ? $users['director']->id : null,
            'note' => 'Payroll bulanan sudah direkonsiliasi dengan site attendance.',
        ]);

        $directLabor = 0.0;
        $overheadLabor = 0.0;

        foreach ($positionMap as $code => $position) {
            $salaryVersion = $this->metrics->resolvePositionSalary($position, $period->end_date);
            $headcount = (int) ($salaryVersion?->default_headcount ?? 1);
            $basic = (float) ($salaryVersion?->basic_salary ?? 0);
            $allowance = (float) ($salaryVersion?->allowance ?? 0);
            $adjustment = (float) ($adjustments[$code] ?? 0);

            MonthlyPayrollLine::query()->create([
                'monthly_payroll_run_id' => $payrollRun->id,
                'position_header_id' => $position->id,
                'position_salary_version_id' => $salaryVersion?->id,
                'actual_headcount' => $headcount,
                'actual_basic_salary' => $basic,
                'actual_allowance' => $allowance,
                'adjustment_amount' => $adjustment,
                'labor_class' => $position->labor_class,
            ]);

            $lineTotal = ($headcount * ($basic + $allowance)) + $adjustment;

            if ($position->labor_class === 'direct') {
                $directLabor += $lineTotal;
            } else {
                $overheadLabor += $lineTotal;
            }
        }

        $payrollRun->update([
            'total_direct_labor' => round($directLabor, 2),
            'total_overhead_labor' => round($overheadLabor, 2),
            'total_payroll' => round($directLabor + $overheadLabor, 2),
        ]);

        return [
            'total_direct_labor' => round($directLabor, 2),
            'total_overhead_labor' => round($overheadLabor, 2),
            'total_payroll' => round($directLabor + $overheadLabor, 2),
        ];
    }

    protected function seedMonthlyClosings(
        Site $site,
        AccountingPeriod $period,
        array $masterData,
        array $config,
        float $productionTotals,
        float $revenueProjection,
    ): void {
        foreach ($config['monthly_overheads'] as $code => $amount) {
            MonthlyOverheadEntry::query()->create([
                'site_id' => $site->id,
                'accounting_period_id' => $period->id,
                'cost_category_id' => $masterData['cost_categories'][$code]->id,
                'amount' => $amount,
                'note' => 'Closing bulanan '.$masterData['cost_categories'][$code]->name.'.',
            ]);
        }

        MonthlyTaxEntry::query()->create([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'tax_name' => 'PPh Badan',
            'amount' => $config['tax_amount'],
            'note' => 'Akumulasi pajak periode '.$period->name.'.',
        ]);

        MonthlyDepreciationEntry::query()->create([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'asset_label' => 'Fleet alat utama dan fasilitas site',
            'amount' => $config['depreciation_amount'],
            'note' => 'Depresiasi periodik aset operasi.',
        ]);

        MonthlyInterestEntry::query()->create([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'facility_name' => 'Fasilitas modal kerja Bank Site',
            'interest_amount' => $config['interest_amount'],
            'installment_amount' => $config['installment_amount'],
            'note' => 'Bunga dan cicilan fasilitas modal kerja.',
        ]);

        $bonusVersion = $this->metrics->resolveBonusVersion($masterData['bonus_scheme'], $period->end_date);
        $calculatedBonus = round($revenueProjection * $config['bonus_rate'], 2);

        MonthlyBonusEntry::query()->create([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'bonus_scheme_header_id' => $masterData['bonus_scheme']->id,
            'bonus_scheme_version_id' => $bonusVersion?->id,
            'basis_value' => round($productionTotals, 4),
            'calculated_bonus' => $calculatedBonus,
            'adjusted_bonus' => round($calculatedBonus * 0.98, 2),
            'approved_bonus' => round($calculatedBonus * 0.98, 2),
            'note' => 'Bonus final sesuai pencapaian produksi sehat.',
        ]);
    }

    protected function seedAdjustments(Site $site, AccountingPeriod $period): void
    {
        DB::table('stock_adjustments')->insert([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'adjustment_date' => $period->end_date->toDateString(),
            'material_type' => 'Fuel',
            'quantity_delta' => $period->status === 'locked' ? -85.5 : -64.25,
            'amount_delta' => $period->status === 'locked' ? -1_218_375 : -931_625,
            'reason' => 'Penyesuaian stok hasil opname akhir periode.',
            'created_at' => $period->end_date->copy()->setTime(17, 30),
            'updated_at' => $period->end_date->copy()->setTime(17, 30),
        ]);

        DB::table('production_adjustments')->insert([
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'adjustment_date' => $period->end_date->toDateString(),
            'grams_delta' => $period->status === 'locked' ? 2.15 : 1.35,
            'reason' => 'Rekonsiliasi assay akhir periode.',
            'created_at' => $period->end_date->copy()->setTime(17, 45),
            'updated_at' => $period->end_date->copy()->setTime(17, 45),
        ]);
    }

    protected function seedAuditLogs(
        array $users,
        Site $site,
        array $periods,
        array $masterData,
        CarbonImmutable $currentMonth,
        CarbonImmutable $previousMonth,
        array $marchTotals,
        array $aprilTotals,
    ): void {
        $entries = [
            [
                'user_id' => $users['super_admin']->id,
                'action' => 'foundation.reference_price_updated',
                'description' => 'Harga emas dan BBM diperbarui untuk periode April.',
                'metadata' => [
                    'site_code' => $site->code,
                    'effective_from' => $currentMonth->toDateString(),
                    'gold_bijian' => 1_525_000,
                    'fuel' => 14_500,
                ],
                'created_at' => $currentMonth->setTime(8, 30),
            ],
            [
                'user_id' => $users['super_admin']->id,
                'action' => 'foundation.salary_updated',
                'description' => 'Penyesuaian salary version operator, mekanik, dan mandor untuk April.',
                'metadata' => [
                    'positions' => ['OPERATOR', 'MEKANIK', 'MANDOR'],
                    'effective_from' => $currentMonth->toDateString(),
                ],
                'created_at' => $currentMonth->setTime(9, 15),
            ],
            [
                'user_id' => $users['super_admin']->id,
                'action' => 'foundation.equipment_profile_updated',
                'description' => 'Profil konsumsi BBM dan standar jam alat diperbarui untuk fleet April.',
                'metadata' => [
                    'equipments' => array_keys($masterData['equipments']),
                    'effective_from' => $currentMonth->toDateString(),
                ],
                'created_at' => $currentMonth->setTime(9, 45),
            ],
            [
                'user_id' => $users['director']->id,
                'action' => 'foundation.target_updated',
                'description' => 'Target produksi aman dan target cash minimum diperketat untuk April.',
                'metadata' => [
                    'production_safe' => 800,
                    'cash_minimum' => 950_000_000,
                ],
                'created_at' => $currentMonth->setTime(10, 20),
            ],
            [
                'user_id' => $users['finance']->id,
                'action' => 'closing.period_status_locked',
                'description' => 'Periode '.$periods['previous']->name.' dikunci setelah closing final.',
                'metadata' => [
                    'period_id' => $periods['previous']->id,
                    'production_grams' => $marchTotals['production_grams'],
                    'payroll_total' => $marchTotals['payroll_total'],
                ],
                'created_at' => $periods['previous']->end_date->copy()->addDay()->setTime(9, 0),
            ],
            [
                'user_id' => $users['director']->id,
                'action' => 'closing.period_status_approved',
                'description' => 'Periode '.$periods['current']->name.' disetujui untuk review manajemen.',
                'metadata' => [
                    'period_id' => $periods['current']->id,
                    'production_grams' => $aprilTotals['production_grams'],
                    'payroll_total' => $aprilTotals['payroll_total'],
                ],
                'created_at' => $currentMonth->endOfMonth()->setTime(18, 5),
            ],
            [
                'user_id' => $users['site_admin']->id,
                'action' => 'operations.daily_dataset_seeded',
                'description' => 'Dataset operasional sehat dua bulan berhasil diisi untuk simulasi penggunaan aplikasi.',
                'metadata' => [
                    'site_code' => $site->code,
                    'months_seeded' => [$previousMonth->format('Y-m'), $currentMonth->format('Y-m')],
                ],
                'created_at' => $currentMonth->endOfMonth()->setTime(18, 10),
            ],
            [
                'user_id' => $users['finance']->id,
                'action' => 'reporting.snapshot_generated',
                'description' => 'Snapshot laporan keuangan April dihasilkan untuk dashboard eksekutif.',
                'metadata' => [
                    'period_id' => $periods['current']->id,
                ],
                'created_at' => $currentMonth->endOfMonth()->setTime(18, 20),
            ],
        ];

        foreach ($entries as $entry) {
            AuditLog::query()->create([
                'user_id' => $entry['user_id'],
                'action' => $entry['action'],
                'subject_type' => null,
                'subject_id' => null,
                'description' => $entry['description'],
                'metadata' => $entry['metadata'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder/EnterpriseHealthyDataset',
                'created_at' => $entry['created_at'],
                'updated_at' => $entry['created_at'],
            ]);
        }
    }

    protected function seedReportSnapshots(User $generator, AccountingPeriod ...$periods): void
    {
        foreach ($periods as $period) {
            $report = $this->metrics->buildPeriodReport($period);

            DB::table('report_snapshots')->insert([
                'site_id' => $period->site_id,
                'accounting_period_id' => $period->id,
                'report_type' => 'financial_statement',
                'payload' => json_encode($report),
                'generated_by' => $generator->id,
                'generated_at' => $period->end_date->copy()->setTime(18, 30),
                'created_at' => $period->end_date->copy()->setTime(18, 30),
                'updated_at' => $period->end_date->copy()->setTime(18, 30),
            ]);
        }
    }

    protected function seedEffectiveVersion(HasMany $relation, string $effectiveFrom, array $attributes): void
    {
        $existing = $relation->getQuery()
            ->whereDate('effective_from', $effectiveFrom)
            ->first();

        if ($existing) {
            $existing->forceFill([
                ...$attributes,
                'effective_from' => $effectiveFrom,
            ])->save();

            return;
        }

        $relation->create([
            ...$attributes,
            'effective_from' => $effectiveFrom,
        ]);
    }

    protected function pattern(array $values, int $index): float
    {
        return (float) $values[$index % count($values)];
    }

    protected function dayNote(int $index): string
    {
        $notes = [
            'Cuaca cerah, hauling lancar, dan blending ore stabil.',
            'Operasi site stabil, pengawasan fuel dan alat berjalan baik.',
            'Produksi sesuai rencana harian dengan downtime rendah.',
            'Site berjalan normal, koordinasi supervisor dan mekanik efektif.',
            'Ore handling dan support processing berjalan sesuai target.',
        ];

        return $notes[$index % count($notes)];
    }
}
