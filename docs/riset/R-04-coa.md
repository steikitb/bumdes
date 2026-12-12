# R-04 · COA & Standar Akuntansi Koperasi

Status: **riset — audit + klasifikasi selesai; paket usulan G-2 siap diputuskan**
Tanggal mulai: 12 Desember 2026 · Tanggal audit teknis: 12 Desember 2026
Menutup keputusan: A-05

## 1. Pertanyaan

- Apakah 64 akun bawaan sudah lengkap atributnya (kelompok, saldo normal, unit) dan konsisten setelah mode Koperasi?
- Akun mana yang benar-benar dirujuk kode, mana yang hanya bisa dipakai manual, dan di mana ada pemetaan ganda?
- Klasifikasi simpanan pokok/wajib/sukarela, SHU, cadangan, dan dana pengurus/sosial/pendidikan menurut standar yang berlaku apa?
- Akun wajib apa yang belum ada untuk transaksi inti koperasi?

## 2. Jawaban singkat (bagian yang teramati)

- **64 akun** bawaan, seluruhnya punya `kelompok_akun` dan `saldo_normal` (tidak ada akun tanpa atribut wajib). Sebaran kelompok: Aset 25, Liabilitas 9, Ekuitas 7, Pendapatan 4, Beban 10, Pendapatan Lain-lain 3, Beban Lain-lain 6. Saldo normal: Debit 36, Kredit 28.
- Semua akun ber-`unit_usaha = 'Konsolidasi'`. Kolom unit ada, tetapi **belum ada akun khusus Toko/USP**; pemisahan unit saat ini hanya lewat kolom di `daftar_akun`, bukan di transaksi.
- Mode Koperasi mengganti label **11 akun saat seed** (`$nama_koperasi`) dan **19 akun lama** lewat migrasi istilah D-27 (`$ganti_nama_akun`, hanya berjalan bila basis data sudah memuat akun lama) — kode akun tetap. Pada basis data baru (64 akun seed) tidak tersisa istilah BUMDes. Pada basis data lama, 19 akun hasil migrasi **masih memakai kata Pendiri / Masyarakat / Bagi Hasil** (mis. `3.1.01.02` → "Modal Pendiri A", `3.2.02.04` → "Bagi Hasil Modal Masyarakat C", `2.1.05.02` → "Utang Bagi Hasil Anggota"); istilah "Desa / SPP / UEP" sudah hilang. Penamaan ulang 19 akun itu belum diputuskan → usulan G2-11. Dibuktikan `tests/uji_coa_label_koperasi.sh` (basis data baru vs basis data dengan akun lama).
- Kode memetakan **50 kunci `akun_map_*`** ke **47 akun**; **3 akun memikul dua peran sekaligus** (lihat §4) dan **17 akun tidak punya kunci pemetaan** (dipakai manual / belum tersambung).
- Klasifikasi standar (simpanan, SHU, cadangan) **sudah terverifikasi** pada 12 Desember 2026 terhadap Permenkop UKP 2/2024 dan UU 25/1992 — lihat §5. Yang masih menunggu G-2 adalah **pemetaan akun** (terutama Dana Pengurus/Sosial dan akun unit), bukan klasifikasinya.

## 3. Audit 64 akun (berkas)

- `docs/riset/lampiran/coa-audit.csv` — 64 baris: kode, nama BUMDes, nama efektif Koperasi, kelompok, saldo normal, unit, kategori arus kas, jenis rename, kunci pemetaan, jumlah rujukan kode di luar `inisialisasi.php`, contoh berkas.
- `docs/riset/lampiran/coa-final.csv` — draf COA final (kode, nama efektif, kelompok, saldo normal, unit, `terkunci=0`, `status_klasifikasi=perlu-validasi-G2`). **Draf**, bukan hasil G-2.
- `docs/riset/lampiran/migrasi-coa.csv` — **11 baris** rename akun seed 64 (kode lama = kode baru; hanya nama yang berubah) beserta alasan.
- `docs/riset/lampiran/migrasi-akun-lama.csv` — **19 baris** rename akun lama D-27 (`$ganti_nama_akun`): kode, nama baru mode koperasi, dasar kode, dan catatan istilah yang masih tersisa.
- `docs/riset/lampiran/pemetaan-akun.csv` — 50 baris `kunci_pengaturan → kode akun`, yaitu peta posting yang **benar-benar dipakai kode** sekarang.

## 4. Temuan yang perlu perhatian

| # | Temuan | Bukti | Implikasi |
|---|---|---|---|
| T1 | 3 akun dirujuk dua kunci pemetaan berbeda | `2.2.99.99` = `hibah_diterima_dimuka` + `utang_pades`; `7.1.99.99` = `pendapatan_hibah` + `pendapatan_stok_lebih`; `7.2.02.01` = `beban_bunga_simpanan` + `beban_bunga_pinjaman` | Satu akun menampung dua makna; laporan bisa tercampur. Kandidat pemisahan akun di G-2. |
| T2 | 17 akun tanpa kunci pemetaan | lihat `coa-audit.csv` kolom `jumlah_peta=0` | Sebagian memang untuk pemakaian manual (mis. Tanah, Software, Beban Listrik); bukan berarti harus dihapus. |
| T3 | 12 akun tanpa rujukan kode sama sekali | `coa-audit.csv` kolom `rujukan_kode_di_luar_inisialisasi=0` | Belum tersambung ke alur otomatis (mis. PPN Keluaran `2.1.02.01`, Pendapatan Bunga Bank `7.1.01.01`). Selaras dengan R-03 (PPN belum diimplementasi). |
| T4 | Semua akun unit `Konsolidasi` | `inisialisasi.php` insert `unit_usaha='Konsolidasi'` untuk semua akun | Laporan per unit belum punya akun pembeda; desain unit perlu diputuskan sebelum COA final dikunci. |
| T5 | Label Koperasi hanya mengganti nama, bukan kode | `$nama_koperasi` (11) + `$ganti_nama_akun` (19) | Aman untuk laporan historis, tetapi akun yang butuh **klasifikasi** berbeda (mis. simpanan) tidak cukup diganti nama. |

## 5. Klasifikasi terverifikasi (G-2 tinggal menetapkan pemetaan akun)

Dasar utama: **Permenkop UKM No. 2 Tahun 2024 tentang Kebijakan Akuntansi Koperasi** (berlaku 16 Januari 2024; KSP/USP wajib menerapkan SAK EP paling lambat tahun buku 2025 — Pasal 13). Untuk koperasi yang menjalankan simpan pinjam, Pasal 4 ayat (1) mewajibkan **SAK Indonesia untuk Entitas Privat**.

| Pos | Klasifikasi terverifikasi | Akun sekarang | Status | Dasar |
|---|---|---|---|---|
| Simpanan Pokok | **Ekuitas** | `3.1.01.01` | cocok | Permenkop 2/2024 Lampiran I 4.1; UU 25/1992 Pasal 41 ayat (2) |
| Simpanan Wajib | **Ekuitas** | `3.1.02.01` | cocok | idem |
| Simpanan Sukarela (tabungan/berjangka) | **Liabilitas keuangan** | `2.1.05.01` | cocok | Lampiran I 3.1: "Simpanan merupakan liabilitas keuangan" |
| SHU Belum Dibagi | **Ekuitas** | `3.3.01.01` | cocok | Lampiran I 4.3 |
| Cadangan Koperasi | **Ekuitas** | `3.3.01.02` | cocok | Lampiran I 4.3; UU 25/1992 Pasal 41 ayat (2) huruf c |
| Dana Pengurus | **Ekuitas lain** bila belum menjadi kewajiban kontraktual kepada pihak tertentu; **liabilitas** bila sudah terutang | dipetakan ke `2.1.03.01` (Utang Gaji) | **tidak cocok untuk pos ekuitas**; perlu keputusan G-2 | Lampiran I 4.4 |
| Dana Sosial | idem | dipetakan ke `2.1.09.99` (Utang Jk. Pendek Lainnya) | **tidak cocok untuk pos ekuitas**; perlu keputusan G-2 | Lampiran I 4.4 |
| Dana Pendidikan | **Ekuitas lain** (pos tersendiri) | belum ada akun khusus | disarankan akun baru | Lampiran I 4.4; UU 25/1992 Pasal 45 ayat (2) "keperluan lain" |

Catatan:
- Permenkop 2/2024 **mencabut** pedoman akuntansi 2015 (Permenkop 12/2015, 13/2015, 14/2015) dan ketentuan pelaporan Permenkop 3/2021. Referensi akuntansi yang dipakai repo harus 2/2024, bukan 8/2023 (8/2023 mengatur usaha simpan pinjam, bukan kebijakan akuntansi).
- Klasifikasi mengikuti **substansi kewajiban kontraktual**, bukan nama pos (SAK EP Bab 22; Permenkop 2/2024 Lampiran I 4.4). Karena itu "Dana Pengurus/Sosial" tidak otomatis utang.
- Format laporan: laporan posisi keuangan, laporan perhitungan hasil usaha, laporan perubahan ekuitas, laporan arus kas, dan CALK; aset/liabilitas tidak dikelompokkan lancar/tidak lancar (Lampiran I 1.5–1.9).

## 5a. Paket usulan G-2 (siap diputuskan, belum boleh diimplementasikan)

Berkas: `lampiran/g2-usulan.csv` (10 butir, kolom status). Ringkasnya:

| ID | Usulan | Akun |
|---|---|---|
| G2-01 | Dana Pengurus = ekuitas, bukan Utang Gaji | baru `3.3.02.01`; `akun_map_utang_dana_pengurus` 2.1.03.01 → 3.3.02.01 |
| G2-02 | Dana Sosial = ekuitas, bukan Utang Jk. Pendek | baru `3.3.02.02`; `akun_map_utang_dana_sosial` 2.1.09.99 → 3.3.02.02 |
| G2-03 | Dana Pendidikan butuh akun | baru `3.3.02.03` + kunci `akun_map_dana_pendidikan` |
| G2-04 | Pisah 2.2.99.99 | `2.2.02.01` Hibah Diterima Dimuka · `2.2.02.02` Utang kepada Pemerintah Desa |
| G2-05 | Pisah 7.1.99.99 | `7.1.02.01` Pendapatan Hibah · `7.1.06.01` Pendapatan Selisih Persediaan |
| G2-06 | Pisah 7.2.02.01 | `7.2.02.01` Beban Imbalan Simpanan · `7.2.02.02` Beban Bunga Pinjaman |
| G2-07 | Akrual imbalan simpanan | baru `2.1.06.01` Utang Imbalan Simpanan Anggota |
| G2-08 | Simpanan berjangka (opsional) | baru `2.1.05.02`, hanya bila produknya ada |
| G2-09 | Unit per akun | tag Toko/USP pada akun terkait, sisanya Konsolidasi; `1.1.99.00` akun kliring |
| G2-10 | Porsi pos SHU | menunggu keputusan RAT (G-3), bukan G-2 |
| G2-11 | Nama 19 akun lama masih beristilah BUMDes | rename tampilan (kode tetap), mis. `3.1.01.02` → "Modal Anggota A", `3.1.02.02` → "Simpanan Wajib Anggota A", `3.2.0x.0x` → "Jasa Anggota …". **Tabrakan kode:** `$ganti_nama_akun` memakai `2.1.05.02` untuk "Utang Bagi Hasil Anggota", sedangkan G2-08 ingin `2.1.05.02` untuk Simpanan Berjangka; pada basis data lama akun G2-08 tidak akan pernah dibuat (seed melewati kode yang sudah ada). Pilih kode lain untuk salah satunya. |

Matriks posting transaksi inti (usulan; jangan dipakai sebelum G-2):

| Transaksi | Debit | Kredit |
|---|---|---|
| Setoran simpanan pokok / wajib | Kas | `3.1.01.01` / `3.1.02.01` |
| Setoran simpanan sukarela | Kas | `2.1.05.01` |
| Penarikan simpanan sukarela | `2.1.05.01` | Kas |
| Pencairan pinjaman anggota | `1.1.03.04` | Kas |
| Administrasi pinjaman | Kas | `4.1.08.02` |
| Angsuran pinjaman | Kas | `1.1.03.04` (pokok) + `4.1.08.01` (jasa) |
| Akrual imbalan simpanan | `7.2.02.01` | `2.1.06.01` |
| Bayar imbalan simpanan | `2.1.06.01` | Kas (potongan pajak menyusul R-02) |
| Penjualan toko tunai | Kas | `4.2.01.01`; HPP: `5.1.01.01` / `1.1.05.01` |
| Tutup buku ke SHU | pendapatan/beban → `3.9.01.01` | `3.3.01.01` |
| Pembagian SHU per RAT | `3.3.01.01` | `3.3.01.02`, `3.3.02.01..03`, `2.1.05.99` |

Bila disetujui, T-04 menyentuh tiga titik: `$kepmendesa_coa` (akun baru), `pemetaanAkunBawaan()`
(kunci/remap), dan migrasi `pengaturan` untuk baris yang masih bernilai bawaan lama (jangan menimpa
pilihan pengguna). Uji: `tests/uji_perlengkapan.sh` + uji baru yang memastikan setiap kunci
`akun_map_*` menunjuk akun berkelompok benar.

## 6. Status sumber

| ID | Sumber | Untuk apa | Status |
|---|---|---|---|
| P-01 | SAK Entitas Privat (IAI) — Bab 22 Liabilitas & Ekuitas | definisi ekuitas residual, liabilitas, substansi kontraktual | **terverifikasi** lewat draf eksposur IAI; teks final mengikuti Permenkop 2/2024 |
| P-02 | UU 25/1992 tentang Perkoperasian | simpanan pokok/wajib = modal sendiri (ekuiti), SHU, anggota keluar | **terverifikasi** |
| P-03 | Permenkop UKM 2/2024 tentang Kebijakan Akuntansi Koperasi | klasifikasi simpanan/SHU/cadangan, format laporan, tanggal berlaku | **terverifikasi** |
| P-04 | Permenkop UKM 8/2023 | batas bunga/imbalan simpan pinjam (bukan akuntansi) | **terverifikasi** — lihat R-09 |
| P-05 | Permenkop 12/2015, 13/2015, 14/2015 | pedoman akuntansi lama | **dicabut** oleh 2/2024; jangan dipakai |

## 7. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| COA (`inisialisasi.php`) | **belum diubah**; menunggu G-2 | `tests/uji_perlengkapan.sh` (COA lengkap) |
| `lampiran/g2-usulan.csv` | paket keputusan G-2 | — |
| `lampiran/coa-final.csv` | draf untuk divalidasi ahli | — |
| `lampiran/migrasi-coa.csv` | peta rename 11 akun seed (kode tetap) | — |
| `lampiran/migrasi-akun-lama.csv` | peta rename 19 akun lama (kode tetap) | `tests/uji_coa_label_koperasi.sh` |
| `lampiran/pemetaan-akun.csv` | dokumentasi peta posting aktual | — |

Tidak ada perubahan kode pada sesi ini: audit teknis hanya membaca. Perubahan COA adalah T-04 dan menunggu G-2.

## 8. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| Pemetaan akun Dana Pengurus/Sosial & akun Dana Pendidikan (G-2) | ahli/akuntan + pemilik | sebelum T-04 | klasifikasi sudah terverifikasi; pemetaan lama (utang) jangan dipertahankan tanpa keputusan |
| Pemisahan 3 akun bermakna ganda (T1) | pemilik/akuntan | G-2 | biarkan, catat risikonya |
| Akun per unit Toko/USP (T4) | pemilik | sebelum COA final | semua Konsolidasi |
| Akun Dana Pendidikan | RAT/pemilik | G-3 | pakai `pos_tambahan` |
| Penamaan 19 akun lama & kode `2.1.05.02` (G2-11) | pemilik/akuntan | G-2 | biarkan nama lama; jangan aktifkan G2-08 pada basis data lama sampai kode dipisah |

## 9. Terbuka / blocked

- Verifikasi standar (P-01…P-03) selesai 12 Des 2026; §5 bukan lagi hipotesis.
- G-2 (validasi ahli) belum ada; COA final tetap draf untuk pemetaan akun dan akun unit.
- Paket usulan G-2 (10 butir) ada di §5a dan `lampiran/g2-usulan.csv`; belum ada yang diimplementasikan.
- Unit usaha per akun belum diputuskan (T4); usulan di G2-09.
- **Koreksi 2026-12-13:** klaim lama "tidak ada lagi istilah BUMDes" tidak berlaku untuk basis data yang punya 19 akun lama (`$ganti_nama_akun`): hasil rename masih memuat "Pendiri/Masyarakat/Bagi Hasil". Diverifikasi `tests/uji_coa_label_koperasi.sh`; dijadikan G2-11, sekaligus tercatat tabrakan kode `2.1.05.02` dengan G2-08.
