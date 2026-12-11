# Matriks Peran dan Pemisahan Tugas (A-03)

## 1. Model otorisasi

Otorisasi berlapis dua dan **default tolak**:

1. Router `publik/index.php` memeriksa sesi untuk semua permintaan (termasuk AJAX) lalu memanggil `bolehAksesHalaman($halaman)`.
2. Router aksi `publik/proses.php` melakukan hal yang sama melalui `bolehAksesAksi($aksi)`.
3. Pemeriksaan lokal `cekAkses()` pada tiap tampilan/penangan tetap dipertahankan sebagai lapis kedua.
4. Halaman atau aksi yang tidak tercantum pada matriks hanya dapat diakses `admin`.
5. Setiap penolakan dicatat ke `log_aktivitas` dengan aksi “Akses Ditolak”.

Sumber kebenaran: `matriksAksesHalaman()`, `matriksAksesAksi()`, dan `daftarRolePengguna()` pada `sistem/fungsi/autentikasi_fungsi.php`.

## 2. Daftar peran

| Kode peran | Label | Lingkup |
|---|---|---|
| `admin` | Administrator | Akses penuh, termasuk pengaturan, pengguna, backup/restore |
| `transaksi_penjualan` | Kasir Penjualan | Penjualan, retur penjualan, cetak struk |
| `transaksi_pembelian` | Staf Pembelian | Pembelian, retur pembelian, pembayaran utang |
| `transaksi_beban` | Staf Beban Operasional | Beban, kategori beban, pendapatan lain |
| `kelola_produk_stok` | Staf Persediaan/Produk | Master barang, pecah satuan, opname, penurunan nilai |
| `kelola_anggota` | Staf Anggota | Master anggota dan pengembalian dana keluar |
| `kelola_simpanan` | Staf Simpanan | Simpanan pokok/wajib dan sukarela |
| `kelola_pinjaman` | Staf Pinjaman | Pinjaman anggota dan pinjaman pihak luar |
| `kelola_aset_tetap` | Staf Aset Tetap | Register dan penyusutan aset |
| `kelola_pemasok` | Staf Pemasok | Master pemasok |
| `kelola_daftar_akun` | Staf Bagan Akun (COA) | Tambah/ubah/hapus/import akun |
| `kelola_pengaturan` | Pengaturan Sistem | Identitas, kebijakan, pemetaan akun, SHU |
| `kelola_hibah` | Staf Hibah | Penerimaan dan penarikan hibah |
| `kelola_buku_administrasi` | Staf Buku Administrasi | 10 buku `adm_*`, termasuk menanggapi catatan pengawas |
| `lihat_laporan` | Lihat Laporan Keuangan | Laporan, CALK, jurnal (baca), histori SHU |
| `proses_tutup_buku` | Proses Tutup Buku | Tutup buku, distribusi SHU, CALK |
| `proses_penyesuaian_jurnal` | Jurnal Penyesuaian | Jurnal penyesuaian, penyisihan, pemakaian perlengkapan |
| `pengurus` | Pengurus | Baca laporan, jurnal, log, catatan pengawas |
| `pengawas` | Pengawas | Baca laporan, jurnal, log; tulis catatan pengawas |

Catatan: satu pengguna memegang satu peran; dukungan multiperan belum ada dan perlu keputusan bila diperlukan.

## 3. Matriks halaman (ringkas)

| Area halaman | admin | Peran staf terkait | lihat_laporan | proses_tutup_buku | pengurus | pengawas |
|---|---|---|---|---|---|---|
| Dasbor, panduan, tentang, ubah sandi sendiri | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Penjualan & retur | ✓ | `transaksi_penjualan` | – | – | – | – |
| Pembelian, utang, pembayaran | ✓ | `transaksi_pembelian` | – | – | – | – |
| Beban & pendapatan | ✓ | `transaksi_beban` | – | – | – | – |
| Produk/stok | ✓ | `kelola_produk_stok` | – | – | – | – |
| Anggota | ✓ | `kelola_anggota` | – | – | – | – |
| Simpanan | ✓ | `kelola_simpanan` | – | – | – | – |
| Pinjaman | ✓ | `kelola_pinjaman` | – | – | – | – |
| Aset tetap | ✓ | `kelola_aset_tetap` | – | – | – | – |
| Pemasok | ✓ | `kelola_pemasok` | – | – | – | – |
| Hibah | ✓ | `kelola_hibah` | – | – | – | – |
| Buku administrasi | ✓ | `kelola_buku_administrasi` | – | – | – | – |
| Laporan (`laporan/`) | ✓ | – | ✓ | ✓ | ✓ | ✓ |
| CALK baca | ✓ | – | ✓ | ✓ | ✓ | ✓ |
| Jurnal baca | ✓ | – | ✓ | ✓ | ✓ | ✓ |
| Histori & distribusi SHU | ✓ | – | ✓ | ✓ | ✓ | ✓ |
| Log aktivitas | ✓ | – | – | – | ✓ | ✓ |
| Catatan pengawas (baca) | ✓ | ✓ | – | – | ✓ | ✓ |
| Catatan pengawas (tulis) | ✓ | ✓ | – | – | – | ✓ |
| Pengaturan, pengguna, backup/restore | ✓ | – | – | – | – | – |

## 4. Mandat pengurus dan pengawas (A-03)

- **Pengurus**: akses baca laporan keuangan, CALK, jurnal umum, histori/distribusi SHU, log aktivitas, dan buku catatan pengawas. Tidak boleh mencatat transaksi, mengubah pengaturan, atau menutup buku.
- **Pengawas**: akses baca yang sama, ditambah kewenangan menulis catatan pengawas. Saat membuat catatan, daftar nama pengawas dibatasi pada dirinya sendiri; kolom tanggapan pengurus hanya tampil bagi staf buku administrasi/admin.
- **Staf buku administrasi** tetap dapat menanggapi catatan pengawas, tetapi tidak dapat mengubah identitas pengawas pada catatan yang sudah ada di luar kewenangannya.

## 5. Pemisahan tugas yang dijaga

| Aktivitas | Peran yang berwenang | Peran yang tidak berwenang |
|---|---|---|
| Mencatat penjualan | `transaksi_penjualan` | Staf pembelian, kasir lain, pengurus, pengawas |
| Mencatat pembelian | `transaksi_pembelian` | Kasir penjualan |
| Mengubah COA dan pemetaan | `kelola_daftar_akun`, `kelola_pengaturan` | Staf transaksi |
| Menutup buku & distribusi SHU | `proses_tutup_buku` | Staf transaksi, pengurus, pengawas |
| Menyetujui/menanggapi catatan pengawas | `kelola_buku_administrasi` | Pengawas (hanya menulis catatan sendiri) |
| Melihat laporan & log | `lihat_laporan`, `proses_tutup_buku`, `pengurus`, `pengawas` | – |

## 6. Kasus uji peran yang wajib dipertahankan

1. Kasir membuka halaman pengaturan → ditolak dan tercatat di log.
2. Permintaan AJAX tanpa sesi → 401; halaman internal tanpa sesi → 302 ke login.
3. Pengurus membuka laporan, jurnal, log, catatan pengawas → 200 tanpa tombol aksi transaksi.
4. Pengawas menambah catatan pengawas → tersimpan; form tidak menampilkan kolom tanggapan.
5. Pengawas membuka halaman pengguna/pengaturan → ditolak.
6. Staf buku administrasi menanggapi catatan pengawas → tersimpan dengan `ditanggapi_oleh`.
7. Akun tanpa izin membuka aksi langsung melalui URL → 302/403, bukan eksekusi.
