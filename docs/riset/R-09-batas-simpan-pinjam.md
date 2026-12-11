# R-09 · Batas Hukum Simpan Pinjam

Status: **selesai riset** (sumber primer terverifikasi; keputusan UI = pemilik)
Tanggal: 12 Desember 2026
Menutup keputusan: A-06

## 1. Pertanyaan

- Apakah batas bunga pinjaman 24% dan imbalan simpanan 9% yang dipakai repo benar-benar diatur?
- Siapa yang menetapkan besaran dalam batas itu, dan apa dasar hukumnya?
- Apakah koperasi/USP boleh melayani nonanggota?
- Apa aturan penyelesaian kewajiban anggota yang keluar?

## 2. Jawaban singkat

- **24% dan 9% benar diatur.** Bunga pinjaman paling tinggi **24% per tahun** (Pasal 27 ayat 3) dan imbalan simpanan paling tinggi **9% per tahun** (Pasal 26 ayat 4), keduanya dalam **Permenkop UKM No. 8 Tahun 2023 tentang Usaha Simpan Pinjam oleh Koperasi** (berlaku 20 Juni 2023, masih berlaku per 12 Desember 2026).
- Besaran di dalam batas itu ditetapkan **rapat Pengurus** dalam rentang yang disetujui **Rapat Anggota** (Pasal 26 ayat 3 dan Pasal 27 ayat 2). Jadi 24%/9% adalah **plafon**, bukan tarif wajib.
- Layanan simpan pinjam ditujukan kepada **anggota dan/atau Koperasi lain** (Pasal 23 ayat 2–3; definisi Simpanan dan Peminjam di Pasal 1). Orang-perorangan nonanggota tidak termasuk pihak yang dilayani.
- Anggota yang keluar: simpanan pokok/wajib **tidak dapat diambil selama masih anggota** (Penjelasan Pasal 41 UU 25/1992); pengembaliannya mengikuti **AD/ART** dan memperhitungkan kerugian yang menjadi tanggungan anggota (Pasal 55 UU 25/1992).

## 3. Matriks aturan

| Butir | Aturan | Status | Dasar |
|---|---|---|---|
| Bunga pinjaman | Maksimum **24%/tahun** | diatur | Permenkop 8/2023 Pasal 27 ayat (3) |
| Imbalan simpanan | Maksimum **9%/tahun** | diatur | Permenkop 8/2023 Pasal 26 ayat (4) |
| Penetapan tarif | Pengurus menetapkan, dalam rentang yang disetujui Rapat Anggota | diatur | Pasal 26 ayat (3); Pasal 27 ayat (2) |
| Perubahan plafon | Menteri dapat mengubah sesuai kondisi pasar | diatur | Pasal 26 ayat (5); Pasal 27 ayat (4) |
| Pihak yang dilayani | Simpanan dari anggota dan/atau Koperasi lain; pinjaman kepada anggota dan/atau Koperasi lain | diatur | Pasal 23 ayat (2)–(3); Pasal 1 angka 16 dan 20 |
| Konsentrasi modal per anggota | Simpanan pokok+wajib+modal penyertaan per anggota ≤ **20% Modal Sendiri** (primer); ≤ **50%** untuk satu primer pada sekunder | diatur | Pasal 63 ayat (6)–(7) |
| Batas pemberian pinjaman (BMPP) | Pihak terkait ≤ **10% Modal Sendiri**; pihak tidak terkait ≤ **15% Modal Sendiri** | diatur | Pasal 44 ayat (1); Pasal 45 |
| Likuiditas | Bila pinjaman > **90%** dana yang dihimpun, kelebihan ditempatkan pada instrumen tertentu; simpanan pada KSP/USP lain ≤ **10%** per Koperasi | diatur | Pasal 28 |
| Anggota keluar | Simpanan pokok/wajib tidak boleh diambil selama masih anggota; pengembalian sesuai AD/ART | diatur + AD/ART | UU 25/1992 Penjelasan Pasal 41 huruf a–b |
| Tanggung jawab kerugian anggota | Sebatas simpanan pokok, simpanan wajib, dan modal penyertaan | diatur | UU 25/1992 Pasal 55 |

## 4. Contoh penerapan

| Skenario | Angka | Hasil |
|---|---|---|
| Pinjaman anggota 12 bulan, bunga 24%/tahun, pokok Rp10.000.000 | Bunga setahun = 24% × 10.000.000 | Rp2.400.000 (batas maksimum) |
| Simpanan anggota Rp5.000.000, imbalan 9%/tahun | 9% × 5.000.000 | Rp450.000/tahun |
| Pengurus menetapkan bunga 30% | melebihi plafon | **tidak sah**; maksimum 24% |
| Pinjaman kepada orang nonanggota | bukan pihak yang diatur | **di luar lingkup**; jangan dilayani |

## 5. Dampak kode

| Artefak | Perubahan | Uji |
|---|---|---|
| `parameter_bunga` | Sudah bertanggal efektif; default 24%/9% benar. Tidak ada perubahan nilai. | `tests/uji_parameter_bunga.sh` |
| `form_pengaturan_kebijakan.php`, `parameter_bunga.php` | Label "Permenkop UKM 8/2023 Pasal 27 ayat 3 / 26 ayat 4" sudah tepat; pertahankan. | inspeksi |
| Validasi pinjaman | Bila form mengizinkan peminjam nonanggota, tambahkan peringatan/blokir (keputusan pemilik). | uji manual |
| Penyelesaian anggota keluar | Belum ada alur; perlu keputusan rumus (simpanan − kerugian yang menjadi tanggungan). | — |

## 6. Keputusan yang bukan milik kita

| Keputusan | Pemilik | Default |
|---|---|---|
| Blokir keras vs peringatan untuk transaksi nonanggota | pemilik | peringatan + catat |
| Rumus penyelesaian anggota keluar | pemilik/RAT | simpanan pokok+wajib − bagian kerugian (Pasal 55), sisanya dikembalikan |
| Apakah BMPP 10%/15% dan likuiditas 90% divalidasi aplikasi | pemilik | belum divalidasi; catat sebagai risiko |

## 7. Sumber

| ID | Sumber | Pasal | URL | Diakses | Status |
|---|---|---|---|---|---|
| S-09-1 | Permenkop UKM No. 8 Tahun 2023 tentang Usaha Simpan Pinjam oleh Koperasi | 1, 23, 26, 27, 28, 44, 45, 63 | https://peraturan.go.id/id/permenkop-kukm-no-8-tahun-2023 | 2026-12-12 | berlaku |
| S-09-2 | UU No. 25 Tahun 1992 tentang Perkoperasian | 41, 55, Penjelasan Pasal 41 | https://peraturan.bpk.go.id/Download/35388/UU%20Nomor%2025%20Tahun%201992.pdf | 2026-12-12 | berlaku |
| S-09-3 | JDIH Kemenkop — metadata Permenkop 8/2023 | — | https://jdih.kop.go.id/doc/detail/doc-1110-v_peraturan | 2026-12-12 | berlaku |

Catatan: teks Pasal 26/27 dikutip dari salinan resmi yang terindeks; PDF penuh di jdih.kop.go.id dilindungi bot-check saat diakses, jadi kutipan pasal di atas diverifikasi lewat dua salinan (peraturan.go.id dan JDIH) yang isinya sama.
