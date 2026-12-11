# Audit Konsistensi Artefak (A-02)

Dokumen ini mencatat klaim pada artefak rancangan yang tidak sesuai implementasi, koreksinya, dan status tiap artefak.

## 1. Klaim yang ditemukan tidak akurat

| No | Klaim | Kondisi aktual | Koreksi |
|---|---|---|---|
| 1 | README menyebut 11 tabel `adm_*` | 10 tabel: `adm_anjuran_pejabat`, `adm_buku_tamu`, `adm_catatan_pengawas`, `adm_kejadian_penting`, `adm_rapat_anggota`, `adm_rapat_pengawas`, `adm_rapat_pengurus`, `adm_saran_anggota`, `adm_surat_keluar`, `adm_surat_masuk` | README diperbaiki |
| 2 | README menyebut 39 tabel | 41 tabel domain + `sqlite_sequence` | README dan kamus data diperbaiki |
| 3 | Use case menyebut modul pajak | Hanya PPh badan tahunan + pembayaran; PPh final/potongan belum ada | Use case dan panduan dibatasi; A-09 dicatat belum |
| 4 | Panduan beban menyebut “Ada Potongan Pajak” | Form beban tidak memiliki isian potongan pajak | Klaim dihapus dari panduan |
| 5 | Panduan tutup buku menyebut pajak PPh sebagai penyesuaian rutin | Yang ada hanya PPh badan | Kalimat diperbaiki |
| 6 | Menu per peran tidak sesuai matriks | Menu kini disaring `bolehAksesHalaman()`; pengurus/pengawas belum diberi akses baca | Matriks dan menu diselaraskan (A-03) |
| 7 | Pengurus/pengawas hanya penanda jabatan | Tidak membuka modul apa pun | Diberi akses baca laporan/jurnal/log/catatan pengawas |
| 8 | Catatan pengawas diisi staf | Hanya peran `kelola_buku_administrasi` | Pengawas dapat menulis catatannya sendiri |
| 9 | Istilah BUMDes di mode koperasi | 43 kemunculan awal | Kamus istilah + migrasi label akun; sisa 3 halaman disengaja |
| 10 | ERD menampilkan relasi seperti FK fisik | 0 deklarasi `REFERENCES`; `PRAGMA foreign_keys=ON` tanpa constraint | Kamus data menegaskan relasi logis |
| 11 | Panduan menjanjikan fitur yang belum ada | Beberapa panduan menyebut PPh 21/23, PADes pada mode koperasi | Panduan diselaraskan dengan fitur aktual |

## 2. Artefak dan status

| Artefak | Lokasi | Pemilik | Status |
|---|---|---|---|
| Use case & aktor | `README.md` §1 | Analis sistem | Diperbarui |
| DFD level 0–2 | `README.md` §2 | Analis sistem | Diperbarui (data store baru) |
| ERD & relasi | `README.md` §3 | Perancang data | Diperbarui (tabel/kolom baru) |
| Kamus data | `docs/02-kamus-data.md`, `README.md` §2 | Perancang data | Diperbarui |
| Matriks peran | `docs/03-matriks-peran.md` | Pemilik proses | Baru |
| Matriks kebutuhan | `docs/01-matriks-kebutuhan.md` | QA | Baru |
| Panduan pengguna | `panduan/` | Penyusun panduan | Diperbarui |
| Kode | `sistem/`, `publik/` | Pengembang | Revisi 1 |

## 3. Aturan sumber kebenaran

Mulai Revisi 1, urutan rujukan ketika terjadi perbedaan adalah:

1. Perilaku kode yang berjalan dan skema basis data aktual.
2. `docs/03-matriks-peran.md` untuk otorisasi, `docs/02-kamus-data.md` untuk data.
3. README dan panduan sebagai penjelasan pengguna.

Perubahan kode yang mengubah perilaku wajib memperbarui artefak terkait pada iterasi yang sama. Setiap kebutuhan baru harus ditambahkan ke `01-matriks-kebutuhan.md` sebelum diimplementasikan.

## 4. Perbedaan yang disengaja

- Pemilih mode pada `pengaturan/form_pengaturan.php` tetap memuat kata “BUMDes” karena itu nama opsi mode.
- Panduan mode BUMDes tetap memakai istilah BUM Desa pada bagian yang memang membahas mode tersebut.
- Indeks unik nomor faktur belum ada; status dicatat pada kamus data dan catatan rilis sampai data lama dibersihkan.
