# Workflow Aplikasi dan Kontrol Internal

## 1. Alur Penggunaan Sistem

### 1.1 Setup Awal

Urutan setup:

1. buat company
2. buat site dan area kerja
3. buat accounting period
4. input master harga acuan
5. input master jabatan dan gaji
6. input master alat
7. input kategori biaya
8. input bonus scheme
9. input target dan parameter
10. atur role, user, dan scope site

### 1.2 Operasional Harian

Urutan input harian:

1. site admin membuka hari kerja site
2. input produksi emas harian
3. input jam kerja alat dan downtime
4. input BBM aktual jika ada
5. input biaya harian jika ada
6. input maintenance atau sparepart jika ada kejadian
7. submit untuk review

### 1.3 Review Harian

Supervisor atau manager site:

1. cek kelengkapan
2. cek anomali terhadap standar
3. approve atau kembalikan untuk koreksi

### 1.4 Closing Bulanan

Finance:

1. finalisasi payroll
2. input overhead bulanan
3. input pajak, depresiasi, bunga
4. input bonus final
5. input koreksi jika ada
6. jalankan preview laporan
7. submit closing

Owner atau director:

1. review ringkasan final
2. approve closing
3. lock period

## 2. Workflow Status

### 2.1 Status Transaksi Harian

- `draft`
- `submitted`
- `reviewed`
- `approved`
- `voided`

### 2.2 Status Closing

- `draft`
- `in_review`
- `approved`
- `closed`
- `locked`
- `reopened`

### 2.3 Aturan Status

- hanya draft yang bebas diedit
- submitted hanya bisa diedit jika dikembalikan
- approved menjadi dasar kalkulasi final
- locked tidak boleh diubah kecuali reopen

## 3. Workflow Perubahan Master Sensitif

Master sensitif:

- gaji
- harga BBM
- harga emas
- parameter alat
- bonus scheme
- target finansial

Alur:

1. user membuat version baru
2. isi tanggal efektif
3. isi alasan perubahan
4. submit approval
5. approver menyetujui
6. version baru menjadi aktif pada tanggal efektif

Catatan:

- histori lama tetap utuh
- laporan lama tidak ikut berubah

## 4. Workflow Override

Override diperbolehkan pada:

- harga emas harian
- BBM aktual
- maintenance aktual
- sparepart aktual
- biaya harian tertentu

Aturan:

- sistem tetap menampilkan default
- user hanya mengubah field override
- override wajib alasan
- sistem menyimpan default, override, dan final value
- override tertentu di atas threshold wajib approval

## 5. Workflow Reopen Period

Digunakan jika period yang sudah locked harus diperbaiki.

Alur:

1. finance atau owner membuat request reopen
2. alasan wajib diisi
3. owner atau director approve
4. period berubah ke `reopened`
5. perubahan dilakukan dengan audit lengkap
6. period ditutup kembali dengan snapshot baru

## 6. Kontrol Internal Minimum

### 6.1 Segregation of Duties

- input harian dilakukan site admin
- review harian dilakukan supervisor
- closing dilakukan finance
- lock period dilakukan owner atau director

### 6.2 Threshold Approval

Contoh:

- perubahan harga BBM > 10 persen butuh owner
- biaya harian di atas nominal tertentu butuh manager site
- koreksi produksi butuh supervisor
- reopen period butuh director

### 6.3 Soft Delete dan Void

Aturan:

- master data boleh soft delete
- transaksi finansial lebih baik void atau reversal
- semua delete dan void wajib alasan

## 7. Audit Trail

Audit trail harus mencatat:

- siapa membuat
- siapa mengubah
- siapa approve
- kapan tindakan dilakukan
- field apa yang berubah
- nilai lama
- nilai baru
- alasan
- device atau IP jika diperlukan

## 8. Checklist Closing Bulanan

Sebelum close, sistem harus memastikan:

- semua hari pada bulan sudah complete atau ditandai no operation
- payroll sudah final
- overhead bulanan sudah lengkap
- pajak dan bunga sudah masuk
- bonus sudah diputuskan atau ditandai pending
- tidak ada draft transaction tersisa
- laporan preview sudah dihasilkan

## 9. Alert dan Exception Monitoring

Sistem sebaiknya punya daftar exception:

- produksi nol tetapi ada biaya besar
- BBM per gram jauh di atas standar
- downtime melebihi target
- margin negatif
- cash balance di bawah minimum
- duplicate transaksi
- period belum closed tetapi bulan berikutnya sudah mulai

## 10. Governance Data

Prinsip:

- setiap site hanya melihat data site-nya kecuali role pusat
- semua angka sensitif punya source dan status
- semua laporan manajemen harus bisa drill down ke sumber
- snapshot final bulanan menjadi referensi resmi perusahaan
