<?php
// [A-04 / R-11] Migrasi foreign key fisik SQLite.
//
// Skema aplikasi dibuat oleh auto_migrate_database() memakai CREATE TABLE IF NOT
// EXISTS, sehingga constraint REFERENCES pada DDL bawaan TIDAK akan pernah masuk ke
// basis data yang tabelnya sudah ada. SQLite juga tidak punya
// ALTER TABLE ... ADD CONSTRAINT. Karena itu penambahan FK harus lewat prosedur
// bangun-ulang tabel 12 langkah resmi:
//   https://www.sqlite.org/lang_altertable.html#otheralter
//
// Catatan penting:
//  - PRAGMA foreign_keys bersifat per koneksi dan TIDAK BISA diubah di dalam transaksi.
//    Karena itu OFF di-set sebelum BEGIN dan ON dipulihkan setelah COMMIT/ROLLBACK.
//  - Constraint ditulis sebagai FOREIGN KEY tingkat tabel agar seluruh kolom, CHECK,
//    DEFAULT, dan NOT NULL dari DDL asli tetap utuh (DDL diambil dari sqlite_master).
//  - Indeks dan trigger milik tabel ikut terhapus saat DROP TABLE, jadi disimpan dulu
//    dari sqlite_master lalu dibuat ulang setelah tabel di-rename.
//  - Migrasi bersifat idempoten: tabel yang FK-nya sudah sesuai dilewati.
//
// Fungsi ini TIDAK dipanggil otomatis oleh aplikasi. Menjalankan migrasi adalah
// keputusan pemilik (R-11 / T-10) setelah melihat laporan orphan.

function daftarRelasiFk(): array
{
    // kode       : samakan dengan kode kartu Integritas Relasi Data
    // strategi   : cara membersihkan orphan SEBELUM constraint dipasang
    //              hapus = baris anak tanpa induk dibuang (komposisi murni)
    //              null  = tautan opsional dikosongkan, baris dipertahankan
    //              tolak = migrasi berhenti, harus dirapikan manual (mis. jurnal)
    return [
        ['kode' => 'detail_penjualan.penjualan', 'child' => 'detail_penjualan', 'child_col' => 'penjualan_id', 'parent' => 'penjualan', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'CASCADE', 'strategi' => 'hapus'],
        ['kode' => 'detail_penjualan.produk', 'child' => 'detail_penjualan', 'child_col' => 'produk_id', 'parent' => 'produk', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'detail_pembelian.pembelian', 'child' => 'detail_pembelian', 'child_col' => 'pembelian_id', 'parent' => 'pembelian', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'CASCADE', 'strategi' => 'hapus'],
        ['kode' => 'detail_pembelian.produk', 'child' => 'detail_pembelian', 'child_col' => 'produk_id', 'parent' => 'produk', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'penjualan.anggota', 'child' => 'penjualan', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'pembelian.pemasok', 'child' => 'pembelian', 'child_col' => 'pemasok_id', 'parent' => 'pemasok', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'simpanan.anggota', 'child' => 'simpanan', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'simpanan_sukarela.anggota', 'child' => 'simpanan_sukarela_transaksi', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'pinjaman_anggota.anggota', 'child' => 'pinjaman_anggota', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'angsuran.pinjaman', 'child' => 'pembayaran_angsuran', 'child_col' => 'pinjaman_anggota_id', 'parent' => 'pinjaman_anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'CASCADE', 'strategi' => 'hapus'],
        ['kode' => 'pembayaran_pinjaman.pinjaman', 'child' => 'pembayaran_pinjaman', 'child_col' => 'pinjaman_id', 'parent' => 'pinjaman_diterima', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'CASCADE', 'strategi' => 'hapus'],
        ['kode' => 'penyusutan.aset', 'child' => 'aset_tetap_penyusutan', 'child_col' => 'aset_id', 'parent' => 'aset_tetap', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'CASCADE', 'strategi' => 'hapus'],
        ['kode' => 'beban.kategori', 'child' => 'beban_operasional', 'child_col' => 'kategori_beban_id', 'parent' => 'kategori_beban', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'SET NULL', 'strategi' => 'null'],
        ['kode' => 'penggajian.karyawan', 'child' => 'trx_penggajian', 'child_col' => 'karyawan_id', 'parent' => 'mst_karyawan', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'jurnal.akun', 'child' => 'jurnal_umum', 'child_col' => 'kode_akun', 'parent' => 'daftar_akun', 'parent_col' => 'kode_akun', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'tolak'],
        ['kode' => 'shu.anggota', 'child' => 'histori_shu_anggota', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'shu.histori', 'child' => 'histori_shu_anggota', 'child_col' => 'histori_shu_id', 'parent' => 'histori_shu', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'CASCADE', 'strategi' => 'hapus'],
        ['kode' => 'poin.anggota', 'child' => 'histori_poin_ppa', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'pengguna.anggota', 'child' => 'pengguna', 'child_col' => 'anggota_id', 'parent' => 'anggota', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'SET NULL', 'strategi' => 'null'],
        ['kode' => 'produk.induk', 'child' => 'produk', 'child_col' => 'id_produk_induk', 'parent' => 'produk', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'kategori.akun', 'child' => 'kategori_beban', 'child_col' => 'kode_akun_terkait', 'parent' => 'daftar_akun', 'parent_col' => 'kode_akun', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'catatan.pengawas', 'child' => 'adm_catatan_pengawas', 'child_col' => 'pengawas_id', 'parent' => 'pengguna', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'RESTRICT', 'strategi' => 'null'],
        ['kode' => 'catatan.penanggap', 'child' => 'adm_catatan_pengawas', 'child_col' => 'ditanggapi_oleh', 'parent' => 'pengguna', 'parent_col' => 'id', 'on_update' => 'RESTRICT', 'on_delete' => 'SET NULL', 'strategi' => 'null'],
    ];
}

function fkAktif(PDO $koneksi): bool
{
    return (int)$koneksi->query('PRAGMA foreign_keys')->fetchColumn() === 1;
}

function fkRelasiPerTabel(array $relasi): array
{
    $perTabel = [];
    foreach ($relasi as $r) {
        $perTabel[$r['child']][] = $r;
    }
    return $perTabel;
}

function fkUkurOrphan(PDO $koneksi, array $relasi): array
{
    $hasil = [];
    foreach ($relasi as $r) {
        $sql = sprintf(
            'SELECT COUNT(*) FROM "%s" c WHERE c."%s" IS NOT NULL AND NOT EXISTS (SELECT 1 FROM "%s" p WHERE p."%s" = c."%s")',
            $r['child'],
            $r['child_col'],
            $r['parent'],
            $r['parent_col'],
            $r['child_col']
        );
        $hasil[$r['kode']] = (int)$koneksi->query($sql)->fetchColumn();
    }
    return $hasil;
}

function fkBersihkanOrphan(PDO $koneksi, array $relasi, array $opsi = []): array
{
    $hasil = [];
    foreach ($relasi as $r) {
        $sqlOrphan = sprintf(
            'SELECT COUNT(*) FROM "%s" c WHERE c."%s" IS NOT NULL AND NOT EXISTS (SELECT 1 FROM "%s" p WHERE p."%s" = c."%s")',
            $r['child'],
            $r['child_col'],
            $r['parent'],
            $r['parent_col'],
            $r['child_col']
        );
        $jumlah = (int)$koneksi->query($sqlOrphan)->fetchColumn();
        if ($jumlah === 0) {
            continue;
        }
        if ($r['strategi'] === 'tolak') {
            if (empty($opsi['abaikan_tolak'])) {
                throw new RuntimeException(sprintf(
                    'Relasi %s memiliki %d baris yatim dan strateginya "tolak"; rapikan dulu atau jalankan dengan opsi abaikan_tolak.',
                    $r['kode'],
                    $jumlah
                ));
            }
            continue;
        }
        if ($r['strategi'] === 'null') {
            $sqlBersih = sprintf(
                'UPDATE "%s" SET "%s" = NULL WHERE "%s" IS NOT NULL AND NOT EXISTS (SELECT 1 FROM "%s" p WHERE p."%s" = "%s"."%s")',
                $r['child'],
                $r['child_col'],
                $r['child_col'],
                $r['parent'],
                $r['parent_col'],
                $r['child'],
                $r['child_col']
            );
        } else {
            $sqlBersih = sprintf(
                'DELETE FROM "%s" WHERE "%s" IS NOT NULL AND NOT EXISTS (SELECT 1 FROM "%s" p WHERE p."%s" = "%s"."%s")',
                $r['child'],
                $r['child_col'],
                $r['parent'],
                $r['parent_col'],
                $r['child'],
                $r['child_col']
            );
        }
        $terdampak = $koneksi->exec($sqlBersih);
        $hasil[$r['kode']] = ['strategi' => $r['strategi'], 'jumlah' => $jumlah, 'terdampak' => $terdampak];
    }
    return $hasil;
}

function fkPunyaFkSesuai(PDO $koneksi, string $tabel, array $relasiTabel): bool
{
    $ada = $koneksi->query('PRAGMA foreign_key_list("' . $tabel . '")')->fetchAll(PDO::FETCH_ASSOC);
    $kunci = [];
    foreach ($ada as $fk) {
        $kunci[] = strtoupper($fk['from'] . '>' . $fk['table'] . '.' . $fk['to'] . '|' . $fk['on_update'] . '|' . $fk['on_delete']);
    }
    sort($kunci);
    $harap = [];
    foreach ($relasiTabel as $r) {
        $harap[] = strtoupper($r['child_col'] . '>' . $r['parent'] . '.' . $r['parent_col'] . '|' . $r['on_update'] . '|' . $r['on_delete']);
    }
    sort($harap);
    return $kunci === $harap;
}

function fkBangunDdl(PDO $koneksi, string $tabel, string $baru, array $relasiTabel): string
{
    $sql = $koneksi->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = " . $koneksi->quote($tabel))->fetchColumn();
    if (!$sql) {
        throw new RuntimeException("DDL tabel $tabel tidak ditemukan di sqlite_master.");
    }
    $pos = strrpos($sql, ')');
    if ($pos === false) {
        throw new RuntimeException("DDL tabel $tabel tidak berakhir dengan ')'.");
    }
    $fkSql = '';
    foreach ($relasiTabel as $r) {
        $fkSql .= sprintf(
            ', FOREIGN KEY ("%s") REFERENCES "%s" ("%s") ON UPDATE %s ON DELETE %s',
            $r['child_col'],
            $r['parent'],
            $r['parent_col'],
            $r['on_update'],
            $r['on_delete']
        );
    }
    $ddl = substr($sql, 0, $pos) . $fkSql . substr($sql, $pos);
    // Ganti nama tabel setelah CREATE TABLE [IF NOT EXISTS] dengan nama sementara.
    $ddl = preg_replace(
        '/^(\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?)([`"\[\]]?[A-Za-z0-9_]+[`"\[\]]?)/i',
        '$1"' . $baru . '"',
        $ddl,
        1
    );
    return $ddl;
}

function fkRebuildTabel(PDO $koneksi, string $tabel, array $relasiTabel): void
{
    $baru = $tabel . '__fk_new';
    $koneksi->exec('DROP TABLE IF EXISTS "' . $baru . '"');

    // Kolom aktual bisa bertambah lewat ALTER TABLE di auto_migrate_database().
    $kolom = [];
    foreach ($koneksi->query('PRAGMA table_info("' . $tabel . '")')->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $kolom[] = $c['name'];
    }
    if (empty($kolom)) {
        throw new RuntimeException("Kolom tabel $tabel kosong/tidak terbaca.");
    }

    $ddlAsli = (string)$koneksi->query("SELECT sql FROM sqlite_master WHERE type='table' AND name=" . $koneksi->quote($tabel))->fetchColumn();
    $punyaAutoincrement = stripos($ddlAsli, 'AUTOINCREMENT') !== false;

    // Simpan indeks & trigger milik tabel; keduanya ikut hilang saat DROP TABLE.
    $objek = $koneksi->query(
        "SELECT type, name, sql FROM sqlite_master WHERE tbl_name = " . $koneksi->quote($tabel) .
        " AND type IN ('index', 'trigger') AND sql IS NOT NULL ORDER BY type"
    )->fetchAll(PDO::FETCH_ASSOC);

    $koneksi->exec(fkBangunDdl($koneksi, $tabel, $baru, $relasiTabel));

    $daftarKolom = '"' . implode('", "', $kolom) . '"';
    $koneksi->exec(sprintf('INSERT INTO "%s" (%s) SELECT %s FROM "%s"', $baru, $daftarKolom, $daftarKolom, $tabel));

    $jumlahAsli = (int)$koneksi->query('SELECT COUNT(*) FROM "' . $tabel . '"')->fetchColumn();
    $jumlahBaru = (int)$koneksi->query('SELECT COUNT(*) FROM "' . $baru . '"')->fetchColumn();
    if ($jumlahAsli !== $jumlahBaru) {
        throw new RuntimeException("Jumlah baris $tabel berubah saat rebuild ($jumlahAsli -> $jumlahBaru).");
    }

    $koneksi->exec('DROP TABLE "' . $tabel . '"');
    $koneksi->exec('ALTER TABLE "' . $baru . '" RENAME TO "' . $tabel . '"');

    foreach ($objek as $o) {
        $koneksi->exec($o['sql']);
    }

    if ($punyaAutoincrement) {
        $maks = (int)$koneksi->query('SELECT COALESCE(MAX(rowid), 0) FROM "' . $tabel . '"')->fetchColumn();
        $koneksi->exec("DELETE FROM sqlite_sequence WHERE name IN (" . $koneksi->quote($tabel) . ', ' . $koneksi->quote($baru) . ')');
        $koneksi->exec("INSERT INTO sqlite_sequence (name, seq) VALUES (" . $koneksi->quote($tabel) . ", $maks)");
    }
}

/**
 * Jalankan migrasi FK pada koneksi yang diberikan.
 *
 * @param array $opsi terapkan (bool), abaikan_tolak (bool)
 * @return array laporan: orphan, dibersihkan, dibangun, dilewati, pelanggaran, ok
 */
function fkMigrasi(PDO $koneksi, array $opsi = []): array
{
    $relasi = daftarRelasiFk();
    $perTabel = fkRelasiPerTabel($relasi);
    $terapkan = !empty($opsi['terapkan']);

    $laporan = [
        'terapkan' => $terapkan,
        'orphan' => fkUkurOrphan($koneksi, $relasi),
        'dibersihkan' => [],
        'dibangun' => [],
        'dilewati' => [],
        'pelanggaran' => [],
        'ok' => false,
    ];

    if (!$terapkan) {
        // Dry-run: hanya melaporkan kondisi. Tidak ada tabel yang dibangun ulang.
        $laporan['ok'] = true;
        return $laporan;
    }

    $fkAwal = fkAktif($koneksi);
    if ($fkAwal) {
        // Wajib di luar transaksi: PRAGMA foreign_keys tidak berpengaruh di dalam BEGIN.
        $koneksi->exec('PRAGMA foreign_keys = OFF');
    }
    $koneksi->beginTransaction();
    try {
        if ($terapkan) {
            $laporan['dibersihkan'] = fkBersihkanOrphan($koneksi, $relasi, $opsi);
        }
        foreach ($perTabel as $tabel => $relasiTabel) {
            if (fkPunyaFkSesuai($koneksi, $tabel, $relasiTabel)) {
                $laporan['dilewati'][] = $tabel;
                continue;
            }
            fkRebuildTabel($koneksi, $tabel, $relasiTabel);
            $laporan['dibangun'][] = $tabel;
        }
        $laporan['pelanggaran'] = $koneksi->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($laporan['pelanggaran'])) {
            throw new RuntimeException('PRAGMA foreign_key_check masih menemukan ' . count($laporan['pelanggaran']) . ' pelanggaran.');
        }
        $koneksi->commit();
        $laporan['ok'] = true;
    } catch (Throwable $e) {
        if ($koneksi->inTransaction()) {
            $koneksi->rollBack();
        }
        throw $e;
    } finally {
        if ($fkAwal) {
            $koneksi->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $laporan;
}
