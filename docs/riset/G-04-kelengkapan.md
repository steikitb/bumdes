# G-4 · Kelengkapan Artefak & Uji (Gelombang 3)

Status: **pemeriksaan sisi agen selesai — G-4 lolos menurut definisi rencana; sisa keputusan pemilik di §5**
Tanggal: 13 Desember 2026 · Basis: `koperasi/bumdes` @ `revisi-1`
Definisi gerbang: `00-rencana-kerja.md` §2 — "tiap item punya artefak + uji atau status blocked eksplisit".

## 1. Metode (dapat diulang)

- **Uji:** `for f in tests/uji_*.sh; do bash "$f"; done` → 13/13 LULUS (13 Des 2026; +1 uji label COA `uji_coa_label_koperasi.sh`).
- **Sintaks:** `php -l` pada `sistem/konfigurasi/pajak_rezim.php`, `sistem/konfigurasi/ppn.php`, `sistem/fungsi/pajak_fungsi.php` → bersih.
- **Rujukan berkas:** setiap path `*.php|sh|csv|tsv|md` di `docs/riset/R-*.md` dicek keberadaannya — 56 path unik, 1 pengecualian sah (`tests/uji_ppn.sh` = artefak T-03, belum boleh dibuat sebelum G-1).
- **Sitasi:** setiap `[S-…]` harus ada di `sumber.tsv` atau tabel sumber dokumennya — 0 menggantung; `sumber.tsv` berisi 67 sumber.
- **Index:** `docs/riset/README.md` memuat R-01..R-11 dengan status dan berkas.

## 2. Matriks kelengkapan

| R | Menutup | Dokumen | Sumber | Dampak kode | Uji | Status keluar |
|---|---|---|---|---|---|---|
| R-01 | A-09 | `R-01-rezim-pph.md` | §7 | `pajak_rezim.php`; `pajak_fungsi.php` (draf T-01, belum UI/posting) | `uji_pajak_rezim.sh` (47 pemeriksaan) | selesai teknis; K-2/K-3 + G-1 |
| R-02 | A-09 | `R-02-potongan-pph.md` | §7 | belum ada kode (matriks + usul akun) | belum — T-02 di belakang G-1 | menunggu K-5 + data pegawai |
| R-03 | A-09 | `R-03-ppn.md` | §7 | `ppn.php` (parameter bertanggal) | `uji_pajak_rezim.sh` (tarif/batas PKP); `uji_ppn.sh` = artefak T-03 | menunggu K-3/K-4 + G-1 |
| R-04 | A-05 | `R-04-coa.md` | §6 | belum diubah (T-04 menunggu G-2); lampiran audit + `g2-usulan.csv` | `uji_perlengkapan.sh` (COA lengkap); `uji_coa_label_koperasi.sh` (label Koperasi + 19 akun lama) | riset; keputusan G-2 |
| R-05 | A-08 | `R-05-penyisihan.md` | §7 | belum ada kode (T-05) | — (T-05) | menunggu bucket/tarif + status KSP |
| R-06 | A-11 | `R-06-shu.md` | §7 | belum ada kode (T-06) | — (T-06) | keputusan RAT (G-3) |
| R-07 | A-14 | `R-07-kesehatan.md` | §7 | `kesehatan_fungsi.php` | `uji_kesehatan.sh` | selesai teknis; tampilan belum; ambang blocked (dinas) |
| R-08 | A-13 | `R-08-simkopdes.md` | §7 | `ekspor_simkopdes.php` + kalender laporan | `uji_simkopdes.sh` | selesai teknis; skema resmi blocked |
| R-09 | A-06 | `R-09-batas-simpan-pinjam.md` | §7 | `parameter_bunga_fungsi.php` (nilai tidak berubah) | `uji_parameter_bunga.sh` | selesai riset; guard plafon = keputusan pemilik |
| R-10 | A-15 | `R-10-retensi-log.md` | §7 | `log_aktivitas` nilai lama/baru (A-15) | `uji_jejak_audit.sh` | selesai teknis; jadwal retensi blocked (pimpinan/ahli) |
| R-11 | A-04 | `R-11-sqlite-fk.md` | §7 | `migrasi_fk_sqlite.php`; `resetDatabaseTransaksi()` | `uji_fk.sh`, `uji_reset_fk.sh`, uji salinan produksi | selesai teknis; penerapan produksi = pemilik |

## 3. Ringkasan

- 11/11 dokumen R ada, semuanya bertemplat lengkap (§Dampak kode, §Sumber, §Keputusan, §Terbuka/blocked).
- 7 uji terhubung langsung ke item R (R-01/R-03, R-07, R-08, R-09, R-10, R-11); 5 uji regresi lintas keputusan (A-04, A-06, A-07, A-15) ikut LULUS.
- Item tanpa kode (R-02, R-04, R-05, R-06) bukan kelalaian: T-02..T-06 memang di belakang G-1/G-2/G-3 dan dicatat `blocked eksplisit` di dokumen masing-masing.

## 4. Blocker eksplisit (bukan pekerjaan agen)

| Gerbang/butir | Menahan | Pemilik | Default selama menunggu |
|---|---|---|---|
| K-1..K-7 | R-01..R-06 (data entitas, NPWP, omzet, PKP, pembayaran, AD/ART+RAT, peninjau ahli) | pemilik/akuntan | mode Koperasi; data belum lengkap → tampil simulasi, jangan posting |
| G-1 | T-02/T-03 (potongan PPh, PPN) | pemilik + akuntan | parameter & kalkulator draf, tanpa UI/posting |
| G-2 | T-04 (migrasi COA) | ahli akuntansi | COA tidak diubah; `g2-usulan.csv` siap |
| G-3 | T-06 (pos SHU) | RAT | komposisi default form (25/10/25), ditandai belum final |
| R-11 produksi | penerapan FK di DB nyata | pemilik | alat + uji salinan siap; produksi belum disentuh |

## 5. Risiko terbuka (bukan blocker G-4)

1. **R-09:** `simpanParameterBunga()` menerima 0–100% (`sistem/fungsi/parameter_bunga_fungsi.php:36`); plafon 24%/9% belum dipaksa pada jalur simpan, padahal dokumen menyebut 30% "tidak sah". Keputusan validasi = pemilik (R-09 §6), jangan diubah tanpa itu.
2. **R-07:** `laporan_tingkat_kesehatan.php` masih memakai skor internal BUMDes, belum memanggil fungsi resmi; ambang rasio Juknis 15/2021 masih blocked.
3. **R-04:** `lampiran/coa-audit.csv` tidak punya skrip pembangkit di repo; angka dapat diaudit ulang dari kolom CSV, tetapi regenerasi butuh skrip baru. Koreksi 13 Des: 19 akun lama (`$ganti_nama_akun`) tetap beristilah Pendiri/Masyarakat/Bagi Hasil; artefak `migrasi-akun-lama.csv` + usulan G2-11 ditambahkan, dan tabrakan kode `2.1.05.02` dengan G2-08 dicatat (lihat `R-04-coa.md` §2/§5a).
4. **R-10:** nilai lama/baru tersimpan sebagai teks di `log_aktivitas.keterangan`, bukan kolom; rotasi/retensi belum ada.
5. **R-11:** pilihan tolak-hapus untuk `hapus_kategori_beban` (guard + alert) dipakai; `SET NULL` tinggal fallback FK.

## 6. Kesimpulan

G-4 **lolos dari sisi agen**: setiap R punya dokumen + sumber bersitasi + dampak kode (atau alasan eksplisit belum ada kode) + uji/status blocked. Tidak ada sitasi menggantung, tidak ada uji merah, tidak ada rujukan berkas hilang selain artefak T-03 yang memang bergerbang. Pekerjaan berikutnya sepenuhnya milik pemilik: isi `lampiran/form-data-pemilik.md` → G-1 → G-2 → G-3, lalu T-02..T-06.
