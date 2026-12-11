# Catatan Rilis Revisi 1

Tanggal: 11 Desember 2026 · Branch `revisi-1` · Basis kode `6d87058`

Laporan status tercetak: `docs/Laporan-Status-Revisi-1-2026-12-11.pdf`.

## 1. Perubahan kode

| Area | Ringkasan |
|---|---|
| Keamanan & otorisasi | Sesi/AJAX terpusat, matriks peran default-deny, lockout lintas sesi, log tidak dapat dihapus, jejak audit before/after |
| Basis data & pemulihan | Restore tervalidasi, backup `VACUUM INTO` + integritas, migrasi idempoten, nomor bukti berurutan |
| Transaksi | Total penjualan server-side, tanggal peristiwa, validasi nominal, status anggota, batas bunga |
| Akuntansi | Jurnal bruto penggajian, hibah aset ke register, penyusutan inklusif, penyisihan berbasis tunggakan |
| Perlengkapan (D-22) | Hitung fisik per barang; kuantitas register dan jurnal atomik |
| SHU (A-11) | Pos alokasi tambahan: nama, akun, persentase; total wajib 100% |
| Terminologi (D-27) | Kamus istilah entitas; 19 label akun mode koperasi dimigrasikan |
| Antarmuka | Aset lokal (DaisyUI, Tailwind terkompilasi, Tom Select, Font Awesome, Chart.js) |
| Laporan | Umur piutang selaras dengan dasar penyisihan (A-08); label kesehatan internal (A-14) |

## 2. Perubahan dokumentasi

- `README.md`: jumlah tabel, daftar `adm_*`, tabel baru, peran, tautan artefak.
- `docs/01-matriks-kebutuhan.md`: matriks kebutuhan → artefak → modul → uji.
- `docs/02-kamus-data.md`: kamus data 41 tabel dan status FK.
- `docs/03-matriks-peran.md`: matriks RBAC dan mandat pengurus/pengawas.
- `docs/04-konsistensi-artefak.md`: audit klaim dan koreksi.
- `panduan/`: pajak, beban, peran, perlengkapan, SHU, audit, terminologi.

## 3. Pengamanan nomor faktur (D-10)

- Data lama tidak diubah agar jejak audit tetap utuh.
- Transaksi baru dilindungi `nomor_urut`, trigger penolak duplikat, dan indeks unik.
- Bila basis data lama masih memuat nomor ganda, dibuat indeks unik bertahap dengan titik potong `nomor_faktur_cutover_id`; bila bersih, indeks unik penuh dibuat otomatis.
- Pemeliharaan Data menampilkan statistik nomor ganda dan menyediakan ekspor CSV untuk bukti audit.

## 4. Uji regresi

| Berkas | Cakupan | Cara menjalankan |
|---|---|---|
| `tests/uji_akses_peran.sh` | 36 pemeriksaan matriks akses admin/pengurus/pengawas/kasir, sesi, AJAX, ekspor audit | `bash tests/uji_akses_peran.sh` |
| `tests/uji_nomor_faktur.sh` | Data lama utuh, indeks bertahap, trigger, indeks penuh pada basis data bersih | `bash tests/uji_nomor_faktur.sh` |

Keduanya memakai basis data sementara (tidak menyentuh data kerja) dan keluar dengan kode 1 bila ada kegagalan.

## 5. Tindak lanjut pasca-laporan

- Akses baca pengurus/pengawas ke laporan, jurnal, log, dan catatan pengawas diterapkan beserta pembatasan tulis catatan pengawas.
- Artefak `docs/` dan koreksi README/panduan ikut di commit ini.

## 6. Deploy dan verifikasi live (11 Desember 2026)

| Langkah | Hasil |
|---|---|
| Backup situs | `~/backups/staner/bumdes_pre_rbac_20261211_155018.tar.gz` |
| Backup basis data | `sistem/database/pre_nomorfaktur_20261211_155018.sqlite` (VACUUM INTO) |
| Kode terpasang | commit `53c5014`, rsync tanpa menyentuh basis data/unggahan |
| Migrasi live | `nomor_faktur_cutover_id = 125`, indeks `ux_penjualan_nomor_faktur_baru`, dua trigger aktif |
| Data lama | 125 transaksi, 22 kelompok ganda / 109 baris — tidak berubah |
| Uji trigger live | Insert nomor lama ditolak, transaksi diuji lalu di-rollback |
| Kesehatan | Halaman login dan aset 200; tidak ada galat baru pada `php_error.log` |

## 7. Catatan insiden deploy (11 Desember 2026)

Saat menyinkronkan dokumentasi, `rsync` dijalankan dengan dua sumber (`README.md docs/`). Akibatnya isi `docs/` sempat tersalin ke akar situs, sehingga laporan status dan berkas matriks dapat diakses publik dari akar `bumdes/` selama kurang lebih 13 menit. Tidak ada basis data, kredensial, atau unggahan yang tersentuh.

Tindakan: berkas liar dihapus, `docs/` disalin ke lokasi yang benar, dan akar situs kembali 404 untuk berkas tersebut. Untuk mencegah pengulangan, deploy kini memakai `deploy.sh` yang menyalin satu akar proyek dan tidak pernah memakai `--delete`.

## 8. Catatan operasional

1. Indeks unik nomor faktur belum dibuat karena data lama memuat nomor ganda; nomor baru tetap unik.
2. Migrasi label akun mengubah nama tampilan pada mode koperasi, bukan kode akun.
3. Pemakaian perlengkapan kini memerlukan hitung fisik per barang; SOP pengguna perlu disesuaikan.
4. UAT, uji beban, dan validasi perangkat mitra belum dilaksanakan.
5. Validasi ahli untuk COA, pajak, dan tarif simpan pinjam masih diperlukan.
