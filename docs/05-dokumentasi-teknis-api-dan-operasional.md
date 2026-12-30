# Dokumentasi Teknis, Referensi API `/api/v1`, dan Operasional

Dokumen ini memuat ringkasan arsitektur aplikasi **SIS LSPP**, referensi lengkap seluruh endpoint REST API `/api/v1`, perintah Artisan/ETL, panduan akun demo lokal, serta checklist sebelum *go-live* produksi.

---

## 1. Ringkasan Arsitektur & Database

| Komponen | Spesifikasi |
| --- | --- |
| **Framework** | Laravel `13.49` (Modular Monolith) |
| **Panel Admin** | Filament `v5.12` (`/admin`) |
| **Portal Mandiri** | Blade views (`/portal/peserta`, `/portal/pic`) |
| **API Auth** | Laravel Sanctum (`auth:sanctum`) |
| **RBAC Admin** | Spatie Permission (`super_admin`, `admin_sertifikasi`, `admin_keuangan`, `asesor`) |
| **Database** | PostgreSQL `17` |

### Daftar Database PostgreSQL Lokal
1. **`sis_lspp`** — database aplikasi utama (hasil migrasi ETL Fase 1–4 + tabel autentikasi portal).
2. **`sis_lspp_testing`** — database khusus pengujian PHPUnit (diatur melalui `app/phpunit.xml`).
3. **`legacy_odoo`** — arsip *read-only* hasil restore dump Odoo 10 / PostgreSQL 10.14 (sumber perintah ETL). **Jangan mengubah atau menghapus isi database ini.**

### Guard Autentikasi (`config/auth.php`)
- `web` — panel admin Filament (`/admin`) berbasis model `User`.
- `partner` — Portal Peserta (`/portal/peserta`) berbasis model `Partner`.
- `pic` — Portal PIC Institusi (`/portal/pic`) berbasis model `InstitutionPic`.
- `sanctum` — endpoint REST API terproteksi (`/api/v1/*`).

### Catatan Batasan Implementasi Saat Ini
- Pelaksanaan ujian CBT/E-Test (menampilkan soal & menyimpan jawaban peserta) disediakan melalui REST API `/api/v1/exams/*` dan `/api/v1/exam-blueprints/*`; belum terdapat antarmuka web CBT pengerjaan soal di `/portal/peserta`.
- Pengiriman email lokal menggunakan `MAIL_MAILER=log` (tersimpan di `app/storage/logs/laravel.log`).

---

## 2. Referensi Lengkap REST API `/api/v1`

Seluruh route berada di bawah prefiks `/api/v1` (`app/routes/api.php`), terdiri dari **3 endpoint publik** dan **11 endpoint terproteksi `auth:sanctum`**.

### 2.1 Endpoint Publik (Tanpa Auth Sanctum)

| Method & Path | Keterangan & Parameter | Respons |
| --- | --- | --- |
| `GET /api/v1/certificates/verify/{token}` | Verifikasi sertifikat berdasarkan UUID `verification_token` atau `legacy_hash`. | `200 OK` (`{ found: true, data: ... }`) atau `404 Not Found` (`{ found: false, message: ... }`). |
| `GET /api/v1/exam-results/verify/{token}` | Verifikasi hasil uji berdasarkan UUID `verification_token` atau `legacy_hash`. | `200 OK` (`{ found: true, data: ... }`) atau `404 Not Found`. |
| `POST /api/v1/webhooks/whatsapp` | Callback status pengiriman dari gateway WhatsApp (`delivered`/`received`/`read`/`failed`). Payload memuat `session_id` atau `message_id` dan `status`. Header **`X-Webhook-Signature`** diverifikasi dengan `hash_equals()` terhadap `webhook_secret` terenkripsi bila diisi. | `200 OK` (`{ received: true, updated: bool, status }`), atau `422` bila signature tidak valid. |

### 2.2 Endpoint Terproteksi (`Authorization: Bearer <sanctum-token>`)

#### Modul Kegiatan

| Method & Path | Query / Body | Respons |
| --- | --- | --- |
| `GET /api/v1/activities` | Query opsional: `status`, `activity_type`, `search` (wildcard `%`, `_`, `\` di-escape), `per_page` (`1–100`, default `20`). | `200 OK` — daftar kegiatan terpaginasi beserta hitungan sesi & peserta. |
| `GET /api/v1/activities/{activity}` | — | `200 OK` — detail kegiatan, lokasi/TUK, sesi, skema, metode uji, serta hitungan peserta, ruang, dan pengawas. |
| `POST /api/v1/activities/{activity}/participants/{participant}/cancel` | JSON opsional: `{ "reason": "string (maks 1000)" }`. Memvalidasi bahwa peserta terdaftar di kegiatan terkait. | `200 OK` (`participant_id`, `status`, `change_log_id`), atau `404` bila tidak cocok. |
| `POST /api/v1/activities/{activity}/participants/{participant}/reschedule` | JSON wajib: `{ "new_session_id": integer, "reason": "string opsional (maks 1000)" }`. | `200 OK` (`old_participant_id`, `new_participant_id`, `new_activity_id`, `new_session_id`, `status`), atau `422` bila gagal validasi kuota/aturan. |

#### Modul Ujian & Transkrip Nilai

| Method & Path | Query / Body | Respons |
| --- | --- | --- |
| `GET /api/v1/exam-blueprints/{certificationScheme}` | Mengambil blueprint aktif beserta daftar soal dan opsi jawaban. **Keamanan:** atribut kunci jawaban (`is_correct`) **tidak pernah** diekspos pada respons ini. | `200 OK` atau `404` bila belum ada skema uji aktif. |
| `GET /api/v1/exams/{participant}/intro` | — | `200 OK` — metadata pengantar ujian: peserta, institusi, kegiatan, TUK & timezone, sesi, skema, asesor 1 & 2, serta informasi blueprint (`total_questions`, `duration_minutes`, `terms_html`). |
| `POST /api/v1/exams/{participant}/submit` | JSON wajib: `answers` (array min 1 item `{ question_id, option_id? }`). Opsional: `exam_blueprint_id`, `started_at`, `finished_at`. | `201 Created` (`exam_result_id`, `verification_token`, `score`, `standard_score`, `total_correct`, `total_wrong`, `status`, `is_competent`). |
| `GET /api/v1/exam-results/{examResult}/transcript` | Otomatis membangkitkan transkrip jika belum tersedia di database. | `200 OK` (`overall_score`, `predicate`, `unit_scores[]`, `question_type_scores[]`) atau `404`. |

#### Modul Keuangan

| Method & Path | Query / Body | Respons |
| --- | --- | --- |
| `GET /api/v1/invoices` | Query opsional: `status`, `payment_type`, `institution_id`, `search` (nomor invoice, wildcard di-escape), `per_page` (`1–100`, default `20`). | `200 OK` — daftar invoice terpaginasi. |
| `GET /api/v1/invoices/{invoice}` | — | `200 OK` — detail invoice lengkap dengan item, konfirmasi, pembayaran, dan field `terbilang`. |
| `POST /api/v1/invoices/{invoice}/confirmations` | JSON wajib: `amount` (`numeric >= 0`). Opsional: `paid_at`, `sender_bank_name`, `sender_account_name`, `sender_account_number`, `reference_no`, `withhold_pph`, `pph_amount`. | `201 Created` — record konfirmasi pembayaran berstatus `uploaded` (`currency_code: "IDR"`, `transaction_type: "PY"`). |

#### Modul Notifikasi WhatsApp

| Method & Path | Query / Body | Respons |
| --- | --- | --- |
| `POST /api/v1/notifications/whatsapp` | JSON wajib: `recipient` (`string <= 32`), `payload` (`array`). Opsional: `integration_id`, `purpose` (default `"notification"`), `template_name`. Memilih integrasi aktif berprioritas tertinggi jika `integration_id` tidak dikirim. | `201 Created` (`id`, `status`, `external_session_id`, `sent_at`), atau `422` bila belum ada integrasi WhatsApp aktif. |

---

## 3. Perintah Artisan & ETL Migrasi Legacy

Seluruh perintah ETL bersifat **idempoten** (aman dijalankan ulang tanpa duplikasi data) dan menggunakan *guard* `IS DISTINCT FROM` untuk mencegah pembengkakan MVCC pada tabel berukuran besar.

```bash
cd app

# Fase 1: Master data, institusi, PIC, partner (peserta/asesor), sertifikat + UUID token
php artisan sis:migrate-legacy-phase1 --chunk=1000

# Fase 2: Kegiatan, sesi, skema, ruang, pengawas, peserta (DPT), log perubahan, sequence
php artisan sis:migrate-legacy-phase2 --chunk=1000

# Fase 3: Bank soal, standar nilai, hasil uji, dan ~3,23 juta jawaban ujian
php -d memory_limit=512M artisan sis:migrate-legacy-phase3 --chunk=2000 --answers-chunk=4000
# Opsi tambahan: tambahkan --skip-answers untuk melewati migrasi tabel jawaban

# Fase 4: Invoice, item, peserta invoice, konfirmasi, pembayaran, notifikasi, setting penandatangan
php artisan sis:migrate-legacy-phase4 --chunk=2000
```

**Jaminan keamanan ETL:**
- Password akun legacy (`partners` dan `institution_pics`) **tidak** dimigrasi (`password = NULL`, `must_reset_password = true`).
- Kredensial integrasi WhatsApp legacy (`whatsapp_integrations`) **tidak** dimigrasi (`0` baris setelah ETL).

### Seeder Data Demo Lokal (`sis:seed-portal-demo`)

```bash
cd app
php artisan sis:seed-portal-demo
```

Perintah ini **hanya untuk lingkungan pengembangan lokal** dan membuat data uji berpenanda `legacy_id = null` (tidak pernah menyentuh baris migrasi legacy):

| Peran | URL Login | Email / NIA | Password Demo Lokal |
| --- | --- | --- | --- |
| **Admin** (`DatabaseSeeder`) | `/admin/login` | `admin@lspp.local` | `AdminLspp2026!` |
| **Peserta Demo** | `/portal/login` | `peserta.demo@lspp.local` / `DEMO0001` | `PesertaDemo2026!` |
| **PIC Demo** | `/portal/login` | `pic.demo@lspp.local` | `PicDemo2026!` |

> **PERINGATAN KERAS:** Akun demo dan kata sandi di atas **hanya** untuk pengujian lokal. Jangan pernah menjalankan `sis:seed-portal-demo` maupun mempertahankan kata sandi default admin di server staging/produksi.

---

## 4. Ringkasan Route Web Non-API Lainnya

| URL | Akses | Fungsi |
| --- | --- | --- |
| `/` | Publik | Redirect ke `/admin`. |
| `/verify/certificate/{token}` | Publik | Halaman verifikasi sertifikat beserta QR Code SVG. |
| `/admin/invoices/{invoice}/print` | Auth Admin (`web`) | Halaman cetak invoice (tamu diarahkan ke `/admin/login`). |
| `/admin/payment-confirmations/{confirmation}/print` | Auth Admin (`web`) | Halaman cetak bukti konfirmasi pembayaran. |
| `/portal/pic/invoices/{invoice}/print` | Auth PIC (`pic`) | Halaman cetak invoice khusus milik institusi PIC. |

---

## 5. Checklist Operasional Sebelum Go-Live Produksi

- [ ] Atur `APP_ENV=production` dan `APP_DEBUG=false` di `.env` (memastikan URL aktivasi sekali pakai **tidak pernah** tampil pada notifikasi UI admin).
- [ ] Ganti `MAIL_MAILER=log` dengan konfigurasi SMTP produksi resmi dan uji pengiriman email invoice serta tautan aktivasi.
- [ ] Ganti password akun admin bawaan (`admin@lspp.local`) dan nonaktifkan/hapus akun demo lokal (`legacy_id = null`, domain `@lspp.local`).
- [ ] Input ulang kredensial gateway WhatsApp (`app_id`, `app_key`, `webhook_secret`) di menu `Notifikasi → Integrasi WhatsApp` dan uji mode `sandbox` sebelum berpindah ke `production`.
- [ ] Siapkan backup terjadwal database PostgreSQL `sis_lspp` serta arsip terpisah untuk `legacy_odoo`.
- [ ] Pastikan `APP_KEY` disimpan aman dan di-backup karena digunakan untuk mendekripsi kredensial WhatsApp yang tersimpan di database.
- [ ] Pastikan perintah destruktif (`migrate:fresh`, `migrate:reset`, atau `RefreshDatabase`) **tidak pernah** diarahkan ke database produksi maupun `sis_lspp` — pengujian otomatis wajib tetap mengarah ke `sis_lspp_testing`.
- [ ] Jalankan seluruh test suite sebelum rilis: `cd app && php artisan test`.
