# HFS Emas

HFS Emas adalah aplikasi internal perusahaan untuk operasional dan analisis keuangan tambang emas. Project ini menempatkan input harian sesingkat mungkin, tetapi menghasilkan kalkulasi keuangan dan KPI operasional yang lengkap.

## Fokus Sistem

- memisahkan master data, transaksi harian, dan closing bulanan
- menghitung seluruh angka turunan secara otomatis
- menjaga keterlacakan data dan histori perubahan
- mendukung kebutuhan owner, manajemen, finance, dan operasional site
- siap dikembangkan menjadi sistem perusahaan nyata, bukan sekadar demo

## Blueprint Bisnis dan Data

Dokumen desain utama tersedia di folder [`docs`](docs/README.md):

- [HFS Blueprint](docs/mining-finance-operating-system-blueprint.md)
- [Data Model](docs/mining-data-model.md)
- [Workflow dan Kontrol](docs/mining-workflows-and-controls.md)
- [Mapping Input ke Output](docs/mining-input-output-mapping.md)
- [Roadmap Implementasi](docs/mining-implementation-roadmap.md)

## Area Fungsional yang Sudah Menjadi Arah Pengembangan

- dashboard manajemen
- audit trail dan histori perubahan
- monitoring operasional harian
- fondasi master data dan role access
- blueprint keuangan, payroll, bonus, closing period, dan KPI tambang

## Prinsip Pengembangan

1. Field sumber diinput sekali pada level yang tepat.
2. Nilai turunan seperti margin, profit, cost per gram, dan BEP dihitung otomatis.
3. Master sensitif seperti harga, gaji, dan parameter alat memakai histori bertanggal efektif.
4. Override, approval, closing, dan reopen period wajib punya audit trail.
5. Laporan manajemen harus bisa drill down sampai ke transaksi sumber.

## Menjalankan Project

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## Akun Seed Awal

- super admin: `haikal@local.test` / `haikal123`
- operator: `operator@local.test` / `operator123`
