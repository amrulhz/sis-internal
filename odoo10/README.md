# SIS LSPP — Versi Odoo 10 (Lokal / Docker)

Direktori ini berisi lingkungan terisolasi untuk menjalankan ulang aplikasi legacy **Odoo 10** menggunakan dump database sebelumnya (`legacy/db-dump/`) dan source code modul custom (`legacy/odoo10-source/`), **tanpa menyentuh** proyek Laravel (`app/`), arsip asli (`legacy/`), maupun database PostgreSQL 17 lokal.

## Komponen

- **`docker-compose.yml`**: Menjalankan 2 service:
  - `db` (`postgres:10-alpine`, container `sis_lspp_odoo10_db`) → port lokal `127.0.0.1:5433`
  - `odoo` (`odoo:10.0` `linux/amd64` + `qrcode==6.1`, `oauthlib==2.1.0`, `xlrd==1.2.0`, container `sis_lspp_odoo10_app`) → port lokal `127.0.0.1:8069` & `8072`
- **`config/odoo.conf`**: Konfigurasi Odoo 10 dengan `dbfilter = ^sis_lspp_odoo10$` dan addons path gabungan (`/mnt/compat-addons`, `/mnt/legacy-addons`, dan addons bawaan Odoo 10).
- **`addons-compat/sis_compat_drift/`**: Addon kompatibilitas (*non-destructive*) untuk menjembatani drift skema antara dump database November 2026 dan snapshot source code lama (`sis.md.keterangan`, `sis.md.assessment_question`, `sis.kontak.jabatan`, serta field tambahan pada `sis.kegiatan*`, `sis.test.*`, `sis.invoice*`, `sis.md.ebook`, `sis.bs.skema_uji`).
- **`scripts/restore_odoo10_db.py`**: Skrip restore 4-fase dari `legacy/db-dump/` langsung ke container PostgreSQL 10 (`docker exec -i`).

## Cara Menjalankan & Menghentikan

### 1. Menyalakan VM Colima (macOS Apple Silicon)
```bash
colima start --cpu 2 --memory 4 --disk 15 --vm-type vz --vz-rosetta
```

### 2. Menyalakan / Menghentikan Odoo 10
```bash
cd odoo10
docker compose up -d      # menyalakan db + odoo
docker compose logs -f    # memantau log
docker compose down       # menghentikan container (data volume tetap aman)
```

### 3. Menghentikan Colima (menghemat RAM)
```bash
colima stop
```

## Akses Aplikasi & Database

| Layanan | Alamat / Nilai |
| --- | --- |
| **Web Odoo 10** | `http://127.0.0.1:8069` |
| **Database** | `sis_lspp_odoo10` |
| **Login Admin Lokal** | `administrator` / `admin123` |
| **Master Password DB** | `admin_local_odoo10` |
| **PostgreSQL 10** | `127.0.0.1:5433` (user: `odoo`, password: `odoo`, db: `sis_lspp_odoo10`) |

## Restore Ulang Database (Jika Diperlukan)

```bash
cd odoo10
docker compose stop odoo
docker compose up -d db
python3 scripts/restore_odoo10_db.py --drop-existing
docker compose run --rm -T odoo odoo shell -c /etc/odoo/odoo.conf -d sis_lspp_odoo10 --no-xmlrpc <<< "env['ir.module.module'].update_list(); env.cr.commit()"
docker compose run --rm odoo odoo -c /etc/odoo/odoo.conf -d sis_lspp_odoo10 -i sis_compat_drift --stop-after-init
docker compose run --rm -T odoo odoo shell -c /etc/odoo/odoo.conf -d sis_lspp_odoo10 --no-xmlrpc <<< "env.registry.init_models(env.cr, ['mail.message', 'mail.tracking.value', 'sis.profile.api'], {'module': 'mail'}); env.cr.commit()"
docker compose run --rm -T odoo odoo shell -c /etc/odoo/odoo.conf -d sis_lspp_odoo10 --no-xmlrpc <<< "env['res.users'].browse(1).write({'password': 'admin123'}); env.cr.commit()"
docker compose up -d odoo
```

## Catatan Penting & Keamanan

- **Tabel chatter dikosongkan datanya** (`mail_followers*`, `mail_mail`, `mail_compose_message`, `mail_message_*`, `message_attachment_rel`, `base_import_import`) untuk menghemat ruang disk (~820 MB) dan menghindari error foreign key ke `mail_message` yang tidak ada di dump. Struktur tabel dan constraint tetap dibuat, serta `ir_model_data` dan `ir_ui_view` dimuat penuh.
- **Tabel yang hilang di dump dibuat ulang**: `public.mail_message` (kosong) dan `public.sis_md_keterangan` (placeholder ID `1..13`).
- **Sanitasi lokal otomatis (Phase 4)**:
  - Semua `ir_cron`, `ir_mail_server`, `fetchmail_server`, dan `pts_whatsapp_integration` dinonaktifkan agar tidak mengirim email/WhatsApp atau menjalankan job otomatis.
  - `web.base.url` disetel dan dibekukan ke `http://127.0.0.1:8069`.
  - Password lokal `administrator` (`res_users.id = 1`) disetel ke `admin123` (`password_crypt = NULL`).
  - Cache asset CSS/JS lama di `ir_attachment` dibersihkan agar Odoo membangun ulang bundle asset secara otomatis.
- **Filestore tidak tersedia di dump**: lampiran fisik lama (foto, dokumen upload, QR PNG lama) tidak ada di repositori ini sehingga link file lampiran historis tidak akan menemukan file fisiknya.
- **Data `sis_kontak_partner`**: mengikuti arsip dump asli (tidak ada perubahan pada data bisnis).
- **Status dukungan**: Odoo 10 dan Python 2.7 sudah *End-of-Life*; gunakan lingkungan ini hanya secara lokal (`127.0.0.1`) dan jangan diekspos langsung ke internet.

## Deploy ke Server Linux

1. **Clone repositori di server Linux (`linux/amd64`)**:
   ```bash
   git clone https://github.com/amrulhz/sis-internal.git
   cd sis-internal/odoo10
   ```
2. **Siapkan konfigurasi environment & rotasi password**:
   ```bash
   cp .env.example .env
   ```
   Ubah `POSTGRES_PASSWORD` di `.env` (serta samakan `db_password` dan ganti `admin_passwd` di `config/odoo.conf`), lalu setelah database aktif ganti password login `administrator` dari menu pengguna atau `odoo shell`.
3. **Transfer database ke server Linux**:
   - **Opsi A (Cepat — dump terkompresi dari container lokal Mac):**
     Di Mac:
     ```bash
     docker exec sis_lspp_odoo10_db pg_dump -U odoo -Fc sis_lspp_odoo10 > sis_lspp_odoo10.dump
     scp sis_lspp_odoo10.dump user@server:/path/to/sis-internal/odoo10/backups/
     ```
     Di Linux:
     ```bash
     docker compose up -d db
     docker exec -i sis_lspp_odoo10_db psql -U odoo -d postgres -c "CREATE DATABASE sis_lspp_odoo10 ENCODING 'UTF8' TEMPLATE template0;"
     docker exec -i sis_lspp_odoo10_db pg_restore -U odoo -d sis_lspp_odoo10 --no-owner < backups/sis_lspp_odoo10.dump
     ```
   - **Opsi B (Dari `legacy/db-dump/` mentah):** salin folder `legacy/db-dump/` ke server lalu ikuti langkah di bagian *Restore Ulang Database* di atas.
4. **Build & jalankan container**:
   ```bash
   docker compose up -d --build
   ```
5. **Reverse proxy & keamanan produksi**:
   - Biarkan `POSTGRES_DB_PORT` (`5433`) tetap terikat ke `127.0.0.1` (jangan diekspos ke publik).
   - Pasang **Nginx** atau **Caddy** dengan HTTPS (Let's Encrypt) di depan:
     - `/` → `http://127.0.0.1:8069`
     - `/longpolling` → `http://127.0.0.1:8072`
   - Setelah HTTPS aktif, perbarui `web.base.url` di `ir_config_parameter` ke URL domain HTTPS Anda.

