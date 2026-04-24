<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\CostCategory;
use App\Models\DailyEquipmentUsageEntry;
use App\Models\DailyExpenseEntry;
use App\Models\DailyFuelEntry;
use App\Models\DailyOperationHeader;
use App\Models\DailyProductionEntry;
use App\Models\EquipmentHeader;
use App\Models\MaintenanceEvent;
use App\Models\Site;
use App\Models\SparepartEvent;
use App\Services\ApprovalWorkflowService;
use App\Services\EnterpriseMetricsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OperationsHubController extends Controller
{
    public function __construct(
        protected EnterpriseMetricsService $metrics,
        protected ApprovalWorkflowService $approvalWorkflow,
    ) {
    }

    public function index(Request $request): Response
    {
        $sites = Site::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $selectedSite = $sites->firstWhere('id', (int) $request->integer('site_id'))
            ?? $sites->first();
        $operationDate = $request->string('operation_date')->toString()
            ?: now(config('app.timezone'))->toDateString();
        $historyAnchor = Carbon::parse($operationDate, config('app.timezone'));
        $historyFrom = $request->string('history_from')->toString()
            ?: $historyAnchor->copy()->subMonth()->toDateString();
        $historyTo = $request->string('history_to')->toString()
            ?: $historyAnchor->toDateString();
        $historySearch = $request->string('history_search')->toString();
        $historyEquipmentId = $request->string('history_equipment_id')->toString();
        $historyCategoryId = $request->string('history_category_id')->toString();
        $selectedPeriod = $selectedSite
            ? $this->metrics->resolveOpenPeriodForDate($selectedSite, $operationDate)
            : null;
        $header = $selectedSite
            ? $this->loadHeader($selectedSite->id, $operationDate)
            : null;
        $historyHeaders = $selectedSite
            ? DailyOperationHeader::query()
                ->with([
                    'productionEntry.goldPriceReferenceVersion',
                    'equipmentUsages.equipment',
                    'fuelEntries',
                    'expenseEntries.costCategory',
                    'maintenanceEvents.equipment',
                    'sparepartEvents.equipment',
                ])
                ->where('site_id', $selectedSite->id)
                ->whereBetween('operation_date', [$historyFrom, $historyTo])
                ->orderByDesc('operation_date')
                ->get()
            : collect();

        return Inertia::render('Admin/OperationsHub', [
            'filters' => [
                'site_id' => $selectedSite ? (string) $selectedSite->id : '',
                'operation_date' => $operationDate,
                'history_from' => $historyFrom,
                'history_to' => $historyTo,
                'history_search' => $historySearch,
                'history_equipment_id' => $historyEquipmentId,
                'history_category_id' => $historyCategoryId,
            ],
            'summary' => [
                ...$this->metrics->buildDaySummary($header),
                'active_sites' => $sites->count(),
                'active_equipments' => EquipmentHeader::query()->where('is_active', true)->count(),
                'open_periods' => AccountingPeriod::query()->whereIn('status', ['draft', 'in_review', 'approved', 'reopened'])->count(),
            ],
            'context' => [
                'site' => $selectedSite ? [
                    'id' => $selectedSite->id,
                    'name' => $selectedSite->name,
                    'code' => $selectedSite->code,
                ] : null,
                'period' => $selectedPeriod ? [
                    'id' => $selectedPeriod->id,
                    'name' => $selectedPeriod->name,
                    'status' => $selectedPeriod->status,
                    'start_date' => $selectedPeriod->start_date?->toDateString(),
                    'end_date' => $selectedPeriod->end_date?->toDateString(),
                ] : null,
                'header' => $header ? [
                    'id' => $header->id,
                    'status' => $header->status,
                    'notes' => $header->notes,
                ] : null,
            ],
            'sites' => $sites,
            'equipments' => $selectedSite
                ? EquipmentHeader::query()
                    ->with('currentProfileVersion')
                    ->where('is_active', true)
                    ->where(function ($query) use ($selectedSite): void {
                        $query->whereNull('site_id')
                            ->orWhere('site_id', $selectedSite->id);
                    })
                    ->orderBy('name')
                    ->get()
                    ->map(fn (EquipmentHeader $equipment): array => [
                        'id' => $equipment->id,
                        'code' => $equipment->code,
                        'name' => $equipment->name,
                        'category' => $equipment->category,
                        'fuel_liters_per_hour' => (float) ($equipment->currentProfileVersion?->fuel_liters_per_hour ?? 0),
                        'standard_hours_per_day' => (float) ($equipment->currentProfileVersion?->standard_hours_per_day ?? 0),
                    ])
                    ->values()
                : [],
            'costCategories' => CostCategory::query()
                ->where('is_active', true)
                ->orderBy('group_name')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'pnl_class', 'group_name']),
            'records' => [
                'production' => $header?->productionEntry ? [
                    'id' => $header->productionEntry->id,
                    'production_grams' => (float) $header->productionEntry->production_grams,
                    'production_loss_grams' => (float) $header->productionEntry->production_loss_grams,
                    'gold_price_override' => $header->productionEntry->gold_price_override !== null
                        ? (float) $header->productionEntry->gold_price_override
                        : null,
                    'pricing_source' => $header->productionEntry->pricing_source,
                    'note' => $header->productionEntry->note,
                ] : null,
                'equipment_usages' => $header
                    ? $header->equipmentUsages->map(function (DailyEquipmentUsageEntry $usage): array {
                        $fuel = $usage->header->fuelEntries->firstWhere('equipment_header_id', $usage->equipment_header_id);

                        return [
                            'id' => $usage->id,
                            'equipment_name' => $usage->equipment?->name,
                            'equipment_code' => $usage->equipment?->code,
                            'working_hours' => (float) $usage->working_hours,
                            'downtime_hours' => (float) $usage->downtime_hours,
                            'fuel_default' => $fuel?->liters_default !== null ? (float) $fuel->liters_default : null,
                            'fuel_actual' => $fuel?->liters_actual !== null ? (float) $fuel->liters_actual : null,
                            'fuel_final' => $fuel?->final_liters_used !== null ? (float) $fuel->final_liters_used : null,
                            'fuel_price' => $fuel?->final_price_used !== null ? (float) $fuel->final_price_used : null,
                            'source_type' => $fuel?->source_type,
                            'override_reason' => $fuel?->override_reason,
                            'note' => $usage->note,
                        ];
                    })->values()
                    : [],
                'expenses' => $header
                    ? $header->expenseEntries->map(fn (DailyExpenseEntry $expense): array => [
                        'id' => $expense->id,
                        'category' => $expense->costCategory?->name,
                        'pnl_class' => $expense->costCategory?->pnl_class,
                        'amount' => (float) $expense->amount,
                        'description' => $expense->description,
                        'vendor_label' => $expense->vendor_label,
                        'note' => $expense->note,
                    ])->values()
                    : [],
                'maintenance' => $header
                    ? $header->maintenanceEvents->map(fn (MaintenanceEvent $event): array => [
                        'id' => $event->id,
                        'equipment_name' => $event->equipment?->name,
                        'amount_actual' => $event->amount_actual !== null ? (float) $event->amount_actual : null,
                        'description' => $event->description,
                        'vendor_label' => $event->vendor_label,
                        'note' => $event->note,
                    ])->values()
                    : [],
                'spareparts' => $header
                    ? $header->sparepartEvents->map(fn (SparepartEvent $event): array => [
                        'id' => $event->id,
                        'equipment_name' => $event->equipment?->name,
                        'part_name' => $event->part_name,
                        'quantity' => $event->quantity !== null ? (float) $event->quantity : null,
                        'amount_actual' => $event->amount_actual !== null ? (float) $event->amount_actual : null,
                        'vendor_label' => $event->vendor_label,
                        'note' => $event->note,
                    ])->values()
                    : [],
            ],
            'history' => [
                'production' => $historyHeaders
                    ->filter(fn (DailyOperationHeader $item): bool => $item->productionEntry !== null)
                    ->map(function (DailyOperationHeader $item): array {
                        $production = $item->productionEntry;

                        return [
                            'id' => $production->id,
                            'operation_date' => $item->operation_date->toDateString(),
                            'production_grams' => (float) $production->production_grams,
                            'production_loss_grams' => (float) $production->production_loss_grams,
                            'pricing_source' => $production->pricing_source,
                            'price_used' => $production->gold_price_override !== null
                                ? (float) $production->gold_price_override
                                : (float) ($production->goldPriceReferenceVersion?->price ?? 0),
                            'revenue' => (float) ($this->metrics->buildDaySummary($item)['revenue'] ?? 0),
                            'note' => $production->note,
                        ];
                    })
                    ->values(),
                'equipment' => $historyHeaders
                    ->flatMap(function (DailyOperationHeader $item) {
                        return $item->equipmentUsages->map(function (DailyEquipmentUsageEntry $usage) use ($item): array {
                            $fuel = $item->fuelEntries->firstWhere('equipment_header_id', $usage->equipment_header_id);

                            return [
                                'id' => $usage->id,
                                'operation_date' => $item->operation_date->toDateString(),
                                'equipment_name' => $usage->equipment?->name,
                                'equipment_code' => $usage->equipment?->code,
                                'working_hours' => (float) $usage->working_hours,
                                'downtime_hours' => (float) $usage->downtime_hours,
                                'fuel_final' => $fuel?->final_liters_used !== null ? (float) $fuel->final_liters_used : 0,
                                'fuel_price' => $fuel?->final_price_used !== null ? (float) $fuel->final_price_used : 0,
                                'source_type' => $fuel?->source_type,
                                'override_reason' => $fuel?->override_reason,
                                'note' => $usage->note,
                            ];
                        });
                    })
                    ->values(),
                'expenses' => $historyHeaders
                    ->flatMap(fn (DailyOperationHeader $item) => $item->expenseEntries->map(fn (DailyExpenseEntry $expense): array => [
                        'id' => $expense->id,
                        'operation_date' => $item->operation_date->toDateString(),
                        'category' => $expense->costCategory?->name,
                        'pnl_class' => $expense->costCategory?->pnl_class,
                        'amount' => (float) $expense->amount,
                        'description' => $expense->description,
                        'vendor_label' => $expense->vendor_label,
                        'note' => $expense->note,
                    ]))
                    ->values(),
                'maintenance' => $historyHeaders
                    ->flatMap(fn (DailyOperationHeader $item) => $item->maintenanceEvents->map(fn (MaintenanceEvent $event): array => [
                        'id' => $event->id,
                        'operation_date' => $item->operation_date->toDateString(),
                        'equipment_name' => $event->equipment?->name,
                        'amount_actual' => $event->amount_actual !== null ? (float) $event->amount_actual : null,
                        'description' => $event->description,
                        'vendor_label' => $event->vendor_label,
                        'note' => $event->note,
                    ]))
                    ->values(),
                'spareparts' => $historyHeaders
                    ->flatMap(fn (DailyOperationHeader $item) => $item->sparepartEvents->map(fn (SparepartEvent $event): array => [
                        'id' => $event->id,
                        'operation_date' => $item->operation_date->toDateString(),
                        'equipment_name' => $event->equipment?->name,
                        'part_name' => $event->part_name,
                        'quantity' => $event->quantity !== null ? (float) $event->quantity : null,
                        'amount_actual' => $event->amount_actual !== null ? (float) $event->amount_actual : null,
                        'vendor_label' => $event->vendor_label,
                        'note' => $event->note,
                    ]))
                    ->values(),
            ],
            'checkpoints' => [
                'Form harian hanya berisi data sumber yang berubah.',
                'Harga emas, harga BBM, dan parameter alat selalu menarik master aktif berdasarkan tanggal.',
                'Jika user override BBM atau harga, alasan override ikut tersimpan dalam audit trail.',
            ],
        ]);
    }

    public function storeProduction(Request $request): RedirectResponse
    {
        $this->authorizeOperationsMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'operation_date' => ['required', 'date'],
            'production_grams' => ['required', 'numeric', 'min:0'],
            'production_loss_grams' => ['nullable', 'numeric', 'min:0'],
            'gold_price_override' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $site = Site::query()->findOrFail($validated['site_id']);
        $this->enforceSiteAccess($site->id, $request);
        $header = $this->resolveWritableHeader($site, $validated['operation_date'], $request);
        $goldPriceVersion = $validated['gold_price_override'] === null
            ? $this->metrics->resolveReferencePrice('gold_bijian', $site->id, $validated['operation_date'])
            : null;

        $production = DailyProductionEntry::query()->updateOrCreate(
            ['daily_operation_header_id' => $header->id],
            [
                'production_grams' => $validated['production_grams'],
                'gold_price_reference_version_id' => $goldPriceVersion?->id,
                'gold_price_override' => $validated['gold_price_override'],
                'pricing_source' => $validated['gold_price_override'] === null ? 'master_default' : 'override',
                'production_loss_grams' => $validated['production_loss_grams'] ?? 0,
                'note' => $validated['note'],
            ],
        );

        AuditLog::record(
            action: 'operations.production_saved',
            description: 'Input produksi harian disimpan.',
            user: $request->user(),
            request: $request,
            subject: $production,
            metadata: $validated,
        );

        if ($validated['gold_price_override'] !== null) {
            $approvalRequest = $this->approvalWorkflow->requestOperationOverride(
                subject: $production,
                requester: $request->user(),
                request: $request,
                summary: 'Override harga emas pada produksi '.$site->code.' tanggal '.$validated['operation_date'],
                payload: [
                    'gold_price_override' => (float) $validated['gold_price_override'],
                    'pricing_source' => 'override',
                    'site_code' => $site->code,
                    'operation_date' => $validated['operation_date'],
                ],
            );

            AuditLog::record(
                action: 'approval.requested',
                description: 'Permintaan approval override harga emas dibuat.',
                user: $request->user(),
                request: $request,
                subject: $approvalRequest,
                metadata: [
                    'request_code' => $approvalRequest->request_code,
                    'request_type' => $approvalRequest->request_type,
                ],
            );

            return back()->with('status', 'Produksi harian berhasil disimpan dan override harga emas masuk ke antrean approval.');
        }

        return back()->with('status', 'Produksi harian berhasil disimpan.');
    }

    public function storeEquipment(Request $request): RedirectResponse
    {
        $this->authorizeOperationsMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'operation_date' => ['required', 'date'],
            'equipment_header_id' => ['required', 'exists:equipment_headers,id'],
            'working_hours' => ['required', 'numeric', 'min:0'],
            'downtime_hours' => ['nullable', 'numeric', 'min:0'],
            'liters_actual' => ['nullable', 'numeric', 'min:0'],
            'price_override' => ['nullable', 'numeric', 'min:0'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (($validated['liters_actual'] !== null || $validated['price_override'] !== null)
            && blank($validated['override_reason'] ?? null)) {
            throw ValidationException::withMessages([
                'override_reason' => 'Alasan override wajib diisi ketika BBM aktual atau harga override digunakan.',
            ]);
        }

        $site = Site::query()->findOrFail($validated['site_id']);
        $this->enforceSiteAccess($site->id, $request);
        $equipment = EquipmentHeader::query()->findOrFail($validated['equipment_header_id']);

        if ($equipment->site_id !== null && $equipment->site_id !== $site->id) {
            throw ValidationException::withMessages([
                'equipment_header_id' => 'Unit alat tidak terdaftar pada site yang dipilih.',
            ]);
        }

        $header = $this->resolveWritableHeader($site, $validated['operation_date'], $request);
        $profile = $this->metrics->resolveEquipmentProfile($equipment, $validated['operation_date']);
        $fuelPriceVersion = $this->metrics->resolveReferencePrice('fuel', $site->id, $validated['operation_date']);
        $defaultLiters = $profile
            ? round((float) $profile->fuel_liters_per_hour * (float) $validated['working_hours'], 2)
            : null;
        $finalLiters = $validated['liters_actual'] ?? $defaultLiters ?? 0;
        $finalPrice = $validated['price_override'] ?? (float) ($fuelPriceVersion?->price ?? 0);

        $fuelEntryId = DB::transaction(function () use ($validated, $header, $equipment, $profile, $fuelPriceVersion, $defaultLiters, $finalLiters, $finalPrice, $request): int {
            $usage = DailyEquipmentUsageEntry::query()->updateOrCreate(
                [
                    'daily_operation_header_id' => $header->id,
                    'equipment_header_id' => $equipment->id,
                ],
                [
                    'equipment_profile_version_id' => $profile?->id,
                    'working_hours' => $validated['working_hours'],
                    'downtime_hours' => $validated['downtime_hours'] ?? 0,
                    'note' => $validated['note'],
                ],
            );

            $fuel = DailyFuelEntry::query()->updateOrCreate(
                [
                    'daily_operation_header_id' => $header->id,
                    'equipment_header_id' => $equipment->id,
                ],
                [
                    'fuel_price_reference_version_id' => $fuelPriceVersion?->id,
                    'liters_actual' => $validated['liters_actual'],
                    'liters_default' => $defaultLiters,
                    'final_liters_used' => $finalLiters,
                    'price_override' => $validated['price_override'],
                    'final_price_used' => $finalPrice,
                    'source_type' => ($validated['liters_actual'] !== null || $validated['price_override'] !== null)
                        ? 'override'
                        : 'master_default',
                    'override_reason' => $validated['override_reason'],
                    'note' => $validated['note'],
                ],
            );

            AuditLog::record(
                action: 'operations.equipment_usage_saved',
                description: 'Jam kerja alat dan BBM harian disimpan.',
                user: $request->user(),
                request: $request,
                subject: $usage,
                metadata: [
                    ...$validated,
                    'default_liters' => $defaultLiters,
                    'final_liters_used' => $finalLiters,
                    'final_price_used' => $finalPrice,
                    'fuel_entry_id' => $fuel->id,
                ],
            );
            return $fuel->id;
        });

        if ($validated['liters_actual'] !== null || $validated['price_override'] !== null) {
            $fuelEntry = DailyFuelEntry::query()->findOrFail($fuelEntryId);

            $approvalRequest = $this->approvalWorkflow->requestOperationOverride(
                subject: $fuelEntry,
                requester: $request->user(),
                request: $request,
                summary: 'Override BBM alat '.$equipment->code.' pada '.$site->code.' tanggal '.$validated['operation_date'],
                payload: [
                    'liters_actual' => $validated['liters_actual'],
                    'price_override' => $validated['price_override'],
                    'default_liters' => $defaultLiters,
                    'final_liters_used' => $finalLiters,
                    'final_price_used' => $finalPrice,
                    'override_reason' => $validated['override_reason'],
                    'site_code' => $site->code,
                    'equipment_code' => $equipment->code,
                    'operation_date' => $validated['operation_date'],
                ],
            );

            AuditLog::record(
                action: 'approval.requested',
                description: 'Permintaan approval override BBM dibuat.',
                user: $request->user(),
                request: $request,
                subject: $approvalRequest,
                metadata: [
                    'request_code' => $approvalRequest->request_code,
                    'request_type' => $approvalRequest->request_type,
                ],
            );

            return back()->with('status', 'Data alat dan BBM harian berhasil disimpan dan override masuk ke antrean approval.');
        }

        return back()->with('status', 'Data alat dan BBM harian berhasil disimpan.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $this->authorizeOperationsMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'operation_date' => ['required', 'date'],
            'cost_category_id' => ['required', 'exists:cost_categories,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'vendor_label' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $site = Site::query()->findOrFail($validated['site_id']);
        $this->enforceSiteAccess($site->id, $request);
        $header = $this->resolveWritableHeader($site, $validated['operation_date'], $request);

        $expense = DailyExpenseEntry::query()->create([
            'daily_operation_header_id' => $header->id,
            'cost_category_id' => $validated['cost_category_id'],
            'vendor_label' => $validated['vendor_label'],
            'amount' => $validated['amount'],
            'source_type' => 'actual_input',
            'description' => $validated['description'],
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'operations.expense_saved',
            description: 'Biaya harian disimpan.',
            user: $request->user(),
            request: $request,
            subject: $expense,
            metadata: $validated,
        );

        return back()->with('status', 'Biaya harian berhasil disimpan.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $this->authorizeOperationsMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'operation_date' => ['required', 'date'],
            'equipment_header_id' => ['required', 'exists:equipment_headers,id'],
            'amount_actual' => ['required', 'numeric', 'min:0'],
            'vendor_label' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $site = Site::query()->findOrFail($validated['site_id']);
        $this->enforceSiteAccess($site->id, $request);
        $header = $this->resolveWritableHeader($site, $validated['operation_date'], $request);

        $event = MaintenanceEvent::query()->create([
            'daily_operation_header_id' => $header->id,
            'equipment_header_id' => $validated['equipment_header_id'],
            'vendor_label' => $validated['vendor_label'],
            'amount_actual' => $validated['amount_actual'],
            'source_type' => 'actual_input',
            'description' => $validated['description'],
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'operations.maintenance_saved',
            description: 'Maintenance aktual disimpan.',
            user: $request->user(),
            request: $request,
            subject: $event,
            metadata: $validated,
        );

        return back()->with('status', 'Maintenance aktual berhasil disimpan.');
    }

    public function storeSparepart(Request $request): RedirectResponse
    {
        $this->authorizeOperationsMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'operation_date' => ['required', 'date'],
            'equipment_header_id' => ['required', 'exists:equipment_headers,id'],
            'part_name' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'amount_actual' => ['required', 'numeric', 'min:0'],
            'vendor_label' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $site = Site::query()->findOrFail($validated['site_id']);
        $this->enforceSiteAccess($site->id, $request);
        $header = $this->resolveWritableHeader($site, $validated['operation_date'], $request);

        $event = SparepartEvent::query()->create([
            'daily_operation_header_id' => $header->id,
            'equipment_header_id' => $validated['equipment_header_id'],
            'part_name' => $validated['part_name'],
            'quantity' => $validated['quantity'],
            'amount_actual' => $validated['amount_actual'],
            'vendor_label' => $validated['vendor_label'],
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'operations.sparepart_saved',
            description: 'Sparepart aktual disimpan.',
            user: $request->user(),
            request: $request,
            subject: $event,
            metadata: $validated,
        );

        return back()->with('status', 'Sparepart aktual berhasil disimpan.');
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        $this->authorizeOperationsMutation($request);

        $mapping = [
            'production' => DailyProductionEntry::class,
            'equipment' => DailyEquipmentUsageEntry::class,
            'expense' => DailyExpenseEntry::class,
            'maintenance' => MaintenanceEvent::class,
            'sparepart' => SparepartEvent::class,
        ];

        abort_unless(isset($mapping[$resource]), 404);

        /** @var Model $model */
        $model = $mapping[$resource]::query()->findOrFail($record);
        $header = match (true) {
            $model instanceof DailyProductionEntry => $model->header,
            $model instanceof DailyEquipmentUsageEntry => $model->header,
            $model instanceof DailyExpenseEntry => $model->header,
            $model instanceof MaintenanceEvent => $model->header,
            $model instanceof SparepartEvent => $model->header,
            default => null,
        };

        if ($header) {
            $this->enforceSiteAccess($header->site_id, $request);
            $this->ensurePeriodWritable($header->period);
        }

        DB::transaction(function () use ($resource, $model, $request): void {
            if ($model instanceof DailyEquipmentUsageEntry) {
                DailyFuelEntry::query()
                    ->where('daily_operation_header_id', $model->daily_operation_header_id)
                    ->where('equipment_header_id', $model->equipment_header_id)
                    ->delete();
            }

            $snapshot = $model->toArray();
            $model->delete();

            AuditLog::record(
                action: 'operations.'.$resource.'_deleted',
                description: 'Data operasional harian dihapus.',
                user: $request->user(),
                request: $request,
                metadata: $snapshot,
            );
        });

        return back()->with('status', 'Data operasional berhasil dihapus.');
    }

    protected function resolveWritableHeader(Site $site, string $operationDate, Request $request): DailyOperationHeader
    {
        $period = $this->metrics->resolveOpenPeriodForDate($site, $operationDate);

        if (! $period) {
            throw ValidationException::withMessages([
                'operation_date' => 'Tanggal operasional tidak masuk ke accounting period mana pun.',
            ]);
        }

        $this->ensurePeriodWritable($period);

        $resolvedDate = Carbon::parse($operationDate)->toDateString();

        $existingHeader = DailyOperationHeader::query()
            ->where('site_id', $site->id)
            ->whereDate('operation_date', $resolvedDate)
            ->first();

        if ($existingHeader) {
            return $existingHeader;
        }

        return DailyOperationHeader::query()->create([
            'site_id' => $site->id,
            'operation_date' => $resolvedDate,
            'accounting_period_id' => $period->id,
            'status' => 'draft',
            'prepared_by' => $request->user()?->id,
        ]);
    }

    protected function ensurePeriodWritable(?AccountingPeriod $period): void
    {
        if (! $period) {
            throw ValidationException::withMessages([
                'period' => 'Accounting period tidak ditemukan.',
            ]);
        }

        if (in_array($period->status, ['closed', 'locked'], true)) {
            throw ValidationException::withMessages([
                'period' => 'Periode ini sudah ditutup atau dikunci sehingga data harian tidak bisa diubah.',
            ]);
        }
    }

    protected function loadHeader(int $siteId, string $operationDate): ?DailyOperationHeader
    {
        return DailyOperationHeader::query()
            ->with([
                'period',
                'productionEntry.goldPriceReferenceVersion',
                'equipmentUsages.equipment',
                'fuelEntries',
                'expenseEntries.costCategory',
                'maintenanceEvents.equipment',
                'sparepartEvents.equipment',
            ])
            ->where('site_id', $siteId)
            ->whereDate('operation_date', $operationDate)
            ->first();
    }

    protected function authorizeOperationsMutation(Request $request): void
    {
        abort_unless($request->user()?->canInputOperations() || $request->user()?->isSuperAdmin(), 403);
    }

    protected function enforceSiteAccess(int $siteId, Request $request): void
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($user->site_id && $user->hasAnyRole(['site_admin', 'supervisor']) && $user->site_id !== $siteId) {
            abort(403);
        }
    }
}
