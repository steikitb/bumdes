# R-11 · Migrasi Foreign Key SQLite

Status: **selesai teknis** · keputusan memasang FK di produksi = **milik pemilik**
Tanggal mulai / selesai: 12 Desember 2026
Menutup keputusan: A-04

## 1. Pertanyaan

- Pola resmi apa yang aman untuk menambah `FOREIGN KEY` pada basis data SQLite yang tabelnya sudah ada?
- Aksi `ON DELETE`/`ON UPDATE` apa yang tepat untuk 23 relasi logis yang sudah diperiksa kartu Integritas Relasi Data?
- Berapa baris yatim sebelum constraint dipasang, dan bagaimana membersihkannya tanpa merusak laporan?
- Apakah backup/restore dan boot aplikasi tetap aman setelah tabel dibangun ulang?

## 2. Jawaban singkat

SQLite tidak punya `ALTER TABLE ... ADD CONSTRAINT`; FK hanya bisa masuk lewat **bangun ulang tabel** mengikuti prosedur 12 langkah resmi. `PRAGMA foreign_keys` adalah setelan **per koneksi** dan tidak bisa diubah di dalam transaksi, jadi OFF harus di-set sebelum `BEGIN` dan ON dipulihkan setelah `COMMIT`/`ROLLBACK`. Constraint ditulis sebagai `FOREIGN KEY` tingkat tabel agar seluruh kolom, `CHECK`, `DEFAULT`, dan `NOT NULL` dari DDL asli (diambil dari `sqlite_master`) tetap utuh. Migrasi bersifat idempoten: tabel yang FK-nya sudah sesuai dilewati. Default aksi: `RESTRICT` untuk rujukan master, `CASCADE` hanya untuk anak komposisi murni, `SET NULL` untuk tautan opsional. Migrasi TIDAK dipanggil aplikasi; alat dijalankan manual pada salinan basis data, dan hasilnya diserahkan ke pemilik.

## 3. Matriks relasi (23 relasi kartu Integritas Relasi Data)

Urutan tindakan pembersihan orphan dijalankan **sebelum** constraint dipasang, di dalam transaksi yang sama dengan rebuild.

| # | Relasi (kode kartu) | Anak → induk | ON UPDATE | ON DELETE | Pembersihan orphan | Alasan |
|---|---|---|---|---|---|---|
| 1 | `detail_penjualan.penjualan` | detail_penjualan → penjualan | RESTRICT | CASCADE | hapus | komposisi murni; detail tak bermakna tanpa faktur |
| 2 | `detail_penjualan.produk` | detail_penjualan → produk | RESTRICT | RESTRICT | NULL | produk tidak boleh dihapus bila sudah terjual |
| 3 | `detail_pembelian.pembelian` | detail_pembelian → pembelian | RESTRICT | CASCADE | hapus | komposisi murni |
| 4 | `detail_pembelian.produk` | detail_pembelian → produk | RESTRICT | RESTRICT | NULL | riwayat produk dipertahankan |
| 5 | `penjualan.anggota` | penjualan → anggota | RESTRICT | RESTRICT | NULL | jejak penjualan harus tetap; anggota tidak dihapus (pakai status keluar) |
| 6 | `pembelian.pemasok` | pembelian → pemasok | RESTRICT | RESTRICT | NULL | pemasok sudah soft-delete di kode |
| 7 | `simpanan.anggota` | simpanan → anggota | RESTRICT | RESTRICT | NULL | simpanan = kewajiban/ekuitas, jangan ikut terhapus |
| 8 | `simpanan_sukarela.anggota` | simpanan_sukarela_transaksi → anggota | RESTRICT | RESTRICT | NULL | idem |
| 9 | `pinjaman_anggota.anggota` | pinjaman_anggota → anggota | RESTRICT | RESTRICT | NULL | idem |
| 10 | `angsuran.pinjaman` | pembayaran_angsuran → pinjaman_anggota | RESTRICT | CASCADE | hapus | komposisi murni |
| 11 | `pembayaran_pinjaman.pinjaman` | pembayaran_pinjaman → pinjaman_diterima | RESTRICT | CASCADE | hapus | komposisi murni |
| 12 | `penyusutan.aset` | aset_tetap_penyusutan → aset_tetap | RESTRICT | CASCADE | hapus | komposisi murni |
| 13 | `beban.kategori` | beban_operasional → kategori_beban | RESTRICT | SET NULL | NULL | beban tetap ada walau kategori dihapus |
| 14 | `penggajian.karyawan` | trx_penggajian → mst_karyawan | RESTRICT | RESTRICT | NULL | riwayat gaji dipertahankan |
| 15 | `jurnal.akun` | jurnal_umum → daftar_akun | RESTRICT | RESTRICT | **tolak** | jurnal yatim harus dirapikan manual; jangan hapus baris buku besar |
| 16 | `shu.anggota` | histori_shu_anggota → anggota | RESTRICT | RESTRICT | NULL | distribusi SHU tetap tercatat |
| 17 | `shu.histori` | histori_shu_anggota → histori_shu | RESTRICT | CASCADE | hapus | komposisi murni |
| 18 | `poin.anggota` | histori_poin_ppa → anggota | RESTRICT | RESTRICT | NULL | idem |
| 19 | `pengguna.anggota` | pengguna → anggota | RESTRICT | SET NULL | NULL | akun login tetap ada |
| 20 | `produk.induk` | produk → produk (self) | RESTRICT | RESTRICT | NULL | induk konversi tidak boleh hilang |
| 21 | `kategori.akun` | kategori_beban → daftar_akun | RESTRICT | RESTRICT | NULL | akun tak boleh dihapus bila dipetakan (sudah dijaga kode) |
| 22 | `catatan.pengawas` | adm_catatan_pengawas → pengguna | RESTRICT | RESTRICT | NULL | catatan pengawas dipertahankan |
| 23 | `catatan.penanggap` | adm_catatan_pengawas → pengguna | RESTRICT | SET NULL | NULL | penanggap opsional |

Di luar kartu 23 (belum dipasang, kandidat gelombang berikutnya): `jadwal_angsuran_pinjaman.pinjaman_id`, `mst_karyawan.jabatan_id`, `mst_karyawan.anggota_id`, `adm_saran_anggota.anggota_id`, `adm_anjuran_pejabat.ditanggapi_oleh`, `log_aktivitas.user_id`. Relasi ini butuh keputusan aksi sendiri (mis. `log_aktivitas.user_id` harus `SET NULL`, bukan `RESTRICT`, agar jejak audit tidak hilang saat pengguna dihapus).

## 4. Pola resmi yang dipakai

Prosedur bangun ulang (ringkas dari dokumentasi SQLite):

1. `PRAGMA foreign_keys = OFF` (diluar transaksi).
2. `BEGIN`.
3. Buat tabel baru `<tabel>__fk_new` dengan DDL asli dari `sqlite_master` + klausa `FOREIGN KEY` tingkat tabel.
4. Salin data dengan daftar kolom eksplisit dari `PRAGMA table_info`.
5. `DROP TABLE <tabel>`.
6. `ALTER TABLE <tabel>__fk_new RENAME TO <tabel>`.
7. Buat ulang indeks & trigger milik tabel (disimpan dari `sqlite_master` sebelum DROP).
8. Normalisasi `sqlite_sequence` untuk tabel `AUTOINCREMENT`.
9. `PRAGMA foreign_key_check`.
10. `COMMIT` (atau `ROLLBACK` bila ada pelanggaran).
11. `PRAGMA foreign_keys = ON` (dipulihkan di `finally`).
12. Verifikasi ulang dengan `PRAGMA foreign_key_check`.

Bukti bahwa `PRAGMA foreign_keys` sudah ON per koneksi: `sistem/fungsi/database_fungsi.php:26`.

## 5. Hasil uji

`tests/uji_fk.sh` (basis data sementara, 19 tabel dibangun ulang, 23 FK):

| Pemeriksaan | Hasil |
|---|---|
| Dry-run mengukur 5 orphan tanpa mengubah skema | lulus |
| `--terapkan` keluar 0 | lulus |
| `PRAGMA foreign_key_check` kosong | lulus |
| Total FK fisik = 23 | lulus |
| Orphan dihapus / di-NULL sesuai strategi | lulus |
| Baris valid dipertahankan | lulus |
| `INSERT` FK tidak valid ditolak | lulus |
| `CASCADE` menghapus detail | lulus |
| `RESTRICT` menolak hapus anggota | lulus |
| `SET NULL` mengosongkan kategori beban | lulus |
| Migrasi kedua idempoten (19 tabel dilewati) | lulus |
| Boot aplikasi tidak mengubah skema; FK bertahan | lulus |
| Backup `.backup` + restore lolos `foreign_key_check` | lulus |

### Uji pada salinan basis data produksi (12 Des 2026)

Salinan `koperasi.sqlite` produksi (442 KB, 44 tabel; 5 anggota, 125 penjualan, 822 jurnal,
47 beban operasional, 212 akun) diuji tanpa menyentuh server:

| Pemeriksaan | Hasil |
|---|---|
| Dry-run pada salinan | **0 orphan** di seluruh 23 relasi |
| `--terapkan` pada salinan | 19 tabel dibangun ulang, 23 FK terpasang |
| `PRAGMA foreign_key_check` setelah migrasi | kosong |
| Jumlah baris tabel utama | tidak berubah (5/125/822/47/212) |
| Indeks & trigger | 2 indeks + 2 trigger tetap ada |
| Boot aplikasi (`auto_migrate_database`) pada salinan | lulus, skema/FK tetap |
| `INSERT` FK tidak valid | ditolak; 268 baris detail tidak bertambah |

Artinya tidak ada data yatim yang perlu dirapikan sebelum FK dipasang. Sisa prasyarat
sebelum produksi tetap: keputusan `hapus_kategori_beban` (SET NULL vs tolak) dan
pemasangan itu sendiri (milik pemilik).

`tests/uji_reset_fk.sh` (reset dengan 23 FK aktif):

| Pemeriksaan | Hasil |
|---|---|
| `resetDatabaseTransaksi()` keluar 0, melaporkan FK aktif | lulus |
| 37 tabel transaksi kosong | lulus |
| Admin tetap ada, pengguna non-admin terhapus | lulus |
| `foreign_key_check` kosong setelah reset | lulus |
| FK masih terpasang; reset kedua idempoten | lulus |

Jalankan: `bash tests/uji_fk.sh && bash tests/uji_reset_fk.sh`.

## 6. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `sistem/fungsi/migrasi_fk_fungsi.php` | definisi 23 relasi + ukur/bersihkan orphan + rebuild 12 langkah + `fkMigrasi()` | `tests/uji_fk.sh` |
| `sistem/alat/migrasi_fk_sqlite.php` | CLI `--terapkan` / `--abaikan-tolak` / `--json` (dry-run default) | `tests/uji_fk.sh` |
| `sistem/fungsi/pemeliharaan_fungsi.php` | `resetDatabaseTransaksi()`: hapus anak-dulu, `PRAGMA foreign_keys` OFF selama reset, ON + `foreign_key_check` sesudahnya | `tests/uji_reset_fk.sh` |
| `sistem/proses/pengaturan/reset_database.php` | memanggil `resetDatabaseTransaksi()` (sebelumnya menghapus induk dulu + DELETE massal produk) | `tests/uji_reset_fk.sh` |
| `tests/uji_fk.sh`, `tests/uji_reset_fk.sh` | uji migrasi + uji reset di salinan | — |

**Perubahan pendamping yang masih tersisa SEBELUM FK diaktifkan di produksi:**

| Lokasi | Masalah | Perbaikan |
|---|---|---|
| `sistem/proses/pengaturan/hapus_kategori_beban.php` | Hapus kategori tanpa cek anak; dengan `SET NULL` beban kehilangan kategori diam-diam, dengan `RESTRICT` akan gagal tanpa pesan ramah | Tolak hapus bila `beban_operasional` masih memakai (pola `hapus_akun.php`), atau setujui `SET NULL` secara sadar — keputusan pemilik |

Yang **sudah diperbaiki**: urutan `reset_database.php` (kini anak-dulu lewat `resetDatabaseTransaksi()`), dan reset dimatikan FK-nya selama transaksi lalu diverifikasi `foreign_key_check`. `tests/uji_reset_fk.sh` membuktikan reset tetap bersih dengan 23 FK aktif, termasuk self-reference `produk.induk` yang dulu menggagalkan `DELETE FROM produk`.

## 7. Backup / restore

FK disimpan di skema, bukan di data, sehingga `.backup` SQLite membawa constraint apa adanya. Uji restore menyalin hasil backup lalu menjalankan `PRAGMA foreign_key_check` pada salinan: kosong, dan 23 FK utuh. Urutan restore tidak lagi menjadi masalah karena FK baru diperiksa per pernyataan saat aplikasi menulis; impor massal sebaiknya tetap menonaktifkan FK selama proses lalu menjalankan `foreign_key_check` sebelum commit.

## 8. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| Apakah FK fisik dipasang di produksi | pemilik | setelah melihat laporan orphan pada salinan | tetap logis (kode) seperti sekarang |
| Pilihan `SET NULL` vs tolak-hapus untuk kategori beban | pemilik/akuntan | sebelum G-4 | **dipakai: tolak-hapus di aplikasi** (guard + alert); `SET NULL` tetap fallback FK. Pemilik bisa melonggarkan guard bila ingin SET NULL diam-diam |

## 9. Sumber

| ID | Judul | Nomor | Pasal | URL | Diakses | Status berlaku |
|---|---|---|---|---|---|---|
| S-01 | SQLite: ALTER TABLE (prosedur 12 langkah bangun ulang tabel) | — | §"Making Other Kinds Of Table Schema Changes" | https://www.sqlite.org/lang_altertable.html | 2026-12-12 | berlaku |
| S-02 | SQLite: Foreign Keys (PRAGMA foreign_keys, aksi ON DELETE/UPDATE) | — | §2, §4 | https://www.sqlite.org/foreignkeys.html | 2026-12-12 | berlaku |
| S-03 | SQLite: PRAGMA foreign_key_check | — | — | https://www.sqlite.org/pragma.html#pragma_foreign_key_check | 2026-12-12 | berlaku |

## 10. Terbuka / blocked

- Jumlah orphan pada basis data **produksi** belum diukur di sesi ini (tidak ada salinan DB produksi di mesin ini). Alat dry-run siap: `php sistem/alat/migrasi_fk_sqlite.php` pada salinan.
- Enam relasi di luar kartu 23 menunggu keputusan aksi tersendiri.
- Pemasangan FK tetap `blocked – keputusan pemilik`; prasyarat `reset_database` sudah beres dan teruji, tinggal keputusan `hapus_kategori_beban`.
