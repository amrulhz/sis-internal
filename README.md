# SIS LSPP — Sistem Informasi Sertifikasi LSPP

Aplikasi **SIS LSPP** (Lembaga Sertifikasi Profesi Perbankan) dibangun ulang sebagai **Modular Monolith** modern untuk menggantikan sistem legacy berbasis **Odoo 10 / PostgreSQL 10.14**.

## Teknologi Utama

- **Backend & Web Framework:** Laravel `13.49`
- **Panel Admin:** Filament `v5.12` (`/admin`)
- **Portal Mandiri:** Blade Views (`/portal/peserta` & `/portal/pic`)
- **REST API:** Laravel Sanctum (`/api/v1`)
- **Database:** PostgreSQL `17`
  - `sis_lspp` — database utama pengembangan/aplikasi
  - `sis_lspp_testing` — database khusus PHPUnit (dikonfigurasi di `app/phpunit.xml`)
  - `legacy_odoo` — arsip *read-only* hasil restore dump Odoo 10 (sumber ETL, jangan diubah)

## Struktur Direktori

```text
sis-lspp/
├── README.md                                  # Ringkasan proyek & indeks dokumentasi
├── app/                                       # Source code aplikasi Laravel 13 + Filament v5
│   ├── app/Filament/                          # Resource, Action, dan Widget panel /admin
│   ├── app/Http/Controllers/                  # Controller Portal, Verifikasi Publik, Cetak, & API v1
│   ├── app/Services/                          # Logika bisnis (kegiatan, ujian, pajak CR, WA, auth portal)
│   ├── app/Console/Commands/                  # Perintah migrasi ETL legacy & seeder demo lokal
│   ├── resources/views/                       # Blade views (portal, cetak invoice, verifikasi QR)
│   ├── routes/                                # web.php & api.php
│   └── tests/                                 # Feature & unit tests
├── docs/                                      # Dokumentasi bisnis, skema DB, user guide, & API
│   ├── 01-blueprint-bisnis-dan-api.md
│   ├── 02-skema-database-baru-dan-etl.md
│   ├── 03-panduan-pengguna-admin.md
│   ├── 04-panduan-portal-peserta-dan-pic.md
│   └── 05-dokumentasi-teknis-api-dan-operasional.md
└── legacy/                                    # Arsip dump SQL & source code Odoo 10 (read-only)
    ├── db-dump/
    └── odoo10-source/
```

## Cara Cepat Menjalankan Aplikasi (Lokal)

1. Masuk ke folder aplikasi dan jalankan server pengembangan:

```bash
cd app
php artisan serve --host=127.0.0.1 --port=8000
```

2. Akses antarmuka utama:
   - **Panel Admin:** `http://127.0.0.1:8000/admin` (root `/` otomatis diarahkan ke `/admin`)
   - **Portal Peserta & PIC:** `http://127.0.0.1:8000/portal`
   - **Verifikasi Sertifikat Publik:** `http://127.0.0.1:8000/verify/certificate/{token}`

3. Menjalankan pengujian otomatis (selalu menggunakan database `sis_lspp_testing`):

```bash
cd app
php artisan test
```

> **Catatan keamanan:** Di lingkungan lokal, email dikonfigurasi menggunakan `MAIL_MAILER=log`, sehingga email aktivasi akun maupun invoice tercatat di `app/storage/logs/laravel.log` dan **tidak** dikirim ke alamat email asli. Jangan pernah menjalankan `migrate:fresh`, `migrate:reset`, atau `RefreshDatabase` terhadap database `sis_lspp` maupun `legacy_odoo`.

## Indeks Dokumentasi

| Dokumen | Isi Utama |
| --- | --- |
| [01-blueprint-bisnis-dan-api.md](docs/01-blueprint-bisnis-dan-api.md) | Blueprint proses bisnis legacy, aturan domain, dan rancangan API awal. |
| [02-skema-database-baru-dan-etl.md](docs/02-skema-database-baru-dan-etl.md) | Skema database baru PostgreSQL 17, pemetaan tabel Odoo 10, dan desain ETL. |
| [03-panduan-pengguna-admin.md](docs/03-panduan-pengguna-admin.md) | User guide lengkap panel `/admin` (7 grup menu, 28 resource, aksi operasional, rumus pajak CR, dan reset/aktivasi akun). |
| [04-panduan-portal-peserta-dan-pic.md](docs/04-panduan-portal-peserta-dan-pic.md) | User guide aktivasi akun migrasi, Portal Peserta (`/portal/peserta`), Portal PIC Institusi (`/portal/pic`), dan verifikasi publik. |
| [05-dokumentasi-teknis-api-dan-operasional.md](docs/05-dokumentasi-teknis-api-dan-operasional.md) | Arsitektur teknis, referensi lengkap 14 endpoint REST API `/api/v1`, perintah Artisan/ETL, akun demo lokal, dan checklist produksi. |
