# HFS Emas Blueprint

Dokumen di folder ini adalah blueprint aplikasi internal keuangan dan operasional tambang emas untuk penggunaan perusahaan nyata.

Dokumen utama:

- `mining-finance-operating-system-blueprint.md`
  - visi sistem, modul, master data, input, output, kalkulasi, role, kontrol, UX
- `mining-data-model.md`
  - entity utama, relasi, effective-dated master data, fact tables, reporting layer
- `mining-workflows-and-controls.md`
  - alur penggunaan, approval, closing period, override, audit trail, lock period
- `mining-input-output-mapping.md`
  - mapping field input ke output, KPI, dan laporan yang dipengaruhi
- `mining-implementation-roadmap.md`
  - urutan implementasi dari foundation sampai dashboard manajemen

Prinsip besar desain:

1. Data sumber hanya diinput sekali pada level yang tepat.
2. Angka turunan dihitung otomatis, tidak boleh diinput manual.
3. Semua master sensitif memakai histori perubahan bertanggal efektif.
4. Semua override, koreksi, dan closing wajib dapat ditelusuri.
5. Sistem harus siap dipakai untuk operasional multi-site dan pelaporan manajemen.
