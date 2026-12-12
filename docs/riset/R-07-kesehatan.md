# R-07 · Penilaian Kesehatan Koperasi/USP

Status: **selesai teknis (fungsi + uji + tampilan terintegrasi, B-5 13 Des 2026)** · ambang rasio Juknis 15/2021 menunggu kertas kerja Dinas
Tanggal mulai / selesai: 2026-12-12 / 2026-12-12
Penanggung jawab: agen (riset + implementasi) · Peninjau: belum ada pengawas/ahli
Menutup keputusan: A-14

> Angka dan ambang hanya hidup di `sistem/konfigurasi/kesehatan.php`. Dokumen ini menjelaskan asal angkanya, bukan menggantikan kertas kerja resmi.

## 1. Pertanyaan

- Pedoman penilaian kesehatan mana yang berlaku untuk KSP/USP, dan apa aspek, bobot, rumus, serta ambang kategorinya?
- Apakah kewajiban penilaian dan pelaporannya diatur, dan siapa pelaksananya?
- Bagaimana menerjemahkannya menjadi fungsi yang bisa diuji tanpa mengarang ambang?
- Apakah skor internal aplikasi sekarang boleh disebut "tingkat kesehatan koperasi"?

## 2. Jawaban singkat

- **Dua instrumen berjalan berdampingan.** (1) **Perdep 06/2016** — tujuh aspek (permodalan 15, kualitas aktiva produktif 25, manajemen 15, efisiensi 10, likuiditas 15, kemandirian & pertumbuhan 10, jatidiri 10), 17 komponen kuantitatif + 5 komponen manajemen (38 pertanyaan), skor 0–100, empat predikat dengan ambang **80 / 66 / 51** (Pasal 5, 7 ayat (4); Lampiran I). (2) **Juknis Deputi 15/2021 (KKPKK)** — empat aspek: tata kelola 30, profil risiko 15, kinerja keuangan 40, permodalan 15; indikator dinilai 1–4; predikat memakai ambang yang sama.
- **Permenkop 8/2023 tidak memuat tabel penilaian.** Yang diatur: simpan pinjam wajib "memperhatikan tingkat kesehatan" dan prinsip kehati-hatian (Pasal 24 ayat (1)); pengawasan menghasilkan **LHPKK** berisi skor dan tingkat kesehatan, empat kategori, sertifikat untuk sehat/cukup sehat, sanksi untuk dua kategori lain (Pasal 89, 99, 100). Permenkop 8/2023 mencabut Permenkop 15/2015 yang menjadi dasar hukum Perdep 06/2016; praktik lapangan tetap memakai Perdep 06/2016 atau beralih ke Juknis 15/2021 menurut dinas.
- **Kewajiban penilaian:** minimal sekali setahun **setelah RAT**, oleh SKPD/Deputi (Perdep 06/2016 Pasal 7 ayat (5)); laporan penilaian 6 bulanan, tahunan, dan insidental, masing-masing **≤30 hari** setelah periode berakhir (Pasal 8).
- **Sudah diimplementasikan:** `konfigurasiKesehatan()`, `rasioPerdep2016()`, `nilaiBandKesehatan()`, `skorKesehatanPerdep2016()`, `nilaiKepatuhanKeSkala4()`, `skorKesehatanJuknis2021()`, `predikatKesehatan()`; diuji `tests/uji_kesehatan.sh` — **LULUS**. Kasus uji: Perdep total **82,10 → Sehat**; reproduksi kasus publik KSP Dharma Sari Bumi **77,61 → Cukup Sehat**; maksimum 100, minimum 25; batas predikat 80/66/51 diuji.
- **Yang belum:** ambang rasio keuangan per indikator Juknis 15/2021 tidak publik (naskah belum diperoleh) sehingga fungsi KKPKK menerima nilai 1–4 dari kertas kerja, tidak menghitungnya sendiri; tampilan `laporan_tingkat_kesehatan.php` sudah memanggil fungsi resmi untuk mode Koperasi (B-5, 13 Des 2026): instrumen Juknis 15/2021 + sumber tampil, label "bukan penilaian resmi"; mode BUMDes tetap memakai skor internal lama.
- **Skor lama bukan LHPKK.** `laporan_tingkat_kesehatan.php:74-157` memakai 8 rasio berbobot 100 (ROE 29, ROI 22, kas 7, lancar 7, penagihan 7, persediaan 7, perputaran aset 7, ekuitas/aset 14), kategori SEHAT ≥65 / KURANG SEHAT ≥30 / TIDAK SEHAT. Mode koperasi sudah berjudul "Analisis Rasio Keuangan Internal"; angka itu tidak boleh dipetakan diam-diam ke predikat Permenkop.

## 3. Matriks temuan

| Butir | Nilai/aturan | Status | Dasar | Berlaku sejak | Catatan |
|---|---|---|---|---|---|
| Kewajiban memperhatikan kesehatan | wajib + prinsip kehati-hatian | diatur | Permenkop 8/2023 Pasal 24 ayat (1) [S-36] | 2023-06-20 | tidak menetapkan rumus |
| Instrumen kuantitatif lama | 7 aspek, 17 komponen kuantitatif + 5 komponen manajemen (38 pertanyaan) | pedoman teknis | Perdep 06/2016 Pasal 5, 6; Lampiran I [S-30, S-31] | 2016 | dipakai sampai pedoman baru |
| Bobot aspek (KSP/USP) | 15 / 25 / 15 / 10 / 15 / 10 / 10 | pedoman teknis | Perdep 06/2016 Lampiran I [S-30]; reproduksi Kepgub DKI [S-35] | 2016 | total 100 |
| Ambang predikat | sehat 80–100; cukup sehat 66–<80; dalam pengawasan 51–<66; pengawasan khusus <51 | diatur | Perdep 06/2016 Pasal 7 ayat (4) [S-30] | 2016 | juga dipakai Juknis 15/2021 |
| Frekuensi penilaian | minimal 1× setahun setelah RAT | diatur | Perdep 06/2016 Pasal 7 ayat (5) [S-30] | 2016 | pelaksana SKPD/Deputi |
| Laporan penilaian | 6 bulanan, tahunan, insidental ≤30 hari | diatur | Perdep 06/2016 Pasal 8 [S-30] | 2016 | laporan tahunan membandingkan tahun lalu |
| Instrumen KKPKK | tata kelola, profil risiko, kinerja keuangan, permodalan | diatur | Permenkop 9/2020 Pasal 13 ayat (2) [S-61] | 2020-10-15 | KSPPS/USPPS + prinsip syariah |
| Bobot KKPKK | 30 / 15 / 40 / 15; nilai indikator 1–4 | pedoman teknis | Juknis Deputi 15/2021 [S-37] | 2021-06-30 | naskah belum publik; struktur dari reproduksi [S-32] dan laporan Dinas 2025 [S-33] |
| Instrumen aktif 2025 | Dinas memakai Juknis 15/2021; Juklak SOM 3/2025 memuat 5 aspek kualitatif | praktik resmi | Laporan Kab. Mojokerto 2025 [S-33]; Juklak SOM 3/2025 [S-34] | 2025 | pilihan instrumen milik dinas |
| KUK | 4 kelas berdasarkan anggota/modal/aset | diatur | Permenkop 9/2020 Pasal 4 ayat (3) [S-61] | 2020-10-15 | KUK 3–4 kertas kerja lebih rinci |
| Ambang internal aplikasi | 8 rasio, total 100, SEHAT ≥65 / KURANG ≥30 / TIDAK <30 | kebijakan internal | `laporan_tingkat_kesehatan.php:74-157` | — | **bukan** kategori resmi |

## 4. Contoh perhitungan (dari uji yang lulus)

### 4.1 Perdep 06/2016 — input contoh

| Input | Nilai |
|---|---|
| Modal sendiri / total aset | 300 jt / 1.000 jt = 30,00% |
| Pinjaman anggota / volume pinjaman | 700 jt / 800 jt = 87,50% |
| Pinjaman kurang lancar / diragukan / macet | 40 jt / 30 jt / 20 jt |
| Pinjaman bermasalah / pinjaman diberikan | 90 jt / 800 jt = 11,25% |
| Cadangan risiko | 50 jt |
| Kas + bank / kewajiban lancar | (25+15) jt / 300 jt = 13,33% |
| Jawaban "ya" manajemen | 9/12, 5/6, 3/5, 8/10, 4/5 |

Hasil: rasio RPM (0,5×40 + 0,75×30 + 20) / 800 = **7,81% → nilai 80**; skor manajemen **11,35**; permodalan **12,00**; kualitas aktiva produktif **22,00**; **total 82,10 → Sehat**.

### 4.2 Juknis 15/2021 — reproduksi kasus publik

| Aspek | Jumlah indikator | Skor aspek | Bobot | Kontribusi |
|---|---|---|---|---|
| Tata kelola | 17 | 88,24 | 30 | 26,47 |
| Profil risiko | 21 | 90,48 | 15 | 13,57 |
| Kinerja keuangan | 18 | 61,11 | 40 | 24,44 |
| Permodalan | 4 | 87,50 | 15 | 13,13 |
| **Total** | **60** | — | **100** | **77,61 → Cukup Sehat** |

Angka ini mereproduksi hasil kasus KSP Dharma Sari Bumi yang dipublikasikan (77,61) sehingga rumus agregasi terbukti cocok dengan kertas kerja.

## 5. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `sistem/konfigurasi/kesehatan.php` (baru) | predikat 80/66/51; 7 aspek + 22 komponen + band; 38 pertanyaan manajemen; 4 aspek KKPKK 30/15/40/15; pemetaan persen→1–4 | dibaca fungsi; tidak ada angka di tampilan |
| `sistem/fungsi/kesehatan_fungsi.php` (baru) | `skorKesehatanPerdep2016()`, `skorKesehatanJuknis2021()`, `predikatKesehatan()`, validasi input (jumlah jawaban/indikator di luar rentang → exception) | `tests/uji_kesehatan.sh` LULUS |
| `sistem/inti/inisialisasi.php` | `require_once .../kesehatan_fungsi.php` | instalasi bersih tidak error |
| `tests/uji_kesehatan.sh` (baru) | 82,10; 77,61; 100; 25; batas predikat; input tidak sah ditolak | `bash tests/uji_kesehatan.sh` |
| `sistem/tampilan/laporan/laporan_tingkat_kesehatan.php` | **terintegrasi (B-5)**: mode Koperasi menampilkan analisis rasio internal + instrumen Juknis 15/2021 (input nilai 1–4 dari kertas kerja, hitung via `skorKesehatanJuknis2021`) + sumber; mode BUMDes tetap skor internal 8 rasio | `tests/uji_kesehatan_tampilan.sh` |
| Data masukan | `pinjaman_anggota` belum punya kolektibilitas (kurang lancar/diragukan/macet); `laporan_umur_piutang.php` ada tetapi belum jadi input | ikut R-05/T-05 |
| Modal sendiri & partisipasi bruto | definisi ekuitas menunggu R-04/G-2; partisipasi bruto per anggota perlu rumus tetap | ikut R-04/T-04 |

## 6. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| Instrumen yang dipakai dinas (Perdep 06/2016 atau Juknis 15/2021) | dinas/Deputi | sebelum penilaian pertama | tampilkan keduanya sebagai analisis, tanpa predikat resmi |
| Kelas KUK koperasi | pemilik/dinas | sebelum penilaian | hitung dari anggota/modal/aset (Permenkop 9/2020 Pasal 4) |
| Apakah aplikasi dipakai untuk self-assessment resmi | pemilik | sebelum musim penilaian | hanya internal, label jelas |
| Peninjau/penilai (pengawas/akuntan) | pemilik | sebelum LHPKK | status "belum ditinjau" |

## 7. Sumber

| ID | Judul | Nomor | Pasal | URL | Diakses | Status berlaku |
|---|---|---|---|---|---|---|
| S-30 | Pedoman Penilaian Kesehatan KSP dan USP Koperasi (salinan) | 06/Per/Dep.6/IV/2016 | 5, 6, 7, 8, Lampiran I–III | https://dinkopukm.slemankab.go.id/wp-content/uploads/2023/06/Perdep06_2016_Penilaian-Kesehatan-KSP.pdf | 2026-12-12 | referensi teknis |
| S-31 | Kompilasi Peraturan Menteri dan Peraturan Deputi (salinan Perdep 06/2016) | — | hlm. 25–55 | https://www.diskup.kapuashulukab.go.id/wp-content/uploads/2017/05/regulasi-koperasi-Buku-Permen-2017.pdf | 2026-12-12 | salinan |
| S-32 | Analisis Tingkat Kesehatan KSP Dharma Sari Bumi (reproduksi Juknis 15/2021) | DOI 10.53512/valid.v20i2.290 | Tabel 1–4 | https://journal.stieamm.ac.id/index.php/valid/article/download/290/190 | 2026-12-12 | peer-review |
| S-33 | Laporan Penilaian Kesehatan Koperasi 2025 Dinas Koperasi Kab. Mojokerto | — | dasar hukum angka 4 | https://data.mojokertokab.go.id/publikasi/20260526073726_%5BLEVEL%202%5D%20LAPORAN%20PENILAIAN%20KESEHATAN%20KOPERASI%202025.pdf | 2026-12-12 | memakai Juknis 15/2021 |
| S-34 | Petunjuk Pelaksanaan SOM Usaha Simpan Pinjam | Juklak Deputi Pengawasan 3/2025 | angka 8 | https://jdih.kop.go.id/doc/detail/doc-1232-v_peraturan | 2026-12-12 | berlaku 2025-12-29 |
| S-35 | Kepgub DKI Jakarta — Pedoman Penilaian Kesehatan KSP/USP | 1496/2021 | Lampiran I–IV | https://jdih.jakarta.go.id/dokumenPeraturanDirectory/0031/2021KEPGUB00311496.pdf | 2026-12-12 | daerah; mereproduksi Perdep |
| S-36 | Permenkop UKM — Usaha Simpan Pinjam oleh Koperasi | 8/2023 | 24, 111 | https://peraturan.bpk.go.id/Details/260414/permenkop-ukm-no-8-tahun-2023 | 2026-12-12 | berlaku 2023-06-20 |
| S-37 | Petunjuk Teknis Kertas Kerja Pemeriksaan Kesehatan Koperasi | 15/2021 | — | belum tersedia publik | 2026-12-12 | `blocked`; naskah + ambang rasio belum diperoleh |
| S-61 | Permenkop UKM — Pengawasan Koperasi | 9/2020 | 4, 13, 15, 16 | https://peraturan.go.id/id/permenkop-kukm-no-9-tahun-2020 | 2026-12-12 | berlaku 2020-10-15 |

## 8. Terbuka / blocked

- **Naskah Juknis 15/2021 ditemukan** di JDIH Kemenkop (doc-925, ditetapkan 30 Jun 2021), tetapi unduhan langsung diblokir Cloudflare (dicoba 2026-12-12). Tabel ambang parsial terbaca dari salinan terindeks — ROA Tabel 3.1, kas/KJP 3.15, piutang/dana 3.16, aset lancar 3.17, ekuitas/aset 4.1, ringkasan bobot Tabel 4.9 — **belum diverifikasi ke naskah resmi**, jadi fungsi tetap menerima nilai 1–4 dan jangan isi pemetaan rasio→nilai sebelum salinan resmi dipegang. Aksi: unduh manual via JDIH / minta salinan dinas, lalu isi bagian pemetaan.
- **Jumlah & isi pertanyaan manajemen** (12/6/5/10/5) bersumber dari salinan Perdep; bila naskah resmi berbeda, cukup ubah konfigurasi — jangan fungsi.
- **Integrasi tampilan** `laporan_tingkat_kesehatan.php` belum; sampai selesai, laporan resmi tidak boleh mengklaim predikat Permenkop.
- **Kolektibilitas pinjaman** (kurang lancar/diragukan/macet) belum ada di skema; skor KAP tidak bisa dihitung otomatis sebelum R-05/T-05.
- **KSPPS/USPPS** (aspek kepatuhan syariah) di luar mode koperasi konvensional.
- **LHPKK tetap milik pengawas**; aplikasi hanya menyiapkan data dan simulasi.
