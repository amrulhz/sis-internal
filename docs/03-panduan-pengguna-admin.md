# Panduan Pengguna Panel Admin (`/admin`)

Panduan ini ditujukan bagi tim internal LSPP (super admin, admin sertifikasi, admin keuangan, dan asesor) yang mengoperasikan panel administrasi **SIS LSPP** berbasis Filament v5.

## 1. Akses, Peran, dan Dashboard

### Login & Akses Panel
- Buka `/admin` (jika belum masuk, sistem mengarahkan ke `/admin/login`).
- Hanya akun `User` dengan status **`is_active = true`** yang dapat mengakses panel `/admin`.
- Keluar melalui menu profil di kanan atas (`/admin/logout`).

### Peran Bawaan (`Spatie Permission`)
Saat seeder awal dijalankan, sistem menyediakan 4 peran (`guard_name: web`):
1. `super_admin` — akses penuh pengelolaan sistem dan akun admin.
2. `admin_sertifikasi` — operasional kegiatan, bank soal, hasil uji, dan sertifikat.
3. `admin_keuangan` — pengelolaan invoice, konfirmasi pembayaran, dan pembayaran.
4. `asesor` — peran internal untuk kebutuhan asesmen.

### Dashboard Utama (`SisStatsOverview`)
Halaman awal menampilkan **8 kartu ringkasan** (mode statis tanpa auto-polling agar beban database ringan):

| Kartu Metrik | Informasi Utama | Keterangan Tambahan |
| --- | --- | --- |
| **Kegiatan** | Total kegiatan | Jumlah kegiatan berstatus `approved` |
| **Peserta Kegiatan** | Total peserta terdaftar | Jumlah peserta `DPT / Tertulis` (`is_dpt = true`) |
| **Bank Soal** | Total pertanyaan | Jumlah Skema Uji (`exam_blueprints`) |
| **Hasil Uji** | Total hasil uji | Jumlah hasil berstatus `competent` |
| **Invoice** | Total invoice | Jumlah invoice berstatus `paid` |
| **Total Asesi** | Total partner berkategori `asesi` | Jumlah partner berkategori `asesor` |
| **Institusi** | Total bank/lembaga mitra | Jumlah organisasi terdaftar |
| **Sertifikat Aktif** | Sertifikat berstatus `released` | Jumlah sertifikat berstatus `expired` |

---

## 2. Panduan 7 Grup Menu Navigasi (28 Resource)

Navigasi sidebar `/admin` dikelompokkan menjadi **7 grup** sesuai alur operasional LSPP.

### 2.1 Grup `Kegiatan`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Kegiatan** | `/admin/activities` | Mengelola jadwal kegiatan sertifikasi, refresh, atau kegiatan publik/privat. |
| **Peserta Kegiatan** | `/admin/activity-participants` | Mengelola seluruh peserta terdaftar, status DPT/E-Test, presensi, batal, dan reschedule. |
| **Log Cancel / Reschedule** | `/admin/activity-change-logs` | Riwayat audit pembatalan dan penjadwalan ulang peserta. |

#### Detail Fitur `Kegiatan` (`/admin/activities`)
Pada halaman **Edit Kegiatan**, tersedia **7 tab relasi**:
1. **Sesi** — jadwal jam mulai/selesai, kuota peserta, jendela registrasi *on-site*, tautan meeting.
2. **Skema** — pemetaan sesi terhadap skema sertifikasi, bidang uji, dan metode uji.
3. **Ruang** — alokasi ruang ujian di TUK dan kapasitas kursi.
4. **Pengawas** — penugasan pengawas kegiatan beserta kode otorisasi.
5. **Peserta** — daftar peserta beserta aksi operasional langsung (`approve`, `attend`, `absence`, `cancel`, `reschedule`).
6. **Hasil Uji** — ringkasan hasil uji yang terhubung dengan kegiatan ini.
7. **Invoice** — daftar invoice yang diterbitkan untuk kegiatan ini.

**Aksi pada `Kegiatan`:**
- **`allocate_seats` (Alokasi Kursi):** tersedia di tabel daftar dan header halaman Edit untuk mendistribusikan kursi, ruang, dan pengawas secara otomatis berdasarkan prioritas dan nama peserta.
- **`approve` (Setujui):** menyetujui kegiatan (tersedia di tabel dan header Edit).
- **`cancel` (Batalkan):** membatalkan kegiatan (tersedia di header Edit).

#### Detail Fitur & Aturan Bisnis `Peserta Kegiatan` (`/admin/activity-participants`)
Mendukung pengelolaan ujian tertulis / **DPT** (`is_dpt`, `dpt_method`) dan **E-Test** (`is_e_test`), dengan aksi:
- **`approve` (Setujui):** menyetujui peserta dan menerbitkan **Nomor Surat Penegasan** otomatis (urutan disimpan di `document_sequences`).
- **`attend` (Hadir):** mencatat kehadiran dengan validasi tanggal dan jam terhadap jadwal ujian di zona waktu **`Asia/Jakarta`**, termasuk batas keterlambatan E-Test **21 menit**.
- **`absence` (Tidak Hadir):** tersedia di tab Peserta pada halaman Edit Kegiatan.
- **`cancel` (Batalkan):** membatalkan peserta dan mencatat alasan ke `Log Cancel / Reschedule`.
- **`reschedule` (Jadwal Ulang):** memindahkan peserta ke sesi lain (bisa lintas kegiatan) dengan pencatatan otomatis ke `Log Cancel / Reschedule`.

**Aturan validasi pendaftaran otomatis (`ActivityRegistrationService`):**
1. **Kuota sesi:** jika `quota > 0`, jumlah peserta aktif (selain `cancelled`/`rejected`) tidak boleh melebihi kuota.
2. **Cegah duplikat:** satu peserta tidak boleh terdaftar lebih dari satu kali pada sesi yang sama.
3. **Hierarki sertifikat aktif:** untuk kegiatan non-`refreshment`, peserta tidak boleh mendaftar ke level yang lebih rendah dari sertifikat aktif yang dimilikinya pada bidang uji yang sama (serta memeriksa masa berlaku sertifikat level setara).
4. **Fast-track Manajemen Risiko (MR):** sistem memeriksa riwayat hasil uji dan kepesertaan sebelumnya saat validasi/reschedule.

---

### 2.2 Grup `Bank Soal`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Jenis Soal** | `/admin/question-types` | Master tipe pertanyaan (mis. pilihan ganda, studi kasus, dll.). |
| **Skema Uji** | `/admin/exam-blueprints` | Blueprint ujian per skema sertifikasi (jumlah soal/sesi, durasi jam, syarat & ketentuan, nilai standar). Tab relasi: **Pertanyaan**, **Komposisi Soal**, **Standar Nilai**. Aksi status: `confirm`, `approve`, `draft` (halaman Edit) dan `approve` (tabel). |
| **Pertanyaan** | `/admin/questions` | Bank soal lengkap beserta tab **Opsi Jawaban** (penanda kunci jawaban benar `is_correct` hanya dikelola di panel admin dan **tidak pernah** dikirim ke API soal peserta). |
| **Komposisi Soal** | `/admin/exam-compositions` | Aturan komposisi/proporsi soal per blueprint. Aksi: `confirm`, `approve`. |
| **Standar Nilai** | `/admin/passing-scores` | Override batas nilai lulus (*passing score*) berdasarkan rentang tanggal & institusi (dicegah tumpang tindih tanggal). Aksi: `approve`. |

**Urutan prioritas penentuan *Passing Score* (`PassingScoreResolverService`):**
1. Override `Standar Nilai` berstatus `approved` yang sesuai tanggal ujian dan **khusus institusi** peserta.
2. Override `Standar Nilai` berstatus `approved` yang berlaku global (`institution_id = NULL`).
3. Nilai `standard_score` pada `Skema Uji` (`exam_blueprints`) jika `> 0`.
4. Nilai default sistem: **`67.0`** untuk skema khusus (*Treasury Dealer*, *Kepatuhan Perbankan - Executive*, *Kepatuhan Perbankan - Executive Syariah*), atau **`66.0`** untuk skema lainnya.

---

### 2.3 Grup `Sertifikasi`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Hasil Uji** | `/admin/exam-results` | Daftar skor, status (`competent`, `not_competent`, `absent`, `aborted`, `not_continued`, `rescheduled`), dan jawaban ujian. Aksi **`generate_transcript`** (tabel & Edit) membentuk/memperbarui transkrip nilai per unit kompetensi dan jenis soal. |
| **Matrix Nilai** | `/admin/grade-matrices` | Definisi rentang skor menjadi grade huruf dan predikat (tab relasi: **Grades** dan **Predicates**). Aksi **`approve`** menjaga agar hanya **1 matriks aktif/approved** per skema. |
| **Sertifikat** | `/admin/certificates` | Arsip & pengelolaan sertifikat peserta lengkap dengan UUID `verification_token` dan `legacy_hash`. Aksi **`verify`** membuka halaman verifikasi publik `/verify/certificate/{token}`. |

---

### 2.4 Grup `Keuangan`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Invoice** | `/admin/invoices` | Pembuatan, perhitungan pajak resmi CR, pengiriman email, cetak, pelunasan, dan pembatalan tagihan. |
| **Konfirmasi Pembayaran** | `/admin/payment-confirmations` | Verifikasi bukti pembayaran yang diunggah peserta/PIC maupun melalui API. |
| **Pembayaran** | `/admin/payments` | Pencatatan transaksi pembayaran yang sudah terealisasi. |

#### Rumus Resmi CR Perhitungan PPN 11% (`InvoiceTaxCalculator`)
Perhitungan pada sistem ini mengikuti ketentuan resmi *Change Request (CR)* kantor:

```text
DPP (tax_base)    = max(0, subtotal + biaya_admin - diskon)
PPN               = ceil(DPP × ppn_rate / 100)
Total Tagihan     = DPP + PPN
PPh               = round(DPP × pph_rate / 100, 2)
Net Diterima      = ceil(Total Tagihan - PPh)
```

**Contoh sesuai dokumen CR (3 peserta Jenjang 7):**
- Biaya uji: `3 × Rp 6.000.000 = Rp 18.000.000`
- Biaya admin: `2 × Rp 2.000.000 = Rp 4.000.000`
- Diskon biaya: `3 × Rp 500.000 = (Rp 1.500.000)`
- **DPP (`tax_base`):** `18.000.000 + 4.000.000 - 1.500.000 = Rp 20.500.000`
- **PPN 11%:** `ceil(20.500.000 × 11 / 100) = Rp 2.255.000`
- **Total Tagihan:** `20.500.000 + 2.255.000 = Rp 22.755.000`

#### Penomoran & Terbilang Invoice
- Format penomoran **`2024+`**: `{0001}INV/LSP-LSPP/{FIELD|SUR}{MM}{YY}` (nomor urut 4 digit, kode bidang uji atau `SUR`, bulan 2 digit, dan tahun 2 digit).
- Teks **Terbilang Rupiah** dihitung otomatis menggunakan `IndonesianTerbilang` (telah memperbaiki bug pembagi miliar pada sistem legacy).

#### Aksi pada `Invoice`
- **`recalculate` (Hitung Ulang Pajak CR):** tersedia di tabel dan header Edit untuk memperbarui DPP, PPN, Total, PPh, dan Net Diterima.
- **`send_invoice` (Kirim Invoice):** membuka modal alamat email penerima (otomatis terisi email peserta untuk `pribadi` atau email PIC untuk `perusahaan`) dan mengirim email **tepat 1×** (memperbaiki bug *double-send* legacy).
- **`print` (Cetak Invoice):** membuka tampilan cetak `/admin/invoices/{id}/print` di tab baru.
- **`mark_paid` (Tandai Lunas):** mengubah status invoice menjadi `paid`.
- **`cancel` (Batalkan):** mengubah status invoice menjadi `cancelled`.
- Tab relasi **Konfirmasi** pada Edit Invoice juga menyediakan aksi **`accept`** untuk menyetujui konfirmasi pembayaran langsung.

#### Aksi pada `Konfirmasi Pembayaran` (`/admin/payment-confirmations`)
- **`accept`:** menerima konfirmasi pembayaran.
- **`cancel`:** menolak/membatalkan konfirmasi pembayaran.
- **`print`:** membuka tampilan cetak bukti konfirmasi `/admin/payment-confirmations/{id}/print`.

---

### 2.5 Grup `Kontak`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Institusi** | `/admin/institutions` | Data bank/lembaga mitra. Tab relasi: **PIC Institusi** (bisa tambah/edit/reset akun PIC langsung) dan **Invoice**. |
| **PIC Institusi** | `/admin/institution-pics` | Pengelolaan mandiri seluruh akun PIC lintas institusi (filter institusi, wajib reset password, status aktif, serta bidang uji). |
| **Peserta / Asesor** | `/admin/partners` | Data asesi, asesor, dan tenaga ahli (~197 ribu data migrasi dengan *simple pagination* dan *deferred loading*). Tab relasi: **Kegiatan**, **Hasil Uji**, **Sertifikat** (aksi `verify`), **Riwayat Pekerjaan**, dan **Riwayat Pendidikan**. |

---

### 2.6 Grup `Notifikasi`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Notifikasi Aplikasi** | `/admin/app-notifications` | Log notifikasi dalam aplikasi yang dikirim ke peserta atau PIC. |
| **Integrasi WhatsApp** | `/admin/whats-app-integrations` | Konfigurasi gateway WhatsApp (mis. Verihubs) dengan pilihan mode **`sandbox`** vs **`production`**. Kredensial sensitif (`app_id`, `app_key`, `webhook_secret`) disimpan dalam kondisi **terenkripsi** (`encrypted` cast) dan tidak pernah ditulis ke file log. |

> **Catatan migrasi:** Kredensial WhatsApp dari sistem Odoo 10 legacy sengaja **tidak** dimigrasi. Admin wajib menginput ulang kredensial aktif sebelum mengaktifkan pengiriman WhatsApp.

---

### 2.7 Grup `Master Data`

| Menu | URL | Fungsi Utama |
| --- | --- | --- |
| **Skema Sertifikasi** | `/admin/certification-schemes` | Master skema, kode, level, dan prioritas jenjang sertifikasi. |
| **TUK** | `/admin/tuk-locations` | Lokasi Tempat Uji Kompetensi beserta tab relasi **Ruang**. |
| **Bidang Uji** | `/admin/field-of-tests` | Daftar bidang uji (MR, Kepatuhan, Treasury, dll.). |
| **Metode Uji** | `/admin/test-methods` | Metode ujian (ETS / E-Test, dll.). |
| **Skema Pajak** | `/admin/tax-schemes` | Pengaturan tarif PPN/PPh dan detail skema pajak. |
| **Keterangan Peserta (Legacy)** | `/admin/participant-notes` | Referensi catatan status peserta bawaan sistem lama. |
| **Pengguna Admin** | `/admin/users` | Manajemen akun panel `/admin`, peran (`roles`), status aktif, dan reset password admin. |

---

## 3. Panduan Manajemen Akun & Reset Password dari Admin

Demi keamanan, seluruh password akun migrasi Odoo 10 (`partners` dan `institution_pics`) sengaja dikosongkan (`NULL`) dengan penanda `must_reset_password = true`. Admin dapat membantu reset/aktivasi akun langsung dari `/admin`.

### 3.1 Reset / Aktivasi Akun Peserta (`Partner`) & PIC Institusi (`InstitutionPic`)

Tiga aksi akun tersedia di:
- **Peserta / Asesor:** `Kontak → Peserta / Asesor` (ikon aksi per baris tabel **dan** header halaman **Edit**).
- **PIC Institusi:** `Kontak → PIC Institusi` (tabel & header **Edit**) **dan** tab **PIC Institusi** di halaman Edit suatu `Institusi`.

| Tombol Aksi | Fungsi & Perilaku |
| --- | --- |
| **Setel Password** | Membuka modal untuk mengisi *Password Baru* (minimal 8 karakter + konfirmasi). Admin dapat mencentang opsi **"Wajibkan reset password saat login berikutnya"**. Menyimpan hash baru, menghapus `remember_token`, dan menonaktifkan seluruh tautan reset lama. |
| **Kirim Link Aktivasi** | Meminta konfirmasi, lalu membuat token acak 32 byte (disimpan hanya sebagai hash **SHA-256** di `portal_password_resets`, berlaku **60 menit**) dan mengirimkannya via email. Jika akun belum memiliki email, sistem menampilkan notifikasi gagal. |
| **Wajibkan Reset Password** | Mengosongkan kolom `password` menjadi `NULL`, menyetel `must_reset_password = true`, menghapus `remember_token`, dan menutup semua tautan reset lama. Jika pengguna sedang login di portal, sesi akan otomatis dikeluarkan pada akses halaman berikutnya dan diarahkan ke `/portal/activate`. |

> **Perbedaan mode lokal vs produksi untuk "Kirim Link Aktivasi":**
> - **Mode lokal (`APP_ENV=local`):** selain dicatat ke `app/storage/logs/laravel.log` (`MAIL_MAILER=log`), URL aktivasi sekali pakai juga ditampilkan dalam notifikasi persisten di layar admin untuk mempermudah pengujian.
> - **Selain mode lokal (staging/produksi):** URL aktivasi **tidak pernah** ditampilkan di antarmuka admin; tautan hanya dikirim ke alamat email pemilik akun.

### 3.2 Reset Password & Manajemen Akun Admin (`Pengguna Admin`)
Buka **`Master Data → Pengguna Admin`** (`/admin/users`):
- **Tambah Admin Baru:** isi Nama, Email (unik), No. Registrasi (opsional), Password (wajib saat buat baru, minimal 8 karakter), pilih satu atau lebih **Peran**, dan atur toggle **Aktif**.
- **Edit Admin:** mengosongkan kolom Password saat edit **tidak** akan mengubah password lama.
- **Proteksi Keamanan:** toggle **Aktif** otomatis dinonaktifkan saat admin membuka profil dirinya sendiri sehingga admin tidak dapat mengunci akun sendiri secara tidak sengaja.
- **Reset Password:** klik tombol **`Reset Password`** pada baris tabel atau header halaman Edit, masukkan Password Baru (minimal 8 karakter) dan konfirmasi. Password diperbarui dalam bentuk hash dan `remember_token` dihapus.
