# R-05 · Kebijakan penyisihan piutang

Status: selesai teknis · menunggu keputusan pemilik (bucket & tarif; status KSP terdaftar)
T-05 fase A: **bucket & tarif terkonfigurasi dan teruji** (13 Des 2026). Proses jurnal lama belum dialihkan; tabel kosong = kebijakan belum ada.
Tanggal mulai / selesai: 2026-12-12 / 2026-12-12
Penanggung jawab: agen (riset dokumen) · sign-off pemilik/akuntan: belum
Menutup keputusan: A-08

## 1. Pertanyaan

- Apakah bucket umur dan tarif penyisihan piutang diatur resmi, atau kebijakan internal?
- Dasar akuntansi mana yang berlaku untuk KSP/USP: incurred loss, atau expected credit loss?
- Bagaimana perlakuan fiskalnya: apakah beban penyisihan boleh dikurangkan dari penghasilan bruto?
- Apakah bucket yang dipakai aplikasi (4 kelompok) sudah sesuai aturan dan aturan pajak?
- Apa yang kurang di kode sekarang?

## 2. Jawaban singkat

- **Dasar akuntansi: SAK EP.** Permenkop UKM 2/2024 Pasal 4 ayat (1) mewajibkan KSP/USP memakai SAK Indonesia untuk Entitas Privat; Lampiran I bagian 2.1 angka 6: penyisihan ditentukan berdasarkan **bukti objektif (incurred loss)**, individual untuk pinjaman signifikan dan kolektif untuk yang tidak signifikan. **ECL/staging PSAK 71 tidak diwajibkan** untuk KSP/USP selama bukan LJK OJK.
- **Bucket umur & tarif untuk koperasi: kebijakan internal.** Tidak ada angka wajib dalam Permenkop 2/2024 maupun Permenkop 8/2023; yang diatur hanya *caranya* (bukti objektif, individual/kolektif). Jadi aging 30/90/180 hari dan tarif 0/5/25/50% yang sekarang adalah pilihan kebijakan, bukan kewajiban — dan harus disetujui pemilik/akuntan.
- **BUMDes berbeda:** Kepmendesa 136/2022 Lampiran I huruf D angka 4 menetapkan 0,5% lancar, 10% kurang lancar, 50% diragukan, 100% macet, dengan persentase ditetapkan melalui **SK Direktur Utama**. Angka di kode sudah cocok, tetapi ditanam sebagai literal (bukan SK/config).
- **Fiskal:** pembentukan cadangan umumnya tidak boleh dikurangkan (UU PPh Pasal 9 ayat (1) huruf c), **kecuali** untuk bank dan badan usaha penyalur kredit — dan **KSP yang terdaftar/berizin termasuk** (PMK 74/2024 Pasal 3 ayat (5) huruf a). Batasnya: 0,5% lancar, 10% kurang lancar, 50% diragukan, 100% macet, dihitung **per kelompok**, setelah dikurangi agunan (kecuali lancar); wajib lampirkan daftar piutang + bukti pada SPT.
- **Konsekuensi:** penyisihan akuntansi boleh lebih tinggi dari batas fiskal, tetapi kelebihannya **tidak deductible** (koreksi fiskal positif). BUMDes (bukan KSP) tidak berhak atas cadangan fiskal — hanya penghapusan piutang nyata sesuai syarat.
- **Struktur 4 kelompok sudah tepat untuk KSP.** PMK 74/2024 Lampiran A angka 5 memang hanya memakai 4 kolektibilitas untuk KSP (tanpa "perhatian khusus"); 5 kelompok dipakai bank/LKM.

## 3. Matriks temuan

| Butir | Nilai/aturan | Status | Dasar (nomor, pasal) | Berlaku sejak | Catatan |
|---|---|---|---|---|---|
| Standar akuntansi KSP/USP | SAK Indonesia untuk Entitas Privat (SAK EP) | diatur | Permenkop UKM 2/2024 Pasal 4 ayat (1) | 2024-01-16 | SAK EP efektif 1 Jan 2025; FY2024 masih SAK ETAP |
| Metode penyisihan | bukti objektif (incurred loss), individual + kolektif | diatur | Permenkop 2/2024, Lampiran I bagian 2.1 angka 6 | 2024-01-16 | bukan ECL/staging |
| ECL / staging PSAK 71 | tidak diwajibkan untuk KSP/USP non-LJK | diatur (tidak berlaku) | Permenkop 2/2024 Pasal 4; SAK EP Bab 11–12 | 2025-01-01 | berubah bila jadi LJK OJK |
| Bucket umur & tarif (koperasi) | bebas, asal berbasis bukti objektif | kebijakan internal | — (tidak diatur) | — | butuh keputusan pemilik/akuntan |
| Tarif BUMDes | 0,5% / 10% / 50% / 100% + SK Direktur Utama | diatur | Kepmendesa PDTT 136/2022, Lampiran I huruf D angka 4 | 2022-12-02 | angka di kode cocok, tapi hardcode |
| Cadangan fiskal | tidak deductible, kecuali bank & penyalur kredit | diatur | UU PPh Pasal 9 ayat (1) huruf c | 2009-01-01 | dasar umum |
| KSP sebagai pengecualian | KSP terdaftar/berizin boleh membentuk cadangan fiskal | diatur | PMK 74/2024 Pasal 3 ayat (5) huruf a | 2024-10-18 | wajib terdaftar di Kemenkop |
| Batas fiskal KSP | 0,5% lancar; 10% kurang lancar; 50% diragukan; 100% macet | diatur | PMK 74/2024 Lampiran A angka 5 | 2024-10-18 | per kelompok; lancar tanpa potong agunan |
| Nilai agunan pengurang | 100% agunan likuid; 75% agunan lain | diatur | PMK 74/2024 Pasal 6 ayat (1) | 2024-10-18 | app belum menyimpan nilai agunan |
| Dokumen fiskal | daftar piutang tak tertagih + bukti, lampiran SPT | diatur | PMK 74/2024 Pasal 8 | 2024-10-18 | belum ada ekspor |
| Penghapusan piutang nyata | syarat tersendiri (bukan sekadar penyisihan) | diatur | UU PPh Pasal 9 ayat (1) huruf h + PMK | — | fitur belum ada |
| Klasifikasi kualitas | 4 kelompok untuk KSP; 5 untuk bank/LKM | diatur | PMK 74/2024 Pasal 5 ayat (5), Lampiran A | 2024-10-18 | app 4 bucket: sesuai KSP |

## 4. Contoh perhitungan

Saldo piutang per 31 Des 2026 dan kebijakan aplikasi (0/5/25/50):

| Kelompok | Saldo | Tarif app | Penyisihan akuntansi | Batas fiskal KSP | Dipakai fiskal |
|---|---|---|---|---|---|
| Lancar | 100.000.000 | 0% | 0 | 0,5% = 500.000 | 0 |
| Kurang lancar | 20.000.000 | 5% | 1.000.000 | 10% = 2.000.000 | 1.000.000 |
| Diragukan | 10.000.000 | 25% | 2.500.000 | 50% = 5.000.000 | 2.500.000 |
| Macet | 5.000.000 | 50% | 2.500.000 | 100% = 5.000.000 | 2.500.000 |
| **Total** | **135.000.000** | — | **6.000.000** | **12.500.000** | **6.000.000** |

Karena akuntansi (6.000.000) < batas fiskal (12.500.000) per kelompok, seluruh beban penyisihan deductible — tidak ada koreksi fiskal.

Kasus dengan agunan: pinjaman macet 5.000.000 dengan agunan non-likuid 4.000.000 → nilai agunan pengurang 75% × 4.000.000 = 3.000.000 → dasar fiskal 2.000.000 → batas 100% = 2.000.000. Penyisihan akuntansi 2.500.000 → kelebihan 500.000 **tidak deductible**; koreksi fiskal positif Rp500.000 (PPh 22% ≈ Rp110.000).

## 5. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `sistem/proses/jurnal/proses_penyisihan_piutang.php:20-32` | tarif koperasi dari pengaturan (0/5/25/50) — sesuai sebagai kebijakan; tarif BUMDes **hardcode** 0,5/10/50/100 (melanggar aturan "tanpa tarif di kode" dan melewati syarat SK Direktur Utama) | perlu uji batas bucket |
| `:77-96` | jurnal hanya dibuat bila `penyesuaian_diperlukan > 0`; bila penyisihan harus **turun** (pemulihan/pelunasan), sistem melempar "tidak ada penyesuaian" → penyisihan tidak pernah bisa dibalik | uji baru: penurunan saldo → jurnal balik |
| `:12-17` | nomor bukti `PENYISIHAN-<tahun>` unik per tahun → koreksi/reklasifikasi dalam tahun yang sama ditolak | uji koreksi |
| `:82-83` | fallback akun `5151`/`1142` tidak ada di COA (yang benar 6.1.07.01 dan 1.1.04.01). `akun_map_beban_kerugian_piutang` punya default di `database_fungsi.php:206`, `akun_map_penyisihan_piutang` **tidak** punya default → instalasi baru bisa menjurnal ke akun tak dikenal | uji instalasi bersih |
| `:34-64` | umur tunggakan dihitung dari angsuran tertua dengan asumsi pokok flat; grace period/balloon tidak diperhitungkan | dokumentasikan batasan |
| `sistem/tampilan/laporan/laporan_umur_piutang.php:7-9,44-51` | bucket sama dengan proses penyisihan (konsisten) | — |
| `sistem/tampilan/pengaturan/form_pengaturan_kebijakan.php:29` | teks "sesuai Kepmendesa 136/2022" benar; tambahkan bahwa tarif BUMDes wajib SK Direktur Utama | — |
| Model data | tidak ada nilai agunan (hanya teks di `keterangan`, `form_pinjaman.php:57`), tidak ada status hapus buku, tidak ada ekspor daftar piutang tak tertagih | — |
| COA | `1.1.04.01` penyisihan, `6.1.07.01` beban — sudah ada di `coa-final.csv` (perlu validasi G-2) | — |

**Fase A terpasang 13 Des 2026** (tanpa mengubah proses jurnal): tabel `parameter_penyisihan` (entitas, label, batas hari, tarif, tanggal efektif, dasar kebijakan/diatur) + `sistem/fungsi/penyisihan_fungsi.php` — `parameterPenyisihanBerlaku`, `bucketPenyisihanHari`, `hitungPenyisihanDariUmur` (agregasi per bucket + pembulatan), `simpanParameterPenyisihan` dengan validasi sambung/tanpa-celah/tarif 0–100. Tabel kosong → `kebijakan_belum_ada`; konfigurasi rusak → `konfigurasi_tidak_valid`. Uji: `tests/uji_penyisihan.sh` (28 pemeriksaan, LULUS). Pengalihan `proses_penyisihan_piutang.php` ke fungsi ini = langkah berikut (butuh keputusan pemilik atas bucket).

## 6. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| Bucket umur (30/90/180) dan tarif (0/5/25/50%) | pemilik + akuntan | sebelum tutup buku pertama | pakai nilai pengaturan sekarang |
| Apakah KSP terdaftar/berizin di Kemenkop (syarat cadangan fiskal) | pemilik | sebelum SPT tahunan | anggap belum → penyisihan tidak deductible |
| Kebijakan macet 50% vs 100% | pemilik + akuntan | sebelum tutup buku | 50% (status quo) |
| SK Direktur Utama untuk tarif BUMDes | Direktur BUMDes | saat mode BUMDes dipakai | pakai tarif Kepmendesa |
| Apakah perlu fitur hapus buku piutang | pemilik | setelah audit pertama | tidak ada (hanya penyisihan) |

## 7. Sumber

| ID | Judul | Nomor | Pasal | URL | Diakses | Status berlaku |
|---|---|---|---|---|---|---|
| S-16 | Permenkop UKM Kebijakan Akuntansi Koperasi | 2/2024 | 4, Lampiran I bagian 2.1 | https://peraturan.bpk.go.id/Details/308465/permenkop-ukm-no-2-tahun-2024 | 2026-12-12 | berlaku (16 Jan 2024) |
| S-17 | PMK Pembentukan Cadangan Piutang Tak Tertagih | 74/2024 | 2–8 | https://peraturan.bpk.go.id/Details/306322/pmk-no-74-tahun-2024 | 2026-12-12 | berlaku (18 Okt 2024) |
| S-18 | Lampiran PMK 74/2024 — batasan per wajib pajak (KSP angka 5) | 74/2024 | Lampiran A angka 5 | https://pajak.go.id/sites/default/files/LAMPIRAN%20PMK%2074%20TAHUN%202024.pdf | 2026-12-12 | berlaku |
| S-19 | Kepmendesa PDTT Panduan Laporan Keuangan BUMDes | 136/2022 | Lampiran I huruf D angka 4 | https://jdih.kemendesa.go.id/public/documents/1680501109__nomor__tahun_2022.pdf | 2026-12-12 | berlaku (2 Des 2022) |
| S-20 | UU PPh — Pasal 9 ayat (1) huruf c & h | 36/2008 | 9 | https://jdih.kemenkeu.go.id/api/download/FullText/2008/36TAHUN2008UU.htm | 2026-12-12 | berlaku (diubah UU 7/2021) |
| S-21 | SAK Entitas Privat — efektif 1 Januari 2025 | — | Bab 11–12 | https://web.iaiglobal.or.id/SAK-IAI/Tentang%20SAK%20Entitas%20Privat%20(EP) | 2026-12-12 | berlaku |

## 8. Terbuka / blocked

- **Batas fiskal per kelompok** dibandingkan dengan perhitungan aplikasi yang hanya membukukan total penyesuaian: untuk koreksi fiskal, aplikasi perlu menyajikan penyisihan per kelompok, bukan hanya satu angka total. Belum ada laporan itu.
- **Nilai agunan** tidak tersimpan → batas fiskal tidak bisa dihitung otomatis bila ada agunan. Status: `terbuka – perlu field agunan/penilaian`.
- **Status terdaftar KSP** menentukan boleh/tidaknya cadangan fiskal; belum ada data pemilik (K-2/K-7).
- **FY2024 vs FY2025**: transisi SAK ETAP → SAK EP; kebijakan penyisihan lintas tahun perlu satu catatan kebijakan akuntansi.
- **Penghapusan piutang** (write-off) belum ada fiturnya; syarat fiskal penghapusan berbeda dari penyisihan.
