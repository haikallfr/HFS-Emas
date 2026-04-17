<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OperatorEquipmentController extends Controller
{
    public function index(Request $request): Response
    {
        $operators = User::query()
            ->where('role', 'operator')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'equipment_model']);

        return Inertia::render('Admin/OperatorEquipment', [
            'operators' => $operators,
            'equipmentOptions' => collect(config('internal.fuel_profiles'))
                ->flatMap(fn (array $profile): array => array_map(
                    fn (string $model): array => [
                        'value' => $model,
                        'label' => $model,
                        'rate' => $profile['liters_per_hour'],
                        'group' => $profile['label'],
                    ],
                    $profile['models']
                ))
                ->values()
                ->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'operator', 404);

        $validated = $request->validate([
            'equipment_model' => ['required', 'string', 'max:255', 'in:'.implode(',', $this->equipmentModels())],
        ]);

        $user->update([
            'equipment_model' => $validated['equipment_model'],
        ]);

        AuditLog::record(
            action: 'operator.equipment_updated',
            description: 'Super admin mengubah unit alat operator.',
            user: $request->user(),
            request: $request,
            subject: $user,
            metadata: [
                'operator_id' => $user->id,
                'operator_email' => $user->email,
                'equipment_model' => $user->equipment_model,
            ],
        );

        return redirect()
            ->route('admin.operators.index')
            ->with('status', 'Unit alat operator berhasil diperbarui.');
    }

    protected function equipmentModels(): array
    {
        return collect(config('internal.fuel_profiles'))
            ->flatMap(fn (array $profile): array => $profile['models'])
            ->values()
            ->all();
    }
}
