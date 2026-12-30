# Blueprint Bisnis, Arsitektur, & Katalog API — SIS LSPP

Dokumen ini disusun dari hasil audit langsung terhadap **source code Odoo 10 vendor** (`legacy/odoo10-source/`, snapshot Apr 2026) dan **dump database produksi PostgreSQL 10.14** (`legacy/db-dump/`, cutoff `2026-11-10`). Tidak ada kredensial, token, maupun data pribadi (PII) yang dicantumkan di dokumen ini.

---

## 1. Ringkasan Sistem & Ruang Lingkup 19 Modul Custom

Dari **27 folder addon** di kode vendor, terdapat **19 modul custom** (`17 sis_*` + `2 pts_*`) dan **8 modul pihak ketiga** (`auditlog`, `auth_session_timeout`, `backend_theme_v10`, `newrelic`, `odoo_web_login`, `restapi`, `web_responsive`, `web_widget_digitized_signature`).

Total kode custom: **18.939 baris Python**, **17.098 baris XML**, **1.443 baris CSV**.

### A. Modul Inti Produksi (Prioritas Rebuild Fase 1–4)
| Modul | Versi Kode | Versi DB | Fungsi Utama |
|---|---|---|---|
| `sis_master_data` | `1.0.1` | `10.0.1.0.1` | Master wilayah, TUK & ruang, bidang uji, KKNI, skema sertifikasi, unit & elemen kompetensi, metode uji, biaya uji, masa berlaku, syarat, FAQ, ebook |
| `sis_kontak` | `0.4.1` | `10.0.0.4.1` | Institusi, PIC institusi, partner (`asesi`/`asesor`/`expert`), pekerjaan, pendidikan, dokumen, klasifikasi, log login |
| `sis_bank_soal` | `0.1.6` | `10.0.1.0.1` ⚠️ | Skema uji, jenis soal, pertanyaan, opsi jawaban, komposisi soal, konfigurasi standar nilai (`sis.bs.score`) |
| `sis_kegiatan` | `0.2.1` | `10.0.0.2.2` ⚠️ | Kegiatan, sesi, skema per kegiatan, ruang, peserta, alokasi kursi/pengawas, cancel/reschedule log, formulir FR.APL/IA/AK |
| `sis_kegiatan_pengawas` | `0.1.9` | `10.0.0.1.9` | Relasi pengawas/support & validasi/verifikasi peserta kegiatan |
| `sis_kegiatan_invoice` | `1.0.0` | `10.0.1.0.0` | Jembatan kegiatan ↔ tagihan |
| `sis_kegiatan_test` | `1.0.0` | `10.0.1.0.0` | Jembatan kegiatan ↔ hasil uji, wizard hasil uji, Laporan Hasil Uji PIC & SK Komite |
| `sis_kontak_invoice` | `1.0.0` | `10.0.1.0.0` | Jembatan institusi/kontak ↔ skema pajak/tagihan |
| `sis_kontak_test` | `1.0.0` | `10.0.1.0.0` | Jembatan kontak ↔ hasil uji |
| `sis_test` | `1.2.3` | `10.0.1.2.3` ⚠️ | Hasil uji, detail jawaban ujian, transkrip nilai + matriks grade/predikat, sertifikat, QR/hash, sequence sertifikat |
| `sis_invoice` | `0.1.1` | `10.0.0.1.1` | Tagihan, rincian item, rincian peserta, konfirmasi pembayaran, pembayaran (termasuk field Midtrans), skema pajak, config penandatangan/limit |
| `sis_notifikasi` | `0.1.1` | `10.0.0.1.1` | Notifikasi aplikasi ke `asesi`/`pic` |
| `sis_api` | `0.1.1` | `10.0.0.1.1` | 123 method API (diakses frontend lewat addon `restapi` Synconics) |
| `pts_integration_wa` | `0.1` | `10.0.0.1` | Integrasi provider WhatsApp (Verihubs/Nexmo), kirim pesan/OTP, riwayat pesan |

*(⚠️ Terdapat drift kode vs DB — lihat Bagian 6.)*

### B. Modul Eksperimen / Nonaktif / Pengujian (Ditunda atau Dibuang)
| Modul | Status DB | Catatan Data |
|---|---|---|
| `sis_assessment` | `installed` | Induk `sis_assessment` = **0 baris** (sub-tabel: 118 baris, terakhir Okt 2022) |
| `sis_assessment_config` | `installed` | Konfigurasi `max_day` & `sign` per tujuan asesmen/skema |
| `sis_asesmen` | `installed` | Induk `sis_asesmen` = **0 baris** (sub-tabel: 5.430 baris, Apr 2023 – Mar 2024) |
| `sis_surveilan` | `uninstalled` | Tidak terpasang di produksi |
| `pts_integration_wa_test` | `installed` | Modul uji WA — **tidak perlu** dibawa ke sistem baru |

---

## 2. Alur Utama & *State Machines*

```mermaid
flowchart LR
  REG["Registrasi Peserta (registered)"] --> APP["Approval (approved)"]
  APP --> ATT["Hadir Ujian (attend)"]
  APP --> ABS["Tidak Hadir (absence)"]
  ATT --> HU["Hasil Uji (competent / not_competent)"]
  HU --> TR["Transkrip Nilai"]
  HU --> SERT["Sertifikat (draft -> released -> expired)"]
  APP --> INV["Invoice (draft -> open -> paid)"]
  ATT --> INV
  INV --> KONF["Konfirmasi Bayar (uploaded -> accepted)"]
```

Seluruh *state machine* yang terverifikasi dari kode vendor:

| Model Odoo | Alur Status |
|---|---|
| `sis.md.biaya_uji` | `draft` → `approved` |
| `sis.md.license` | `draft` → `confirmed` → `approved` |
| `sis.bs.skema_uji` | `draft` → `confirmed` → `approved` *(di-reset ke `draft` setiap kali pertanyaan/opsi diubah!)* |
| `sis.bs.komposisi` | `draft` → `confirmed` → `approved` |
| `sis.bs.score` | `draft` → `confirmed` → `approved` |
| `sis.kegiatan` | `draft` → `approved` → `cancelled` |
| `sis.kegiatan.peserta` | `registered` → `rejected` / `approved` → `attend` / `absence` / `cancelled` |
| `sis.test.hasil_uji` | `absen` \| `rescheduled` \| `not_continued` \| `abort` \| `not_competent` \| `competent` |
| `sis.test.sertifikat` | `draft` → `released` → `expired` / `cancelled` |
| `sis.test.transkrip_nilai_matrix` | `draft` → `confirmed` → `approved` → `used` |
| `sis.invoice` | `draft` → `open` → `paid` / `cancelled` |
| `sis.invoice.konfirmasi` | `uploaded` → `accepted` / `cancelled` |
| `sis.invoice.pembayaran` | `pending` → `success` / `fail` |
| `sis.asesmen` *(opsional)* | `draft` → `pic_approval` → `submitted` → `confirmed` → `approved` → `rejected` / `rescheduled` / `cancelled` → `completed` |
| `sis.assessment` *(opsional)* | `new` → `in_progress` → `pending` → `completed` / `expired` / `cancelled` / `failed` |
| `sis.esurveilan` *(nonaktif)* | `draft` → `onProcess` → `completed` / `cancelled` / `rejected` |

---

## 3. Aturan Bisnis Inti (Terverifikasi dari Kode)

### A. Kegiatan & Alokasi Peserta (`sis_kegiatan`)
- `tipe_kegiatan`: `register` (Uji Kompetensi) atau `refreshment` (Sertifikasi Ulang).
- `cat_refreshment`: `full_in_house`, `semi_inhouse`, `public`, `swakelola`, `perpanjangan`.
- Metadata ekspor BNSP pada kegiatan: `kode_sumber_anggaran` (default `'4'`), `kode_kementrian` (default `'100'`).
- **Validasi pendaftaran peserta (`_check_*`):**
  1. Tidak melebihi `sesi.kuota`.
  2. Satu peserta tidak boleh duplikat di sesi yang sama.
  3. Untuk non-refreshment: ditolak jika peserta sudah punya sertifikat aktif dengan **priority lebih tinggi**, atau **priority sama** yang belum kedaluwarsa di `bidang_uji` yang sama.
  4. Fast-track (`is_fast_track`): ditolak jika peserta pernah gagal fast-track di bidang `MR` (Manajemen Risiko).
- **Alokasi otomatis (`action_alokasi_peserta`):** mengurutkan peserta per sesi berdasarkan `skema_prioritas ASC, nama_peserta ASC`, lalu mengisi ruang sesuai kuota ruang, menghasilkan nomor kursi 3 digit (`001`, `002`, ...) per ruang TUK, dan menugaskan pengawas sesuai kapasitas `jumlah_peserta` pengawas.
- **Catatan bisnis:** pada metode uji `E-Test`, default `asesor_1` diambil otomatis dari kontak yang memiliki jabatan *"Direktur Bidang Sertifikasi & Surveilan"* di institusi `lspp`.

### B. Bank Soal & Komposisi (`sis_bank_soal`)
- Satu `sis.bs.skema_uji` terhubung ke `sis.md.skema_sertifikasi`, bahasa, durasi (jam), `standard_score`, `total_questions_displayed`, `is_random_questions`, `is_random_answers`, dan `sector` (`1 = Syariah`, `2 = Konvensional`).
- Setiap perubahan (`create`/`write`) pada `pertanyaan` atau `opsi_jawaban` secara otomatis mengembalikan `state` skema uji ke `draft` (wajib approval ulang).
- Approval `sis.bs.komposisi` memvalidasi:
  - Jumlah soal aktif yang memenuhi `(jenis_soal, unit_kompetensi, skema_uji)` >= `jumlah_soal` komposisi.
  - Total `jumlah_soal` komposisi == `skema_uji.total_questions_displayed`.
  - Saat `approved`, menyalin line komposisi ke `sis.bs.komposisi_aktif` dan menandai `is_had_komposisi = True`.
- `sis.bs.score` menyimpan **override standar nilai kelulusan per institusi & rentang tanggal** (`tanggal_mulai` s/d `tanggal_berakhir`) tanpa overlap rentang tanggal.

### C. Hasil Uji, Transkrip Nilai, & Sertifikat (`sis_test`)
- Unique constraint: `(kegiatan, peserta_uji)`.
- **Validasi hasil uji:** peserta wajib terdaftar pada kegiatan, `skema_sertifikasi` & `nama_peserta_uji` harus cocok dengan `sis_kegiatan_peserta`.
- **Urutan prioritas penentuan `standard_score` (`_get_state`):**
  1. Cek `sis.bs.score` berstatus `approved` untuk `(skema_uji, institusi/NULL, tanggal_uji dalam rentang)`.
  2. Jika tidak ada → pakai `skema_uji.standard_score`.
  3. Jika tetap 0 → default **`67`** untuk skema khusus (`bidang_uji = 'Treasury Dealer'`, `'Kepatuhan Perbankan - Executive'`, `'Kepatuhan Perbankan - Executive Syariah'`), atau **`66`** untuk lainnya.
- **Konvensi *magic score* di kode lama** *(di sistem baru wajib dijadikan enum eksplisit, bukan angka ajaib!)*:
  - `0.1` → `absen`
  - `0.2` → `not_continued`
  - `0.3` → `abort`
  - `0.5` → `rescheduled`
  - `>= standard_score` → `competent`, selain itu `not_competent`.
- **Bug di kode lama yang harus diperbaiki saat rebuild:**
  - Di `create_params_transkrip_nilai*`, filter range matriks predikat/grade terbalik: `range_score_high <= score` dan `range_score_low >= score` (seharusnya `range_score_low <= score AND range_score_high >= score`).
  - Di `Sertifikat.create`, validasi `perpanjangan` dan `refreshment` berisi `for sertifikat in sertifikats: if sertifikat.id is False:` (tidak pernah terpenuhi).
- **Format Penomoran Sertifikat:**
  - `code`: `{kode_lap_usaha} {kode_bid_pekerjaan} {kode_kkni} {no_urut:07d} {tahun_ujian}`
  - `no_reg_sertifikat`: `{no_skkni} {nia} {tahun_ujian}` (default `no_skkni = 'KEU.030'`)
  - Sequence counter per `(tahun, jenis_sertifikat)` pada `sis_test_sertifikat_sequence`.
- **Jenis sertifikat:** `kompetensi`, `refreshment`, `perpanjangan`, `metodologi`, `gelar_profesi`.
- **Cron harian:** `_set_expired_certificate` mengubah sertifikat `released` & `active=True` dengan `kadaluarsa < today` menjadi `expired`.
- **QR Code lama:** `hash = md5(str(id))[:16]`, ditempelkan menggantikan `'hash_value'` pada config parameter `sis_test.hasil_uji.default_qr_code_url` / `sis_test.default_qr_code_url` (library `qrcode`, PNG base64).

### D. Invoice, Pajak, & Pembayaran (`sis_invoice`)
- Kategori transaksi: `pendaftaran` atau `cus` (Cetak Ulang Sertifikat); tipe pembayaran: `pribadi` atau `perusahaan`; dasar tagihan: `bidang` atau `skema`.
- **Evolusi format nomor invoice:**
  - Pra-2019: `{no}/LSPP/KEU-{bidang}/{romawi}/{yy}`
  - 2019–2023: `{no}INV-LSPP/{bidang}{mm}{yy}`
  - **2024+:** `{no}INV/LSP-LSPP/{bidang}{mm}{yy}` (kode `SUR` bila `tipe_kegiatan != 'register'`, sedangkan sequence di `sis_invoice_sequence` memakai `'REF'`).
- **Auto-generate baris saat create invoice `perusahaan`:** mengambil peserta berstatus `attend`/`cancelled` yang belum ditagihkan lewat invoice `pribadi` (`open`/`paid`), lalu menghitung rincian biaya dari `sis.md.biaya_uji` per `(metode_uji, id_schema)`. Mendukung mode `biaya_per_batch`.
- **Rumus perhitungan pajak resmi (sesuai dokumen CR kantor):**
  - `DPP = total_sebelum_pajak + biaya_admin - diskon`
  - `PPN = ceil(DPP * persen_pajak / 100)` *(default skema `V2`: **11%**)*
  - `Total Tagihan = DPP + PPN`
  - `PPh = DPP * persen_pph / 100` *(sesuai skema pajak institusi, mis. **2%** pada `V1`/`V3`)*
  - `Total Nominal Diterima = ceil(Total Tagihan - PPh)`
  - **Contoh verifikasi resmi CR:** Biaya uji `3 × 6.000.000 = 18.000.000`, Biaya Admin `2 × 2.000.000 = 4.000.000`, Diskon `3 × 500.000 = 1.500.000` → **`DPP = 20.500.000`**, **`PPN 11% = 2.255.000`**, **`Total Tagihan = 22.755.000`**.
  - *(Note: di kode lama, `_get_total_pajak` memakai formula ini, sedangkan `create()`/`write()` CR `20260401` keliru tidak memasukkan `biaya_admin`, dan `_get_pph` terdefinisi dua kali. Di aplikasi baru, rumus di atas wajib terpusat di `App\Services\InvoiceTaxCalculator`.)*
- **Bug di kode lama:** `action_send_invoice` memanggil `email.send_mail(..., force_send=True)` **dua kali** berturut-turut sehingga berpotensi mengirim email tagihan ganda.
- **Konfigurasi penandatangan & limit:** `sis_invoice_config` (`name1/role1/name2/role2/limit1`) disalin ke tiap invoice baru.
- **Field integrasi eksternal:**
  - **Midtrans** di `sis_invoice_pembayaran` (`transaction_id`, `status_midtrans`, `cc`, `acquiring_bank`, `bank_response`, `approval_code`, `link_midtrans`).
  - **AST Export** di `sis_invoice` (`tipe_transaksi='IV'`, `ast_tanggal_tagihan`, `ast_tanggal_jatuh_tempo`) dan `sis_invoice_konfirmasi` (`tipe_transaksi='PY'`, `ast_tanggal_pembayaran`, `status_institusi`, `status_pph`, `status_invoice`).

### E. Notifikasi Email, Cron, & WhatsApp (`sis_notifikasi`, `pts_integration_wa`)
- **7 Template email bisnis (`mail_template`):**
  1. `Surat Penegasan` (konfirmasi pendaftaran peserta)
  2. `Surat Penegasan PIC`
  3. `Surat Penegasan Assessment`
  4. `Konfirmasi Asesor`
  5. `Invoice` (tagihan)
  6. `Invoice` (konfirmasi pembayaran)
  7. `Email Notifikasi Masa Berlaku Sertifikat Asesi`
- **Cron bisnis aktif di Odoo lama:** `sis.test.sertifikat._set_expired_certificate` (harian), plus antrean email (`mail.mail.process_email_queue`, per jam) dan pembersihan token (`auth.*_token_cron`, harian).
- **WhatsApp (`pts_integration_wa`):** mendukung `verihubs` & `nexmo` (`send_whatsapp`, `send_otp`, `callback_url`). **Temuan bug & keamanan:** kode lama selalu memakai `self.main_url` di kedua cabang `sandbox`/`production`, dan mencetak header `API-Key`/`App-ID` ke log server!
- **Key konfigurasi penting (`ir_config_parameter`, tanpa nilai):**
  - `sis_test.default_qr_code_url`, `sis_test.hasil_uji.default_qr_code_url`, `sis_test.hasil_uji_endpoint`
  - `sis_test.piagam_signature1_nama/jabatan`, `sis_test.piagam_signature2_nama/jabatan`
  - `sis_invoice.tujuan_sertifikasi_code`, `sis_invoice.tujuan_sertifikasi_ulang_code`, `sis_invoice_signature_detail`

---

## 4. Daftar 22 Laporan Cetak Custom (`ir_act_report_xml`)

### A. PDF (`qweb-pdf` — 8 laporan)
1. `sis.invoice` — Print Invoice (`laporan_invoice`)
2. `sis.invoice.konfirmasi` — Print Konfirmasi Pembayaran (`laporan_konfirmasi_pembayaran`)
3. `sis.kegiatan` — Print Registrasi Peserta Uji (`laporan_absensi_ruang`)
4. `sis.kegiatan` — Print Absensi Pengawas (`laporan_absensi_pengawas`)
5. `sis.kegiatan` — Print Lampiran Peserta Uji (`laporan_lampiran_peserta_uji`)
6. `report.sis_kegiatan.report_penegasan_list_peserta` — Laporan Penegasan List Peserta
7. `report.sis_kegiatan_test.report_hasil_uji_pic` — Laporan Hasil Uji PIC
8. `report.sis_kegiatan_test.report_sk_komite` — Laporan SK Komite

### B. HTML / Formulir BNSP & LSPP (`qweb-html` — 14 laporan)
1. `sis.test.hasil_uji` — Hasil Soal Uji
2. `Formulir FR.APL.01` (`report_fr_apl_01`)
3. `Formulir FR.APL.02` (`report_fr_apl_02`)
4. `Formulir FR.APL.05` (`report_fr_apl_05`)
5. `Formulir FR.APL.09` (`report_fr_apl_09`)
6. `Formulir FR.IA.01` (`report_fr_ia_01`)
7. `Formulir FR.IA.08` (`report_fr_ia_08`)
8. `Formulir FR.IA.11` (`report_fr_ia_11`)
9. `Formulir FR.AK.01` (`report_fr_ak_01`)
10. `Formulir FR.AK.02` (`report_fr_ak_02`)
11. `Formulir FR.AK.03` (`report_fr_ak_03`)
12. `Formulir FR.AK.04` (`report_fr_ak_04`)
13. `Formulir Paket 01` (`report_paket_01`)
14. `Formulir Surat Pernyataan` (`report_surat_pernyataan`)

*(Catatan: `FR.MAPA.01` dan `FR.MAPA.02` di kode lama hanya mengarahkan ke URL eksternal di `skema.mapa1` / `skema.mapa2`.)*

---

## 5. Katalog 123 Method `sis_api` & Pemetaan ke Laravel REST API (`/api/v1/...`)

Di Odoo lama, endpoint dipanggil lewat route generik Synconics `restapi`:
`/restapi/1.0/object/<model>/<method>`, `/restapi/1.0/object/<model>[/<id>]`, `/restapi/1.0/report/<xml_id>[/<id>]`, serta OAuth1/OAuth2 di `/restapi/1.0/common/oauth*`.

Di **Laravel**, seluruh pola ini diganti menjadi REST API eksplisit & aman (autentikasi Laravel Sanctum + Policy/Gate):

| Domain Lama (`sis_api/models/*`) | Jumlah Method | Status | Method Utama Lama | Usulan Endpoint Laravel (`/api/v1/...`) |
|---|---:|---|---|---|
| `profile_api.py` (`sis.profile.api`) | 1 | **Aktif** | `get_profile` | `GET /me`, `PUT /me`, `POST /auth/login`, `POST /auth/logout` |
| `kegiatan_api.py` (`sis.kegiatan.api`) | 2 | **Aktif** | `cancel_peserta`, `reschedule_peserta` | `POST /activities/{id}/participants/{pid}/cancel`, `.../reschedule` |
| `bank_soal_api.py` (`sis.bs.api`) | 1 | **Aktif** | `get_data_skema_uji` | `GET /exam-blueprints/{schemeId}` *(jangan expose `is_correct` ke client ujian!)* |
| `test_api.py` (`sis.test.api`) | 10 | **Aktif** | `get_data_skema_uji`, `post_test_questions`, `get_intro`, `submit_etest`, `get_certificate_detail`, `get_certificate_list`, `generate_sertifikat`, `create_sertifikat`, `test_generate_sertificate`, `get_transkrip_nilai` | `GET /exams/{id}/intro`, `POST /exams/{id}/questions`, `POST /exams/{id}/submit`, `GET /certificates`, `GET /certificates/{id}`, `GET /certificates/verify/{token}`, `GET /exam-results/{id}/transcript` |
| `wa_integration_api.py` (`sis.wa.integration.api`) | 3 | **Aktif** | `send_wa_message`, `save_wa_message`, `wa_callback` | `POST /notifications/whatsapp`, `POST /webhooks/whatsapp` (dengan signature verification) |
| `assessment_config_api.py` | 1 | Opsional | `get_assessment_config` | `GET /assessments/config` (Fase lanjutan) |
| `assessment_api.py` (`sis.assessment.api`) | 20 | Opsional (0 row induk) | `get/add/update_interview_*`, `document`, `portfolio`, `question`, `review`, `recommendation`, `preinterview_question`, `feedback_question`, `get_peserta_list` | Konsolidasi bersama `asesmen` di Fase lanjutan |
| `asesmen_api.py` + `asesmen0..15_api.py` | 56 | Opsional (0 row induk) | `asesmen_api` (9): list/detail/invoice/pembayaran callback/cancel/etest callback/PIC approval; `asesmen0..15` (47): Form 0–15 (`tujuan`, `permohonan`, `asesmen_mandiri`, `mapa1/2`, `kegiatan`, `pra_asesmen`, `etest`, `cvp`, `wawancara`, `keputusan`, `umpan_balik`, `banding`, `laporan`, `meninjau`, `validasi`) | **Hapus 16 model tabel kosong**; bila nanti diaktifkan, jadikan 1 modul `AssessmentController` dengan service terstruktur |
| `surveilan_api.py` (`sis.surveilan.api`) | 12 | Nonaktif | `add/get/update_surveilan*`, `self_assessment`, `payment`, `evidence`, `result` | Tidak diimplementasi di MVP (`sis_surveilan` uninstalled) |
| `assessment_demo_api.py` & `test_demo_api.py` | 17 | **Buang** | Duplikat demo | **Dihapus** — gunakan environment staging/seeder |

**Total: `1 + 2 + 1 + 10 + 3 + 1 + 20 + 56 + 12 + 17 = 123 method`.**

---

## 6. Daftar Lengkap Drift: Source Code (Apr 2026) vs DB Dump (Nov 2026)

| Jenis Drift | Objek | Di Kode | Di DB | Catatan Tindak Lanjut |
|---|---|---|---|---|
| Versi modul | `sis_bank_soal` | `0.1.6` | `10.0.1.0.1` | Update terakhir DB `2026-09-04` |
| Versi modul | `sis_kegiatan` | `0.2.1` | `10.0.0.2.2` | Update terakhir DB `2026-09-04` |
| Tabel hilang dari dump & kode | `sis_md_keterangan` | Tidak ada | Ada di `ir_model`, **file dump hilang** | 450/238.879 baris `sis_kegiatan_peserta` pakai ID `1..13` (tanpa `4`); placeholder dibuat di `legacy_odoo`, konfirmasi label ke operasional |
| Tabel di DB tanpa class kode | `sis_kontak_jabatan` | Tidak ada | Ada (9 kolom) | Cek isi di `legacy_odoo` sebelum ETL |
| Tabel di DB tanpa class kode | `sis_md_assessment_question` | Tidak ada | Ada (12 kolom) | Cek isi di `legacy_odoo` sebelum ETL |
| Kolom ekstra di DB | `sis_kegiatan_peserta` | — | `ditagihkan`, `keterangan`, `metode_dpt` | Konfirmasi alur `DPT` & status penagihan |
| Kolom ekstra di DB | `sis_test_hasil_uji` | — | `is_dpt` | `sis_test` versi sama (`1.2.3`), berarti ada hotfix langsung di server |
| Kolom ekstra di DB | `sis_bs_skema_uji` | — | `min_pertanyaan` | Pertimbangkan sebagai kolom aturan kelayakan ujian |
| Kolom ekstra di DB | `sis_kegiatan_sesi` | — | `expert`, `meet_description`, `meet_url` | Diperlukan untuk ujian/asesmen daring |
| Kolom ekstra di DB | `sis_md_ebook` | — | `url` | Tambahkan ke master e-book baru |
| Kolom ekstra di DB | `sis_invoice`, `sis_invoice_config` | — | `limit` | Kemungkinan kolom lama sebelum diganti `limit1` |
| Kolom migrasi lama | `sis_md_skema_sertifikasi`, `sis_asesmen_interview_question` | — | `code_field_moved0`, `is_competent_moved0` | Artefak migrasi Odoo lama — **abaikan** di skema baru |

---

## 7. Checklist Perbaikan Keamanan Wajib di Aplikasi Baru

- [ ] **Password peserta:** hapus penyimpanan plaintext `Char(20)` (`sis_kontak/models/models.py:156,257`). Gunakan **Argon2id/bcrypt** melalui Laravel Hashing + flag `must_reset_password = true` untuk semua akun hasil migrasi.
- [ ] **Token QR sertifikat & hasil uji:** ganti `md5(str(id))[:16]` (`sis_test/models/models.py:75,500`) dengan **UUIDv4 / random 32-byte token (atau HMAC-SHA256)**. Simpan `legacy_hash` hanya untuk kompatibilitas mundur verifikasi sertifikat cetak lama (tampilkan data minimal publik saja).
- [ ] **Zero raw SQL concatenation:** perbaiki seluruh pola concat yang ditemukan di kode lama (`sis_api/models/assessment_api.py:1641,1650`, `assessment_demo_api.py:834,843`, `sis_asesmen/wizard/wizard.py:82`, `sis_kegiatan/wizard/wizard.py:311`, `sis_test/models/models.py:118-135`, `sis_bank_soal/models/models.py:423-428`, `sis_invoice/models/models.py:967-993`, `sis_master_data/models/ir_sequence.py:39`). Wajib pakai Eloquent / Query Builder parameterized.
- [ ] **Jangan log kredensial:** kode `pts_integration_wa/models/models.py:112` mencetak `API-Key` dan `App-ID` ke log server — dilarang keras di sistem baru.
- [ ] **Rotasi semua kredensial lama:** SMTP (`ir_mail_server`), OAuth1/OAuth2 (`auth_auth`), dan WhatsApp production (`pts_whatsapp_integration`). Simpan kredensial baru hanya di `.env` / secret manager (terenkripsi), bukan di dump plaintext.
- [ ] **Jangan expose jawaban benar ujian ke client:** `sis_bs_skema_uji.get_data_skema_uji` di kode lama mengembalikan field `is_correct` ke response! Penilaian ujian **wajib** dihitung di sisi server saat `submit`.
- [ ] **Object Storage (S3/MinIO) + backup otomatis:** pisahkan dokumen upload/PDF/TTD dari disk lokal aplikasi, dan jadwalkan backup terenkripsi harian (DB + storage) dengan uji restore berkala.
