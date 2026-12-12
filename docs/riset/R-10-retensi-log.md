# R-10 · Retensi log & dokumen

Status: selesai teknis · menunggu keputusan pemilik (jadwal retensi resmi + siapa yang menandatangani)
T-09 fase B: **kolom log terstruktur + alasan terpasang dan teruji** (13 Des 2026).
Tanggal mulai / selesai: 2026-12-12 / 2026-12-12
Penanggung jawab: agen (riset dokumen) · sign-off pemilik/akuntan: belum
Menutup keputusan: A-15

## 1. Pertanyaan

- Berapa lama dokumen keuangan, jejak audit, dan data anggota wajib disimpan — dan atas dasar apa?
- Apakah log aktivitas (yang memuat nama + IP) termasuk dokumen yang wajib disimpan, atau data pribadi yang harus dihapus?
- Apa yang **tidak boleh** dihapus, dan bagaimana rotasi/arsip yang sah?
- Field minimal apa yang harus dimiliki jejak audit agar berguna sebagai alat bukti?
- Apakah salinan elektronik sah sebagai alat bukti, dan syaratnya apa?

## 2. Jawaban singkat

- **Dokumen keuangan & catatan pendukungnya: 10 tahun** sejak akhir tahun buku. Dasar ganda: UU 8/1997 Pasal 11 ayat (1), dan UU KUP Pasal 28 ayat (11) (termasuk data elektronik, dan wajib disimpan **di Indonesia**).
- **Data identitas & dokumen pendukung anggota (APU-PPT): paling singkat 5 tahun** sejak berakhirnya hubungan usaha. Dasar: UU 8/2010 Pasal 21 ayat (2); koperasi simpan pinjam adalah **Pihak Pelapor** (Pasal 17 ayat (1) huruf a angka 13).
- **Benturan yang harus disadari:** Permenkop 8/2023 Pasal 83 ayat (2) menyebut data anggota disimpan **paling lama 2 tahun** sejak rekening simpanan ditutup. Itu lebih pendek dari UU 8/2010. Secara hierarki **UU mengalahkan Permen** → patokan retensi identitas adalah **≥5 tahun**; Pasal 83 ayat (2) dibaca sebagai batas pemutakhiran/pembersihan data operasional, bukan izin menghapus lebih awal dari kewajiban UU. Perlu konfirmasi tertulis ahli (lihat §8).
- **Log operasional yang bukan dokumen keuangan** (login, error, akses halaman): tidak ada jangka wajib; jangka waktunya **kebijakan internal** yang harus dituangkan dalam jadwal retensi (UU 8/1997 Pasal 11 ayat (2)–(4)).
- **Log aktivitas memuat data pribadi** (nama, IP). Masa retensinya wajib ditetapkan dan diberitahukan (UU 27/2022 Pasal 21 ayat (1) huruf d), lalu dimusnahkan setelah masa itu berakhir kecuali hukum mewajibkan lain (Pasal 16 ayat (2) huruf g, Pasal 42–44).
- **Pemusnahan hanya boleh** berdasarkan keputusan pimpinan / jadwal retensi (UU 8/1997 Pasal 19 ayat (1)–(2)); memusnahkan sebelum 10 tahun = tanggung jawab pimpinan (Pasal 19 ayat (3)).
- **Salinan elektronik sah sebagai alat bukti**, tetapi pengalihan bentuk wajib dilegalisasi dengan berita acara (UU 8/1997 Pasal 12–15). Artinya: ekspor arsip tahun buku + checksum + berita acara, bukan sekadar menyalin file.

## 3. Matriks temuan

| Butir | Nilai/aturan | Status | Dasar (nomor, pasal) | Berlaku sejak | Catatan |
|---|---|---|---|---|---|
| Catatan, bukti pembukuan, data pendukung pembukuan | simpan 10 tahun sejak akhir tahun buku | diatur | UU 8/1997 Pasal 11 ayat (1) | 1997-03-24 | mencakup jurnal, buku besar, bukti transaksi |
| Buku/catatan/dokumen dasar pembukuan (pajak) | simpan 10 tahun, **di Indonesia**, termasuk elektronik | diatur | UU KUP Pasal 28 ayat (11) | 2008-01-01 | berlaku juga untuk aplikasi online |
| Data pendukung non-pembukuan | sesuai kebutuhan perusahaan | diatur (delegasi) | UU 8/1997 Pasal 11 ayat (2) | 1997-03-24 | ditetapkan internal |
| Dokumen lain (non-keuangan) | sesuai nilai guna | diatur (delegasi) | UU 8/1997 Pasal 11 ayat (3) | 1997-03-24 | AD/ART, risalah RAT → usul permanen |
| Jadwal retensi | daftar jenis + jangka waktu, ditetapkan pimpinan | diatur | UU 8/1997 Pasal 11 ayat (4) | 1997-03-24 | belum ada di repo |
| Pemusnahan | keputusan pimpinan / jadwal retensi | diatur | UU 8/1997 Pasal 19 ayat (1)–(2) | 1997-03-24 | sebelum 10 th = tanggung jawab pribadi (ayat (3)) |
| Salinan ke media lain | sah sebagai alat bukti bila dilegalisasi (berita acara) | diatur | UU 8/1997 Pasal 12–15 | 1997-03-24 | dasar untuk arsip digital tahunan |
| Identitas & dokumen pendukung pengguna jasa | simpan **paling singkat 5 tahun** sejak hubungan usaha berakhir | diatur | UU 8/2010 Pasal 21 ayat (2) | 2010-10-22 | koperasi simpan pinjam = Pihak Pelapor (Pasal 17 ayat (1) huruf a angka 13) |
| Data anggota setelah rekening simpanan ditutup | catat & simpan **paling lama 2 tahun** | diatur (Permen) | Permenkop 8/2023 Pasal 83 ayat (2) | 2023-06-20 | bertentangan dengan UU 8/2010; lihat §2 dan §8 |
| Sistem pencatatan transaksi | harus mampu mengidentifikasi & memantau transaksi | diatur | Permenkop 8/2023 Pasal 84 | 2023-06-20 | dasar kebutuhan jejak audit |
| Masa retensi data pribadi | wajib ditetapkan & diberitahukan; hapus setelah berakhir | diatur | UU 27/2022 Pasal 21 ayat (1) huruf d, Pasal 16 ayat (2) huruf g, Pasal 42–44 | 2024-10-17 | log dengan nama/IP termasuk data pribadi |
| Log login/akses/error | 2 tahun / 90 hari (usul) | kebijakan internal | UU 8/1997 Pasal 11 ayat (2)–(4) | — | bukan dokumen keuangan |
| Jejak audit transaksi & data master | 10 tahun | diatur (turunan) | UU 8/1997 Pasal 11 ayat (1); UU KUP Pasal 28 ayat (11) | — | bagian dari catatan pembukuan |

## 4. Contoh perhitungan retensi

| Skenario | Tanggal peristiwa | Aturan | Batas minimum simpan |
|---|---|---|---|
| Jurnal & bukti transaksi tahun buku 2026 | 2026-03-15 | 10 th sejak akhir tahun buku 2026 | 2036-12-31 |
| Anggota menutup rekening simpanan | 2026-07-01 | ≥5 th sejak hubungan usaha berakhir (UU 8/2010) | 2031-07-01 |
| Log login pengguna | 2026-11-30 | kebijakan internal 2 tahun | 2028-11-30 (boleh lebih cepat bila bukan bukti) |
| Log error aplikasi | 2026-11-30 | kebijakan internal 90 hari | 2027-02-28 |
| Risalah RAT & AD/ART | 2026-06-30 | dokumen lain, usul permanen | tidak dimusnahkan |

## 5. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `log_aktivitas` (`sistem/inti/inisialisasi.php:118`) | field: `timestamp, user_id, nama_pengguna, role_pengguna, aksi, keterangan, ip_address` + **`objek_tabel`, `objek_id`, `nilai_lama`, `nilai_baru`, `alasan`** (T-09 fase B, 13 Des 2026). `keterangan` tetap diisi untuk kompatibilitas | `tests/uji_jejak_audit.sh` |
| `catatLog()` (`sistem/fungsi/autentikasi_fungsi.php:176`) | sudah mencatat pelaku, peran, waktu lokal, IP; tidak menerima objek/alasan | — |
| `catatLogPerubahan()` (`sistem/fungsi/database_fungsi.php:443`) | menulis JSON ke `nilai_lama`/`nilai_baru` + `keterangan` (kompatibel), menyaring `kata_sandi/password/csrf_token`, menerima `alasan` | `bash tests/uji_jejak_audit.sh` → LULUS (13 Des 2026, 6 cek baru) |
| Usul skema | tambah kolom `objek_tabel TEXT, objek_id INTEGER, nilai_lama TEXT, nilai_baru TEXT, alasan TEXT` (NULL-able) atau satu kolom `detail_json` + generated column untuk objek | uji baru: before/after terurai, bukan string |
| Retensi | belum ada rotasi/purge. `sistem/fungsi/pemeliharaan_fungsi.php:52` memakai `log_aktivitas` untuk reset/bersih-bersih | perlu uji batas purge (jangan menghapus <10 th) |
| Reset database | `sistem/proses/pengaturan/reset_database.php` menghapus `log_aktivitas` | di produksi harus ditolak/diotorisasi + dicatat; `tests/uji_reset_fk.sh` LULUS |
| Hak akses | `administrasi/lihat_log_aktivitas` hanya untuk `pengurus`, `pengawas` (`sistem/fungsi/autentikasi_fungsi.php:78`) | sudah sesuai; tidak ada tombol hapus |
| Arsip tahunan | belum ada ekspor + checksum + berita acara; log error hanya dirotasi 2 MB (`sistem/inti/inisialisasi.php:15`) | perlu prosedur tutup buku |
| Lokasi penyimpanan | KUP mewajibkan data di Indonesia → hosting/backup harus di wilayah Indonesia | cek `deploy.sh`/server |

## 6. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Tenggat | Default bila tidak dijawab |
|---|---|---|---|
| Jadwal retensi resmi (daftar jenis dokumen + jangka waktu) | pemilik/pimpinan | sebelum go-live | pakai tabel §3 sebagai draf |
| Retensi log akses 2 th & log error 90 hari | pemilik | sebelum go-live | berlaku sebagai kebijakan sistem |
| Siapa berwenang memusnahkan & menandatangani berita acara | pemilik | saat pemusnahan pertama | pimpinan koperasi |
| Konfirmasi ahli: Pasal 83(2) Permenkop vs Pasal 21(2) UU 8/2010 | akuntan/konsultan (K-7) | sebelum kebijakan ditandatangani | ikuti UU: ≥5 tahun |
| Apakah AD/ART & risalah RAT disimpan permanen | RAT/pemilik | saat RAT berikut | permanen |

## 7. Sumber

| ID | Judul | Nomor | Pasal | URL | Diakses | Status berlaku |
|---|---|---|---|---|---|---|
| S-11 | UU Dokumen Perusahaan | 8/1997 | 1–7, 11, 12–15, 19 | https://peraturan.bpk.go.id/Details/45929/uu-no-8-tahun-1997 | 2026-12-12 | berlaku |
| S-12 | UU KUP (naskah perubahan ketiga; jangka 10 tahun) | 28/2007 | 28 ayat (11), 39 | https://peraturan.bpk.go.id/Download/29510/UU-Nomor-28-Tahun-2007 | 2026-12-12 | berlaku (diubah terakhir UU 7/2021) |
| S-13 | UU Pelindungan Data Pribadi | 27/2022 | 16, 21, 42–44 | https://peraturan.bpk.go.id/Download/224884/UU_Nomor_27_Tahun_2022.pdf | 2026-12-12 | berlaku |
| S-14 | UU Pencegahan dan Pemberantasan TPPU | 8/2010 | 17 ayat (1) huruf a angka 13, 21 ayat (2) | https://jdih.kemenkeu.go.id/api/download/fulltext/2010/8TAHUN2010UU.htm | 2026-12-12 | berlaku (Pasal 2–5 dicabut sebagian oleh UU 1/2023) |
| S-15 | Permenkop UKM 8/2023 — Pasal 83 ayat (2), 84 (rujuk S-04/S-05 untuk naskah) | 8/2023 | 83, 84 | https://peraturan.bpk.go.id/Details/260414/permenkop-ukm-no-8-tahun-2023 | 2026-12-12 | berlaku |

## 8. Terbuka / blocked

- **Benturan Pasal 83 ayat (2) Permenkop 8/2023 vs Pasal 21 ayat (2) UU 8/2010** diselesaikan dengan hierarki (UU menang), tetapi belum ada penafsiran resmi. Status: `terbuka – perlu konfirmasi ahli`; jangan mengubah kode menjadi "hapus otomatis 2 tahun".
- **Cakupan Pihak Pelapor**: koperasi yang melakukan simpan pinjam tercantum di UU 8/2010, tetapi kewajiban pelaporan/pendaftaran ke PPATK untuk koperasi skala kecil perlu dicek dengan dinas/PPATK. Default aman: simpan ≥5 tahun.
- **Jadwal retensi** belum ada sebagai dokumen; tabel §3 masih usul.
- **Hosting**: kepatuhan "disimpan di Indonesia" (KUP) belum diperiksa terhadap server produksi.
- **Tamper-evidence** (hash chain / append-only) tidak diwajibkan UU; hanya usul internal bila jejak audit mau dipakai sebagai bukti kuat.
