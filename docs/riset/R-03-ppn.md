# R-03 · PPN & Kewajiban Administratif

Status: **riset selesai teknis — pohon keputusan & field siap; keputusan PKP menunggu K-3/K-4 dan G-1**
T-03 fase A: **mesin PPN + administrasi terpasang dan teruji** (13 Des 2026). Posting jurnal & PPN Masukan menunggu G-2; aktivasi menunggu K-3/K-4 + G-1.
Tanggal mulai: 12 Desember 2026 · Tanggal riset: 12 Desember 2026
Penanggung jawab: agen (teknis) · Peninjau: belum ada akuntan/konsultan
Menutup keputusan: A-09

> Sumber primer diverifikasi 2026-12-12 (lihat §8). Dokumen ini bahan teknis, bukan nasihat pajak final. Keputusan PKP dan tarif final tetap ditandatangani pemilik/akuntan.

## 1. Pertanyaan

- Apakah koperasi ini kemungkinan PKP; kapan kewajiban itu muncul?
- Apa konsekuensi PPN untuk unit **toko** dan unit **USP**?
- Bagaimana perlakuan PPN atas penjualan barang, jasa simpan pinjam, bunga, biaya administrasi, dan pembelian?
- Field administrasi minimal apa yang harus disimpan (faktur, NTPN, e-Bupot, SPT Masa)?
- Apa dampak ke COA, jurnal, dan struktur data yang sudah ada?

## 2. Jawaban singkat

- **Ambang PKP Rp4,8 miliar** per tahun buku. Pengusaha yang peredaran bruto/penerimaan brutonya **melewati** ambang wajib dikukuhkan sebagai PKP (PMK 197/PMK.03/2013 Pasal 1 dan 4; PMK 164/2023 Pasal 17). Bagi UMKM, batas waktu pendaftaran dilonggarkan sampai **akhir tahun buku** saat ambang dilewati; kewajiban memungut PPN baru mulai **Masa Pajak pertama tahun buku berikutnya** (PMK 164/2023 Pasal 17 ayat (3) dan Pasal 18).
- **PKP melekat pada NPWP badan, bukan pada unit.** Satu koperasi = satu NPWP = satu status PKP untuk seluruh unit (toko + USP), kecuali unit/branch punya NPWP sendiri (K-1d). Karena itu, bila koperasi melewati ambang, seluruh penyerahan berada dalam administrasi PKP; yang berbeda adalah **perlakuan PPN per jenis penyerahan**, bukan status PKP per unit.
- **Tarif formal 12%; untuk BKP/JKP non-mewah DPP = 11/12 dari harga jual/penggantian/nilai impor, sehingga beban efektif 11%** (PMK 131/2024 Pasal 2–3; PMK 11/2025). Barang mewah yang dikenai PPnBM memakai 12% dari harga penuh. Ekspor 0%.
- **Toko:** penyerahan BKP umumnya terutang PPN efektif 11% (faktur kode 04). Barang kebutuhan pokok tertentu dalam Lampiran PP 49/2022 (beras, gabah, jagung, sagu, kedelai, garam, daging, telur, susu, buah, sayur) **dibebaskan** PPN (faktur kode 08); PPN masukan terkait barang bebas itu **tidak dapat dikreditkan**.
- **USP:** jasa keuangan—menghimpun dana, meminjamkan dana, pembiayaan, penyaluran pinjaman, penjaminan—adalah JKP yang **PPN-nya dibebaskan** (PP 49/2022 Pasal 10 huruf d dan Pasal 14; UU 7/2021 Pasal 16B). Bila koperasi PKP, penyerahan jasa keuangan tetap dibuatkan faktur pajak kode 08 dan dilaporkan di SPT Masa PPN; PPN terutang nihil. Bunga pinjaman, bunga simpanan, dan provisi/administrasi yang merupakan bagian jasa keuangan mengikuti perlakuan ini; **biaya yang berdiri sendiri** (mis. penjualan ATK, jasa lain) harus dipetakan terpisah.
- **PPN Masukan** hanya dapat dikreditkan untuk perolehan yang berhubungan dengan penyerahan terutang (toko). PPN Masukan untuk penyerahan yang dibebaskan (USP, sembako) **tidak dapat dikreditkan** (UU 7/2021 Pasal 16B ayat (3)). Bila penggunaan campuran, gunakan pedoman pengkreditan PM proporsional (PMK 186/PMK.03/2022) dan hitung kembali berdasarkan realisasi.
- **Rekomendasi teknis:** jangan aktifkan modul PPN sebelum K-4. Jika K-4 = non-PKP dan omzet ≤4,8 M → tidak memungut PPN, tetapi siapkan skema. Jika omzet >4,8 M atau K-4 = PKP → wajib; implementasi T-03. Aplikasi desktop tidak terhubung langsung ke Coretax; sediakan ekspor rekap/faktur dan input NTPN manual, jangan mengklaim e-Faktur otomatis.

## 3. Matriks temuan

| Butir | Nilai/aturan | Status | Dasar (nomor, pasal) | Berlaku sejak | Catatan |
|---|---|---|---|---|---|
| Ambang PKP | Peredaran/penerimaan bruto > Rp4.800.000.000 per tahun buku | diatur | PMK 197/PMK.03/2013 Pasal 1 ayat (1), Pasal 4 ayat (1) [S-107] | 1 Jan 2014 | Dihitung kumulatif tahun berjalan |
| Batas waktu pendaftaran PKP | Paling lambat akhir tahun buku saat ambang dilewati | diatur | PMK 164/2023 Pasal 17 ayat (3) [S-106] | 29 Des 2023 | Relaksasi dari aturan lama “akhir bulan berikutnya” |
| Mulai kewajiban PPN | Masa Pajak pertama tahun buku berikutnya | diatur | PMK 164/2023 Pasal 18 ayat (1) [S-106] | 29 Des 2023 | Kecuali memilih mulai lebih awal |
| Pendaftaran sukarela | Pengusaha kecil boleh memilih dikukuhkan sebagai PKP | diatur | UU PPN Pasal 3A ayat (1); PMK 164/2023 Pasal 20 [S-103, S-106] | — | Bisa mulai lebih awal bila menghendaki |
| Tarif PPN | 12% formal | diatur | PMK 131/2024 Pasal 2–3 [S-109] | 1 Jan 2025 | Berlaku 2026; belum ada perubahan |
| DPP non-mewah | Nilai lain 11/12 dari harga jual/penggantian/nilai impor | diatur | PMK 131/2024 Pasal 3 ayat (3); PMK 11/2025 [S-109, S-110] | 1 Jan 2025 | Efektif 11% |
| Barang mewah | 12% dari harga jual/nilai impor | diatur | PMK 131/2024 Pasal 2 ayat (2)–(3) [S-109] | 1 Jan 2025 | Hanya BKP yang dikenai PPnBM |
| Barang kebutuhan pokok | Dibebaskan PPN untuk jenis tertentu | diatur | PP 49/2022 Pasal 6–7 dan Lampiran [S-111] | 12 Des 2022 | Perlu mapping produk ke Lampiran |
| Jasa keuangan | JKP yang PPN-nya dibebaskan | diatur | PP 49/2022 Pasal 10 huruf d, Pasal 14; UU 7/2021 Pasal 16B [S-103, S-111] | 12 Des 2022 | USP termasuk |
| PPN Masukan atas penyerahan bebas | Tidak dapat dikreditkan | diatur | UU 7/2021 Pasal 16B ayat (3); PMK 186/2022 [S-103, S-112] | — | Capitalize/expense sesuai kebijakan akuntansi |
| PPN Masukan campuran | Dihitung dengan pedoman proporsional; dihitung kembali berdasarkan realisasi | diatur | PMK 186/PMK.03/2022 Pasal 2–5 [S-112] | 12 Des 2022 | Masa manfaat 1/4/10 tahun |
| Kode faktur DPP nilai lain | Kode 04 | diatur | PER-1/PJ/2025; PER-11/PJ/2025 [S-113, S-114] | 2025 | Untuk non-mewah |
| Kode faktur dibebaskan | Kode 08 | diatur | PER-1/PJ/2025; PER-11/PJ/2025 [S-113, S-114] | 2025 | Untuk sembako dan jasa keuangan |
| Upload e-Faktur | Paling lambat tanggal 20 bulan berikutnya | diatur | PER-11/PJ/2025 Pasal 44 [S-113] | 22 Mei 2025 | Faktur terlambat masuk SPT pembetulan |
| Setor/lapor PPN | Akhir bulan berikutnya | diatur | PMK 81/2024 s.t.d.d PMK 1/2026; Coretaxpedia [S-115, S-116] | 2025 | SPT Masa PPN wajib walau nihil |
| NTPN | Bukti penerimaan negara atas pembayaran | diatur | PMK 81/2024 Pasal 101–102 [S-115] | 2025 | Simpan nomor + tanggal + masa |
| e-Bupot Unifikasi | Untuk PPh 23/26/4(2), **bukan** PPN | diatur | PMK 81/2024; lihat R-02 [S-115] | 2025 | Jangan campur dengan faktur PPN |
| Status PKP per entitas | Satu NPWP badan; unit hanya dimensi akuntansi | diatur/kesimpulan | UU PPN Pasal 3A; K-1d [S-103] | — | Kecuali unit punya NPWP sendiri |
| Anggota vs non-anggota | Tidak ada pengecualian PPN karena status anggota | diatur | UU PPN Pasal 4 ayat (1) [S-103] | — | Perlakuan sama |
| Diskon/retur | Mengurangi DPP/PPN sesuai dokumen | perlu uji | UU PPN; praktik faktur [S-103, S-113] | — | Uji dengan retur penjualan/pembelian |
| Provisi/administrasi USP | Bagian jasa keuangan → dibebaskan | perlu verifikasi | PP 49/2022 Pasal 14 [S-111] | — | Bila berdiri sendiri, bisa terutang; tanya KPP |
| PPN Masukan non-PKP | Tidak dapat dikreditkan; jadi harga perolehan/biaya | kebijakan akuntansi | UU PPN Pasal 9; praktik [S-103] | — | Konfirmasi akuntan |
| Parameter tarif | Wajib tabel bertanggal; jangan hardcode | kebijakan internal | PMK 131/2024; PMK 11/2025 [S-109, S-110] | — | Uji dua tanggal |

## 4. Pohon keputusan

```
K-1 entitas?
├─ BUMDes → aturan PPN sama; PPh final berbeda (lihat R-01). Jangan campur.
└─ Koperasi
   ├─ K-3: total peredaran bruto tahun berjalan (semua unit, termasuk jasa keuangan)
   │  ├─ ≤ Rp4,8 M dan K-4 = non-PKP
   │  │  ├─ Tidak memungut PPN; PPN Masukan tidak dikreditkan (masuk harga perolehan/biaya)
   │  │  ├─ Pantau omzet kumulatif; bila melewati 4,8 M → wajib daftar PKP paling lambat akhir tahun buku
   │  │  └─ PPN baru dipungut Masa Pajak pertama tahun buku berikutnya (kecuali daftar sukarela lebih awal)
   │  └─ > Rp4,8 M atau K-4 = PKP
   │     ├─ Wajib PKP; seluruh unit dalam satu NPWP
   │     ├─ Petakan setiap aliran pendapatan:
   │     │  ├─ Toko BKP umum → PPN 11% efektif, faktur 04
   │     │  ├─ Toko sembako Lampiran PP 49/2022 → PPN 0, faktur 08, PM tidak dikreditkan
   │     │  ├─ USP jasa keuangan → PPN 0, faktur 08, PM tidak dikreditkan
   │     │  └─ Jasa/biaya berdiri sendiri → cek apakah JKP terutang
   │     ├─ Catat PPN Masukan; pisahkan yang dapat/tidak dapat dikreditkan
   │     ├─ Hitung PPN kurang/lebih bayar per masa; setor & lapor akhir bulan berikutnya
   │     └─ Simpan faktur, NTPN, dan rekap SPT Masa PPN
   └─ K-4 belum dijawab → mode “data belum lengkap”: jangan pungut, tampilkan simulasi
```

## 5. Contoh perhitungan

Asumsi: harga belum termasuk PPN; pembulatan ke rupiah penuh.

| Skenario | Angka masukan | Perhitungan | Hasil |
|---|---|---|---|
| A — non-PKP, penjualan toko | Harga Rp11.000.000; PPN Masukan dari pemasok Rp550.000 | Tidak ada PPN Keluaran; PM tidak dikreditkan; harga perolehan = 11.000.000 + 550.000 | Total tagihan **Rp11.000.000**; biaya **Rp11.550.000** |
| B — PKP, toko non-mewah | Harga Rp11.000.000 | DPP = 11/12 × 11.000.000 = 10.083.333; PPN = 12% × 10.083.333 | PPN **Rp1.210.000**; total **Rp12.210.000**; faktur kode 04 |
| C — PKP, barang mewah | Harga Rp500.000.000 | PPN = 12% × 500.000.000 | PPN **Rp60.000.000**; kode 01 |
| D — PKP, sembako bebas | Harga Rp5.000.000 | PPN = 0; faktur kode 08 | Total **Rp5.000.000**; PM terkait tidak dikreditkan |
| E — PKP, jasa simpan pinjam | Bunga pinjaman Rp2.000.000 | PPN = 0; faktur kode 08; dilaporkan di SPT Masa PPN | PPN **Rp0** |
| F — PKP, pembelian untuk toko | Harga Rp5.000.000; PPN Rp550.000 | PM dapat dikreditkan | Persediaan **Rp5.000.000**; PM **Rp550.000** |
| G — PKP, pembelian untuk USP | Harga Rp5.000.000; PPN Rp550.000 | PM tidak dapat dikreditkan | Biaya/persediaan **Rp5.550.000** |
| H — campuran | Total PM Rp1.100.000; omzet terutang Rp6 M; omzet bebas Rp4 M | Proporsi = 6/10 = 60%; PM dapat dikreditkan = 60% × 1.100.000 | PM kredit **Rp660.000**; PM tidak kredit **Rp440.000** |
| I — PPN kurang bayar | PPN Keluaran Rp1.210.000; PM kredit Rp660.000 | 1.210.000 − 660.000 | Setor **Rp550.000**, lapor SPT Masa PPN |
| J — ambang PKP tahun berjalan | Omzet kumulatif melewati Rp4,8 M pada September 2026 | Daftar PKP paling lambat 31 Des 2026; PPN mulai Januari 2027 (kecuali sukarela lebih awal) | Kewajiban PPN **Januari 2027** |

Catatan:
- Contoh H memakai metode proporsional sederhana; PMK 186/2022 juga mewajibkan penghitungan kembali berdasarkan realisasi untuk BKP/JKP dengan masa manfaat lebih dari satu tahun.
- Contoh J mengikuti PMK 164/2023 Pasal 17 ayat (3) dan Pasal 18. Bila WP memilih dikukuhkan lebih awal, kewajiban dapat dimulai lebih awal (Pasal 20).
- Untuk transaksi dengan konsumen akhir, faktur pajak digunggung dapat dipakai bila memenuhi ketentuan; keputusan penggunaannya diserahkan ke pemilik/akuntan.

## 6. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `produk` (`sistem/inti/inisialisasi.php:83`) | tambah kategori PPN: `terutang`, `dibebaskan`, `non_bkp`; `kode_faktur_default`; `harga_jual_termasuk_ppn` (kebijakan harga) | uji mapping 3 kategori |
| `penjualan` (`:94`) | tambah `dpp`, `ppn`, `total_bruto`, `kode_faktur`, `nomor_faktur_pajak`, `status_faktur`; `total` saat ini adalah nilai sebelum diskon | uji penjualan campuran |
| `detail_penjualan` (`:95`) | tambah `dpp`, `ppn`, `jenis_ppn`; perlu karena satu faktur bisa memuat barang terutang dan bebas | uji 2 baris beda perlakuan |
| `pembelian` (`:92`) | tambah `dpp`, `ppn_masukan`, `nomor_faktur_pajak`, `npwp_pemasok`, `kode_faktur`, `status_kredit_pm`; `total` saat ini dianggap bruto | uji pembelian terutang vs bebas |
| `detail_pembelian` (`:93`) | tambah `dpp`, `ppn_masukan`, `jenis_ppn` | uji harga rata-rata tidak memasukkan PM kredit |
| `pemasok` (`:84`) | tambah `npwp`, `status_pkp` | uji validasi faktur |
| `anggota` (`:78`) | tambah `npwp`/`nik` bila faktur pajak memerlukan identitas pembeli | uji opsional |
| COA (`:315`) | sudah ada `2.1.02.01 PPN Keluaran`; belum ada **PPN Masukan** dan **Utang PPN**. Usulan: `1.1.08.01 PPN Masukan` (Aset, Debit), `2.1.02.02 Utang PPN` (Liabilitas, Kredit), opsional `1.1.08.02 PPN Lebih Bayar`; kode final menunggu G-2 | uji jurnal seimbang |
| `sistem/proses/transaksi/proses_penjualan.php` | jurnal sekarang: Dr Kas/Piutang `total_bersih`; Cr Pendapatan `total`; belum memisahkan DPP/PPN. Harus: Dr Kas/Piutang `DPP+PPN`; Cr Pendapatan `DPP`; Cr PPN Keluaran `PPN` | uji jurnal penjualan terutang |
| `sistem/proses/transaksi/proses_pembelian.php` | jurnal sekarang: Dr Persediaan/Perlengkapan sebesar `subtotal` (dianggap bruto); Cr Kas/Utang `total`. Harus: Dr Persediaan `DPP`; Dr PPN Masukan `PPN`; Cr Kas/Utang `DPP+PPN` untuk pembelian terutang | uji jurnal pembelian |
| `sistem/proses/transaksi/proses_retur_penjualan.php` | balik DPP dan PPN proporsional; jangan membalik total bruto saja | uji retur sebagian |
| `sistem/proses/transaksi/proses_retur_pembelian.php` | balik DPP dan PPN Masukan; sesuaikan status kredit PM | uji retur pembelian |
| `sistem/tampilan/jurnal/form_pajak.php:5` | masih PPh badan + setor; tambah panel PPN (Keluaran, Masukan, Kurang/Lebih Bayar, NTPN) atau halaman PPN terpisah | uji tampilan tanpa data |
| `sistem/proses/jurnal/proses_bayar_pajak.php:19` | fallback `2141` tidak ada di COA; gunakan mapping `2.1.02.04`/akun baru; simpan NTPN sebagai kolom | uji instalasi bersih |
| `parameter_pajak` (T-01) | baris `ppn_tarif=0.12`, `ppn_dpp_nilai_lain=11/12`, `ppn_batas_pkp=4800000000`, `ppn_kode_terutang=04`, `ppn_kode_bebas=08`, `tanggal_efektif`, `dasar_hukum` | uji dua tanggal |
| Tabel baru `faktur_pajak` | nomor, tanggal, kode, DPP, PPN, lawan, NPWP, status, retur, masa | uji struktur |
| Tabel baru `ppn_masukan` | faktur, DPP, PPN, dapat_dikreditkan, alokasi (toko/USP/campuran), masa | uji alokasi |
| Tabel baru `rekap_ppn_masa` | masa, output, input kredit, kurang/lebih bayar, NTPN, tanggal setor/lapor | uji rekap vs jurnal |
| Ekspor | CSV/Excel rekap PPN dan faktur untuk input Coretax; tidak ada integrasi langsung | uji file |
| `tests/uji_ppn.sh` (T-03) | uji B/D/F/H/I/J dan validasi field wajib | `bash tests/uji_ppn.sh` |

**Fase A terpasang 13 Des 2026** (sebelum G-1, tanpa posting): `sistem/fungsi/ppn_fungsi.php` — `statusPkpDariOmzet` (ambang dari `parameter_pajak`), `hitungPpnKeluaran` (terutang DPP 11/12 → kode 04, mewah 12% → 01, dibebaskan → 08, non-PKP → tidak memungut), `hitungPpnMasukan` (kredit hanya alokasi toko, `status_akun=blocked`), validasi faktur (nomor, masa, lawan, NPWP, kode), simpan/daftar `faktur_pajak` + `ppn_masukan`, dan `hitungRekapPpn`/`simpanRekapPpnMasa` (kurang/lebih bayar). Tiga tabel baru; kode faktur dibaca dari `konfigurasi/ppn.php`. Uji: `tests/uji_ppn.sh` (38 pemeriksaan, LULUS).

## 7. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| K-3 omzet bruto 2 tahun / per unit | pemilik | sebelum G-1 | — (wajib) |
| K-4 status PKP sekarang & apakah mau daftar sukarela | pemilik | sebelum G-1 | non-PKP; jangan pungut |
| K-1d apakah unit punya NPWP sendiri | pemilik | sebelum implementasi | satu NPWP badan |
| Kebijakan harga: termasuk atau belum termasuk PPN | pemilik | sebelum T-03 | belum termasuk PPN |
| Apakah memakai faktur digunggung untuk konsumen akhir | pemilik/akuntan | sebelum T-03 | pakai digunggung untuk konsumen akhir (Pasal 13(5a) UU PPN; PMK 18/2021); PM atas FP digunggung tidak dapat dikreditkan |
| Metode alokasi PM campuran & penghitungan kembali | akuntan | sebelum T-03 | proporsional PMK 186/2022 |
| Perlakuan provisi/administrasi USP | pemilik + KPP | sebelum T-03 | ikut jasa keuangan bila menyatu dengan pinjaman (PP 49/2022 Pasal 10(d), 14(b)); jasa administrasi berdiri sendiri = JKP |
| Sign-off akuntan | pemilik | sebelum produksi | tandai “belum ditinjau ahli” |

## 8. Sumber

| ID | Judul | Nomor | Pasal | URL | Diakses | Status berlaku |
|---|---|---|---|---|---|---|
| S-103 | Harmonisasi Peraturan Perpajakan | UU 7/2021 | 16B, 17(1)(b) | https://peraturan.bpk.go.id/Details/185162/uu-no-7-tahun-2021 | 2026-12-12 | berlaku |
| S-106 | Tata cara PPh peredaran bruto tertentu & pelaporan PKP | PMK 164/2023 | 17, 18, 20 | https://jdih.kemenkeu.go.id/dok/pmk-164-tahun-2023 | 2026-12-12 | berlaku |
| S-107 | Batasan pengusaha kecil PPN | PMK 197/PMK.03/2013 | 1, 4 | https://pajak.go.id/id/peraturan/perubahan-atas-peraturan-menteri-keuangan-nomor-68pmk032010-tentang-batasan-pengusaha | 2026-12-12 | berlaku |
| S-109 | Perlakuan PPN atas BKP/JKP | PMK 131/2024 | 2, 3, 5 | https://jdih.kemenkeu.go.id/dok/pmk-131-tahun-2024/summary | 2026-12-12 | berlaku 1 Jan 2025 |
| S-110 | Nilai lain DPP & besaran tertentu PPN | PMK 11/2025 | 2, 4 | https://www.pajak.go.id/id/peraturan/XJdYo843ga-11-tahun-2025 | 2026-12-12 | berlaku; diubah PMK 53/2025 |
| S-111 | PPN dibebaskan & tidak dipungut | PP 49/2022 | 6, 7, 10, 14, Lampiran | https://pajak.go.id/index.php/id/peraturan/pajak-pertambahan-nilai-dibebaskan-dan-pajak-pertambahan-nilai-atau-pajak-pertambahan | 2026-12-12 | aktif |
| S-112 | Pedoman pengkreditan PM | PMK 186/PMK.03/2022 | 2–5 | https://jdih.kemenkeu.go.id/dok/186-pmk-03-2022/summary | 2026-12-12 | berlaku 12 Des 2022 |
| S-113 | Ketentuan pelaporan PPh/PPN/PPnBM/bea meterai | PER-11/PJ/2025 | 43, 44, 46 | https://pajak.go.id/sites/default/files/lampiran/PER-11_PJ_2025_0.pdf | 2026-12-12 | berlaku 22 Mei 2025 |
| S-114 | Petunjuk teknis faktur pajak PMK 131/2024 | PER-1/PJ/2025 | Lampiran | https://pajak.go.id/sites/default/files/lampiranper01pj2025.pdf | 2026-12-12 | berlaku 2025 |
| S-115 | Ketentuan perpajakan Coretax | PMK 81/2024 | 101–102 | https://peraturan.bpk.go.id/Details/306614/pmk-no-81-tahun-2024 | 2026-12-12 | berlaku; diubah PMK 1/2026 |
| S-116 | Batas waktu lapor/bayar Coretax | — | — | https://pajak.go.id/id/coretaxpedia/batas-waktu-pelaporan-pembayaran | 2026-12-12 | diperbarui 17 Sep 2025 |
| S-117 | Pengukuhan PKP | — | — | https://www.pajak.go.id/id/wajib-pajak/badan/pendaftaran/pengukuhan-pkp | 2026-12-12 | halaman DJP |
| S-118 | SPT Masa PPN | — | — | https://www.pajak.go.id/id/wajib-pajak/badan/pelaporan/spt-ppn-pelaporan | 2026-12-12 | halaman DJP |
| S-119 | Kewajiban PKP jasa keuangan | — | — | https://www.pajak.go.id/id/siaran-pers/optimalikan-penerimaan-pajak-sektor-jasa-keuangan-kpp-wajib-pajak-besar-satu-adakan | 2026-12-12 | siaran DJP 16 Jul 2026 |

## 9. Terbuka / blocked

- **K-3/K-4 belum ada** → status PKP dan kebutuhan PPN belum final.
- **Mapping produk ke Lampiran PP 49/2022** belum ada. Tanpa mapping, jangan menebak mana sembako bebas dan mana yang terutang.
- **Provisi/administrasi USP**: PP 49/2022 Pasal 14 huruf b membebaskan "jasa ... meminjamkan dana"; provisi/administrasi yang menyatu dengan pinjaman adalah bagian jasa itu (bebas). Jasa administrasi yang berdiri sendiri tidak masuk daftar Pasal 14 → JKP terutang. Penegasan KPP tetap diminta, tetapi defaultnya bukan lagi tebakan.
- **Diskon dan retur**: perlu uji khusus agar DPP/PPN tidak dihitung dari nilai bruto.
- **Faktur digunggung**: diatur — PKP pedagang eceran boleh membuat FP tanpa identitas pembeli/tanda tangan (Pasal 13 ayat (5a) UU PPN; PMK 18/PMK.03/2021 Pasal 79); PM atas FP digunggung tidak dapat dikreditkan. Rekomendasi: digunggung untuk toko retail, FP standar untuk pembeli badan (butuh kredit PM). Yang tersisa hanya pilihan operasional pemilik, bukan riset.
- **Integrasi Coretax**: aplikasi desktop tidak dapat langsung membuat e-Faktur; rencana ekspor/impor dan input NTPN manual harus disepakati.
- **Perubahan aturan**: PMK 131/2024, PMK 11/2025, dan PMK 81/2024 telah beberapa kali diubah; cek ulang sebelum implementasi. Tidak ditemukan perubahan tarif PPN per 2026-12-12.
- **Sign-off ahli** belum ada; seluruh angka berstatus “selesai teknis”.
