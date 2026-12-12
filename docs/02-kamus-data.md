# Kamus Data dan Integritas Referensial (A-04)

Dokumen ini adalah kamus data ringkas untuk skema aktual. Angka diambil dari `PRAGMA table_info` dan `sqlite_master` pada basis data produksi per 11 Desember 2026.

## 1. Ringkasan skema

| Ukuran | Nilai |
|---|---|
| Tabel domain | 41 |
| Tabel internal SQLite | 1 (`sqlite_sequence`) |
| Tabel buku administrasi (`adm_*`) | 10 |
| Deklarasi `REFERENCES` pada skema | 0 |
| `PRAGMA foreign_keys` pada koneksi | `ON` (tetapi tidak ada constraint yang dideklarasikan) |

Implikasi: relasi di ERD bersifat **logis**, bukan constraint fisik. Integritas dijaga oleh kode aplikasi (validasi ID, transaksi, dan urutan hapus). Pemeriksaan orphan belum dijalankan otomatis saat migrasi.

## 2. Tabel dan fungsi

### 2.1 Identitas, pengguna, dan pengaturan
| Tabel | Isi | Kunci relasi logis |
|---|---|---|
| `pengguna` | Akun, hash sandi, role, status wajib ganti sandi | `anggota_id` → `anggota.id` |
| `anggota` | Identitas anggota/pelanggan, status keanggotaan | – |
| `pengaturan` | Pasangan kunci–nilai: identitas, pemetaan akun, kebijakan SHU, parameter simpan pinjam, `shu_pos_tambahan` | – |
| `percobaan_masuk` | Penghitung login gagal per nama pengguna (D-06) | – |
| `log_aktivitas` | Jejak aksi, termasuk before/after JSON (A-15) | `user_id` → `pengguna.id` |

### 2.2 Master
| Tabel | Isi | Kunci relasi logis |
|---|---|---|
| `daftar_akun` | COA: kode, nama, kelompok, saldo normal, kategori arus kas | – |
| `produk` | Barang dagangan dan perlengkapan (`jenis_barang`), stok, harga, barcode, induk konversi | `id_produk_induk` → `produk.id` |
| `pemasok` | Data supplier | – |
| `kategori_beban` | Kategori beban + akun terkait | `kode_akun_terkait` → `daftar_akun.kode_akun` |
| `mst_jabatan` | Jabatan dan komponen gaji | – |
| `mst_karyawan` | Karyawan, jabatan, status aktif | `jabatan_id` → `mst_jabatan.id`, `anggota_id` → `anggota.id` |

### 2.3 Transaksi
| Tabel | Isi | Kunci relasi logis |
|---|---|---|
| `penjualan` | Faktur penjualan; termasuk `jumlah_bayar` dan `kembalian` | `anggota_id` → `anggota.id` |
| `detail_penjualan` | Baris barang, kuantitas, harga saat transaksi | `penjualan_id` → `penjualan.id`, `produk_id` → `produk.id` |
| `pembelian` | Faktur pembelian, status batal | `pemasok_id` → `pemasok.id` |
| `detail_pembelian` | Baris barang pembelian | `pembelian_id` → `pembelian.id`, `produk_id` → `produk.id` |
| `pinjaman_anggota` | Pokok, tenor, bunga pinjaman anggota | `anggota_id` → `anggota.id` |
| `pembayaran_angsuran` | Pembayaran pokok/jasa per angsuran | `pinjaman_anggota_id` → `pinjaman_anggota.id` |
| `pinjaman_diterima` | Pinjaman pendanaan dari pihak luar | – |
| `pembayaran_pinjaman` | Angsuran pinjaman pihak luar | `pinjaman_diterima_id` → `pinjaman_diterima.id` |
| `simpanan` | Simpanan pokok/wajib | `anggota_id` → `anggota.id` |
| `simpanan_sukarela_transaksi` | Setoran/penarikan simpanan sukarela | `anggota_id` → `anggota.id` |
| `hibah_pemerintah` | Hibah, status syarat, aset terkait | – |
| `aset_tetap` | Register aset tetap | – |
| `aset_tetap_penyusutan` | Baris penyusutan per periode | `aset_id` → `aset_tetap.id` |
| `beban_operasional` | Beban operasional dan jurnal terkait | `kategori_beban_id` → `kategori_beban.id` |
| `trx_penggajian` | Penggajian bruto, potongan, neto | `karyawan_id` → `mst_karyawan.id` |

### 2.4 Akuntansi dan SHU
| Tabel | Isi | Kunci relasi logis |
|---|---|---|
| `jurnal_umum` | Baris debit/kredit, nomor bukti, tanggal, keterangan | `kode_akun` → `daftar_akun.kode_akun` |
| `nomor_urut` | Penomoran bukti berurutan per awalan dan tahun (D-10) | – |
| `parameter_bunga` | Tarif pinjaman/imbalan bertanggal efektif (A-06) | – |
| `jadwal_angsuran_pinjaman` | Jadwal pokok/bunga per angsuran kontrak pihak luar (A-07) | `pinjaman_id` → `pinjaman_diterima.id` |
| `riwayat_kontrak_pinjaman` | Arsip ketentuan dan jadwal lama saat kontrak diubah (A-07) | `pinjaman_id` → `pinjaman_diterima.id` |
| `histori_shu` | Total SHU dan alokasi pos utama per tahun; `pos_tambahan` JSON (A-11) | – |
| `histori_shu_anggota` | Distribusi SHU per anggota | `histori_shu_id` → `histori_shu.id`, `anggota_id` → `anggota.id` |
| `histori_poin_ppa` | Poin partisipasi anggota | `anggota_id` → `anggota.id` |

### 2.5 Buku administrasi (10 tabel `adm_*`)
`adm_surat_masuk`, `adm_surat_keluar`, `adm_buku_tamu`, `adm_kejadian_penting`, `adm_rapat_anggota`, `adm_rapat_pengurus`, `adm_rapat_pengawas`, `adm_saran_anggota`, `adm_catatan_pengawas`, `adm_anjuran_pejabat`.

Tabel `adm_catatan_pengawas` merujuk `pengguna.id` melalui `pengawas_id` dan `ditanggapi_oleh`.

## 3. Kolom baru dan perubahan Revisi 1

| Tabel | Kolom | Tujuan |
|---|---|---|
| `penjualan` | `jumlah_bayar`, `kembalian` | Uang diterima dan kembalian kasir tunai |
| `percobaan_masuk` | tabel baru: `kunci`, `jumlah`, `waktu_awal`, `terkunci_sampai` | Lockout login lintas sesi (D-06) |
| `nomor_urut` | tabel baru: `awalan`, `tahun`, `nilai` | Nomor bukti berurutan (D-10) |
| `histori_shu` | `pos_tambahan` | Rincian pos alokasi SHU tambahan (A-11) |
| `pengaturan` | `nomor_faktur_cutover_id` | Titik potong indeks unik bertahap nomor faktur (D-10) |

### 3.1 Objek pengaman nomor faktur

| Objek | Jenis | Fungsi |
|---|---|---|
| `nomor_urut` | tabel | Penerbit nomor baru yang unik per awalan dan tahun |
| `ux_penjualan_nomor_faktur` | indeks unik penuh | Dibuat otomatis bila tidak ada nomor ganda |
| `ux_penjualan_nomor_faktur_baru` | indeks unik parsial (`id > cutover`) | Menjaga transaksi baru saat data lama masih ganda |
| `trg_penjualan_nomor_unik_ins` / `_upd` | trigger | Menolak penulisan nomor faktur yang sudah ada, termasuk nomor lama |
| `nomor_faktur_cutover_id` | pengaturan | Menyimpan batas id data lama agar stabil antarpermintaan |

Nomor historis tidak diubah saat migrasi: jurnal lama merujuk nomor yang sama, sehingga
renumbering otomatis akan memutus jejak audit. Daftar nomor ganda dapat diunduh dari
Pemeliharaan Data sebagai bukti audit (CSV).

## 4. Aturan integritas yang berlaku

1. Semua penulisan transaksi memakai `db_begin_transaction()` dan `db_rollback()` pada kegagalan.
2. Penghapusan master yang masih dipakai ditolak oleh validasi kode (bukan FK).
3. Nomor faktur baru dijamin tiga lapis: `nomor_urut` di aplikasi, trigger penolak duplikat, dan indeks unik (penuh atau bertahap). Nomor lama yang ganda dibiarkan apa adanya.
4. Backfill kolom baru dilakukan idempoten pada `auto_migrate_database()`.
5. Untuk pemeriksaan manual orphan, gunakan pola:

```sql
SELECT d.* FROM detail_penjualan d
LEFT JOIN penjualan p ON p.id = d.penjualan_id
WHERE p.id IS NULL;
```

Pola yang sama dipakai untuk `detail_pembelian`, `pembayaran_angsuran`, `aset_tetap_penyusutan`, dan `histori_shu_anggota`.

## 5. Pemeriksaan integritas (A-04)

Pemeliharaan Data memuat kartu **Integritas Relasi Data** yang memeriksa 23 relasi logis
(detail transaksi, pembayaran, penyusutan, jurnal, SHU, poin, pengguna, catatan pengawas)
dan melaporkan jumlah baris yatim per relasi. Uji regresi: `tests/uji_integritas.sh`.

## 6. Batas yang belum dikerjakan (A-04)

- `REFERENCES`/`ON DELETE` belum ditambahkan ke skema produksi. Menambahkannya pada basis data lama memerlukan keputusan, audit orphan (sudah tersedia), dan uji migrasi.
- Alat migrasi FK sudah tersedia dan teruji pada salinan: `sistem/alat/migrasi_fk_sqlite.php` (dry-run default, `--terapkan` untuk eksekusi) + `tests/uji_fk.sh`. Pemetaan 23 relasi, aksi ON DELETE/UPDATE, dan dampak kode pendamping tercatat pada riset internal (tidak disertakan dalam repositori). Pemasangan di produksi tetap keputusan pemilik.
- ERD konseptual, logis, dan fisik belum dipisahkan menjadi tiga gambar terpisah; README memuat ERD logis dan dokumen ini memuat status fisik.
