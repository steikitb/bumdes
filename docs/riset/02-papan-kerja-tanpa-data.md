# Papan Kerja — Implementasi Tanpa Data Pemilik

Status: aktif · 13 Desember 2026 · Basis: `koperasi/bumdes` @ `revisi-1`
Tujuan: memajukan implementasi yang **tidak bergantung pada K-1..K-7**, dengan pola *mekanisme dulu, nilai menyusul*: fitur dibangun off-by-default, angka hanya dari tabel parameter bertanggal, uji lengkap, aktivasi menunggu data/persetujuan.
Rujukan: `00-rencana-kerja.md` (T-01..T-10), `G-04-kelengkapan.md`, tiap `R-xx` §Dampak kode.

## Aturan kerja

1. Satu kartu = satu sesi. **Klaim berkas** sebelum edit (`kb_file_claim`) karena `sistem/inti/inisialisasi.php` dipakai bersama; selesaikan migrasi + uji dalam satu klaim.
2. Tidak ada tarif/ambang di logika. Semua angka dari `parameter_pajak`/tabel parameter bertanggal atau file `sistem/konfigurasi/*.php` (data + `dasar_hukum`).
3. Posting jurnal **tidak** termasuk fase A. Akun baru menunggu G-2.
4. Selesai bila: `php -l` bersih, uji baru hijau, 12 uji lama tetap hijau, baris `docs/riset/README.md` + node KB diperbarui.
5. Data pemilik masuk tanpa ubah kode: isian tabel parameter, `pengaturan`, atau `parameter_pajak`.

## Kartu kerja

### B-1 · T-02 fase A — **SELESAI 13 Des 2026**: mesin potongan PPh (21 TER / 23 / 26 / 4(2))

- **Lingkup:** tabel `tarif_ter_pph21` + `bukti_potong`; fungsi hitung TER (lookup kategori+rentang+tanggal), PPh 23 (2% jasa/sewa, 15% bunga-royalti, 2× tanpa NPWP, 0% bank), PPh 4(2) sewa 10% dan bunga simpanan 0/10% (batas Rp240.000), PPh 26 20%; validasi + simpan/daftar bukti potong. Semua tarif dari `parameter_pajak` (dasar hukum per baris); tabel TER resmi = data, kosong = status `data_belum_lengkap`.
- **Fase B (nanti):** posting jurnal ke akun Utang PPh 21/23/26/4(2) — butuh G-2 (akun baru) + G-1 (matriks disetujui).
- **Berkas:** `sistem/konfigurasi/potongan_pph.php` (baru), `sistem/fungsi/potongan_fungsi.php` (baru), `sistem/inti/inisialisasi.php` (+2 tabel + seed), `tests/uji_potongan_pph.sh` (baru), `tests/uji_pajak_rezim.sh` (jumlah seed).
- **Uji:** 10+ pemeriksaan: TER per rentang & tanggal, contoh R-02 §4 (THR 20.080.000 → 1.807.200; katering 10 jt → 200.000/400.000; sewa 55 jt → 5.500.000; bunga 240.000 → 0 & 245.000 → 24.500), bukti wajib saat 0%, validasi field, roundtrip bukti potong, data belum lengkap → tidak memotong.
- **Selesai bila:** uji hijau; `grep` membuktikan tidak ada angka tarif di `potongan_fungsi.php`.
- **Hasil 13 Des:** `tests/uji_potongan_pph.sh` 32 pemeriksaan LULUS; 14/14 uji suite hijau; parameter seed 25 baris (23 jenis), `uji_pajak_rezim.sh` disesuaikan. Tabel TER/Pasal 17 sengaja kosong (data resmi menyusul).

### B-2 · T-03 fase A — **SELESAI 13 Des 2026**: mesin PPN + field administrasi

- **Lingkup:** fungsi hitung PPN Keluaran (tarif + DPP 11/12 dari `parameter_pajak`), gerbang batas PKP, kode faktur per jenis penyerahan (toko 04, sembako/USP 08 = data), validasi field (NPWP lawan, masa, NTPN, nomor faktur), tabel `faktur_pajak`. PPN Masukan dicatat `blocked` (akun belum ada).
- **Fase B:** posting + akun PPN Masukan (G-2), ekspor rekap.
- **Berkas:** `sistem/fungsi/ppn_fungsi.php`, `sistem/inti/inisialisasi.php` (+1 tabel), `tests/uji_ppn.sh` (artefak yang selama ini dirujuk R-03), `sistem/konfigurasi/ppn.php` (kode faktur).
- **Uji:** tarif efektif 11% untuk 10 jt → 1.100.000 (DPP 11/12 × 12%), ambang 4,8 M, kode faktur, field wajib, PPN Masukan → blocked.
- **Selesai bila:** uji hijau; tarif hanya dari parameter.
- **Hasil 13 Des:** `tests/uji_ppn.sh` 38 pemeriksaan LULUS; 3 tabel (`faktur_pajak`, `ppn_masukan`, `rekap_ppn_masa`); PPN Masukan `blocked` sampai G-2; suite 16/16 hijau.

### B-3 · T-05 — **SELESAI 13 Des 2026**: bucket penyisihan piutang terkonfigurasi

- **Lingkup:** tabel `parameter_penyisihan` (bucket, batas bawah/atas hari, tarif persen, tanggal efektif, dasar: kebijakan/RAT), fungsi hitung penyisihan dari umur tunggakan, default kosong → menolak hitung dengan status `kebijakan_belum_ada`; tidak menyentuh akun.
- **Berkas:** `sistem/fungsi/penyisihan_fungsi.php` (baru), `sistem/inti/inisialisasi.php` (+1 tabel), `tests/uji_penyisihan.sh` (baru).
- **Uji:** batas bucket (inklusif/eksklusif), tarif dari tabel, tanggal efektif, total = Σ per bucket, tabel kosong → status.
- **Selesai bila:** uji hijau; tidak ada tarif di kode.
- **Hasil 13 Des:** `tests/uji_penyisihan.sh` 28 pemeriksaan LULUS; tabel `parameter_penyisihan`; tabel kosong/konfigurasi rusak ditolak eksplisit; suite 17/17 hijau. Pengalihan proses jurnal lama belum (butuh keputusan bucket).

### B-4 · T-06 — **SELESAI 13 Des 2026**: pos SHU terkonfigurasi + validasi 100%

- **Lingkup:** tabel `pos_shu` (nama, persen, urutan, dasar: RAT/tanggal, tanda `final`), fungsi alokasi dengan pembulatan sisa ke pos terakhir, validasi total 100 ± 0,01; default 25/10/25/40 ditandai `final=0` sampai G-3; tidak mengubah `histori_shu`.
- **Berkas:** `sistem/fungsi/shu_fungsi.php` (baru), `sistem/inti/inisialisasi.php` (+1 tabel), `tests/uji_shu.sh` (baru).
- **Uji:** total 100 valid / 99,99 gagal, pembulatan tidak menghilangkan rupiah, pos tambahan, default belum final.
- **Selesai bila:** uji hijau; default tidak diklaim final.
- **Status: SELESAI 13 Des 2026** — `tests/uji_shu.sh` LULUS. `toleransi_total` dipakai 0,005 (bukan 0,01) supaya 99,99% benar-benar ditolak sesuai kartu. `form_tutup_buku.php` belum dialihkan ke `pos_shu` (menunggu G-3).

### B-5 · T-07 fase B — Integrasi tampilan kesehatan

- **Lingkup:** `laporan_tingkat_kesehatan.php` memanggil `kesehatan_fungsi.php` untuk mode Koperasi, menampilkan instrumen + sumber + label "analisis internal"; mode BUMDes tetap skor lama.
- **Berkas:** `sistem/tampilan/laporan/laporan_tingkat_kesehatan.php`, `tests/uji_kesehatan_tampilan.sh` (baru).
- **Uji:** halaman 200 untuk admin, memuat nama fungsi resmi, tidak ada fatal; mode BUMDes tidak berubah.
- **Selesai bila:** uji hijau; catatan ambang `blocked` tetap tampil.
- **Status: SELESAI 13 Des 2026** — `tests/uji_kesehatan_tampilan.sh` LULUS (koperasi: instrumen + sumber + label "bukan penilaian resmi"; hitung semua nilai 4 = 100; submit tidak lengkap ditolak; BUMDes tetap skor lama). Dokumentasi: `R-07-kesehatan.md` §7.

### B-6 · T-09 fase B — **SELESAI 13 Des 2026**: kolom log terpisah + alasan

- **Lingkup:** ALTER `log_aktivitas` (`objek_tabel`, `objek_id`, `nilai_lama`, `nilai_baru`, `alasan`), `catatLogPerubahan()` mengisi kolom + tetap menulis `keterangan` (kompatibilitas), field alasan pada form pembatalan.
- **Berkas:** `sistem/inti/inisialisasi.php`, `sistem/fungsi/database_fungsi.php`, `sistem/tampilan/jurnal/…` (form alasan), `tests/uji_jejak_audit.sh` (perluas).
- **Uji:** perubahan master mengisi 5 kolom; JSON lama tetap ada; uji audit lama tetap hijau.
- **Selesai bila:** uji hijau; tidak ada kolom wajib baru yang memutus kode lama.
- **Hasil 13 Des:** ALTER 5 kolom idempoten; `catatLog()` menerima detail; `catatLogPerubahan()` menulis JSON ke kolom + keterangan; modal konfirmasi punya isian alasan; 4 alur pembatalan meneruskan alasan. `uji_jejak_audit.sh` +6 cek; suite 18/18.

## Kecil, tidak perlu kartu

- **T-08:** tombol "Ekspor SIMKOPDES" memanggil `ekspor_simkopdes.php` (setelah B-2 selesai).
- **T-10:** jalankan `migrasi_fk_sqlite.php --terapkan` pada salinan produksi terbaru, arsipkan hasil.

## Konflik berkas

| Berkas bersama | Kartu |
|---|---|
| `sistem/inti/inisialisasi.php` | B-1, B-2, B-3, B-4, B-6 — serialkan, klaim berkas |
| `tests/uji_pajak_rezim.sh` | B-1 (jumlah seed parameter) |
| `docs/riset/README.md` + node KB | semua — satu baris per kartu |

## Urutan anjuran

B-1 → B-2 → B-3 → B-4 → B-6 → B-5. Alasan: B-1/B-2 menyelesaikan klaster pajak yang paling menahan A-09; B-3/B-4 menuntaskan kebijakan akuntansi yang bisa dikonfigurasi; B-6 memperkuat audit; B-5 kosmetik-teknis.
