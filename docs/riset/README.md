# Riset Eksternal — Index

Rencana kerja: `00-rencana-kerja.md`. Aturan sitasi dan definisi selesai ada di sana.

| ID | Topik | Menutup | Status | Berkas |
|---|---|---|---|---|
| R-01 | Rezim PPh badan & PPh final koperasi | A-09 | selesai teknis; T-01 draf + uji LULUS (menunggu K-2/K-3 + G-1) | `R-01-rezim-pph.md` |
| R-02 | Potongan PPh 21/23/26/4(2) | A-09 | selesai teknis; T-02 fase A mesin+bukti potong LULUS (posting menunggu G-1/G-2; data K-5) | `R-02-potongan-pph.md` |
| R-03 | PPN & administrasi | A-09 | selesai teknis; T-03 fase A mesin+administrasi LULUS (posting & PM menunggu G-2; aktivasi K-3/K-4) | `R-03-ppn.md` |
| R-04 | COA & standar akuntansi koperasi | A-05 | riset (audit + klasifikasi selesai; paket G-2 11 butir siap) | `R-04-coa.md` |
| R-05 | Kebijakan penyisihan piutang | A-08 | selesai teknis; T-05 fase A bucket terkonfigurasi LULUS (proses jurnal & keputusan bucket menunggu pemilik) | `R-05-penyisihan.md` |
| R-06 | Formula & pos alokasi SHU | A-11 | selesai teknis (T-06: pos terkonfigurasi + validasi 100%, default belum final; komposisi = keputusan RAT) | `R-06-shu.md` |
| R-07 | Penilaian kesehatan koperasi/USP | A-14 | selesai teknis (fungsi + uji + tampilan terintegrasi; ambang rasio menunggu kertas kerja Dinas) | `R-07-kesehatan.md` |
| R-08 | SIMKOPDES & laporan periodik | A-13 | selesai teknis (kalender + ekspor CSV generik + uji; skema SIMKOPDES/ODS blocked) | `R-08-simkopdes.md` |
| R-09 | Batas hukum simpan pinjam | A-06 | selesai teknis (menunggu keputusan pemilik: tertutup/terbuka, BUMDes) | `R-09-batas-simpan-pinjam.md` |
| R-10 | Retensi log & dokumen | A-15 | selesai teknis; T-09 fase B kolom log+alasan LULUS (jadwal retensi resmi menunggu pimpinan/ahli) | `R-10-retensi-log.md` |
| R-11 | Migrasi foreign key SQLite | A-04 | selesai teknis; salinan produksi 0 orphan; keputusan pemilik | `R-11-sqlite-fk.md` |

Status yang dipakai: `todo` · `riset` · `menunggu-pemilik` · `selesai` · `blocked`.

Gerbang: G-1 setelah R-01/R-02 · G-2 validasi COA · G-3 keputusan SHU · G-4 kelengkapan gelombang 3.

**G-4 (13 Des 2026):** `G-04-kelengkapan.md` — lolos sisi agen (11/11 dokumen, 13/13 uji, 0 sitasi menggantung); sisa keputusan pemilik tercatat di §4 dokumen itu.

## Fakta repo yang jadi titik awal

- COA bawaan: 64 akun (`$kepmendesa_coa`, `sistem/inti/inisialisasi.php`), dengan label mode koperasi.
- Unit usaha hanya kolom `daftar_akun.unit_usaha` (`Konsolidasi/Toko/USP`), belum ada di transaksi.
- Modul pajak: hanya `form_pajak.php` (PPh badan + setor); belum ada PPh 21/23/26/4(2), PPN, atau parameter bertanggal.
- `parameter_bunga` sudah punya pola `tanggal_efektif` — pakai pola yang sama untuk pajak.
- `PRAGMA foreign_keys=ON` sudah aktif; alat migrasi FK + uji tersedia (R-11), penerapan di produksi menunggu keputusan pemilik.
- `log_aktivitas` menyimpan nilai lama/baru sebagai teks di `keterangan` (A-15), belum sebagai kolom terpisah, tanpa `alasan`, dan tanpa rotasi/retensi.
