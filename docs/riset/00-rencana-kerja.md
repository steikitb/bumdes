# Rencana Kerja Riset Eksternal (R-01 … R-11)

Status: draft v1 · 12 Desember 2026 · Basis kode: `koperasi/bumdes` @ `revisi-1`
Tujuan: menutup keputusan **A-04, A-05, A-06, A-08, A-09, A-11, A-13, A-14, A-15** dengan sumber primer yang terverifikasi, lalu menerjemahkannya menjadi perubahan kode yang dapat diuji.

---

## 0. Aturan main (berlaku untuk semua R)

1. **Sumber primer di atas ringkasan.** Urutan prioritas: peraturan.go.id / pajak.go.id / permenkop.go.id / IAI → siaran resmi → artikel konsultan. Artikel hanya untuk mencari nomor, bukan untuk dikutip sebagai dasar.
2. **Setiap klaim wajib berbentuk:** `[S: nomor peraturan, pasal, URL, diakses YYYY-MM-DD]`. Klaim tanpa sitasi berstatus `perlu verifikasi` dan tidak boleh masuk kode.
3. **Bedakan tiga status** di setiap temuan: `diatur` (mengikat), `kebijakan internal` (boleh dipilih), `keputusan RAT/pemilik` (harus diminta). Jangan mencampur ketiganya dalam satu tabel.
4. **Tidak ada tarif/ambang di kode.** Semua angka masuk tabel parameter bertanggal (`tanggal_efektif`, `dasar_hukum`), meniru pola `parameter_bunga`. UI menampilkan "berlaku sejak".
5. **Satu item = satu catatan** di `docs/riset/R-xx-*.md` + entri di `docs/riset/sumber.tsv`. Riset yang tidak menghasilkan artefak dianggap belum selesai.
6. **Ruang lingkup entitas ditetapkan lebih dulu.** Aplikasi ini dua mode (BUMDes/Koperasi) dan rezim pajak/standar akuntansinya berbeda. Default pekerjaan: **mode Koperasi**; perbedaan BUMDes dicatat sebagai catatan terpisah, bukan dicampur.
7. **Riset ≠ nasihat pajak final.** Keluaran kita adalah bahan teknis; angka final tetap ditandatangani akuntan/konsultan. Catat ini di setiap catatan pajak, bukan sebagai disclaimer di kode.
8. **Kalau sumber tidak publik** (mis. format SIMKOPDES), statusnya `blocked – harus diambil dari dinas`, bukan ditebak.

### Artefak wajib per item

| Artefak | Isi |
|---|---|
| `docs/riset/R-xx-*.md` | pertanyaan, jawaban, matriks, contoh angka, pasal, status verifikasi |
| `docs/riset/sumber.tsv` | id sumber, judul, nomor, pasal, URL, tanggal akses, status berlaku |
| `sistem/konfigurasi/*.php` atau tabel parameter | angka yang dipakai kode, bertanggal efektif |
| `tests/uji_*.sh` | uji untuk fungsi/kalkulasi yang lahir dari riset |
| baris di `docs/riset/README.md` | status: todo / riset / menunggu-pemilik / selesai / blocked |

---

## 1. Keputusan yang memblokir (harus diambil sebelum/awal riset)

| # | Keputusan | Pemilik | Memblokir | Default bila tidak dijawab |
|---|---|---|---|---|
| K-1 | Entitas target: Koperasi atau BUMDes | pemilik | R-01, R-02, R-03, R-04 | Koperasi |
| K-2 | NPWP badan, bentuk badan, tanggal berdiri | pemilik | R-01 | — (wajib) |
| K-3 | Omzet bruto 2 tahun pajak terakhir | pemilik | R-01, R-03 | — (wajib) |
| K-4 | Status PKP & apakah menerbitkan faktur | pemilik | R-03 | non-PKP |
| K-5 | Daftar pembayaran ke pihak ketiga (gaji, honor, jasa, sewa, bunga, royalti) | pemilik | R-02 | — (wajib) |
| K-6 | AD/ART + keputusan RAT tentang pos SHU | pemilik/RAT | R-06, R-09 | pakai default form (25/10/25) |
| K-7 | Apakah sudah punya akuntan/konsultan peninjau | pemilik | sign-off R-01…R-06 | tandai "belum ditinjau ahli" |

Formulir permintaan data: `docs/riset/lampiran/form-data-pemilik.md` (satu halaman, diisi sekali, dipakai R-01…R-06).

---

## 2. Urutan kerja (gelombang)

Urutan mengikuti ketergantungan: data pemilik → rezim pajak → COA → kebijakan turunan → format/kepatuhan.

| Gelombang | Item | Hari | Gerbang keluar |
|---|---|---|---|
| 0 | persiapan, form pemilik, template, index | 0,5–1 | K-1…K-5 terisi |
| 1 | R-01, R-02, R-03 | 5 | G-1: rezim & potongan disetujui → A-09 boleh diimplementasi |
| 2 | R-04, R-05, R-06 | 4,5 | G-2: COA final divalidasi ahli; G-3: pos SHU diputuskan RAT |
| 3 | R-07, R-08, R-09, R-10, R-11 | 8,5 | G-4: tiap item punya artefak + uji atau status blocked eksplisit |

Total riset ±18 hari kerja, belum termasuk implementasi. Gelombang 1 dan 3 boleh jalan paralel setelah Gelombang 0 selesai; Gelombang 2 menunggu K-6.

---

## 3. Gelombang 0 — persiapan (0,5–1 hari)

- [ ] **0.1** Tetapkan K-1 dan tulis matriks perbedaan Koperasi vs BUMDes (pajak, standar akuntansi, istilah akun). Simpan di `docs/riset/00-ruang-lingkup.md`.
- [ ] **0.2** Kirim `form-data-pemilik.md`; tenggat 3 hari. Selama menunggu, kerjakan R-11 dan R-04 (tidak butuh data pemilik).
- [ ] **0.3** Buat `docs/riset/README.md` (index status) dan `_template.md`.
- [ ] **0.4** Rancang skema `parameter_pajak` (belum migrasi):

```sql
CREATE TABLE parameter_pajak (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  jenis TEXT NOT NULL,              -- pph_badan_tarif, pph_umkm_tarif, ppn_tarif, batas_pkp, ...
  nilai REAL NOT NULL,
  satuan TEXT NOT NULL,             -- persen, rupiah
  tanggal_efektif TEXT NOT NULL,
  dasar_hukum TEXT NOT NULL,        -- nomor + pasal
  catatan TEXT,
  UNIQUE(jenis, tanggal_efektif)
);
```

- [ ] **0.5** Siapkan `sumber.tsv` dan kebiasaan menyimpan kutipan pasal (bukan PDF penuh).

---

## 4. Gelombang 1 — pajak (R-01, R-02, R-03) → A-09

### R-01 · Rezim PPh badan & PPh final koperasi (2 hari)

**Pertanyaan inti:** koperasi dengan profil K-1…K-3 masuk rezim mana; apa syarat, tarif, DPP, periode, dan tanggal berlaku untuk 2025–2026.

**Langkah**
1. Verifikasi status dan nomor: UU PPh, UU HPP, PP PPh final UMKM + aturan perubahan/peralihan, PMK terkait. Catat tanggal berlaku dan apakah masih berlaku per hari akses.
2. Tentukan ambang omzet dan konsekuensi bila dilewati (mis. masa manfaat fasilitas, kewajiban pembukuan).
3. Susun matriks: `syarat → tarif → DPP → periode → dasar hukum → berlaku sejak`.
4. Hitung 2 contoh dengan angka nyata pemilik (satu di bawah ambang, satu di atas).
5. Tentukan perilaku kode: rezim mana yang dipilih otomatis vs dipilih manual, dan bagaimana menampilkan konsekuensi bila data belum lengkap.
6. Daftar dokumen yang harus diminta (NPWP, omzet, bentuk badan, bukti lapor SPT).

**Keluaran:** `docs/riset/R-01-rezim-pph.md`; draf `sistem/konfigurasi/pajak_rezim.php` (data, bukan logika); 2 contoh perhitungan; daftar pertanyaan terbuka.

**Selesai bila:** matriks punya sitasi pasal per baris, dua contoh cocok dengan kalkulator manual, dan keputusan rezim ditandatangani pemilik (G-1).

### R-02 · Potongan PPh 21/23/26/4(2) (2 hari)

**Pertanyaan inti:** per jenis pembayaran — siapa memotong, tarif, DPP, kapan setor, jurnal utangnya; apakah PPh 21 wajib TER dan di mana tabel resminya; apakah bunga pinjaman ke bank/koperasi lain kena PPh 23/26.

**Langkah**
1. Buat daftar pembayaran dari K-5, kelompokkan: gaji, honor, jasa, sewa, bunga, royalti.
2. Untuk tiap kelompok, verifikasi: objek pemotongan, tarif, DPP, saat terutang, batas setor/lapor, pengecualian.
3. Verifikasi kewajiban TER PPh 21 dan sumber tabel resmi; tentukan cara menyimpan tabel (referensi vs unduh) dan pembaruan tahunan.
4. Verifikasi perlakuan bunga pinjaman (bank vs nonbank vs koperasi) — ini sering salah asumsi.
5. Petakan ke akun: `Utang PPh 21/23/26/4(2)`, `Beban Pajak`, `Kas/Bank`; tulis pasangan jurnal debit/kredit per skenario.
6. Tandai mana yang perlu field baru di transaksi (NPWP lawan, jenis jasa, nomor bukti potong).

**Keluaran:** `docs/riset/R-02-potongan-pph.md` berisi (a) tabel aturan, (b) tabel akun, (c) 5–7 pasangan jurnal, (d) contoh angka; plus daftar akun baru yang harus masuk COA.

**Selesai bila:** setiap skenario punya jurnal yang seimbang dan akun tujuan yang sudah ada/diusulkan; tidak ada tarif di kode.

### R-03 · PPN & administrasi (1 hari)

**Pertanyaan inti:** apakah koperasi ini kemungkinan PKP; apakah perlu PPN Masukan/Keluaran; perlakuan unit toko vs USP; field administrasi minimal (NTPN, e-Bupot, faktur).

**Langkah**
1. Verifikasi ambang PKP yang berlaku dan tanggal berlakunya.
2. Susun pohon keputusan `omzet → PKP/non-PKP → konsekuensi COA/jurnal/faktur`.
3. Verifikasi perlakuan PPN per unit (barang toko vs jasa simpan pinjam) — jangan asumsikan satu tarif untuk semua.
4. Tentukan field administrasi minimal dan di mana disimpan (tabel/kolom).
5. Catat bahwa tarif PPN berubah-ubah: wajib masuk `parameter_pajak` dengan tanggal efektif, termasuk aturan DPP bila ada.

**Keluaran:** `docs/riset/R-03-ppn.md` + rekomendasi "perlu/tidak perlu" + daftar field + konsekuensi COA.

**Selesai bila:** keputusan PKP eksplisit (K-4) dan field administrasi punya rumah data.

### Gerbang G-1
Rezim (R-01) dan tabel potongan (R-02) disetujui pemilik + akuntan. Baru setelah itu:
- migrasi `parameter_pajak`,
- kalkulator PPh + uji,
- template jurnal PPh,
- form pajak diperluas (bukan hanya PPh badan + setor).

---

## 5. Gelombang 2 — COA & kebijakan akuntansi (R-04, R-05, R-06)

### R-04 · COA & standar akuntansi koperasi (3 hari)

**Pertanyaan inti:** klasifikasi simpanan pokok/wajib/sukarela, SHU, cadangan, dana pengurus/sosial/pendidikan; format laporan yang berlaku; akun wajib yang belum ada.

**Langkah**
1. Verifikasi standar yang dipakai (SAK EP) dan pedoman akuntansi koperasi; catat pasal/paragraf.
2. Uji hipotesis klasifikasi: simpanan pokok & wajib = ekuitas; simpanan sukarela = liabilitas; SHU belum dibagi = ekuitas; cadangan/dana = ekuitas dengan pembatasan. Setiap baris diberi dasar.
3. Audit 64 akun saat ini terhadap kebutuhan: tandai `pakai`, `ganti nama`, `tambah`, `hapus`. Perhatikan akun yang masih memakai istilah BUMDes di mode koperasi.
4. Susun COA final: kode, nama, kelompok, saldo normal, unit (`Konsolidasi/Toko/USP`), apakah terkunci.
5. Susun matriks posting: transaksi → akun debit/kredit (simpanan, pinjaman, angsuran, penjualan toko, beban, SHU).
6. Buat peta migrasi 64 akun lama → COA final (kode tetap dipertahankan bila laporan historis bergantung padanya).
7. Minta validasi ahli (G-2); catat yang belum divalidasi.

**Keluaran:** `docs/riset/R-04-coa.md` + `lampiran/coa-final.csv` + `lampiran/migrasi-coa.csv` + `lampiran/migrasi-akun-lama.csv` + matriks posting.

**Selesai bila:** tidak ada akun tanpa kelompok/saldo normal; setiap transaksi inti punya pasangan akun; migrasi tidak memutus laporan historis.

### R-05 · Penyisihan piutang (1 hari)

**Langkah**
1. Cari apakah bucket umur dan tarif penyisihan diatur resmi; bila tidak, nyatakan `kebijakan internal`.
2. Tentukan dasar: tunggakan tertua vs umur pinjaman (selaraskan dengan `laporan_umur_piutang.php` yang sudah ada).
3. Susun tabel bucket + tarif + status (`diatur`/`kebijakan`) + alasan.
4. Tentukan konfigurasi: tabel parameter atau pengaturan, dengan tanggal efektif bila tarif bisa berubah.

**Keluaran:** `docs/riset/R-05-penyisihan.md` + tabel bucket siap dipakai fungsi.

### R-06 · Alokasi SHU (0,5 hari)

**Langkah**
1. Verifikasi apakah komposisi pos SHU diatur atau sepenuhnya keputusan RAT/AD.
2. Bandingkan dengan form saat ini (cadangan 25%, dana pengurus 10%, dana sosial 25%, sisanya jasa anggota) — tandai mana default aman.
3. Daftar keputusan yang harus diambil RAT: pos, persentase, dasar jasa anggota (simpanan vs pinjaman vs transaksi).
4. Tentukan validasi: total 100%, pembulatan, anggota nonaktif/keluar.

**Keluaran:** `docs/riset/R-06-shu.md` + daftar pos default + daftar keputusan RAT.

### Gerbang G-2/G-3
COA divalidasi ahli; pos SHU diputuskan RAT. Baru setelah itu migrasi COA dan perubahan form SHU.

---

## 6. Gelombang 3 — format & kepatuhan (R-07 … R-11)

### R-07 · Penilaian kesehatan koperasi/USP (3 hari)

- Verifikasi pedoman terbaru: aspek, indikator, bobot, rumus, ambang kategori; apakah ada versi khusus USP.
- Bila pedoman tidak publik/berubah-ubah: pertahankan label "analisis internal" dan catat sumber yang dipakai.
- Keluaran: tabel `indikator → rumus → bobot → ambang` + data yang dibutuhkan + 1 contoh perhitungan, siap jadi fungsi PHP.
- Uji: fungsi skor vs contoh manual.

### R-08 · SIMKOPDES & laporan periodik (2 hari)

- Verifikasi format ekspor resmi (field, struktur file, periode), format laporan semesteran USP, formulir perkembangan triwulanan.
- Bila format tidak publik: `blocked – minta ke dinas`; sementara buat ekspor CSV generik + catatan pemetaan.
- Keluaran: spesifikasi field + contoh file/PDF formulir + kalender pelaporan (tenggat, penerima).

### R-09 · Batas hukum simpan pinjam (1 hari)

- Verifikasi apakah batas bunga pinjaman (24%) dan imbalan simpanan (9%) diatur atau kebijakan; kutip pasal bila diatur.
- Verifikasi aturan layanan nonanggota dan penyelesaian kewajiban anggota keluar.
- Keluaran: tabel `diatur vs kebijakan` + rekomendasi default + teks peringatan UI.
- Jika hasilnya "kebijakan": parameter tetap bisa diubah, tetapi UI menyatakan bahwa itu keputusan koperasi, bukan batas hukum.

### R-10 · Retensi log & dokumen (0,5 hari)

- Verifikasi kewajiban retensi (pajak, koperasi, audit) dan siapa yang boleh mengakses.
- Bandingkan dengan `log_aktivitas` saat ini (belum menyimpan nilai lama/baru dan alasan).
- Keluaran: kebijakan retensi default + field minimal log: pelaku, waktu, objek, aksi, nilai lama, nilai baru, alasan, IP.
- Tentukan mana yang tidak boleh dihapus (jejak audit) dan bagaimana rotasi/arsip.

### R-11 · Migrasi foreign key SQLite (2 hari)

- Verifikasi pola resmi: `PRAGMA foreign_keys=ON` per koneksi, rebuild tabel 12 langkah, aturan `ON DELETE/UPDATE` per relasi.
- Inventaris 23 relasi logis yang sudah diperiksa `Integritas Relasi Data`; tentukan aksi per relasi (`RESTRICT` default, `CASCADE` hanya untuk anak murni).
- Bersihkan orphan yang ada sebelum constraint dipasang; ukur jumlahnya dulu.
- Uji: skrip yang membuat basis data uji, menjalankan migrasi, lalu memeriksa `PRAGMA foreign_key_check`.
- Dampak backup/restore: pastikan urutan restore tidak melanggar FK; uji restore.
- Keluaran: `docs/riset/R-11-sqlite-fk.md` + `tests/uji_fk.sh` (bukan keputusan "pakai FK atau tidak" — itu tetap keputusan pemilik setelah melihat risiko).

---

## 7. Setelah riset: backlog implementasi

| ID | Pekerjaan | Dari | Uji |
|---|---|---|---|
| T-01 | tabel `parameter_pajak` + kalkulator rezim | R-01 | uji kalkulator vs 2 contoh |
| T-02 | template jurnal PPh 21/23/26/4(2) + akun utang | R-02 | uji jurnal seimbang |
| T-03 | akun & field PPN + faktur/NTPN | R-03 | uji validasi field |
| T-04 | migrasi COA 64 → final | R-04 | uji laporan historis tetap sama |
| T-05 | bucket penyisihan terkonfigurasi | R-05 | uji batas bucket |
| T-06 | pos SHU terkonfigurasi + validasi 100% | R-06 | uji alokasi & pembulatan |
| T-07 | fungsi skor kesehatan | R-07 | uji contoh manual |
| T-08 | ekspor SIMKOPDES/laporan | R-08 | uji struktur file |
| T-09 | perluasan `log_aktivitas` (before/after/alasan) | R-10 | uji jejak audit |
| T-10 | migrasi FK + pembersihan orphan | R-11 | `uji_fk.sh` + restore |

Urutan eksekusi: T-01 → T-02 → T-03 (satu rangkaian pajak), lalu T-04 → T-05 → T-06, lalu T-09 → T-10, lalu T-07/T-08.

---

## 8. Risiko & jebakan

| Risiko | Mitigasi |
|---|---|
| Nomor/tahun peraturan salah atau sudah dicabut | verifikasi di sumber primer + kolom "status berlaku" + tanggal akses |
| Tarif berubah di tengah tahun (PPN, PPh) | tabel parameter bertanggal; larang hardcode; uji dengan dua tanggal |
| Mencampur rezim BUMDes & Koperasi | K-1 dikunci; matriks perbedaan ditulis sebelum R-01 |
| Format SIMKOPDES tidak publik | status `blocked`, minta ke dinas; jangan mengarang field |
| "Validasi ahli" tidak tersedia | tandai `selesai teknis; validasi ahli belum`, seperti A-05 sekarang |
| Riset berhenti jadi dokumen | definisi selesai = catatan + konfigurasi + uji + baris index |
| Perubahan COA memutus laporan lama | pertahankan kode akun; migrasi nama saja bila perlu; uji laporan sebelum/sesudah |

---

## 9. Peta artefak

```
docs/riset/
  README.md                  index status R-01…R-11
  00-rencana-kerja.md        dokumen ini
  00-ruang-lingkup.md        Koperasi vs BUMDes (K-1)
  _template.md               template catatan riset
  sumber.tsv                 daftar sumber + status verifikasi
  lampiran/
    form-data-pemilik.md
    coa-final.csv            (R-04)
    migrasi-coa.csv          (R-04)
    migrasi-akun-lama.csv    (R-04)
  R-01-rezim-pph.md
  R-02-potongan-pph.md
  R-03-ppn.md
  R-04-coa.md
  R-05-penyisihan.md
  R-06-shu.md
  R-07-kesehatan.md
  R-08-simkopdes.md
  R-09-batas-simpan-pinjam.md
  R-10-retensi-log.md
  R-11-sqlite-fk.md
```

---

## 10. Definisi selesai (per item)

1. Pertanyaan dijawab eksplisit, bukan diringkas jadi "tergantung".
2. Setiap klaim mengikat punya sitasi nomor + pasal + tanggal akses.
3. Ada dampak kode yang konkret (akun, tabel, field, fungsi) atau pernyataan "tidak ada dampak".
4. Ada uji atau contoh angka yang bisa dihitung ulang.
5. Keputusan yang bukan milik kita dicatat sebagai keputusan pemilik/RAT, bukan diputuskan diam-diam.
6. Baris index diperbarui; bila blocked, alasannya satu kalimat yang bisa ditindaklanjuti.
