# Matriks Kebutuhan → Artefak → Modul → Uji → Status

Matriks ini adalah artefak A-02. Kode `G-xx` adalah kesenjangan pada laporan sumber, `A-xx` keputusan desain, dan `D-xx` cacat implementasi. Status per 11 Desember 2026 (Revisi 1, commit `6d87058`).

## 1. Kesenjangan kebutuhan (G)

| ID | Kebutuhan | Artefak | Modul utama | Uji | Status |
|---|---|---|---|---|---|
| G-01 | Penilaian kesehatan sesuai pedoman koperasi | Laporan §I A-14 | `laporan/laporan_tingkat_kesehatan.php` | Pemeriksaan label mode koperasi | Selesai (label analisis internal) |
| G-02 | COA koperasi & pemetaan valid | Laporan §I A-05 | `inti/inisialisasi.php`, `pengaturan/form_pengaturan_kebijakan.php` | Penyiapan T1/T6, audit mapping | Selesai teknis; validasi ahli belum |
| G-03 | Pinjaman pendanaan pihak luar | Laporan §I A-07 | `proses/pinjaman/tambah_pinjaman.php`, `fungsi/pinjaman_pihak_luar_fungsi.php` | TF-PJ-06, `tests/uji_pinjaman_pihak_luar.sh` | Selesai teknis (kontrak, jadwal, reklasifikasi) |
| G-04 | Perpajakan | Laporan §I A-09 | `jurnal/form_pajak.php` (PPh badan) | — | Belum (rezim pajak) |
| G-05 | Penggajian bruto & potongan | Laporan §I A-09 | `proses/karyawan/penggajian_proses.php` | AK-16 | Selesai untuk kasbon |
| G-06 | Simpan pinjam tertutup & batas bunga | Laporan §I A-06 | `tambah_pinjaman.php`, `tambah_transaksi.php` | TF-PJ-01, TF-SP-04 | Selesai teknis |
| G-07 | Laporan semesteran USP | Laporan §I A-13 | `tampilan/dasbor.php` | TF-PM-06 | Selesai (pengingat) |
| G-08 | SIMKOPDES & laporan perkembangan | Laporan §I A-13 | — | — | Belum (format resmi) |
| G-09 | Pelaporan per unit usaha | Laporan §I A-12 | — | — | Belum (desain data) |
| G-10 | Alokasi SHU | Laporan §I A-11 | `tutup_buku/proses.php`, `form_tutup_buku.php` | SHU-04, uji lokal pos tambahan | Selesai (pos fleksibel) |
| G-11 | Peran pengurus/pengawas | Laporan §I A-03 | `fungsi/autentikasi_fungsi.php`, menu | Uji akses baca & tolak tulis | Selesai (mandat default) |
| G-12 | Jejak audit perubahan | Laporan §I A-15 | `fungsi/database_fungsi.php`, penangan tambah/edit/hapus data master | `tests/uji_jejak_audit.sh` | Selesai (master data) |
| G-13 | Konsistensi antarartefak | `docs/04-konsistensi-artefak.md` | Dokumentasi | Audit klaim vs kode | Selesai |
| G-14 | Cakupan otorisasi | `docs/03-matriks-peran.md` | RBAC | TS-06, TS-07 | Selesai |
| G-15 | Ketergantungan internet | Laporan §I A-16 | `komponen/header.php`, `publik/aset` | TK-05 | Selesai teknis |

## 2. Keputusan desain (A)

| ID | Keputusan | Artefak | Status |
|---|---|---|---|
| A-01 | Identitas & terminologi | `labelEntitas()`, `istilahEntitas()`, migrasi label akun | Selesai |
| A-02 | Konsistensi dokumen & artefak | README + `docs/01`–`05` + panduan | Selesai |
| A-03 | Peran & pemisahan tugas | `docs/03-matriks-peran.md`, matriks RBAC | Selesai (mandat default) |
| A-04 | Model data & integritas referensial | `docs/02-kamus-data.md` | Selesai dokumentasi; FK fisik belum |
| A-05 | COA koperasi | `inti/inisialisasi.php` | Selesai teknis; validasi ahli belum |
| A-06 | Aturan simpan pinjam | D-18, `parameter_bunga_fungsi.php`, halaman Parameter Bunga | Selesai teknis (tarif bertanggal efektif); keputusan produk simpanan wajib pinjaman belum |
| A-07 | Kontrak pinjaman pihak luar | `pinjaman_pihak_luar_fungsi.php`, halaman detail pinjaman | Selesai teknis: jadwal, perubahan kontrak, pelunasan dipercepat, pengingat dasbor; asumsi default & contoh kontrak nyata belum |
| A-08 | Penyisihan & umur piutang | `laporan_umur_piutang.php` | Selesai |
| A-09 | Perpajakan | — | Belum (kebijakan pajak) |
| A-10 | Register perlengkapan | D-22 | Selesai |
| A-11 | Basis jasa & alokasi SHU | `form_tutup_buku.php`, `proses.php` | Selesai |
| A-12 | Pelaporan per unit usaha | — | Belum (desain data) |
| A-13 | Laporan periodik & SIMKOPDES | `dasbor.php` | Sebagian (pengingat selesai) |
| A-14 | Penilaian kesehatan koperasi | `laporan_tingkat_kesehatan.php` | Selesai |
| A-15 | Jejak audit perubahan | `catatLogPerubahan()` pada data master dan pembatalan transaksi | Selesai (master data & pembatalan); retensi belum |
| A-16 | Arsitektur luring & pemulihan | `header.php`, backup/restore | Selesai teknis |

## 3. Cacat implementasi (D)

| ID | Koreksi | Berkas | Uji | Status |
|---|---|---|---|---|
| D-01 | Sesi/AJAX diperiksa terpusat | `publik/index.php`, `publik/proses.php` | TS-02 | Selesai |
| D-02 | Total penjualan dihitung server | `proses/transaksi/proses_penjualan.php` | TF-TR-04 | Selesai |
| D-03 | Validasi restore basis data | `proses/pengaturan/restore_database.php` | TK-04 | Selesai |
| D-04 | Aset antarmuka lokal | `komponen/header.php`, `publik/aset/` | TK-05 | Selesai |
| D-05 | Matriks peran-fungsi | `fungsi/autentikasi_fungsi.php` | TS-06, TS-07 | Selesai |
| D-06 | Lockout lintas sesi | `proses/proses_login.php`, tabel `percobaan_masuk` | TS-09b | Selesai |
| D-07 | Backup menyertakan WAL | `proses/pengaturan/backup_database.php`, `main.js` | TK-02b | Selesai |
| D-08 | Kunci periode di `buatJurnal()` | `fungsi/database_fungsi.php` | KP-04–KP-06 | Selesai |
| D-09 | Tanggal peristiwa ekonomi | `ambilTanggalPeristiwa()` + 10 penangan | AK-05, AK-17 | Selesai |
| D-10 | Nomor bukti berurutan | `nomorBuktiBaru()`, tabel `nomor_urut` | TF-TR-09 | Selesai* |
| D-11 | Gaji bruto & kasbon | `proses/karyawan/penggajian_proses.php` | AK-16 | Selesai |
| D-12 | Penyisihan atas tunggakan | `proses/jurnal/proses_penyisihan_piutang.php` | AK-20 | Selesai |
| D-13 | Hibah aset masuk register | `proses/hibah/tambah_hibah.php` | RK-03 | Selesai |
| D-14 | SHU pasca tutup buku | `tampilan/laporan/laporan_perhitungan_hasil_usaha.php` | TB-05 | Selesai |
| D-15 | Basis poin jasa | `pengaturan_shu`, `proses_pembayaran.php` | SHU-04 | Selesai |
| D-16 | Stok awal terjurnal | `tambah_produk.php`, `proses_migrasi.php` | TF-MD-02 | Selesai |
| D-17 | Nominal wajib > 0 | `buatJurnal()` + penangan keuangan | TF-SP-03, TF-PJ-06 | Selesai |
| D-18 | Anggota aktif & batas bunga | `tambah_pinjaman.php`, `tambah_transaksi.php` | TF-PJ-01, TF-SP-04 | Selesai |
| D-19 | Hapus log dinonaktifkan | `lihat_log_aktivitas.php`, `proses_hapus_log_massal.php` | TF-PM-05 | Selesai |
| D-20 | Mapping akun valid | `inti/inisialisasi.php` | T1, T6 | Selesai |
| D-21 | Penyusutan inklusif | `proses/jurnal/proses_penyusutan.php` | AK-19 | Selesai |
| D-22 | Register perlengkapan per barang | `form_penyesuaian.php`, `proses_penyesuaian_perlengkapan.php` | RK-02 + uji lokal | Selesai |
| D-23 | Validasi aset tetap | `proses/aset_tetap/tambah_aset.php` | TF-MD-04 | Selesai |
| D-24 | Kuantitas pembelian > 0 | `proses/transaksi/proses_pembelian.php` | TF-TR-10 | Selesai |
| D-25 | Nomor bukti manual unik | `proses/pendapatan/tambah_pendapatan.php` | TF-PD-02 | Selesai |
| D-26 | Pengingat laporan USP | `tampilan/dasbor.php` | TF-PM-06 | Selesai |
| D-27 | Terminologi mode koperasi | `istilah_fungsi` + migrasi label akun | T7 | Selesai* |
| D-28 | Stok tidak ditimpa formulir | `proses/produk_stok/edit_produk.php` | TF-MD-07 | Selesai |
| D-29 | Biaya rata-rata turunan | `proses/produk_stok/edit_produk.php` | TF-MD-08 | Selesai |

`*` Lihat bagian catatan pada `04-konsistensi-artefak.md`: D-10 menunggu pembersihan nomor faktur lama sebelum indeks unik dibuat; D-27 menyisakan label pemilih mode dan dokumen panduan.
