# R-06 · Formula & Pos Alokasi SHU

Status: **selesai teknis** (komposisi = keputusan RAT; tidak ada persentase wajib di UU) · T-06 terpasang 13 Des 2026: tabel `pos_shu` + fungsi alokasi/validasi; default 25/10/25/40 ditandai `final=0` sampai G-3
Tanggal: 12 Desember 2026
Menutup keputusan: A-11

## 1. Pertanyaan

- Apakah ada batas/komposisi resmi pos SHU (cadangan, jasa anggota, dana pengurus, dana sosial, dana pendidikan)?
- Siapa yang berwenang menetapkan besarnya?
- Apa dasar "jasa usaha" anggota dan aturan pembulatan/kelayakan?

## 2. Jawaban singkat

- **Tidak ada komposisi persentase yang diwajibkan UU.** UU 25/1992 Pasal 45 ayat (2) hanya menentukan urutan: SHU dikurangi **dana cadangan**, sisanya dibagikan kepada anggota **sebanding jasa usaha** dan digunakan untuk **pendidikan perkoperasian serta keperluan lain** sesuai keputusan **Rapat Anggota**.
- Besarnya **dana cadangan** ditetapkan RAT (Pasal 45 ayat 3), dan pembagian SHU adalah salah satu wewenang RAT (Pasal 23 huruf f).
- "Jasa usaha" = **transaksi usaha** dan **partisipasi modal** anggota (Penjelasan Pasal 45 ayat 2). Jadi dasar alokasi bukan hanya simpanan/modal.
- Form aplikasi yang memakai pos fleksibel + total wajib 100% sudah sejalan. Angka default (cadangan 25%, dana pengurus 10%, dana sosial 25%) adalah **kebijakan internal**, bukan ketentuan hukum.

## 3. Matriks aturan

| Butir | Aturan | Status | Dasar |
|---|---|---|---|
| Definisi SHU | Pendapatan setahun − biaya, penyusutan, kewajiban lain termasuk pajak | diatur | UU 25/1992 Pasal 45 ayat (1) |
| Urutan alokasi | SHU − dana cadangan → anggota (jasa usaha) + pendidikan + keperluan lain | diatur | Pasal 45 ayat (2) |
| Besar dana cadangan | Ditetapkan RAT | diatur | Pasal 45 ayat (3) |
| Wewenang menetapkan pembagian | RAT | diatur | Pasal 23 huruf f |
| Dasar jasa usaha | Transaksi usaha + partisipasi modal | diatur (penjelasan) | Penjelasan Pasal 45 ayat (2) |
| Persentase pos (pengurus/sosial/pendidikan) | Tidak diatur; "keperluan lain" menurut RAT | keputusan RAT | Pasal 45 ayat (2) |
| Pembulatan & kelayakan anggota | Tidak diatur | kebijakan internal | — |

## 4. Contoh alokasi (ilustrasi, bukan aturan)

SHU bruto Rp100.000.000, keputusan RAT:

| Pos | % | Rp |
|---|---|---|
| Dana cadangan | 25% | 25.000.000 |
| Jasa anggota (transaksi + modal) | 40% | 40.000.000 |
| Dana pengurus | 10% | 10.000.000 |
| Dana sosial | 15% | 15.000.000 |
| Dana pendidikan | 10% | 10.000.000 |
| **Total** | **100%** | **100.000.000** |

Angka di atas hanya contoh; RAT bebas menetapkan komposisi lain selama total 100% dan cadangan disisihkan lebih dulu.

## 5. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `sistem/fungsi/shu_fungsi.php` (baru) | `daftarPosShu`, `validasiPosShu`, `simpanPosShu`, `alokasiShu`, `seedPosShuDefault`; angka default hanya di `konfigurasi/shu.php` | `tests/uji_shu.sh` |
| Tabel `pos_shu` (baru) | `nama, persen, urutan, dasar, tanggal_keputusan, final`; seed 25/10/25/40 `final=0` | `tests/uji_shu.sh` |
| `form_tutup_buku.php` | Pos fleksibel + validasi total 100% sudah benar; pertahankan. Belum memakai `pos_shu` (menunggu G-3) | uji lokal SHU-04 |
| `histori_shu` | Kolom pos tetap (cadangan/jasa/pengurus/sosial) perlu menampung pos tambahan; cek migrasi. | uji alokasi |
| Pengaturan SHU | Simpan dasar keputusan (nomor/tanggal RAT) agar alokasi dapat diaudit. | — |
| Akun | Alokasi SHU adalah **apropriasi ekuitas**, bukan beban; pastikan jurnal tidak menyentuh laba rugi. | uji jurnal |

## 6. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Default |
|---|---|---|
| Komposisi pos & persentase | RAT | 25/10/25 + sisa jasa anggota (default form) |
| Dasar jasa anggota | RAT | transaksi usaha + partisipasi modal (Penjelasan Pasal 45) |
| Pembulatan & perlakuan anggota keluar/nonaktif | pemilik | bulatkan rupiah, anggota aktif saat tutup buku |
| Pos "dana pendidikan" tersendiri | RAT | boleh; masuk "keperluan lain" |

## 7. Sumber

| ID | Sumber | Pasal | URL | Diakses | Status |
|---|---|---|---|---|---|
| S-06-1 | UU No. 25 Tahun 1992 tentang Perkoperasian | 23, 45, Penjelasan Pasal 45 | https://peraturan.bpk.go.id/Download/35388/UU%20Nomor%2025%20Tahun%201992.pdf | 2026-12-12 | berlaku |
| S-06-2 | Permenkop UKM No. 2 Tahun 2024 — Kebijakan Akuntansi Koperasi | Lampiran I bagian ekuitas (SHU & dana cadangan di ekuitas) | https://peraturan.go.id/files/permenkop-kukm-no-2-tahun-2024.pdf | 2026-12-12 | berlaku |
