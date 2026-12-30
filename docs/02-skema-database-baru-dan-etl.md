# Rancangan Skema Database PostgreSQL 17 Baru & Peta ETL

Dokumen ini merancang skema database baru untuk **Laravel + Filament + PostgreSQL 17** sebagai pengganti skema Odoo 10 (`legacy_odoo`). Tujuan utamanya: **bersih, aman, tanpa bloat Odoo, relasi FK tegas, dan siap dimigrasikan secara lossless dari `legacy_odoo`**.

---

## 1. Prinsip Desain Skema Baru

1. **Bebas bloat Odoo:** membuang ~1,1 GB+ data tak perlu (`mail_followers*`, `ir_model_data`, `ir_ui_view`, `sis_asesmen0..15_api`, modul demo/test).
2. **Konvensi Laravel standar:** nama tabel plural `snake_case`, primary key `BIGSERIAL` (`id`), timestamps `created_at`/`updated_at` (`timestamptz`), `deleted_at` (soft delete pada entitas bisnis utama), dan kolom **`legacy_id integer UNIQUE`** pada tabel hasil migrasi agar proses ETL bersifat *idempotent* & mudah diaudit.
3. **Relasi langsung yang dulu hilang:** menambahkan `activity_participant_id` pada `exam_results` (sebelumnya `sis_test_hasil_uji` tidak punya FK langsung ke `sis_kegiatan_peserta`) dan `invoice_participants`.
4. **Hapus kolom ganda yang membingungkan:** di `sis_kegiatan_peserta`, kolom `skema` (master) vs `skema_sertifikasi` (kegiatan) disederhanakan menjadi `certification_scheme_id` dan `activity_scheme_id`.
5. **Keamanan sejak desain:**
   - `partners.password` menggunakan hash **Argon2id/bcrypt** + `must_reset_password boolean`.
   - `certificates` & `exam_results` memiliki `verification_token` (UUID/random acak) **dan** `legacy_hash` (terindeks) agar QR lama tetap valid.
   - Kredensial pihak ketiga (SMTP/WA/Midtrans) dienkripsi (`encrypted` cast Laravel) atau disimpan di `.env`, bukan plaintext.
6. **File/media di object storage:** tabel `media_files` menyimpan `disk` (`s3`/`minio`/`local`), `path`, `mime_type`, `size_bytes`, `checksum_sha256` (bukan path filestore Odoo).
7. **Audit trail terpusat:** menggunakan `audit_logs` (mis. `spatie/laravel-activitylog`), menggantikan chatter `mail_followers*` Odoo yang boros ratusan MB.
8. **Tipe uang presisi:** gunakan `BIGINT` (satuan Rupiah bulat) atau `NUMERIC(15, 2)` untuk nominal uang, **bukan** `float`.
9. **Enum / CHECK constraint:** mengganti *magic score* (`0.1`, `0.2`, `0.3`, `0.5`) dengan status eksplisit (`absent`, `not_continued`, `aborted`, `rescheduled`, `not_competent`, `competent`).

---

## 2. Diagram ERD Tingkat Tinggi (Skema Baru)

```mermaid
erDiagram
  COUNTRIES ||--o{ PROVINCES : has
  PROVINCES ||--o{ CITIES : has
  TUK_LOCATIONS ||--o{ TUK_ROOMS : has
  FIELD_OF_TESTS ||--o{ CERTIFICATION_SCHEMES : groups
  CERTIFICATION_SCHEMES ||--o{ COMPETENCY_UNITS : defines
  COMPETENCY_UNITS ||--o{ COMPETENCY_ELEMENTS : contains
  CERTIFICATION_SCHEMES ||--o{ EXAM_FEES : prices

  INSTITUTIONS ||--o{ INSTITUTION_PICS : has
  INSTITUTIONS ||--o{ PARTNERS : employs
  TAX_SCHEMES ||--o{ TAX_SCHEME_DETAILS : contains
  TAX_SCHEMES ||--o{ INSTITUTIONS : default_for
  PARTNERS ||--o{ PARTNER_EMPLOYMENTS : history
  PARTNERS ||--o{ PARTNER_EDUCATIONS : history
  PARTNERS ||--o{ PARTNER_DOCUMENTS : uploads

  ACTIVITIES ||--o{ ACTIVITY_SESSIONS : schedules
  ACTIVITIES ||--o{ ACTIVITY_SCHEMES : offers
  ACTIVITY_SCHEMES ||--o{ ACTIVITY_ROOMS : uses
  ACTIVITY_ROOMS ||--o{ ACTIVITY_SUPERVISORS : assigned
  ACTIVITIES ||--o{ ACTIVITY_PARTICIPANTS : enrolls
  PARTNERS ||--o{ ACTIVITY_PARTICIPANTS : attends

  CERTIFICATION_SCHEMES ||--o{ EXAM_BLUEPRINTS : tests
  EXAM_BLUEPRINTS ||--o{ QUESTIONS : contains
  QUESTIONS ||--o{ QUESTION_OPTIONS : has
  EXAM_BLUEPRINTS ||--o{ EXAM_COMPOSITIONS : sets
  EXAM_BLUEPRINTS ||--o{ PASSING_SCORES : overrides

  ACTIVITY_PARTICIPANTS ||--o| EXAM_RESULTS : produces
  EXAM_RESULTS ||--o{ EXAM_RESULT_ANSWERS : records
  EXAM_RESULTS ||--o| GRADE_TRANSCRIPTS : summarizes
  EXAM_RESULTS ||--o| CERTIFICATES : issues
  PARTNERS ||--o{ CERTIFICATES : owns

  ACTIVITIES ||--o{ INVOICES : bills
  INSTITUTIONS ||--o{ INVOICES : billed_to
  INVOICES ||--o{ INVOICE_ITEMS : lines
  INVOICES ||--o{ INVOICE_PARTICIPANTS : covers
  INVOICES ||--o{ PAYMENT_CONFIRMATIONS : confirms
  INVOICES ||--o{ PAYMENTS : paid_by
```

---

## 3. Rancangan Tabel Baru per Domain

### A. Auth Admin, RBAC, Konfigurasi & Media
| Tabel Baru | Kolom Kunci & Catatan |
|---|---|
| `users` | `id`, `name`, `email` (unique), `password` (Argon2id/bcrypt), `registration_no` (`no_reg`), `signature_path`, `is_active`, `legacy_id` |
| `roles`, `permissions`, `model_has_*` | Standar `spatie/laravel-permission` (menggantikan `res_groups`, `ir_model_access`, `ir_rule`) |
| `system_settings` | `key` (unique), `value` (`jsonb`), `is_secret`, `description` (menggantikan `ir_config_parameter` & `sis_invoice_config`) |
| `document_sequences` | `scope` (`invoice`/`certificate`/`assignment`), `code`, `year`, `last_number`, `UNIQUE(scope, code, year)` |
| `audit_logs` | `spatie/laravel-activitylog` (`subject_type`, `subject_id`, `causer_id`, `event`, `properties jsonb`, `created_at`) |
| `media_files` | `id`, `attachable_type`, `attachable_id`, `collection`, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `sha256`, `legacy_attachment_id` |

### B. Master Data (menggantikan `sis_md_*`)
| Tabel Baru | Sumber `legacy_odoo` | Kolom Kunci & Index |
|---|---|---|
| `countries`, `provinces`, `cities` | `sis_md_negara/provinsi/kota` | Hirarki FK `country_id` → `province_id` → `city_id`, `code`, `name`, `legacy_id` |
| `tuk_locations` | `sis_md_tuk` | `code`, `name`, `province_id`, `city_id`, `address`, `postal_code`, `phone`, `fax`, `sk_number`, `tuk_date`, `total_quota`, `timezone`, `is_active` |
| `tuk_rooms` | `sis_md_ruang_tuk` | `tuk_location_id` (FK), `name`, `capacity`, `is_active` |
| `field_of_tests` | `sis_md_bidang_uji` | `code`, `name`, `is_active` |
| `kkni_levels` | `sis_md_kualifikasi_kkni` | `code`, `name` |
| `test_methods` | `sis_md_metode_uji` | `code`, `name`, `is_active` |
| `participant_types` | `sis_md_tipe_asesi` | `code`, `name` |
| `institution_types` | `sis_md_tipe_institusi` | `code`, `name` |
| `assessment_purposes` | `sis_md_tujuan_asesmen` | `code`, `name` |
| `weekdays` | `sis_md_weekday` | `code`, `name` |
| `certification_schemes` | `sis_md_skema_sertifikasi` | `field_of_test_id`, `kkni_level_id`, `code`, `schema_number`, `code_field`, `name`, `level`, `priority`, `standard_type`, `is_conventional`, `is_syariah`, `is_fast_track`, `mapa1_url`, `mapa2_url`, `is_active` |
| `competency_units` | `sis_md_unit_kompetensi` | `certification_scheme_id` (FK), `code`, `name`, `is_active` |
| `competency_elements` | `sis_md_element_uk` | `competency_unit_id` (FK), `name`, `criteria`, `is_active` |
| `exam_fees` | `sis_md_biaya_uji` (+ weekday rel) | `certification_scheme_id`, `test_method_id`, `participant_type_id`, `assessment_purpose_id`, `currency_code`, `price` (`numeric(15,2)`), `status` (`draft`/`approved`) |
| `certificate_validities` | `sis_md_masa_berlaku_sertifikat` | `certification_scheme_id`, `participant_type_id`, `duration_months`/tahun |
| `requirement_types`, `certification_requirements` | `sis_md_tipe_syarat_sertifikasi`, `sis_md_syarat_sertifikasi` | Relasi ke `certification_scheme_id`, `test_method_id` |
| `scheme_licenses`, `fast_track_requirements`, `extra_certifications`, `exam_rules` | `sis_md_license`, `persyaratan_fast_track`, `ekstra_sertifikasi`, `tata_tertib` | Metadata aturan skema & tata tertib |
| `portfolio_categories`, `scheme_portfolios` | `sis_md_portfolio_category`, `sis_md_skema_sertifikasi_portfolio` | Portofolio asesmen |
| `profession_titles`, `profession_title_codes` | `sis_md_gelar_profesi*` | Gelar profesi & pivot ke `certification_schemes` |
| `ebooks`, `faqs`, `terms_conditions`, `general_infos` | `sis_md_ebook`, `faq`, `toc`, `general_info` | Konten publik (`ebooks` menyertakan kolom `url` dari drift DB!) |
| `participant_notes` | `sis_md_keterangan` *(placeholder)* | `id`, `name`, `is_active` (isi sementara ID `1..13`, perbarui label bersama tim operasional) |

### C. Kontak (menggantikan `sis_kontak_*`)
| Tabel Baru | Sumber `legacy_odoo` | Kolom Kunci & Keamanan |
|---|---|---|
| `institutions` | `sis_kontak_institusi` | `code_kbli`, `name`, `alias`, `institution_type_id`, `tax_scheme_id`, `city_id`, `province_id`, `country_id`, `address`, `is_active`, `legacy_id` |
| `institution_pics` | `sis_kontak_pic_institusi` (+ rel bidang uji) | `institution_id`, `name`, `email`, `phone`, `address_invoice`, `address_affirmation`, pivot `pic_field_of_tests` |
| `education_levels` | `sis_kontak_strata_pendidikan` | `code`, `name` |
| `job_classifications` | `sis_kontak_klasifikasi_pekerjaan` | `code`, `name` |
| `partners` | `sis_kontak_partner` | `category` (`asesi`/`asesor`/`expert`), `nia` (unique/index), `nik` (index, enkripsi opsional di app), `name`, `email` (index), `password` (**invalid hash pada migrasi**), `must_reset_password` (**true**), `dob`, `pob`, `mother_name`, `gender`, `npwp`, `passport`, `nationality`, `no_met`, `institution_id`, `registered_by_institution_id`, `registered_by_pic_id`, `participant_type_id`, `last_education_id`, `current_job_classification_id`, `city_id`, `province_id`, `country_id`, `signature_media_id`, `is_active`, `legacy_id` |
| `partner_employments` | `sis_kontak_pekerjaan` | `partner_id`, `institution_id`, `job_classification_id`, `position_title`, `start_date`, `end_date` |
| `partner_educations` | `sis_kontak_pendidikan` | `partner_id`, `institution_id`, `education_level_id`, `major`, `graduation_year` |
| `partner_documents` | `sis_kontak_dokumen` | `partner_id`, `document_type`, `media_file_id` (S3/MinIO) |
| `partner_classifications` | `sis_kontak_klasifikasi` | `partner_id`, `certification_scheme_id` |
| `partner_login_logs` | `sis_kontak_login` | `partner_id`, `pic_id`, `access_type`, `access_time`, `ip_address` (index `(partner_id, access_time)`) |

### D. Kegiatan (menggantikan `sis_kegiatan*`)
| Tabel Baru | Sumber `legacy_odoo` | Kolom Kunci & Penyederhanaan |
|---|---|---|
| `activities` | `sis_kegiatan` | `name`, `exam_at`, `registration_open_at`, `activity_type` (`register`/`refreshment`), `visibility` (`public`/`private`), `refreshment_category`, `organizer_institution_id`, `coordinator_name`, `city_id`, `tuk_location_id`, `host_tuk_location_id`, `budget_source_code`, `ministry_code`, `status` (`draft`/`approved`/`cancelled`), `is_active`, `legacy_id` |
| `activity_sessions` | `sis_kegiatan_sesi` | `activity_id`, `code`, `name`, `onsite_reg_window`, `start_time`, `end_time`, `quota`, `assessor_1_id`, `assessor_2_id`, `expert_id` *(drift DB)*, `meeting_url` *(drift DB)*, `meeting_description` *(drift DB)* |
| `activity_schemes` | `sis_kegiatan_skema_sertifikasi` | `activity_id`, `activity_session_id`, `certification_scheme_id`, `field_of_test_id`, `test_method_id`, `code` |
| `activity_rooms` | `sis_kegiatan_ruang` | `activity_id`, `activity_session_id`, `activity_scheme_id`, `tuk_room_id`, `quota`, `code` |
| `activity_supervisors` | `sis_kegiatan_pengawas` | `activity_id`, `activity_room_id`, `name`, `max_participants` |
| `activity_participants` | `sis_kegiatan_peserta` | `activity_id`, `activity_session_id`, `activity_scheme_id` *(dulu `skema_sertifikasi`)*, `certification_scheme_id` *(dulu `skema`)*, `field_of_test_id`, `activity_room_id`, `supervisor_id`, `verified_by_supervisor_id`, `validated_by_supervisor_id`, `partner_id`, `institution_id`, `registered_by_institution_id`, `pic_id`, `assessor_1_id`, `assessor_2_id`, `expert_id`, `reviewer_id`, `seat_number`, `payment_type`, `approved_by`, `is_fast_track`, `is_e_test`, `is_taken`, `is_invoiced` (`ditagihkan`), `dpt_method` (`metode_dpt`), `participant_note_id` (`keterangan`), `meeting_url`, `meeting_description`, `sector`, `status`, `exam_date`, `ip_address`, `mac_address`, `legacy_id` — index: `(activity_id, partner_id)`, `(activity_session_id, partner_id)` UNIQUE, `(status, exam_date)` |
| `activity_change_logs` | `sis_kegiatan_cancel_log` | `partner_id`, `old_activity_id`, `new_activity_id`, `old_session_id`, `new_session_id`, `certification_scheme_id`, `change_type` (`cancel`/`reschedule`), `exam_result_id` |

### E. Bank Soal (menggantikan `sis_bs_*`)
| Tabel Baru | Sumber `legacy_odoo` | Kolom Kunci |
|---|---|---|
| `question_types` | `sis_bs_jenis_soal` | `code`, `name`, `is_active` |
| `exam_blueprints` | `sis_bs_skema_uji` | `certification_scheme_id`, `code`, `language_code`, `duration_hours`, `standard_score`, `min_questions` *(drift DB)*, `questions_per_session`, `terms_html`, `randomize_questions`, `randomize_answers`, `has_active_composition`, `sector`, `status` (`draft`/`confirmed`/`approved`), `is_active` |
| `questions` | `sis_bs_pertanyaan` | `exam_blueprint_id`, `question_type_id`, `competency_unit_id`, `code`, `question_text`, `question_type` (`pilihan_ganda`/`isian`), `image_media_id`, `is_active` |
| `question_options` | `sis_bs_opsi_jawaban` | `question_id`, `answer_text`, `is_correct`, `is_active` |
| `exam_compositions` | `sis_bs_komposisi` | `exam_blueprint_id`, `language_code`, `status`, `confirmed_at`, `approved_at` |
| `exam_composition_lines` | `sis_bs_komposisi_line` & `aktif` | `exam_composition_id`, `competency_unit_id`, `question_type_id`, `question_count` (pakai relasi ke komposisi aktif daripada menduplikasi 2 tabel) |
| `passing_scores` | `sis_bs_score` | `institution_id`, `exam_blueprint_id`, `standard_score`, `start_date`, `end_date`, `show_result`, `status`, `confirmed_at`, `approved_at` (PostgreSQL `EXCLUDE USING gist` opsional untuk cegah overlap tanggal!) |

### F. Hasil Uji, Transkrip & Sertifikat (menggantikan `sis_test_*`)
| Tabel Baru | Sumber `legacy_odoo` | Kolom Kunci & Index |
|---|---|---|
| `exam_results` | `sis_test_hasil_uji` | `activity_id`, `activity_participant_id` *(nullable untuk historis, diisi via ETL)*, `partner_id`, `institution_id`, `certification_scheme_id`, `exam_blueprint_id`, `passing_score_id`, `assessor_1_id`, `assessor_2_id`, `reviewer_id`, `score` (`numeric(6,2)`), `standard_score`, `total_correct`, `total_wrong`, `started_at`, `finished_at`, `status`, `is_approved`, `is_visible`, `is_fast_track`, `is_dpt` *(drift DB)*, `notes`, **`verification_token`** (`uuid` unique), **`legacy_hash`** (`varchar(32)` index), `qr_media_id`, `UNIQUE(activity_id, partner_id)` |
| `exam_result_answers` | `sis_test_hasil_uji_jawaban` | `exam_result_id` (index!), `question_id`, `question_option_id`, `is_correct` — pertimbangkan **partition by year** atau archive table karena sudah 3,23 juta baris |
| `grade_matrices`, `grade_matrix_grades`, `grade_matrix_predicates` | `sis_test_transkrip_nilai_matrix*` | `status` (`draft`/`confirmed`/`approved`/`used`), rentang `min_score`..`max_score` (perbaiki bug range terbalik!) |
| `grade_transcripts`, `grade_transcript_units`, `grade_transcript_question_types` | `sis_test_transkrip_nilai*` | `exam_result_id`, `overall_score`, `predicate`, breakdown per unit & jenis soal |
| `certificates` | `sis_test_sertifikat` (+ rel gelar profesi) | `exam_result_id` *(**nullable!** — di `legacy_odoo`, `sis_test_sertifikat.hasil_uji` bernilai `NULL` pada seluruh 254.437 baris)*, `partner_id`, `institution_id`, `certification_scheme_id`, `field_of_test_id`, `certificate_type`, `code` (index), `reg_number`, `blanko_number`, `skkni_number`, `sequence_number`, `business_field_code`, `job_field_code`, `kkni_code`, `exam_at`, `exam_year`, `sk_date`, `expires_at` (index `(status, expires_at)`), `title`, `status` (`draft`/`released`/`expired`/`cancelled`), `is_active`, **`verification_token`** (`uuid` unique), **`legacy_hash`** (`varchar(32)` index), `qr_media_id`, pivot `certificate_profession_links` |
| `exam_result_feedbacks` | `sis_test_feedback` | `exam_result_id`, `question`, `is_valid`, `note` |

### G. Invoice, Pembayaran, & Notifikasi (menggantikan `sis_invoice*`, `sis_notifikasi`, `pts_*`)
| Tabel Baru | Sumber `legacy_odoo` | Kolom Kunci |
|---|---|---|
| `tax_schemes`, `tax_scheme_details` | `sis_invoice_skema_pajak*` | `code`, `name`, detail `code` (`ppn`/`pph`), `rate_percent` (`numeric(5,2)`), `is_active` |
| `invoices` | `sis_invoice` | `invoice_number` (unique), `sequence_number`, `category` (`pendaftaran`/`cus`), `billing_basis` (`bidang`/`skema`), `payment_type` (`pribadi`/`perusahaan`), `activity_id`, `activity_session_id`, `field_of_test_id`, `certification_scheme_id`, `tuk_location_id`, `city_id`, `customer_partner_id`, `institution_id`, `pic_id`, `tax_scheme_id`, `currency_code`, `subtotal` (`numeric(15,2)`), `discount_amount`, `admin_fee`, `tax_base_amount` (`dasar_pengenaan_pajak`), `ppn_rate`, `ppn_amount`, `pph_rate`, `pph_amount`, `total_amount`, `net_received_amount`, `is_batch_fee`, `issued_at`, `due_at`, `sent_count`, `sent_to`, `last_sent_at`, `signatory_1_name/role`, `signatory_2_name/role`, `approval_limit`, `status` (`draft`/`open`/`paid`/`cancelled`) |
| `invoice_items` | `sis_invoice_rincian` | `invoice_id`, `certification_scheme_id`, `quantity`, `unit_price`, `is_batch_fee`, `subtotal`, `tax_rate`, `tax_amount`, `description` |
| `invoice_participants` | `sis_invoice_peserta` | `invoice_id`, `partner_id`, `activity_participant_id` *(relasi baru)*, `fee`, `snapshot_name`, `snapshot_nik`, `snapshot_nia`, `snapshot_position`, `exam_location`, `exam_date` |
| `payment_confirmations` | `sis_invoice_konfirmasi` | `invoice_id`, `partner_id`, `pic_id`, `paid_at`, `sender_*`, `receiver_*`, `reference_no`, `amount`, `withhold_pph`, `pph_amount`, `proof_media_id`, `tax_receipt_media_id`, `status` (`uploaded`/`accepted`/`cancelled`) |
| `payments` | `sis_invoice_pembayaran` | `invoice_id`, `amount`, `paid_at`, `method`, `gateway_transaction_id`, `gateway_status`, `acquiring_bank`, `approval_code`, `payment_link`, `status` (`pending`/`success`/`fail`), `notes` |
| `notifications` | `sis_notifikasi` | `partner_id`, `pic_id`, `title`, `body`, `type`, `is_read`, `sent_at` |
| `whatsapp_integrations` | `pts_whatsapp_integration` | `name`, `provider`, `mode`, `base_url`, `endpoints jsonb`, `app_id_encrypted`, `app_key_encrypted`, `is_active` |
| `whatsapp_messages` | `pts_wa_message` | `integration_id`, `recipient`, `payload jsonb`, `response jsonb`, `status`, `sent_at` |

### H. Fase Lanjutan (Opsional)
- **Asesmen Terpadu:** jika nanti diaktifkan, **gabungkan** `sis_assessment` dan `sis_asesmen` menjadi 1 modul bersih (`assessments`, `assessment_documents`, `assessment_units`, `assessment_evidence`, `assessment_feedbacks`, `assessment_objections`, `assessment_validations`).
- **E-Surveilan:** jika diperlukan di masa depan, bangun modul terpisah berdasarkan `sis_surveilan` (saat ini `uninstalled` di produksi).

---

## 4. Peta Migrasi ETL (`legacy_odoo` → Skema Baru)

### A. Urutan Migrasi
1. `users` (`res_users`, reset password admin) + `system_settings` (kecuali secret lama).
2. Master Data: wilayah (`countries` → `provinces` → `cities`) → `tuk_locations` → `tuk_rooms` → `field_of_tests` → `kkni_levels` → `certification_schemes` → `competency_units` → `competency_elements` → `exam_fees`, `participant_notes` (`1..13`), dll.
3. Pajak & Kontak: `tax_schemes`/`tax_scheme_details` → `institutions` → `institution_pics` → `partners` → `partner_employments`, `partner_educations`, `partner_documents`, `partner_classifications`, `partner_login_logs`.
4. Bank Soal: `question_types` → `exam_blueprints` → `questions` → `question_options` → `exam_compositions` & lines → `passing_scores`.
5. Kegiatan: `activities` → `activity_sessions` → `activity_schemes` → `activity_rooms` → `activity_supervisors` → `activity_participants` → `activity_change_logs`.
6. Ujian & Sertifikat: `exam_results` (backfill `activity_participant_id` via JOIN `(kegiatan, peserta_uji = peserta, skema_sertifikasi = skema)`, generate `verification_token` UUIDv4 baru + salin `legacy_hash`) → `exam_result_answers` (chunked batch 50rb baris) → `grade_matrices` & `grade_transcripts` → `certificates` (generate `verification_token` + salin `legacy_hash`).
7. Invoice & Notifikasi: `invoices` → `invoice_items` → `invoice_participants` → `payment_confirmations` → `payments` → `notifications`.

### B. Aturan Pembersihan Data Anomali
- **`sis_kontak_partner.password` (197.498 baris non-hash):** **JANGAN** disalin sebagai plaintext! Isi dengan random invalid hash dan set `must_reset_password = true`, gunakan alur reset password via email/OTP saat login pertama.
- **Tanggal outlier/typo input:**
  - `sis_kegiatan_peserta.tanggal_uji` berisi 1 baris bertahun `1986-11-15` → tandai / verifikasi terhadap `sis_kegiatan.tanggal_uji`.
  - `sis_test_sertifikat.kadaluarsa` berisi nilai minimum `1965-08-02` → tandai untuk review manual / biarkan `null` bila tidak masuk akal dan log ke tabel laporan anomali ETL.
- **Orphan / anomali relasi:**
  - `sis_asesmen_activity.asesmen` (104 baris `NULL`) dan `sis_assessment_result.assessment` (46 baris `NULL`) — tidak dimigrasikan pada MVP.
- **Data tahun 2023 yang hampir kosong:** catat di laporan hasil ETL untuk konfirmasi bisnis (bukan error migrasi).
- **Kredensial lama (`ir_mail_server`, `auth_auth`, `pts_whatsapp_integration`):** **JANGAN** disalin ke DB baru — isi ulang dengan kredensial baru yang sudah dirotasi.
- **File fisik `ir_attachment` (190.611 baris):** QR code sertifikat & hasil uji (`~165rb PNG`) di-regenerate secara massal via queued job Laravel (`endroid/qr-code` atau `simplesoftwareio/simple-qrcode`), PDF invoice di-generate on-demand. Upload user lama tanpa filestore dicatat sebagai `missing_legacy_file = true`.
- **Sequence akhir (`document_sequences`):** set nilai `last_number` mengikuti `MAX(no_urut)` per `(tahun, kode)` dari `sis_invoice_sequence` dan `sis_test_sertifikat_sequence`.

---

## 5. Keputusan Bisnis Final (Terkonfirmasi 28 Des 2026)

1. **Label `sis_md_keterangan` (`participant_notes` ID `1..13`):** belum diketahui arti operasionalnya saat ini — tetap simpan placeholder ID `1..13` dan sediakan CRUD Master Data di Filament agar tim operasional bisa mengisi labelnya kapan saja.
2. **Fitur `DPT` (Ujian Tertulis) masuk MVP:** fakta dari `legacy_odoo`: `sis_kegiatan_peserta.metode_dpt` berisi `'E-Asesmen (Portofolio)'` pada **58.739 baris** (`NULL` 180.140), `sis_test_hasil_uji.is_dpt` bernilai `true` (10 baris) / `false` (6.531) / `NULL` (201.469), dan `sis_md_metode_uji` mencakup `TLS` (Tertulis), `DIT`, `DITPAP`, `ETS`, `VP`, `EAS`, `VPON`, `VPPAP`.
3. **Data tahun 2023 yang hampir kosong:** dibiarkan kosong apa adanya sesuai arsip dump.
4. **Arsitektur Frontend & Portal:** **Monolit Modular 1 Repo Laravel** — Filament Panel `/admin` (backoffice), portal peserta/PIC (Fase lanjutan), halaman publik Blade `/verify/certificate/{token}`, dan REST API `/api/v1/...` (Laravel Sanctum).
5. **Rumus PPN resmi (sesuai dokumen CR kantor):**
   - `DPP = subtotal + biaya_admin - diskon`
   - `PPN = ceil(DPP * ppn_rate / 100)` *(default skema `V2`: 11%)*
   - `Total Tagihan = DPP + PPN`
   - `PPh = DPP * pph_rate / 100`
   - `Total Nominal Diterima = ceil(Total Tagihan - PPh)`
   - Contoh resmi CR: `(3 × 6.000.000) + (2 × 2.000.000) - (3 × 500.000) = 20.500.000` → PPN 11% = `2.255.000` → Total Tagihan = `22.755.000`.
