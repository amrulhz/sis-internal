# Panduan Portal Peserta, PIC Institusi, dan Verifikasi Publik

Panduan ini menjelaskan cara menggunakan portal mandiri **SIS LSPP** di `/portal` serta fitur verifikasi publik sertifikat dan hasil uji tanpa login.

---

## 1. Aktivasi Akun Migrasi & Reset Kata Sandi

### Mengapa Akun Migrasi Tidak Bisa Langsung Login?
Seluruh akun peserta (`partners`) dan PIC institusi (`institution_pics`) hasil migrasi dari sistem Odoo 10 legacy memiliki `password = NULL` dan `must_reset_password = true`. Hal ini diterapkan secara sengaja agar kata sandi lama (*plaintext*/format lama) tidak pernah disalin ke sistem baru.

Sebelum login pertama kali, pemilik akun **wajib** mengaktifkan akun melalui alur reset kata sandi berikut (atau meminta admin menyetel/mengirim tautan dari panel `/admin`).

### Langkah Aktivasi Mandiri (`/portal/activate`)
1. Buka halaman `/portal/activate` (atau klik tautan **Aktivasi Akun** dari halaman `/portal/login`).
2. Pilih jenis akun: **Peserta Uji (Asesi)** atau **PIC Institusi**.
3. Masukkan **Email** yang terdaftar (khusus peserta, **NIA** dapat diisi sebagai penyaring tambahan jika satu email digunakan oleh beberapa data).
4. Kirim formulir. Sistem menerapkan pembatasan *rate-limit* **10 percobaan per menit** dan selalu menampilkan pesan generik untuk mencegah *account enumeration* (tidak membocorkan apakah email terdaftar atau tidak).
5. Jika email cocok dan berstatus aktif, sistem membuat token acak 32 byte yang berlaku **60 menit**, menyimpan **hanya hash SHA-256** pada tabel `portal_password_resets`, lalu mengirim tautan ke email tersebut.
6. Buka tautan **`/portal/reset-password/{token}`**, buat kata sandi baru (**minimal 8 karakter** + konfirmasi), dan simpan.
7. Token otomatis ditandai sudah terpakai (tidak dapat digunakan ulang) dan seluruh token reset lama untuk akun tersebut dinonaktifkan.
8. Login kembali melalui `/portal/login` dengan kata sandi baru.

---

## 2. Panduan Login Portal (`/portal/login`)

- Membuka `/portal` akan mengarahkan pengguna ke dashboard sesuai sesi yang aktif, atau ke `/portal/login` jika belum masuk.
- Pilih jenis akun:
  - **Peserta Uji (Asesi):** masuk menggunakan **Email** atau **NIA**.
  - **PIC Institusi:** masuk menggunakan **Email PIC**.
- Centang opsi *Remember me* bila diperlukan.
- Setiap proses masuk dicatat ke tabel audit **`partner_login_logs`** (mencatat tipe akses, alamat IP, *user agent*, dan waktu login).

---

## 3. User Guide Portal Peserta (`/portal/peserta`)

Portal Peserta menyediakan layanan mandiri untuk asesi/peserta sertifikasi.

> **Catatan penting tentang pengerjaan ujian (CBT/E-Test):** Portal web `/portal/peserta` **tidak** menyediakan antarmuka pengerjaan soal ujian secara langsung. Pelaksanaan ujian/CBT dijalankan melalui aplikasi klien terpisah yang terhubung ke REST API (`/api/v1/exams/*`).

### Daftar Menu & Fitur

| Menu | URL | Panduan Penggunaan |
| --- | --- | --- |
| **Dashboard** | `/portal/peserta` | Melihat 4 ringkasan (jumlah pendaftaran kegiatan, hasil uji kompeten, sertifikat aktif, notifikasi belum dibaca), hingga 5 jadwal kegiatan terdekat, dan 5 notifikasi terbaru. |
| **Kegiatan** | `/portal/peserta/activities` | Melihat riwayat pendaftaran kegiatan pribadi serta daftar hingga 20 kegiatan publik (`status = approved`, `visibility = public`) yang akan datang. Peserta dapat mendaftar mandiri (`payment_type = pribadi`) dengan memilih kegiatan, sesi, dan skema, atau membatalkan pendaftaran miliknya beserta alasan pembatalan. |
| **Hasil Uji** | `/portal/peserta/exam-results` | Melihat daftar riwayat hasil ujian peserta (kegiatan, skema, skor, status, dan ringkasan predikat). |
| **Transkrip Nilai** | `/portal/peserta/exam-results/{examResult}/transcript` | Melihat rincian nilai per **unit kompetensi** dan per **jenis soal** beserta skor akhir & predikat. Jika transkrip belum pernah dibuat, sistem akan membuatnya otomatis saat halaman dibuka. |
| **Sertifikat** | `/portal/peserta/certificates` | Melihat daftar sertifikat milik peserta lengkap dengan masa berlaku, status, dan tautan ke halaman verifikasi publik `/verify/certificate/{token}`. |
| **Invoice** | `/portal/peserta/invoices` | Melihat daftar tagihan pribadi (`customer_partner_id`), status pembayaran, dan mengunggah **Konfirmasi Pembayaran** (nominal, tanggal bayar, bank pengirim, nama pengirim, nomor referensi) yang masuk dengan status `uploaded` menunggu verifikasi admin keuangan. |
| **Notifikasi** | `POST /portal/peserta/notifications/{notification}/read` | Menandai notifikasi milik peserta sebagai sudah dibaca. |
| **Profil & Kata Sandi** | `/portal/peserta/profile` | Memperbarui **No. HP pribadi** (`personal_mobile`) dan **Alamat** (`street`), serta mengganti kata sandi (wajib mengisi kata sandi saat ini dan kata sandi baru minimal 8 karakter + konfirmasi). |

---

## 4. User Guide Portal PIC Institusi (`/portal/pic`)

Portal PIC Institusi digunakan oleh perwakilan bank/perusahaan mitra untuk mengelola peserta pegawai, pendaftaran kolektif, pemantauan hasil/sertifikat, dan tagihan perusahaan. Akun PIC wajib terhubung ke satu `institution_id` (jika belum, sistem menampilkan **HTTP 403**).

### Daftar Menu & Fitur

| Menu | URL | Panduan Penggunaan |
| --- | --- | --- |
| **Dashboard** | `/portal/pic` | Menampilkan 5 ringkasan institusi (jumlah pegawai asesi, pendaftaran kolektif, invoice belum lunas `draft`/`open`, sertifikat aktif, dan notifikasi belum dibaca) beserta 5 invoice & 5 pendaftaran terbaru. |
| **Pegawai / Asesi** | `/portal/pic/employees` | Mencari pegawai institusi (berdasarkan nama, NIA, atau email — pencarian aman dari karakter wildcard) dan menambahkan data pegawai/asesi baru (Nama, Email, NIK, NIA, No. HP). Akun pegawai baru otomatis dibuat dengan `password = NULL` dan `must_reset_password = true` sehingga pegawai wajib mengaktifkan akun secara mandiri. |
| **Kegiatan** | `/portal/pic/activities` | Melihat daftar kegiatan publik yang akan datang, mendaftarkan pegawai institusi sebagai peserta **`payment_type = perusahaan`**, dan menekan tombol **Approve** pada pendaftaran untuk menerbitkan **Nomor Surat Penegasan** resmi secara otomatis. |
| **Hasil Uji** | `/portal/pic/results` | Memantau riwayat hasil uji seluruh pegawai yang bernaung di bawah institusi PIC. |
| **Sertifikat** | `/portal/pic/certificates` | Memantau daftar sertifikat seluruh pegawai institusi beserta status dan masa berlaku. |
| **Invoice** | `/portal/pic/invoices` | Melihat daftar seluruh tagihan perusahaan (`institution_id`), membuka halaman **Detail Invoice** (`/portal/pic/invoices/{invoice}`), mencetak invoice (`/portal/pic/invoices/{invoice}/print`), dan mengunggah **Konfirmasi Pembayaran perusahaan** termasuk opsi pemotongan **PPh** (`withhold_pph` & `pph_amount`). |
| **Profil & Kata Sandi** | `/portal/pic/profile` | Memperbarui **Telepon** (`phone`), **No. HP** (`mobile`), dan **Alamat Penagihan Invoice** (`street_invoice`), serta mengganti kata sandi akun PIC. |

---

## 5. Verifikasi Publik Tanpa Login

Siapa pun (perusahaan, regulator, atau pemegang sertifikat) dapat memverifikasi keaslian dokumen tanpa perlu login:

1. **Halaman Verifikasi Sertifikat (Web + QR Code):**
   - URL: `/verify/certificate/{token}`
   - Menerima UUID **`verification_token`** maupun **`legacy_hash`** dari sistem Odoo 10 lama.
   - Menampilkan informasi publik sertifikat (nama pemilik, NIA, institusi, skema, bidang uji, status, masa berlaku) beserta QR Code SVG.
   - Jika tidak ditemukan, menampilkan respons **HTTP 404**.

2. **Verifikasi Hasil Uji (JSON API):**
   - Endpoint: `GET /api/v1/exam-results/verify/{token}`
   - Menerima UUID `verification_token` atau `legacy_hash`.
   - Mengembalikan ringkasan publik hasil uji tanpa membocorkan jawaban maupun data sensitif lainnya.

---

## 6. Keamanan & Isolasi Data Portal

- **Guard terpisah:** Portal Peserta menggunakan guard sesi `partner` dan Portal PIC menggunakan guard sesi `pic`, terpisah penuh dari guard admin `web`. Saat login pada satu guard portal, guard portal lainnya otomatis di-*logout*.
- **Isolasi lintas-akun & lintas-institusi (anti-IDOR):**
  - Peserta hanya dapat mengakses pendaftaran, hasil uji, transkrip, sertifikat, invoice, dan notifikasi miliknya sendiri. Percobaan akses data milik peserta lain ditolak dengan **HTTP 403**.
  - PIC hanya dapat melihat, mendaftarkan, menyetujui, mencetak, dan mengonfirmasi pembayaran untuk pegawai dan invoice milik **institusinya sendiri**. Percobaan akses lintas institusi ditolak dengan **HTTP 403**.
- **Paksa logout saat wajib reset:** middleware `EnsurePortalAuthenticated` memeriksa `is_active` dan `must_reset_password` pada setiap permintaan; apabila akun dinonaktifkan atau diwajibkan reset oleh admin, sesi langsung dibatalkan dan pengguna diarahkan ke `/portal/activate`.
