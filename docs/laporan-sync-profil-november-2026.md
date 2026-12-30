# Laporan Sinkronisasi Profil Peserta dari Excel (November 2026)

> **Catatan Privasi:** Laporan ini **bebas PII** — tidak memuat nama, NIK, email, nomor HP, maupun alamat peserta. Admin dapat meninjau tiap baris dengan mencari **NIA** di `/admin/partners`.

- **Waktu eksekusi:** 2026-12-30 02:26:01
- **File sumber:** `2_-_30_NOVEMBER_2026.xls`
- **Cakupan:** Hanya partner eksisting dari backup SQL (`legacy_id IS NOT NULL`) yang cocok unik ke 1 baris via `NIA`. Baris Excel terbaru dipilih berdasarkan `legacy_id` tertinggi.
- **Aturan keamanan:** Nilai valid di DB tidak ditimpa oleh nilai kosong/tidak valid di Excel (NIK non-16 digit, email rusak/tergeser, DOB di luar 1945–2008). Saat `institution_id` berubah, bank lama dipertahankan di `partner_employments` (`is_current = false`).

## 1. Ringkasan Eksekusi

| Metrik | Jumlah |
|---|---:|
| Total NIA unik di Excel | 2332 |
| Partner backup SQL cocok | 1528 |
| Dilewati (duplikat / ambigu di DB) | 0 |
| Partner sudah sinkron | 1107 |
| **Partner diperbarui** | **421** |
| Histori bank lama dicatat (`partner_employments`) | 56 |
| Riwayat kerja baru ditambahkan | 95 |
| Riwayat kerja eksisting diaktifkan | 1 |

## 2. Rekap Per Kolom Diperbarui

| Kolom | Jumlah Partner Diperbarui |
|---|---:|
| `email` | 223 |
| `street` | 211 |
| `city_id` | 153 |
| `province_id` | 135 |
| `personal_mobile` | 134 |
| `last_education_id` | 107 |
| `institution_id` | 96 |
| `current_job_classification_id` | 94 |
| `nik` | 61 |
| `name` | 37 |
| `dob` | 21 |
| `pob` | 21 |
| `gender` | 14 |
| `participant_type_id` | 7 |

## 3. Data Excel Dilewati (Guard Kualitas)

| Kategori Guard | Jumlah |
|---|---:|
| `nik_invalid_ignored` | 14 |
| `email_invalid_ignored` | 11 |
| `dob_implausible_ignored` | 4 |

## 4. Daftar Partner Diperbarui (Bebas PII)

| Partner ID | NIA | Kolom Diperbarui |
|---:|---|---|
| 108 | 3180312 | `name, dob, street, city_id` |
| 169 | 5632214 | `street` |
| 235 | 2800412 | `personal_mobile, street` |
| 366 | 2874612 | `nik, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 2929 | 5526713 | `email` |
| 5213 | 1543615 | `street, province_id, city_id` |
| 6149 | 3556817 | `last_education_id` |
| 6363 | 3662417 | `email, street, province_id, city_id` |
| 6876 | 4109317 | `email, personal_mobile, participant_type_id` |
| 6990 | 4251317 | `email` |
| 7694 | 0166111 | `name, personal_mobile` |
| 8042 | 2843512 | `institution_id` |
| 8119 | 2656412 | `personal_mobile` |
| 8712 | 5338813 | `email, personal_mobile, street, province_id, city_id, last_education_id` |
| 8864 | 3116312 | `personal_mobile` |
| 9004 | 5355413 | `nik, email, pob, dob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 9269 | 0286011 | `name` |
| 9316 | 4893213 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 9502 | 0982512 | `street, city_id` |
| 9625 | 5028213 | `street` |
| 10093 | 1556112 | `name, personal_mobile, street` |
| 10116 | 1551812 | `email, street, institution_id` |
| 10538 | 1312912 | `email, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 10895 | 1529512 | `province_id` |
| 10928 | 1529112 | `personal_mobile` |
| 10929 | 1529912 | `email, personal_mobile, last_education_id` |
| 11353 | 1436112 | `nik, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 11621 | 2031612 | `email` |
| 12035 | 2125612 | `email` |
| 12174 | 2140212 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id` |
| 13064 | 7878314 | `nik, email, pob, dob, gender, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 13201 | 0719511 | `name` |
| 13420 | 4820713 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 14078 | 4253213 | `nik, email, pob, dob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 14140 | 4772013 | `last_education_id` |
| 14258 | 4307813 | `nik, email, pob, dob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 14413 | 0868712 | `email, personal_mobile, street` |
| 14444 | 0270811 | `email, personal_mobile` |
| 15014 | 8144014 | `email, pob, personal_mobile` |
| 15241 | 0320411 | `name, email, personal_mobile` |
| 15261 | 0527511 | `name, personal_mobile` |
| 15516 | 5586413 | `nik, email, dob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 15956 | 0821312 | `email, street` |
| 16320 | 0123511 | `email, street` |
| 16872 | 0285411 | `nik` |
| 16940 | 0289311 | `name, email, personal_mobile` |
| 17092 | 8320414 | `nik` |
| 17109 | 8322214 | `email` |
| 17125 | 8323814 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 17165 | 8328514 | `nik, email, gender, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 17211 | 8333514 | `nik` |
| 17295 | 0369511 | `personal_mobile, street, city_id` |
| 17361 | 8358714 | `institution_id` |
| 17460 | 8424214 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 17972 | 8787914 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 18215 | 8859514 | `nik, last_education_id` |
| 18291 | 8867114 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 18830 | 5660914 | `personal_mobile, street` |
| 18873 | 5653714 | `province_id` |
| 18906 | 5656814 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 18973 | 5783614 | `email, personal_mobile, street` |
| 19011 | 5665114 | `nik, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19022 | 5805114 | `personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19105 | 5789214 | `nik, personal_mobile, street, province_id, city_id, last_education_id` |
| 19111 | 5807314 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19254 | 7825514 | `email` |
| 19265 | 7853714 | `email` |
| 19282 | 8195214 | `email, personal_mobile` |
| 19421 | 9082215 | `name, nik, email, personal_mobile, province_id, city_id, last_education_id, current_job_classification_id` |
| 19443 | 9084415 | `nik, email, personal_mobile, province_id, city_id, last_education_id, current_job_classification_id` |
| 19522 | 9130215 | `nik, email, personal_mobile, street, city_id, last_education_id` |
| 19569 | 9147415 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19633 | 9222215 | `nik, email, pob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19663 | 9226715 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19688 | 9229615 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19803 | 9317415 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 19965 | 9563115 | `personal_mobile, street` |
| 20023 | 7672914 | `institution_id, current_job_classification_id` |
| 20107 | 9649115 | `email, personal_mobile, street` |
| 20196 | 9689415 | `email, personal_mobile` |
| 20200 | 9689915 | `nik, personal_mobile` |
| 20294 | 9735315 | `email, personal_mobile, street` |
| 20328 | 9738715 | `nik, last_education_id` |
| 20387 | 9748315 | `email` |
| 20433 | 9790015 | `email, personal_mobile` |
| 20441 | 9801715 | `email, personal_mobile, street, province_id, city_id` |
| 20683 | 1200315 | `email, personal_mobile` |
| 20761 | 1300615 | `email, personal_mobile` |
| 20809 | 1350915 | `institution_id` |
| 21003 | 1549415 | `email, personal_mobile` |
| 21203 | 1728215 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 21212 | 1734315 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 21477 | 2064716 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 21546 | 0141111 | `email` |
| 21634 | 1393312 | `nik, email, pob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 21809 | 2432816 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 21894 | 2568116 | `nik, email, pob, dob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 22159 | 0475811 | `nik` |
| 22350 | 3504117 | `name, nik, email, pob, dob, personal_mobile, street, province_id, city_id, last_education_id` |
| 22353 | 3504417 | `province_id` |
| 22437 | 3543117 | `email, personal_mobile` |
| 22439 | 3543317 | `email, street` |
| 22594 | 3715417 | `email, institution_id, current_job_classification_id` |
| 22694 | 3819517 | `email, street` |
| 22783 | 3954817 | `nik, email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 24506 | 2985112 | `name, province_id, city_id, last_education_id, current_job_classification_id` |
| 24582 | 2984012 | `name` |
| 25484 | 2683812 | `nik, email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 26727 | 2859512 | `name` |
| 27241 | 4157613 | `nik, email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 28104 | 4833813 | `email` |
| 28174 | 5205313 | `street, province_id, city_id, last_education_id, current_job_classification_id` |
| 29039 | 1419412 | `nik` |
| 29091 | 5692014 | `street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 29884 | 4898713 | `email, personal_mobile` |
| 30652 | 0684311 | `nik, email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 31132 | 4977713 | `name` |
| 31189 | 4984213 | `nik, email, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 31623 | 5560913 | `email, street` |
| 31949 | 5543613 | `personal_mobile` |
| 32206 | 1611012 | `nik` |
| 32563 | 1701612 | `email, street, province_id, city_id, last_education_id` |
| 32877 | 1654212 | `email, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 34143 | 7698514 | `name` |
| 35706 | 1134912 | `email, street` |
| 37217 | 2521512 | `email, street` |
| 38841 | 1613212 | `email, street` |
| 39614 | 2745512 | `email, street` |
| 40117 | 2354812 | `email, street, city_id, institution_id, current_job_classification_id` |
| 40292 | 2375612 | `nik, email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 41108 | 2387312 | `street` |
| 41135 | 2249812 | `institution_id` |
| 41261 | 1899212 | `email` |
| 42832 | 5722714 | `institution_id` |
| 43772 | 4046913 | `email` |
| 43991 | 7905614 | `personal_mobile` |
| 44219 | 7722114 | `nik, email, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 44439 | 5627614 | `nik, email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 44482 | 5933314 | `email` |
| 45299 | 4697313 | `institution_id` |
| 45727 | 0097311 | `institution_id` |
| 47397 | 5283513 | `street` |
| 47694 | 4394413 | `nik, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 49447 | 4333213 | `email, personal_mobile, institution_id` |
| 50869 | 8123314 | `email, street, province_id, city_id` |
| 52090 | 8115014 | `personal_mobile, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 54205 | 3124212 | `nik, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 57715 | 8316614 | `nik, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 58379 | 8417714 | `province_id, city_id, last_education_id, current_job_classification_id` |
| 59839 | 8560914 | `province_id` |
| 60553 | 8634814 | `email` |
| 61739 | 8738014 | `email, street, province_id, city_id, institution_id` |
| 62877 | 8880414 | `current_job_classification_id` |
| 63770 | 2192816 | `last_education_id` |
| 64128 | 2229816 | `street, city_id` |
| 64129 | 2229916 | `street` |
| 64573 | 2273416 | `email, street, province_id, city_id, institution_id, last_education_id` |
| 64814 | 2298216 | `personal_mobile` |
| 68276 | 2672116 | `email, street, institution_id` |
| 68948 | 2747616 | `email` |
| 69421 | 2801216 | `email, street, province_id, city_id, institution_id` |
| 70266 | 2890416 | `nik, email, pob, gender, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 70694 | 2933216 | `last_education_id` |
| 70728 | 2937317 | `email` |
| 71155 | 2979816 | `name, email` |
| 71468 | 3011016 | `email, street, city_id` |
| 71471 | 3011316 | `street, province_id, city_id, last_education_id` |
| 73152 | 3182817 | `street` |
| 73237 | 3191717 | `email, street, institution_id` |
| 73594 | 3228017 | `email` |
| 74046 | 3290517 | `current_job_classification_id` |
| 74120 | 3298017 | `email, dob, personal_mobile, street, institution_id, current_job_classification_id` |
| 74131 | 3299117 | `email` |
| 74512 | 3351917 | `street, city_id, institution_id` |
| 74799 | 3396017 | `email, personal_mobile, institution_id` |
| 74816 | 3397317 | `gender` |
| 75118 | 3437817 | `personal_mobile` |
| 76090 | 3582317 | `personal_mobile` |
| 77612 | 3806017 | `street, province_id, city_id, institution_id` |
| 78216 | 3871617 | `email, street, province_id, city_id` |
| 78564 | 3907617 | `nik` |
| 79828 | 4079017 | `institution_id` |
| 80293 | 4128717 | `email, street` |
| 80298 | 4129217 | `name, street` |
| 80303 | 4129717 | `street` |
| 80359 | 4135317 | `personal_mobile, street, city_id` |
| 82420 | 4360118 | `personal_mobile, street` |
| 82423 | 4360418 | `email, street` |
| 82856 | 4404618 | `email, last_education_id` |
| 82859 | 4404918 | `last_education_id` |
| 82881 | 4407118 | `institution_id` |
| 83010 | 4419918 | `email, personal_mobile, street, city_id, institution_id, last_education_id, current_job_classification_id` |
| 83257 | 4444818 | `email, street, institution_id` |
| 83533 | 8963514 | `email, street, institution_id` |
| 84066 | 9014814 | `email, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 84703 | 5858714 | `institution_id` |
| 84955 | 7687714 | `email, street, institution_id` |
| 86662 | 9165615 | `email, institution_id, current_job_classification_id` |
| 86684 | 9167915 | `institution_id` |
| 86769 | 9175715 | `street, province_id, city_id, last_education_id, current_job_classification_id` |
| 88354 | 9356315 | `province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 88613 | 9391515 | `street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 88673 | 9396915 | `email` |
| 89317 | 9467115 | `street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 89670 | 9513215 | `email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 90626 | 9623815 | `province_id` |
| 90661 | 9627915 | `email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 90838 | 9653615 | `institution_id` |
| 92654 | 9897915 | `last_education_id` |
| 92849 | 9917115 | `email, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 92930 | 9928615 | `email` |
| 93250 | 9969715 | `email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 94468 | 1107415 | `email, gender, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 94624 | 1123815 | `email` |
| 94956 | 1173215 | `institution_id` |
| 95513 | 1238915 | `email, personal_mobile, street, province_id, city_id, last_education_id` |
| 95629 | 1261415 | `current_job_classification_id` |
| 95754 | 1276815 | `email, pob, dob, gender, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 95832 | 7845514 | `email, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 95875 | 1288215 | `institution_id` |
| 96102 | 1318815 | `email, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 96981 | 1430315 | `street, city_id` |
| 97185 | 1459515 | `email, street, city_id` |
| 97333 | 1474015 | `email, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 97686 | 1518515 | `personal_mobile` |
| 97818 | 1531815 | `name, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 98577 | 1633515 | `email, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 99121 | 1692415 | `email, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 99786 | 1766115 | `email, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id` |
| 100452 | 1839315 | `street, institution_id` |
| 103667 | 4457618 | `dob` |
| 103675 | 4458418 | `dob` |
| 103700 | 4462718 | `name, dob` |
| 103738 | 4486418 | `dob` |
| 103761 | 4489518 | `dob` |
| 103823 | 4667318 | `email, pob, gender, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 103873 | 4672318 | `email, pob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 103895 | 4674618 | `name` |
| 103905 | 4676118 | `province_id, city_id, last_education_id, current_job_classification_id` |
| 103935 | 4679118 | `email, pob, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 103938 | 4679418 | `province_id, city_id, last_education_id, current_job_classification_id` |
| 103948 | 4680418 | `email, pob, gender, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 103949 | 4680518 | `dob` |
| 103953 | 4680918 | `email, last_education_id, current_job_classification_id` |
| 103978 | 4683418 | `email, pob, gender, personal_mobile, street, province_id, city_id, last_education_id, current_job_classification_id` |
| 105567 | 4742618 | `email, personal_mobile, street, province_id, city_id, institution_id` |
| 106843 | 4867218 | `name, email` |
| 107239 | 4905518 | `email, current_job_classification_id` |
| 107893 | 5210418 | `email, personal_mobile, street` |
| 107913 | 5208418 | `street` |
| 109229 | 5076218 | `email, personal_mobile, street` |
| 109724 | 5026618 | `name` |
| 109799 | 5019118 | `email, personal_mobile` |
| 109814 | 5017618 | `name` |
| 109874 | 5011418 | `institution_id` |
| 110392 | 4959418 | `email, street, city_id` |
| 111839 | 5367318 | `email, street, province_id, city_id` |
| 112923 | 5476218 | `street, institution_id` |
| 113428 | 5527118 | `institution_id` |
| 114049 | 5590419 | `name` |
| 114188 | 5604519 | `email, personal_mobile` |
| 114201 | 5605819 | `email, street, city_id` |
| 114528 | 5639019 | `email, street, city_id` |
| 114551 | 5641319 | `email, street, city_id, institution_id` |
| 114554 | 5641619 | `email, street, province_id, city_id` |
| 115162 | 5703019 | `nik, email, dob, personal_mobile, city_id` |
| 115195 | 5706319 | `email, personal_mobile, street, province_id, city_id` |
| 116835 | 5514013 | `gender` |
| 117497 | 5844919 | `email, street` |
| 117914 | 5889019 | `email` |
| 118050 | 5902619 | `email, street, institution_id, last_education_id` |
| 120281 | 6160219 | `email, street` |
| 120765 | 6218119 | `email, street` |
| 120766 | 6218219 | `email, personal_mobile` |
| 121185 | 6260219 | `gender` |
| 121712 | 6313119 | `name, nik, email, street, city_id` |
| 121835 | 6325519 | `email, pob` |
| 123136 | 6462819 | `street, institution_id` |
| 123534 | 6503019 | `email, street, institution_id` |
| 124168 | 6574619 | `email, personal_mobile, street, city_id` |
| 124313 | 6589119 | `email, personal_mobile` |
| 124821 | 6648819 | `email` |
| 125590 | 6725919 | `street, city_id` |
| 125803 | 6747419 | `email, street` |
| 125849 | 6752019 | `email, street, city_id, institution_id` |
| 127419 | 6909719 | `email, street` |
| 127694 | 6937419 | `email` |
| 127790 | 6947619 | `email, personal_mobile` |
| 128166 | 6985319 | `name` |
| 128474 | 7016219 | `email, personal_mobile, street, province_id, city_id` |
| 129327 | 7102519 | `email, street, province_id, city_id` |
| 129336 | 7103419 | `email` |
| 129691 | 7140419 | `email` |
| 130380 | 7210220 | `email, street, province_id, city_id` |
| 130396 | 7211820 | `email` |
| 131269 | 7302820 | `street` |
| 131285 | 7304420 | `street` |
| 131321 | 7308020 | `street` |
| 132740 | 7460020 | `street, institution_id` |
| 132753 | 7461320 | `email, institution_id, current_job_classification_id` |
| 136176 | 7822720 | `street` |
| 137239 | 7955920 | `email, street, province_id, city_id, institution_id` |
| 137243 | 7956320 | `email, institution_id` |
| 139063 | 8143920 | `street, province_id, city_id` |
| 139330 | 8170620 | `email, street, city_id, institution_id` |
| 139629 | 8201220 | `email, personal_mobile` |
| 139665 | 8204820 | `street` |
| 140400 | 8279920 | `email, personal_mobile` |
| 140649 | 8306420 | `street, province_id, city_id, institution_id` |
| 141978 | 8442321 | `email, street` |
| 142013 | 8445821 | `email` |
| 142082 | 8454621 | `personal_mobile, street` |
| 142862 | 8538421 | `province_id` |
| 143180 | 8570821 | `street` |
| 143188 | 8571721 | `street, city_id` |
| 143253 | 8579721 | `street, province_id, city_id` |
| 143830 | 8638221 | `personal_mobile` |
| 143906 | 8645921 | `name, email, street, city_id` |
| 144534 | 8717721 | `nik` |
| 144612 | 8725721 | `street, city_id` |
| 144945 | 8761621 | `name` |
| 144956 | 8762721 | `email` |
| 145098 | 8778721 | `email, street, province_id, city_id` |
| 146131 | 8888921 | `street, institution_id, last_education_id, participant_type_id` |
| 146746 | 8956521 | `email, street, institution_id` |
| 147424 | 9028221 | `street, province_id, city_id, last_education_id` |
| 148442 | 9138621 | `institution_id` |
| 148832 | 9179521 | `street` |
| 149276 | 9224821 | `street` |
| 150209 | 9323121 | `street, city_id, institution_id` |
| 151707 | 9480121 | `email, street` |
| 151810 | 9490421 | `email` |
| 155328 | 9846822 | `personal_mobile, street` |
| 155889 | 9904522 | `email` |
| 155971 | 9912722 | `institution_id` |
| 156163 | 9931922 | `personal_mobile, street, province_id, city_id` |
| 156627 | 0017122 | `email` |
| 157225 | 0076922 | `personal_mobile` |
| 157539 | 0108322 | `email, street, city_id, institution_id, last_education_id, current_job_classification_id` |
| 157685 | 0122922 | `pob, street, province_id, city_id, institution_id` |
| 158052 | 0159622 | `name` |
| 158469 | 0201322 | `email, institution_id, participant_type_id` |
| 158725 | 0226922 | `email, street, province_id, city_id` |
| 158763 | 0230722 | `name, email, personal_mobile, last_education_id` |
| 158919 | 0246322 | `name` |
| 158953 | 0249722 | `name` |
| 159136 | 0268022 | `email` |
| 159838 | 0338422 | `name, street, province_id, city_id` |
| 159943 | 0348922 | `name` |
| 160245 | 0379122 | `email, street` |
| 160272 | 0381822 | `personal_mobile` |
| 160434 | 0398022 | `email, street, province_id, city_id` |
| 160518 | 0406422 | `email` |
| 162594 | 0614122 | `personal_mobile, street, city_id` |
| 162986 | 0653422 | `name` |
| 163151 | 0669922 | `email` |
| 163675 | 0722322 | `email, institution_id, participant_type_id` |
| 163834 | 0738222 | `email` |
| 164521 | 0806922 | `email, street, province_id, city_id, institution_id` |
| 164795 | 0834322 | `email` |
| 166332 | 0988122 | `email` |
| 166374 | 0992422 | `email, street` |
| 166389 | 0993922 | `email` |
| 166962 | 1051222 | `email` |
| 166970 | 1052022 | `street, province_id, city_id` |
| 167187 | 1073722 | `email, street, institution_id` |
| 167730 | 1128022 | `institution_id, last_education_id, current_job_classification_id, participant_type_id` |
| 167760 | 1131022 | `street` |
| 168107 | 1165722 | `personal_mobile, street` |
| 168297 | 1184722 | `email, personal_mobile, street` |
| 168424 | 1197422 | `email` |
| 169577 | 1313022 | `institution_id` |
| 170109 | 1366222 | `email, last_education_id` |
| 170329 | 1388322 | `street, institution_id` |
| 170350 | 1390422 | `email, street, province_id, city_id, institution_id` |
| 170364 | 1391822 | `email, institution_id` |
| 170670 | 1422422 | `personal_mobile` |
| 171730 | 1528422 | `email, personal_mobile` |
| 172663 | 0074623 | `personal_mobile, province_id` |
| 172895 | 0011524 | `email, street, city_id` |
| 173007 | 0023824 | `email, personal_mobile, street` |
| 173047 | 0027824 | `street, province_id, city_id` |
| 173048 | 0027924 | `dob, personal_mobile` |
| 173049 | 0028024 | `email, dob, personal_mobile` |
| 173329 | 0056024 | `email, pob, personal_mobile, street, city_id, last_education_id` |
| 173473 | 0070524 | `email` |
| 173664 | 0089624 | `email, personal_mobile, street, province_id, city_id` |
| 173665 | 0089724 | `personal_mobile, street, province_id, city_id` |
| 173782 | 0101424 | `email, province_id, city_id, institution_id` |
| 179296 | 0186225 | `institution_id, current_job_classification_id` |
| 179318 | 0188425 | `nik` |
| 180085 | 0265125 | `province_id` |
| 184182 | 0675625 | `institution_id` |
| 185700 | 0827425 | `email, street, institution_id` |
| 186912 | 0077326 | `city_id` |
| 186918 | 0077926 | `current_job_classification_id` |
| 190917 | 0854126 | `institution_id` |
| 193252 | 1220426 | `current_job_classification_id` |
| 193985 | 1382026 | `province_id` |
| 194650 | 1499026 | `province_id` |
| 195619 | 1679526 | `personal_mobile` |
| 196453 | 1843626 | `name` |
| 197046 | 1943426 | `pob, dob, gender, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id, participant_type_id` |
| 197153 | 1962426 | `pob, dob, gender, personal_mobile, street, province_id, city_id, institution_id, last_education_id, current_job_classification_id, participant_type_id` |
| 197186 | 1972626 | `personal_mobile` |
| 197222 | 1980926 | `province_id` |
| 197238 | 1982526 | `street` |
| 197309 | 1993026 | `personal_mobile, city_id` |
| 197336 | 1998626 | `name` |
| 197349 | 1999926 | `province_id` |
| 197350 | 2000026 | `province_id` |
| 197385 | 2003526 | `personal_mobile` |
| 197411 | 2006126 | `gender` |
| 197423 | 2007326 | `city_id` |
| 197429 | 2007926 | `street, province_id, city_id` |
| 197476 | 2012626 | `province_id` |
| 197484 | 2013426 | `last_education_id` |
| 197495 | 2014526 | `province_id` |
| 197534 | 2018426 | `nik` |
| 197552 | 2020226 | `personal_mobile, street, city_id` |
| 197569 | 2023626 | `province_id` |
