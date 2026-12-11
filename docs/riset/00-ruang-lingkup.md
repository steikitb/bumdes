# Ruang Lingkup Entitas (K-1)

Status: **belum diputuskan pemilik** · default kerja: **Koperasi**
Tujuan: mencegah rezim BUMDes dan Koperasi tercampur dalam satu jawaban riset.

## Yang harus diputuskan

| # | Pertanyaan | Jawaban |
|---|---|---|
| K-1a | Entitas yang dihitung: Koperasi / BUMDes / keduanya | |
| K-1b | Unit yang aktif: Konsolidasi, Toko, USP | |
| K-1c | Badan hukum & tanggal akta | |
| K-1d | Ada unit usaha yang punya NPWP sendiri? | |

## Perbedaan yang wajib diverifikasi (jangan diasumsikan)

| Aspek | Koperasi | BUMDes | Status verifikasi |
|---|---|---|---|
| Rezim pajak badan | | | belum |
| Standar akuntansi | | | belum |
| Istilah & klasifikasi akun (simpanan, SHU) | | | belum |
| Laporan ke dinas/SIMKOPDES | | | belum |
| Batas simpan pinjam | | | belum |

## Dampak teknis

- `mode_entitas` di `pengaturan` mengubah label akun, bukan kode akun.
- Riset yang hanya berlaku untuk satu mode harus menuliskan mode itu di judul/berkas, bukan di catatan kaki.
- Bila pemilik memilih "keduanya", setiap tabel temuan wajib punya kolom `mode`.
