# R-08 · SIMKOPDES & Laporan Periodik

Status: **selesai teknis** — kewajiban, penerima, dan tenggat terverifikasi; skema impor resmi SIMKOPDES/ODS `blocked`; ekspor CSV generik + uji tersedia
Tanggal riset: 12 Desember 2026
Penanggung jawab: agen (teknis) · Peninjau: belum ada
Menutup keputusan: A-13

## 1. Pertanyaan

- Apa kewajiban laporan periodik koperasi/USP: jenis, periode, tenggat, penerima, dan media?
- Apa itu SIMKOPDES, data apa yang wajib ada, dan bagaimana laporannya?
- Apakah format impor/ekspor resmi SIMKOPDES atau formulir perkembangan triwulanan tersedia publik?
- Data apa yang bisa dihasilkan aplikasi sekarang, dan apa yang harus diminta ke Dinas?

## 2. Jawaban singkat

- **Laporan keuangan** diatur Permenkop 2/2024 (Kebijakan Akuntansi Koperasi): tahunan, triwulanan, semesteran, sewaktu-waktu. Komponen KSP/USP: posisi keuangan, perhitungan hasil usaha, perubahan ekuitas, arus kas, catatan (Pasal 8). USP wajib menyampaikan **laporan semesteran** yang disusun terpisah dari koperasi induk (Pasal 9).
- **Tenggat** (Pasal 11): tahunan **30 April** (primer) / **30 Juni** (sekunder); triwulan **20 April / 20 Juli / 20 Oktober**; semester Januari–Juni **20 Juli**. **Tidak ada tenggat semester II** — periode Juli–Desember masuk laporan tahunan. Triwulan IV juga tidak punya tenggat 20 Januari; laporan tahunan yang berlaku.
- **Frekuensi KSP** mengikuti klasifikasi usaha (Permenkop 8/2023 Pasal 105): KUK 1–2 laporan **6 bulanan**, KUK 3–4 **3 bulanan**. Laporan kegiatan usaha juga wajib elektronik ke Menteri (Pasal 106), dan menjadi dasar penilaian (Pasal 107).
- **SIMKOPDES** adalah platform wajib Koperasi Desa/Kelurahan Merah Putih (Permenkop 2/2025 Pasal 27–30). Profilnya memuat 12 kelompok data (identitas, kelembagaan, pengurus/pengawas/pengelola, anggota, unit usaha, laporan keuangan, potensi desa, produk unggulan, kontak, fasilitas, transaksi digital, info lain). Laporan perkembangan usaha disampaikan **setiap 3 bulan** kepada bupati/wali kota **melalui SIMKOPDES**; isinya minimal perkembangan usaha + permasalahan/hambatan (Pasal 34).
- **Skema impor/ekspor resmi SIMKOPDES dan formulir perkembangan triwulanan tidak dipublikasikan** (portal hanya menyediakan unggah/isi daring; ODS menyediakan ekspor Excel agregat). Karena itu status `blocked – minta skema ke Dinas/Helpdesk`, dan aplikasi menyediakan **ekspor CSV generik** + catatan pemetaan, bukan mengarang format.
- Data agregat ODS Koperasi (ods.kop.go.id) memakai keragaan: anggota, manajer, karyawan, ekuitas, liabilitas, aset, volume usaha, SHU, KUK, grade, sektor, jenis — kerangka ini dipakai untuk laporan perkembangan triwulanan Dinas.

## 3. Matriks kewajiban

| Laporan | Periode | Tenggat | Penerima | Media | Dasar |
|---|---|---|---|---|---|
| Keuangan tahunan (primer) | Jan–Des | 30 April tahun berikutnya | Bupati/wali kota, gubernur, atau Menteri sesuai wilayah keanggotaan | Sistem pelaporan elektronik Kementerian | Permenkop 2/2024 Pasal 9, 11(1) |
| Keuangan tahunan (sekunder) | Jan–Des | 30 Juni tahun berikutnya | idem | idem | Pasal 11(1) |
| Keuangan triwulanan (KUK 3–4) | 3 bulan | 20 Apr, 20 Jul, 20 Okt | idem | idem | Permenkop 2/2024 Pasal 11(2); Permenkop 8/2023 Pasal 105(2) |
| Keuangan semesteran (KUK 1–2, USP) | Jan–Jun | 20 Juli | idem | idem | Pasal 11(3)–(4); Pasal 9(2)(b) |
| Kegiatan usaha simpan pinjam | berkala | — | Menteri | Elektronik Kementerian (manual bila terkendala) | Permenkop 8/2023 Pasal 106 |
| Perkembangan KDKMP | 3 bulan | — | Bupati/wali kota | SIMKOPDES | Permenkop 2/2025 Pasal 34(6) |
| Data keragaan koperasi | triwulan | mengikuti Dinas | Dinas → Kementerian | ODS/Sistem Pengawasan | Praktik Dinas; laporan perkembangan triwulanan |

Catatan: aplikasi saat ini menampilkan pengingat triwulan dan semester di dasbor. Koreksi R-08: pengingat **semester II (20 Januari) tidak punya dasar** dan sudah dihapus; triwulan IV juga tidak ditampilkan karena masuk laporan tahunan.

## 4. SIMKOPDES — data yang diminta

| Kelompok (Pasal 28) | Bisa dari aplikasi? | Sumber |
|---|---|---|
| Identitas (nama, badan hukum, alamat) | sebagian | `pengaturan` (`nama_koperasi`, `nomor_badan_hukum`, `alamat_koperasi`) |
| Profil kelembagaan | ya | `pengaturan.mode_entitas` |
| Pengurus, pengawas, pengelola | sebagian | `pengguna.role` (`pengurus`, `pengawas`); pengelola belum dipisahkan |
| Anggota | ya | `anggota` (aktif, baru, keluar) |
| Jenis usaha dan unit layanan | ya | `daftar_akun.unit_usaha` (Konsolidasi/Toko/USP) |
| Laporan keuangan | ya | modul laporan (posisi keuangan, PHU, perubahan ekuitas, arus kas, CALK) |
| Potensi desa | tidak | di luar cakupan aplikasi |
| Produk/jasa unggulan | sebagian | `produk` (belum ada tanda "unggulan") |
| Kontak | sebagian | `pengaturan.alamat_koperasi`; telepon/email belum tentu ada |
| Fasilitas/sarana | tidak | di luar cakupan |
| Transaksi digital | sebagian | jurnal/penjualan; bukan format SIMKOPDES |
| Info lain | tidak | keputusan pemilik |

## 5. Contoh keluaran (format generik)

Dua berkas CSV di `docs/riset/lampiran/`:

- `simkopdes-profil-contoh.csv` — 13 kolom profil + ringkasan keuangan setahun.
- `simkopdes-keragaan-contoh.csv` — 16 kolom keragaan per periode (triwulan/semester/tahun).

Nilai uang memakai titik desimal tanpa pemisah ribuan; teks berkoma/berkutip di-escape RFC 4180. Berkas diawali BOM UTF-8 agar terbaca benar di Excel. Generator: `php sistem/alat/ekspor_simkopdes.php --tahun=2026 --periode=TW3 --keluaran=/path`.

## 6. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `sistem/konfigurasi/simkopdes.php` (baru) | daftar kolom profil/keragaan + definisi periode | inspeksi |
| `sistem/fungsi/simkopdes_fungsi.php` (baru) | `keragaanSimkopdes()`, `profilSimkopdes()`, `csvSimkopdes()`, `tulisEksporSimkopdes()` | `tests/uji_simkopdes.sh` |
| `sistem/alat/ekspor_simkopdes.php` (baru) | CLI ekspor 2 CSV (profil + keragaan) | uji CLI |
| `sistem/tampilan/dasbor.php` | hapus tenggat semester II & triwulan IV yang tidak berdasar; semester hanya Jan–Jun | inspeksi + smoke |
| `tests/uji_simkopdes.sh` (baru) | 30 pemeriksaan: header, escaping, angka, periode | lulus |
| Tombol ekspor di UI | belum ada; T-08 bila pemilik ingin ekspor sekali klik | uji tampilan |

## 7. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| Meminta skema impor SIMKOPDES/ODS + formulir triwulanan ke Dinas/Helpdesk | pemilik | sebelum T-08 | CSV generik berlabel "sementara" |
| Klasifikasi KUK koperasi (menentukan 3 atau 6 bulanan) | pemilik/Dinas | sebelum produksi | pengingat generik, tanpa klaim KUK |
| Apakah entitas pengguna adalah KDKMP (wajib SIMKOPDES) | pemilik | sebelum T-08 | ekspor tetap generik |
| Menambah tombol ekspor di UI | pemilik | T-08 | CLI saja |

## 8. Sumber

| ID | Judul | Nomor | Pasal | URL | Diakses | Status |
|---|---|---|---|---|---|---|
| S-120 | Kebijakan Akuntansi Koperasi (teks lengkap) | Permenkop 2/2024 | 6, 8, 9, 10, 11 | https://perpajakan.ddtc.co.id/id/sumber-hukum/peraturan-pusat/peraturan-menteri-koperasi-dan-usaha-kecil-dan-menengah-2-tahun-2024 | 2026-12-12 | berlaku 16 Jan 2024 |
| S-121 | Usaha Simpan Pinjam oleh Koperasi | Permenkop 8/2023 | 105, 106, 107 | https://peraturan.bpk.go.id/Details/260414/permenkop-ukm-no-8-tahun-2023 | 2026-12-12 | berlaku |
| S-122 | Pengembangan Usaha Koperasi Desa/Kelurahan Merah Putih | Permenkop 2/2025 | 27–30, 34 | https://www.peraturan.go.id/files3/permenkop-no-2-tahun-2025_asli.pdf | 2026-12-12 | berlaku |
| S-123 | Portal SIMKOPDES (dasbor & layanan) | — | — | https://simkopdes.go.id/ | 2026-12-12 | aktif |
| S-124 | Laporan Data Koperasi Seluruh Indonesia (ODS) | — | — | https://ods.kop.go.id/laporan-data-koperasi?year=2025 | 2026-12-12 | data 2025 |
| S-125 | Juklak Asisten Bisnis KDKMP (alur pengisian SIMKOPDES) | Juklak Deputi 27/2025 | Lampiran Form 1 | https://jdih.kop.go.id/doc/download/file/1759386467_27.JUKLAK_BUSINESS_ASSISTANT_2025.pdf/t/peraturan | 2026-12-12 | berlaku |
| S-126 | Materi sosialisasi Permenkop 2/2024 (tabel tenggat) | — | — | https://web.iaiglobal.or.id/assets/files/file_publikasi/Materi_Permenkop%202%20thn%202024_Kemenkop%20dan%20UKM.pdf | 2026-12-12 | pendukung |

## 9. Terbuka / blocked

- **Blocked:** skema impor/ekspor resmi SIMKOPDES, definisi field ODS, dan formulir perkembangan triwulanan. Minta ke Dinas Koperasi atau Helpdesk SIMKOPDES; jangan mengarang nama field.
- Klasifikasi KUK tidak disimpan aplikasi → pengingat triwulan/semester bersifat umum, bukan penentuan kewajiban.
- Laporan semester II tidak diatur sebagai tenggat tersendiri; bila Dinas meminta, itu kebijakan daerah, bukan Permenkop 2/2024.
- Perlu keputusan pemilik apakah ekspor dipasang sebagai tombol UI (T-08) atau tetap CLI.
