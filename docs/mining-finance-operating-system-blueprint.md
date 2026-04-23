# Blueprint Sistem Keuangan dan Operasional Tambang Emas

## 1. Ringkasan Tujuan Sistem

Sistem ini dirancang sebagai aplikasi internal perusahaan tambang emas yang dipakai untuk operasional nyata, bukan demo. Fokus utama sistem adalah:

1. mengurangi input manual yang berulang
2. memisahkan data master, transaksi harian, dan closing periodik
3. menghitung seluruh angka turunan secara otomatis
4. menyediakan dashboard profesional untuk owner, manajemen, finance, dan operasional
5. menjaga akurasi, auditability, dan keterlacakan data sampai level sumber

Prinsip operasional:

- user hanya menginput data sumber
- sistem menghitung revenue, biaya, margin, cashflow, KPI, dan analisis secara otomatis
- semua data master sensitif memakai effective date dan histori perubahan
- setiap perubahan penting punya jejak audit
- setiap periode laporan punya status draft, reviewed, approved, closed, dan locked

## 2. Daftar Modul

| Modul | Tujuan | Pengguna Utama |
| --- | --- | --- |
| Dashboard Utama | Ringkasan profitabilitas, cash, KPI, alert, target | Owner, Director, Manager |
| Master Data | Mengelola data tetap dan parameternya | Finance, System Admin |
| Input Harian Operasional | Menginput data harian site yang benar-benar berubah | Site Admin, Supervisor |
| Input Bulanan / Closing | Menyelesaikan payroll, overhead, pajak, depresiasi, bonus, penyesuaian | Finance |
| Produksi Emas | Produksi harian, harga emas, loss, realisasi penjualan | Operasional, Finance |
| Alat dan BBM | Jam kerja alat, downtime, BBM standar dan aktual, stok BBM | Operasional |
| Tenaga Kerja dan Payroll | Master jabatan, gaji, headcount, payroll bulanan | Finance, HR/Admin |
| Bonus dan Pembagian Hasil | Skema bonus, target minimum, distribusi bonus | Finance, Management |
| Laporan Laba Rugi | Menyajikan laporan laba rugi profesional per periode dan site | Owner, Finance |
| Laporan Cashflow | Menyajikan arus kas operasional, investasi, pendanaan | Owner, Finance |
| KPI dan Analisis | Menyajikan cost per gram, efisiensi BBM, margin, target, BEP | Management |
| Audit Trail | Melihat semua perubahan master dan transaksi | Owner, Internal Control |
| Role dan Hak Akses | Mengatur permission per modul, site, dan approval level | System Admin |
| Forecasting dan Target | Menghitung target produksi, profit, runway, forecast bulan berjalan | Owner, Management |
| Export Laporan | Menghasilkan PDF/Excel untuk laporan manajemen dan kontrol | Finance, Owner |

## 3. Master Data

Master data harus dikelola lewat halaman khusus, dapat diedit jika ada perubahan, dan setiap perubahan harus menyimpan histori. Nilai master yang sensitif tidak boleh langsung di-overwrite tanpa jejak.

### 3.1 Master Perusahaan dan Site

Field:

- nama perusahaan
- kode perusahaan
- nama site
- kode site
- lokasi site
- pit atau area kerja
- status aktif/nonaktif
- timezone site

Fungsi:

- menjadi dasar semua transaksi harian dan laporan periodik
- dipakai untuk segmentasi laporan per company, per site, per pit

### 3.2 Master Harga Acuan

Field:

- harga emas bijian default
- harga emas batangan default
- harga BBM default
- harga chemical default
- harga suku cadang standar tertentu
- tanggal efektif
- alasan perubahan

Aturan:

- jika harga harian tidak diisi, sistem memakai harga acuan aktif
- perubahan harga tidak mengubah histori laporan lama

### 3.3 Master Jabatan dan Gaji

Field:

- nama jabatan
- tipe jabatan
- jumlah default personel
- gaji pokok default
- tunjangan default
- direct labor atau overhead labor
- status aktif
- tanggal efektif

Contoh jabatan:

- operator
- helper
- mekanik
- mandor
- admin
- security
- processing team
- jabatan lain

Aturan:

- gaji hanya diinput di master
- payroll bulanan mengambil nilai master aktif pada periode tersebut
- jika ada kenaikan gaji, sistem membuat versi baru dengan tanggal efektif baru

### 3.4 Master Alat

Field:

- kode alat
- nama alat
- tipe alat
- kategori alat
- kapasitas atau tonase
- status milik atau sewa
- konsumsi BBM standar per jam
- jam kerja standar per hari
- maintenance standar per hari atau per gram
- sparepart standar per hari atau per gram
- site penempatan
- status aktif atau nonaktif
- tanggal efektif parameter

Aturan:

- parameter alat adalah default kalkulasi
- user harian hanya input jam kerja, downtime, dan aktual jika berbeda

### 3.5 Master Kategori Biaya

Field:

- nama kategori biaya
- grup biaya
- klasifikasi P&L: COGS, OPEX, non-operating, CAPEX
- klasifikasi cashflow: operating, investing, financing
- status aktif
- level approval

Contoh kategori:

- BBM
- maintenance
- sparepart
- operator
- helper
- admin
- mandor
- makan
- logistik
- camp
- keamanan
- izin
- pajak
- bunga
- depresiasi
- biaya lain

### 3.6 Master Bonus

Field:

- nama skema bonus
- basis bonus: gram, omzet, profit
- persentase bonus default
- target minimum aktif
- distribusi per jabatan
- status aktif
- tanggal efektif

### 3.7 Master Target dan Parameter

Field:

- target produksi minimum
- target produksi aman
- target profit
- target cash minimum
- target margin minimum
- target BEP produksi
- target efisiensi BBM
- target downtime maksimum

### 3.8 Master Tambahan yang Disarankan

- vendor
- chemical
- material processing
- fasilitas pinjaman
- rekening kas/bank
- akun mapping laporan
- approval matrix
- jenis koreksi
- reason code override

## 4. Input Harian

Input harian harus singkat. User harian hanya mengisi data yang benar-benar berubah pada hari tersebut.

### 4.1 Input Harian Produksi

Field wajib:

- tanggal
- site
- produksi emas harian (gram)

Field opsional:

- jenis penjualan atau jenis harga yang dipakai
- harga emas aktual harian bila override
- loss atau kehilangan produksi
- catatan harian

Field otomatis:

- revenue harian
- revenue per gram
- variance terhadap target

### 4.2 Input Harian Alat dan BBM

Field wajib:

- tanggal
- site
- alat
- jam kerja aktual
- downtime aktual

Field opsional:

- liter BBM aktual
- biaya BBM aktual
- catatan alat

Field otomatis:

- liter BBM default dari standar x jam kerja
- biaya BBM default
- utilisasi alat
- downtime rate
- efisiensi BBM

### 4.3 Input Harian Maintenance

Field wajib jika ada kejadian:

- tanggal
- alat
- deskripsi kejadian

Field opsional:

- nilai aktual
- vendor
- attachment

Field otomatis:

- jika tidak ada input aktual dan policy perusahaan memakai standar, sistem pakai maintenance standar

### 4.4 Input Harian Sparepart

Field wajib jika ada kejadian:

- tanggal
- alat
- item

Field opsional:

- qty
- nilai aktual
- vendor
- note

### 4.5 Input Harian Biaya

Field wajib:

- tanggal
- site
- kategori biaya
- nilai
- deskripsi singkat

Field opsional:

- vendor
- attachment
- note

Field otomatis:

- mapping ke COGS, OPEX, non-operating, atau CAPEX
- mapping ke cashflow

### 4.6 Input Stok BBM

Field:

- tanggal
- site
- transaksi masuk atau keluar
- qty liter
- harga per liter
- vendor jika ada
- referensi dokumen

## 5. Input Bulanan

Data bulanan dipakai saat closing, bukan diminta di form harian.

### 5.1 Payroll Bulanan

Field:

- periode
- site
- jumlah aktual personel per jabatan
- payroll final
- tunjangan tambahan
- penyesuaian payroll

Output:

- total direct labor
- total overhead labor
- payroll ratio

### 5.2 Overhead Bulanan

Field:

- camp
- logistik
- keamanan
- kantor
- komunikasi
- izin atau legal
- biaya umum lain

### 5.3 Pajak, Depresiasi, Amortisasi, Bunga

Field:

- jenis biaya
- nilai
- referensi
- periode
- note

### 5.4 Bonus Bulanan

Field:

- skema bonus
- basis aktual
- nilai bonus final
- adjustment
- approval note

### 5.5 Koreksi dan Closing

Field:

- koreksi stok
- koreksi produksi
- koreksi bonus
- alasan koreksi
- approver

## 6. Input Sekali vs Input Berulang

| Tipe | Contoh | Aturan Sistem |
| --- | --- | --- |
| Input sekali / fix master | gaji, harga default, parameter alat, target, bonus scheme | disimpan di master bertanggal efektif |
| Input berulang harian | produksi, jam alat, BBM aktual, downtime, biaya harian | hanya data yang berubah |
| Input berulang bulanan | payroll final, overhead, pajak, depresiasi, bunga, bonus final | hanya saat closing |

Aturan tegas:

- gaji operator tidak boleh diminta tiap hari
- harga BBM default tidak boleh diminta ulang tiap hari
- konsumsi BBM standar alat tidak boleh diminta ulang tiap hari
- semua angka turunan harus dihitung sistem

## 7. Output Laporan

### 7.1 Dashboard Ringkasan

Tampilkan:

- revenue hari ini
- revenue bulan ini
- total cost hari ini
- total cost bulan ini
- gross profit
- operating profit
- net profit
- gross margin
- operating margin
- net margin
- cost per gram
- COGS per gram
- operating cost per gram
- BEP gram
- burn rate
- runway
- cash balance
- produksi harian
- produksi bulanan
- efisiensi BBM
- downtime alat

### 7.2 Laporan Laba Rugi

Struktur:

- revenue
- COGS
- gross profit
- OPEX
- operating profit
- non-operating expense
- tax
- net profit

### 7.3 Laporan Cashflow

Struktur:

- saldo awal
- cash in
- cash out
- saldo akhir
- operating cashflow
- investing cashflow
- financing cashflow

### 7.4 Laporan KPI Tambang

Tampilkan:

- produksi per hari
- produksi per bulan
- cost per gram
- BBM per gram
- maintenance per gram
- sparepart per gram
- bonus per gram
- revenue per gram
- margin per gram

### 7.5 Laporan Efisiensi Alat

Tampilkan:

- jam kerja
- downtime
- konsumsi BBM
- biaya BBM
- biaya maintenance
- biaya sparepart
- total biaya alat
- biaya alat per gram

### 7.6 Laporan Payroll

Tampilkan:

- total gaji per jabatan
- direct labor vs overhead labor
- payroll ratio terhadap revenue

### 7.7 Laporan Bonus

Tampilkan:

- bonus total
- bonus per jabatan
- bonus ratio
- bonus vs profit

### 7.8 Laporan Perubahan Master

Tampilkan:

- histori perubahan gaji
- histori perubahan harga BBM
- histori perubahan harga emas
- histori parameter alat
- histori skema bonus

## 8. Rumus Kalkulasi Utama

| Metrik | Rumus |
| --- | --- |
| Revenue | produksi gram x harga emas pakai |
| Harga emas pakai | override harian jika ada, selain itu harga default aktif |
| Biaya BBM | konsumsi BBM pakai x harga BBM pakai |
| Konsumsi BBM pakai | aktual jika diisi, selain itu standar alat x jam kerja |
| Maintenance | aktual jika ada, selain itu standar maintenance sesuai policy |
| Sparepart | aktual jika ada, selain itu standar sparepart sesuai policy |
| Payroll total | payroll direct + payroll overhead + tunjangan + adjustment |
| COGS | BBM + maintenance + sparepart + direct labor + chemical + biaya langsung lain |
| Gross Profit | revenue - COGS |
| Gross Margin | gross profit / revenue x 100% |
| OPEX | overhead labor + admin + camp + logistik + kantor + komunikasi + biaya operasional umum lain |
| Operating Profit | gross profit - OPEX |
| Operating Margin | operating profit / revenue x 100% |
| Non-operating Expense | bunga + denda + biaya non-operasional lain + pajak jika dipisah |
| Net Profit | operating profit - non-operating expense - tax |
| Net Margin | net profit / revenue x 100% |
| Cost per Gram | total biaya / total gram produksi |
| COGS per Gram | total COGS / total gram produksi |
| Operating Cost per Gram | total OPEX / total gram produksi |
| BEP Gram | total cost / harga emas per gram |
| Burn Rate | total cash out per bulan |
| Runway | cash available / burn rate |
| ROI | net profit / total investment x 100% |
| Operating Ratio | operating expense / revenue x 100% |
| Bonus Ratio | total bonus / revenue x 100% |
| Liter per Gram | total liter BBM / total gram |
| Biaya BBM per Gram | biaya BBM / total gram |
| Utilisasi Alat | jam efektif / jam standar tersedia x 100% |
| Downtime Rate | downtime / available hours x 100% |
| Biaya Alat per Gram | total cost alat / gram produksi terkait |

## 9. Role dan Permission

### 9.1 Owner / Director

Hak:

- lihat seluruh dashboard dan laporan
- lihat semua margin, rasio, cashflow, KPI
- approve perubahan sensitif
- approve closing dan reopen
- lock period

### 9.2 Finance / Accounting

Hak:

- input closing bulanan
- input cashflow
- input payroll
- kelola biaya
- kelola master tertentu
- export laporan keuangan

### 9.3 Site Admin / Operasional

Hak:

- input produksi harian
- input alat dan BBM
- input biaya harian
- input downtime
- input catatan site

Batasan:

- tidak boleh ubah gaji
- tidak boleh ubah harga acuan sensitif tanpa approval

### 9.4 Supervisor / Manager Site

Hak:

- review input harian
- lihat KPI operasional
- approve koreksi harian tertentu

## 10. Audit Trail dan Kontrol Internal

Sistem wajib menyediakan:

- histori perubahan master data
- histori perubahan transaksi
- created by, updated by, approved by
- timestamp lengkap
- old value vs new value
- penanda default vs override
- approval flow untuk data sensitif
- period lock setelah closing
- soft delete dengan histori
- validasi angka negatif
- validasi pembagian nol
- log khusus untuk perubahan gaji, bonus, harga emas, harga BBM, biaya besar

## 11. Struktur Entity atau Data Utama

Entity utama dijelaskan detail pada dokumen `mining-data-model.md`, namun inti desainnya adalah:

- company dan site
- accounting period
- master headers dan master versions
- daily transaction headers dan details
- monthly closing transactions
- calculation facts
- approval dan audit log
- report snapshot

## 12. Alur Penggunaan Aplikasi

### 12.1 Setup Awal

User mengisi master:

- perusahaan
- site
- alat
- gaji
- bonus
- harga default
- kategori biaya
- target

### 12.2 Operasional Harian

User hanya input:

- produksi
- jam kerja alat
- BBM
- downtime
- biaya harian tertentu
- catatan

### 12.3 Closing Bulanan

Finance input:

- payroll bulanan
- biaya overhead
- pajak
- depresiasi
- bunga
- koreksi
- finalisasi bonus

### 12.4 Hasil Otomatis

Sistem otomatis:

- hitung laba rugi
- hitung cashflow
- hitung margin
- hitung KPI
- tampilkan dashboard
- siapkan export

## 13. Validasi dan Edge Cases

Validasi minimum:

- field wajib tidak boleh kosong
- nilai produksi tidak boleh negatif
- nilai biaya tidak boleh negatif kecuali tipe koreksi
- override wajib alasan
- data tidak boleh diedit saat periode locked
- master sensitif wajib approval jika diatur begitu

Edge cases yang harus ditangani:

- revenue nol
- produksi nol tapi biaya ada
- perubahan harga di tengah periode
- alat nonaktif tapi ada transaksi
- duplicate input harian
- payroll berubah di tengah bulan
- dua versi master overlap
- closing direopen

## 14. Saran Implementasi UX Agar Input Tidak Berat

- pisahkan input harian menjadi halaman pendek
- gunakan default dari master secara otomatis
- tampilkan field otomatis sebagai read-only
- sediakan copy from yesterday untuk alat aktif
- sediakan preset rentang tanggal
- tampilkan warning jika angka jauh dari standar
- buat dashboard per persona: owner, finance, operasional
- sediakan draft autosave
- pakai checklist closing bulanan

## 15. Tabel Mapping: Field Input ke Output yang Dipengaruhi

| Input | Output yang Dipengaruhi |
| --- | --- |
| produksi emas harian | revenue, GP, margin, cost per gram, target analysis |
| harga emas override | revenue, margin, BEP, forecast |
| jam kerja alat | BBM default, biaya BBM, utilisasi, biaya alat |
| downtime alat | downtime rate, utilisasi, KPI alat |
| BBM aktual | biaya BBM, COGS, cash out, efisiensi BBM |
| maintenance aktual | maintenance cost, COGS, cost alat, cost per gram |
| sparepart aktual | sparepart cost, COGS, cost alat, cost per gram |
| biaya harian lain | OPEX atau COGS, operating profit, burn rate, cash out |
| payroll bulanan | total payroll, direct vs overhead, ratio payroll |
| tunjangan tambahan | payroll total, OPEX atau COGS |
| pajak | net profit, cash out |
| depresiasi | laba rugi, analisis cost |
| bunga | non-operating expense, financing cashflow |
| bonus final | bonus ratio, net profit, analisis SDM |
| stok BBM | saldo BBM, cashflow, biaya BBM jika pakai stock costing |
| target parameter | dashboard variance, forecast, alert |
