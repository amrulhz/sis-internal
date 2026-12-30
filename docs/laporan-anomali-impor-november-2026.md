# Laporan Anomali Impor Excel Pemulihan (November 2026)

> **Catatan Privasi:** Laporan ini sengaja **tidak mencantumkan data pribadi peserta** (nama, NIK, email, nomor HP, atau alamat). Admin dapat menindaklanjuti tiap baris dengan mencari **NIA** di menu `/admin/partners` atau **Kegiatan Rekonstruksi** di `/admin/activities`.

- **Waktu eksekusi:** 2026-12-28 05:32:42
- **File sumber:** `2_-_30_NOVEMBER_2026.xls`
- **Cutoff backup SQL (`legacy_id`):** `<= 597511` (dilewati agar backup asli tidak tertimpa)

## 1. Ringkasan Impor

| Metrik | Jumlah |
|---|---:|
| Total baris data Excel | 2475 |
| Dilewati (`legacy_id <= 597511`) | 563 |
| Dilewati (sudah ada di DB) | 0 |
| Pendaftaran baru diimpor | 1912 |
| Partner baru dibuat | 804 |
| Riwayat pekerjaan baru dibuat | 800 |
| Institusi baru dibuat | 3 |
| Kegiatan rekonstruksi dibuat | 18 |
| Sesi rekonstruksi dibuat | 18 |
| Skema kegiatan rekonstruksi dibuat | 75 |
| Tanggal kegiatan rekonstruksi (unik) | 18 |
| Kota tidak terpetakan | 0 |
| Provinsi tidak terpetakan | 0 |

## 2. Institusi Baru yang Dibuat

| ID Baru | Nama Institusi | Alias |
|---:|---|---|
| 2742 | Yayasan Pengembangan Perbankan Indonesia | YPPI |
| 2743 | PT Indoraya Sehati Remittance | PT Indoraya Sehati Remittance |
| 2744 | Komisi Pemberantasan Korupsi | KPK |

## 3. Rekap Kategori Anomali

| Kode Anomali | Jumlah | Penanganan Otomatis |
|---|---:|---|
| `city_empty` | 44 | Diset `null` |
| `dob_empty` | 7 | Diset `null` |
| `dob_implausible_cleared` | 6 | Diset `null` & `has_date_anomaly = true` |
| `email_empty` | 4 | Diset `null` |
| `email_equals_name` | 25 | Diset `null` (diduga kolom tergeser) |
| `email_invalid_cleared` | 32 | Diset `null` agar aman untuk login/reset password |
| `gender_empty` | 4 | Diset `null` |
| `nik_empty` | 1 | Diset `null` |
| `nik_leading_apostrophe_cleaned` | 2 | Tanda petik tunggal di depan NIK dibuang otomatis |
| `nik_lspp_placeholder` | 6 | Disimpan apa adanya; perlu diganti NIK asli |
| `nik_not_16_digits` | 17 | Disimpan apa adanya; perlu verifikasi admin |
| `phone_empty` | 29 | Diset `null` |
| `street_empty` | 26 | Diset `null` |

## 4. Daftar Baris Anomali (Bebas PII)

| Baris Excel | Legacy ID | NIA | Tgl Uji | Anomali |
|---:|---:|---|---|---|
| 834 | 598266 | 4836113 | 2026-11-13 | `city_empty` |
| 836 | 598268 | 3397217 | 2026-11-13 | `email_equals_name`, `email_invalid_cleared`, `gender_empty`, `phone_empty`, `street_empty`, `city_empty` |
| 840 | 598272 | 1333515 | 2026-11-13 | `city_empty` |
| 949 | 598719 | 1529112 | 2026-11-13 | `email_invalid_cleared` |
| 1066 | 599343 | 2035326 | 2026-11-15 | `email_invalid_cleared`, `phone_empty` |
| 1073 | 599350 | 4680918 | 2026-11-15 | `city_empty` |
| 1095 | 599372 | 2037826 | 2026-11-15 | `nik_empty` |
| 1097 | 599374 | 4672318 | 2026-11-15 | `gender_empty` |
| 1102 | 599379 | 4480718 | 2026-11-15 | `dob_implausible_cleared` |
| 1103 | 599380 | 2038526 | 2026-11-15 | `nik_not_16_digits` |
| 1120 | 599397 | 2055026 | 2026-11-14 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1384 | 600153 | 9663315 | 2026-11-18 | `city_empty` |
| 1385 | 600154 | 7751314 | 2026-11-18 | `email_equals_name`, `email_invalid_cleared` |
| 1386 | 600155 | 5114218 | 2026-11-18 | `email_invalid_cleared` |
| 1426 | 600365 | 2063626 | 2026-11-19 | `nik_not_16_digits` |
| 1427 | 600366 | 2063826 | 2026-11-19 | `nik_not_16_digits` |
| 1428 | 600367 | 2064026 | 2026-11-19 | `nik_not_16_digits` |
| 1509 | 600470 | 2077826 | 2026-11-19 | `gender_empty` |
| 1516 | 600477 | 0744111 | 2026-11-19 | `nik_lspp_placeholder`, `nik_not_16_digits` |
| 1517 | 600478 | 7749514 | 2026-11-19 | `email_equals_name`, `email_invalid_cleared` |
| 1526 | 600527 | 2078826 | 2026-11-19 | `gender_empty` |
| 1548 | 600549 | 2082826 | 2026-11-20 | `nik_not_16_digits` |
| 1639 | 600837 | 2084126 | 2026-11-20 | `email_invalid_cleared` |
| 1652 | 600850 | 2088926 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1653 | 600851 | 2089326 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1654 | 600852 | 2089826 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1655 | 600853 | 2090226 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1656 | 600854 | 2090426 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1657 | 600855 | 2090526 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1659 | 600857 | 2090626 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1660 | 600858 | 2090826 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1661 | 600859 | 2091226 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1662 | 600860 | 2091326 | 2026-11-20 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1663 | 600861 | 2093426 | 2026-11-20 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1664 | 600862 | 2093226 | 2026-11-20 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1665 | 600863 | 2093126 | 2026-11-20 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1666 | 600864 | 2093026 | 2026-11-20 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1667 | 600865 | 2092726 | 2026-11-20 | `dob_empty`, `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1668 | 600866 | 2092526 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1669 | 600867 | 2092326 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1670 | 600868 | 2092026 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1671 | 600869 | 2091726 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1672 | 600870 | 2091626 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1673 | 600871 | 2091526 | 2026-11-20 | `email_equals_name`, `email_invalid_cleared`, `phone_empty`, `street_empty`, `city_empty` |
| 1797 | 601215 | 0074623 | 2026-11-24 | `nik_not_16_digits` |
| 1835 | 601306 | 2097626 | 2026-11-24 | `phone_empty` |
| 1836 | 601307 | 2097726 | 2026-11-24 | `phone_empty` |
| 1838 | 601309 | 2097826 | 2026-11-24 | `city_empty` |
| 1850 | 601321 | 2097526 | 2026-11-24 | `dob_implausible_cleared` |
| 1885 | 601716 | 8320414 | 2026-11-24 | `nik_leading_apostrophe_cleaned`, `email_empty`, `phone_empty`, `street_empty`, `city_empty` |
| 1886 | 601717 | 0219211 | 2026-11-24 | `nik_not_16_digits`, `city_empty` |
| 1890 | 601721 | 2098326 | 2026-11-24 | `email_invalid_cleared` |
| 1920 | 601751 | 0205511 | 2026-11-24 | `nik_lspp_placeholder`, `nik_not_16_digits`, `city_empty` |
| 1929 | 601764 | 1173215 | 2026-11-25 | `city_empty` |
| 1975 | 601877 | 1746315 | 2026-11-25 | `dob_implausible_cleared` |
| 1976 | 601878 | 9684115 | 2026-11-25 | `nik_lspp_placeholder`, `nik_not_16_digits` |
| 2019 | 602011 | 2063526 | 2026-11-26 | `email_invalid_cleared` |
| 2090 | 602167 | 2140212 | 2026-11-26 | `dob_implausible_cleared` |
| 2242 | 602637 | 5858714 | 2026-11-27 | `city_empty` |
| 2245 | 602640 | 9738715 | 2026-11-27 | `city_empty` |
| 2262 | 602657 | 1210812 | 2026-11-27 | `nik_lspp_placeholder`, `nik_not_16_digits`, `city_empty` |
| 2263 | 602658 | 0475811 | 2026-11-27 | `city_empty` |
| 2264 | 602659 | 2670812 | 2026-11-27 | `nik_not_16_digits`, `city_empty` |
| 2293 | 602983 | 6310719 | 2026-11-28 | `nik_not_16_digits`, `dob_implausible_cleared` |
| 2299 | 602989 | 8333514 | 2026-11-28 | `nik_leading_apostrophe_cleaned`, `email_empty`, `phone_empty`, `street_empty`, `city_empty` |
| 2300 | 602990 | 5710714 | 2026-11-28 | `nik_lspp_placeholder`, `nik_not_16_digits`, `city_empty` |
| 2303 | 602993 | 3228912 | 2026-11-28 | `nik_lspp_placeholder`, `nik_not_16_digits`, `city_empty` |
| 2332 | 603022 | 3683917 | 2026-11-28 | `nik_not_16_digits`, `email_empty`, `phone_empty`, `street_empty`, `city_empty` |
| 2338 | 603028 | 8859514 | 2026-11-28 | `city_empty` |
| 2339 | 603029 | 0250611 | 2026-11-28 | `city_empty` |
| 2346 | 603036 | 4829613 | 2026-11-28 | `nik_not_16_digits`, `email_empty`, `city_empty` |
| 2349 | 603039 | 6018719 | 2026-11-28 | `email_invalid_cleared` |
| 2387 | 603166 | 2126226 | 2026-11-30 | `dob_implausible_cleared` |
