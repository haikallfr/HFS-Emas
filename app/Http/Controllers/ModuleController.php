<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ModuleController extends Controller
{
    public function show(Request $request, string $module): Response
    {
        $modules = collect(config('internal.modules'));
        $record = $modules->firstWhere('slug', $module);

        abort_if(blank($record), 404);

        return Inertia::render('Module', [
            'module' => $record,
            'activeCount' => $modules->where('status', 'active')->count(),
            'menuCount' => $modules->where('menu', true)->count(),
            'nextModules' => $modules
                ->reject(fn (array $item): bool => $item['slug'] === $module)
                ->take(3)
                ->map(fn (array $item): array => Arr::only($item, ['slug', 'label', 'summary', 'status']))
                ->values(),
            'notes' => [
                'Halaman ini masih berupa blueprint supaya modul bisa diputuskan aktif atau disembunyikan lebih dulu.',
                'Struktur backend, route, dan menu sudah disiapkan agar fitur bisa ditambahkan tanpa bongkar fondasi.',
                'Saat Anda memberi daftar fitur final, modul ini bisa langsung diisi workflow, tabel, dan form operasional.',
            ],
        ]);
    }
}
