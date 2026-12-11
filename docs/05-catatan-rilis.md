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
| `tests/uji_perlengkapan.sh` | RK-02: stok berkurang, jurnal seimbang, selisih lebih ditolak | `bash tests/uji_perlengkapan.sh` |
| `tests/uji_integritas.sh` | A-04: deteksi dan pembersihan baris yatim | `bash tests/uji_integritas.sh` |
| `tests/uji_parameter_bunga.sh` | A-06: tarif berlaku per tanggal, akses, simpan | `bash tests/uji_parameter_bunga.sh` |
| `tests/uji_pinjaman_pihak_luar.sh` | A-07: jadwal flat/efektif/tenggang, jurnal, reklasifikasi, ubah kontrak, pelunasan, pengingat | `bash tests/uji_pinjaman_pihak_luar.sh` |
| `tests/uji_jejak_audit.sh` | A-15: before/after tambah/hapus data master, pembatalan beban, sandi tersamar | `bash tests/uji_jejak_audit.sh` |

Keduanya memakai basis data sementara (tidak menyentuh data kerja) dan keluar dengan kode 1 bila ada kegagalan.

## 5. Tindak lanjut pasca-laporan

- Akses baca pengurus/pengawas ke laporan, jurnal, log, dan catatan pengawas diterapkan beserta pembatasan tulis catatan pengawas.
- Artefak `docs/` dan koreksi README/panduan ikut di commit ini.

## 6. Tahap 1–3: integritas data, kesiapan luring, parameter bunga, dan kontrak pihak luar

- **A-04:** `sistem/fungsi/integritas_fungsi.php` memeriksa 23 relasi logis dan menampilkan baris yatim di Pemeliharaan Data. Constraint FK fisik tetap menunggu keputusan.
- **A-16:** kartu **Kesiapan Luring** memeriksa quick_check SQLite, izin tulis basis data, kelengkapan aset lokal, rujukan CDN, cadangan otomatis terakhir, dan PDO SQLite. Ini bukan pengganti UAT/perangkat mitra.
- Uji baru: `tests/uji_integritas.sh` (deteksi dan pembersihan baris yatim).
- **A-06:** tabel `parameter_bunga` menyimpan tarif pinjaman/imbalan bertanggal efektif; validasi pinjaman dan pembagian imbalan memakai tarif pada tanggal transaksi, bukan nilai terkini. Halaman **Parameter Bunga & Imbalan** menampilkan riwayat dan formulir tarif baru; perubahan dari formulir kebijakan ikut dicatat bertanggal hari ini (A-06).
- Uji baru: `tests/uji_parameter_bunga.sh` (tarif historis, akses admin/kasir, simpan parameter).
- **A-07:** `pinjaman_diterima` menyimpan nomor kontrak, bunga, jangka waktu, metode (flat/efektif), masa tenggang, dan biaya administrasi; tabel `jadwal_angsuran_pinjaman` menyimpan jadwal per angsuran. Halaman detail menampilkan jadwal, sisa per angsuran, dan reklasifikasi bagian lancar ≤12 bulan. Pinjaman lama tanpa kontrak dapat dilengkapi dari halaman detail selama belum ada pembayaran. Perubahan kontrak menghitung ulang jadwal dari sisa pokok pada angsuran berikutnya dan mengarsipkan ketentuan lama di `riwayat_kontrak_pinjaman`; pelunasan dipercepat memakai formulir pembayaran dengan sisa pokok. Dasbor menampilkan pengingat angsuran yang jatuh tempo dalam 7 hari atau sudah terlambat. Angsuran yang sudah dibayar sebagian harus diselesaikan lebih dulu agar alokasi FIFO tetap konsisten.
- Uji baru: `tests/uji_pinjaman_pihak_luar.sh` (jadwal flat/efektif/tenggang, jurnal biaya admin, alokasi FIFO, reklasifikasi, ubah kontrak, pelunasan).
- **Konsistensi akses:** halaman dan penangan jurnal pajak kini memakai izin `proses_penyesuaian_jurnal` sesuai matriks peran, bukan `admin` langsung.
- **A-15:** tambah dan hapus data master (anggota, produk, pemasok, pengguna, jabatan, karyawan, akun, kategori beban, aset tetap) kini mencatat nilai sebelum/sesudah melalui `catatLogPerubahan`; kata sandi disamarkan.
- Uji baru: `tests/uji_jejak_audit.sh` (before/after tambah/hapus dan penyamaran kata sandi).
- **A-15 (lanjutan):** pembatalan penjualan, pembelian, beban operasional, dan penggajian kini menyimpan status sebelum/sesudah, bukan hanya pesan teks.

## 7. Sisa pekerjaan yang memerlukan keputusan atau spesifikasi

| ID | Sisa pekerjaan | Jenis |
|---|---|---|
| A-04 | Constraint foreign key fisik (audit orphan sudah tersedia) | Keputusan skema/migrasi |
| A-05 | Pengesahan ahli atas COA dan matriks posting | Validasi eksternal |
| A-06 | Produk simpanan wajib pinjaman; validasi kebijakan tarif (mekanisme bertanggal sudah ada) | Keputusan produk |
| A-07 | Asumsi kontrak (metode, grace, reklasifikasi), batas denda, dan contoh kontrak nyata | Validasi pemilik/ahli |
| A-09 | PPh final/potongan dan jurnal utang pajak | Kebijakan pajak |
| A-12 | Dimensi dan laporan per unit usaha | Desain data |
| A-13 | Format SIMKOPDES dan laporan perkembangan triwulanan | Format resmi |
| A-14 | Indikator kesehatan koperasi resmi | Pedoman dinas |
| A-15 | Kebijakan retensi log (master data & pembatalan sudah before/after) | Keputusan audit |
| A-16 | UAT, uji perangkat mitra, dan validasi luring | Validasi lapangan |
| D-10 | Pembersihan nomor faktur lama bila ingin indeks unik penuh | Keputusan data |

## 8. Deploy dan verifikasi live (11 Desember 2026)

| Langkah | Hasil |
|---|---|
| Backup situs | `~/backups/staner/bumdes_pre_rbac_20261211_155018.tar.gz` |
| Backup basis data | `sistem/database/pre_nomorfaktur_20261211_155018.sqlite` (VACUUM INTO) |
| Kode terpasang | commit `53c5014`, rsync tanpa menyentuh basis data/unggahan |
| Migrasi live | `nomor_faktur_cutover_id = 125`, indeks `ux_penjualan_nomor_faktur_baru`, dua trigger aktif |
| Data lama | 125 transaksi, 22 kelompok ganda / 109 baris — tidak berubah |
| Uji trigger live | Insert nomor lama ditolak, transaksi diuji lalu di-rollback |
| Kesehatan | Halaman login dan aset 200; tidak ada galat baru pada `php_error.log` |

## 9. Verifikasi ulang sumber 63 modul (11 Desember 2026)

Berkas `Kode_Perbaikan_per_Modul.zip` dibandingkan dengan repositori memakai SHA-256 yang tercantum pada tiap dokumen.

- 46 dari 63 berkas identik dengan versi perbaikan pada dokumen.
- 17 berkas berbeda hanya karena revisi lanjutan setelah dokumen dibuat: matriks RBAC pengurus/pengawas, indeks unik bertahap D-10, pemakaian perlengkapan per barang D-22, pos alokasi SHU A-11, istilah entitas, jejak audit before/after, pemuatan `__DIR__`, dan `main.js` yang lebih baru.
- Tidak ada modul dari 63 dokumen yang belum diterapkan.

D-22 diuji ulang (RK-02): stok 10 menjadi 7, jurnal Rp15.000 seimbang, hitung fisik melebihi stok ditolak tanpa perubahan. Uji ini kini otomatis di `tests/uji_perlengkapan.sh`.

## 10. Catatan insiden deploy (11 Desember 2026)

Saat menyinkronkan dokumentasi, `rsync` dijalankan dengan dua sumber (`README.md docs/`). Akibatnya isi `docs/` sempat tersalin ke akar situs, sehingga laporan status dan berkas matriks dapat diakses publik dari akar `bumdes/` selama kurang lebih 13 menit. Tidak ada basis data, kredensial, atau unggahan yang tersentuh.

Tindakan: berkas liar dihapus, `docs/` disalin ke lokasi yang benar, dan akar situs kembali 404 untuk berkas tersebut. Untuk mencegah pengulangan, deploy kini memakai `deploy.sh` yang menyalin satu akar proyek dan tidak pernah memakai `--delete`.

## 11. Catatan operasional

1. Indeks unik nomor faktur belum dibuat karena data lama memuat nomor ganda; nomor baru tetap unik.
2. Migrasi label akun mengubah nama tampilan pada mode koperasi, bukan kode akun.
3. Pemakaian perlengkapan kini memerlukan hitung fisik per barang; SOP pengguna perlu disesuaikan.
4. UAT, uji beban, dan validasi perangkat mitra belum dilaksanakan.
5. Validasi ahli untuk COA, pajak, dan tarif simpan pinjam masih diperlukan.

## 12. Deploy dan verifikasi live (12 Desember 2026)

| Langkah | Hasil |
|---|---|
| Backup basis data | `sistem/database/pre_parameterbunga_20261212_001021.sqlite` (`.backup`) |
| Kode terpasang | commit `356026b`, `deploy.sh` (rsync tanpa menyentuh basis data/unggahan) |
| Migrasi live | Tabel `parameter_bunga` dibuat; nilai awal `bunga_pinjaman_anggota` 24% dan `imbalan_simpanan` 9% berlaku `2000-01-01` |
| Integritas | `PRAGMA integrity_check` menjawab `ok` |
| Kesehatan | Halaman login 200; halaman parameter tanpa sesi dialihkan 302 ke login; tidak ada galat baru pada `php_error.log` |
| Catatan | Riwayat tarif mulai kosong selain nilai awal; perubahan berikutnya dicatat bertanggal efektif |

## 13. Deploy dan verifikasi live (12 Desember 2026) — A-07

| Langkah | Hasil |
|---|---|
| Backup basis data | `sistem/database/pre_pinjamanluar_20261212_001946.sqlite` (`.backup`) |
| Kode terpasang | commit `25731b1`, `deploy.sh` |
| Migrasi live | Kolom kontrak pada `pinjaman_diterima` (nomor kontrak, bunga, jangka, metode, tenggang, biaya admin) dan tabel `jadwal_angsuran_pinjaman` dibuat |
| Integritas | `PRAGMA integrity_check` menjawab `ok` |
| Kesehatan | Halaman login 200; halaman pinjaman tanpa sesi dialihkan 302 ke login; tidak ada galat baru pada `php_error.log` |
| Catatan | Pinjaman lama tetap tanpa jadwal sampai kontraknya dilengkapi dari halaman detail; jadwal tidak dapat disusun ulang bila sudah ada pembayaran pokok |

## 14. Deploy dan verifikasi live (12 Desember 2026) — perubahan kontrak A-07

| Langkah | Hasil |
|---|---|
| Backup basis data | `sistem/database/pre_ubahkontrak_20261212_004821.sqlite` (`.backup`) |
| Kode terpasang | commit `9003e88`, rsync tanpa menyentuh basis data/unggahan |
| Migrasi live | Tabel `riwayat_kontrak_pinjaman` dibuat; kolom kontrak tetap utuh |
| Integritas | `PRAGMA integrity_check` menjawab `ok` |
| Kesehatan | Halaman login 200; tidak ada galat baru pada `php_error.log` |
| Catatan | Perubahan kontrak hanya menyentuh angsuran yang belum dibayar; angsuran lama dan pembayaran tetap utuh |

## 15. Deploy dan verifikasi live (12 Desember 2026) — jejak audit A-15

| Langkah | Hasil |
|---|---|
| Backup basis data | `sistem/database/pre_audit_20261212_005523.sqlite` (`.backup`) |
| Kode terpasang | commit `d5853b8`, rsync tanpa menyentuh basis data/unggahan |
| Perubahan | Tambah/hapus data master mencatat nilai sebelum/sesudah; kata sandi disamarkan |
| Kesehatan | Halaman login 200; tabel `log_aktivitas` tetap utuh (485 baris); tidak ada galat baru |

## 16. Deploy dan verifikasi live (12 Desember 2026) — pengingat angsuran A-07

| Langkah | Hasil |
|---|---|
| Kode terpasang | commit `8953443`, rsync dari ekspor `git archive` (hanya berkas ter-commit) |
| Perubahan | Dasbor menampilkan angsuran pinjaman pihak luar yang jatuh tempo ≤7 hari atau terlambat |
| Kesehatan | Halaman login 200; tidak ada galat baru pada `php_error.log` |
| Catatan | Berkas kerja agen lain yang belum di-commit tidak disertakan dalam deploy |
