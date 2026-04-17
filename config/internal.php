<?php

return [
    'brand' => [
        'name' => 'HFS Mining System',
        'short_name' => 'HFS Core',
        'tagline' => 'Internal operations, approvals, and reporting for gold mining teams.',
        'location' => 'Makassar Command Office',
    ],

    'fuel_profiles' => [
        [
            'key' => 'pc50_class',
            'label' => 'Komatsu PC50 / CAT 305 / Kobelco SK50',
            'liters_per_hour' => 6,
            'models' => ['Komatsu PC50', 'CAT 305', 'Kobelco SK50'],
        ],
        [
            'key' => 'pc130_class',
            'label' => 'PC130 / CAT 313 / SK130 / ZX110',
            'liters_per_hour' => 10,
            'models' => ['PC130', 'CAT 313', 'SK130', 'ZX110'],
        ],
        [
            'key' => 'pc200_class',
            'label' => 'PC200 / CAT 320 / SK200 / ZX200 / Sany SY215',
            'liters_per_hour' => 16,
            'models' => ['PC200', 'CAT 320', 'SK200', 'ZX200', 'Sany SY215'],
        ],
        [
            'key' => 'pc300_class',
            'label' => 'PC300 / CAT 330 / SK330 / ZX330 / Sany SY330',
            'liters_per_hour' => 28,
            'models' => ['PC300', 'CAT 330', 'SK330', 'ZX330', 'Sany SY330'],
        ],
        [
            'key' => 'pc400_class',
            'label' => 'PC400 / CAT 349 / SK480 / ZX470',
            'liters_per_hour' => 38,
            'models' => ['PC400', 'CAT 349', 'SK480', 'ZX470'],
        ],
    ],

    'fraud_rules' => [
        'time_tolerance_minutes' => 20,
        'historical_open_jump_threshold_hm' => 1.0,
    ],

    'modules' => [
        [
            'slug' => 'dashboard',
            'label' => 'Dashboard',
            'summary' => 'Ringkasan operasi, status armada, dan antrean persetujuan.',
            'status' => 'active',
            'menu' => true,
            'icon' => 'grid',
            'planned_features' => [
                'KPI produksi harian per site',
                'Ringkasan approval dan notifikasi',
                'Snapshot kondisi armada dan bahan bakar',
            ],
        ],
        [
            'slug' => 'master-data',
            'label' => 'Master Data',
            'summary' => 'Data site, departemen, vendor, alat, material, dan karyawan.',
            'status' => 'active',
            'menu' => true,
            'icon' => 'layers',
            'planned_features' => [
                'Form master site dan departemen',
                'Data vendor, alat, dan material',
                'Validasi referensi lintas modul',
            ],
        ],
        [
            'slug' => 'operations',
            'label' => 'Operasional',
            'summary' => 'Input kegiatan harian, catatan lapangan, produksi, dan hauling.',
            'status' => 'planned',
            'menu' => false,
            'icon' => 'activity',
            'planned_features' => [
                'Laporan shift dan produksi',
                'Tracking hauling dan stockpile',
                'Jam alat, downtime, dan fuel usage',
            ],
        ],
        [
            'slug' => 'inventory',
            'label' => 'Inventori',
            'summary' => 'Kontrol stok gudang, barang masuk/keluar, dan minimum stock.',
            'status' => 'planned',
            'menu' => false,
            'icon' => 'archive',
            'planned_features' => [
                'Daftar item gudang',
                'Transaksi stok masuk dan keluar',
                'Peringatan stok minimum',
            ],
        ],
        [
            'slug' => 'approvals',
            'label' => 'Approval',
            'summary' => 'Alur persetujuan berjenjang untuk biaya, dokumen, dan permintaan.',
            'status' => 'planned',
            'menu' => false,
            'icon' => 'shield',
            'planned_features' => [
                'Approval bertingkat per role',
                'Riwayat keputusan dan komentar',
                'Status pengajuan real-time',
            ],
        ],
        [
            'slug' => 'reports',
            'label' => 'Laporan',
            'summary' => 'Rekap harian, mingguan, dan bulanan dengan ekspor dokumen.',
            'status' => 'planned',
            'menu' => false,
            'icon' => 'bar-chart',
            'planned_features' => [
                'Laporan operasional per site',
                'Ekspor Excel dan PDF',
                'Filter periode dan departemen',
            ],
        ],
        [
            'slug' => 'documents',
            'label' => 'Dokumen',
            'summary' => 'Lampiran surat, arsip lapangan, dan dokumentasi transaksi.',
            'status' => 'planned',
            'menu' => false,
            'icon' => 'folder',
            'planned_features' => [
                'Upload dan kategori dokumen',
                'Lampiran transaksi atau approval',
                'Audit arsip dan riwayat akses',
            ],
        ],
        [
            'slug' => 'settings',
            'label' => 'Pengaturan',
            'summary' => 'Konfigurasi role, menu, modul aktif, dan audit log.',
            'status' => 'active',
            'menu' => true,
            'icon' => 'settings',
            'planned_features' => [
                'Role dan permission',
                'Aktif/nonaktif modul',
                'Audit trail perubahan data',
            ],
        ],
    ],
];
