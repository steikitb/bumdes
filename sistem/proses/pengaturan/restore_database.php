<?php
require_once dirname(dirname(__DIR__)) . '/inti/inisialisasi.php';
cekLogin();
cekAkses('admin');

// [PERBAIKAN D-03] Memeriksa berkas cadangan sebelum dipakai menimpa basis data aktif.
// Mengembalikan string kosong bila valid, atau pesan kesalahan bila tidak valid.
function validasiBerkasCadangan($jalur) {
    if (!is_file($jalur) || filesize($jalur) < 512) {
        return 'Berkas terlalu kecil atau kosong.';
    }
    $fh = fopen($jalur, 'rb');
    $kepala = fread($fh, 16);
    fclose($fh);
    if ($kepala !== "SQLite format 3\0") {
        return 'Berkas bukan basis data SQLite.';
    }
    try {
        $uji = new PDO('sqlite:' . $jalur);
        $uji->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $hasil_cek = $uji->query('PRAGMA integrity_check')->fetchColumn();
        if ($hasil_cek !== 'ok') {
            return 'Pemeriksaan integritas gagal: ' . $hasil_cek;
        }
        $tabel = $uji->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
        foreach (['pengguna', 'pengaturan', 'daftar_akun', 'jurnal_umum'] as $wajib) {
            if (!in_array($wajib, $tabel, true)) {
                return 'Tabel inti "' . $wajib . '" tidak ditemukan; berkas bukan cadangan aplikasi ini.';
            }
        }
        $admin = (int)$uji->query("SELECT COUNT(*) FROM pengguna WHERE role = 'admin'")->fetchColumn();
        if ($admin < 1) {
            return 'Cadangan tidak memiliki akun administrator sehingga tidak dapat dipakai masuk.';
        }
        $uji = null;
    } catch (Exception $e) {
        return 'Berkas tidak dapat dibuka sebagai basis data: ' . $e->getMessage();
    }
    return '';
}

function kembaliGagal($pesan) {
    header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/pemeliharaan&status=gagal&error=' . urlencode($pesan));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    if (!isset($_FILES['file_db']) || $_FILES['file_db']['error'] !== UPLOAD_ERR_OK) {
        kembaliGagal('Pilih file database yang valid/diunggah dengan benar.');
    }

    $file = $_FILES['file_db'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'sqlite' && $ext !== 'db') {
        kembaliGagal('Format file harus berakhiran .sqlite atau .db');
    }

    $db_path = defined('DB_PATH') ? DB_PATH : SISTEM_PATH . '/database/koperasi.sqlite';
    $db_dir = dirname($db_path);
    $cap_waktu = date('Ymd_His');

    // 1) Pindahkan unggahan ke berkas kerja di folder basis data, lalu validasi isinya
    $berkas_uji = $db_dir . '/pulih_uji_' . bin2hex(random_bytes(6)) . '.sqlite';
    if (!move_uploaded_file($file['tmp_name'], $berkas_uji)) {
        kembaliGagal('Berkas unggahan tidak dapat diproses.');
    }
    $pesan_validasi = validasiBerkasCadangan($berkas_uji);
    if ($pesan_validasi !== '') {
        @unlink($berkas_uji);
        catatLog('Restore Database Ditolak', 'Berkas ' . $file['name'] . ' ditolak: ' . $pesan_validasi);
        kembaliGagal('Pemulihan dibatalkan. ' . $pesan_validasi);
    }

    // 2) Simpan salinan basis data aktif secara permanen (bukan di folder sementara)
    $cadangan_lama = $db_dir . '/sebelum_pulih_' . $cap_waktu . '.sqlite';
    try {
        $stmt = getKoneksi()->prepare('VACUUM INTO ?');
        $stmt->execute([$cadangan_lama]);
        $stmt = null;
        // 3) Pindahkan isi WAL ke berkas utama lalu tutup koneksi sebelum berkas diganti
        getKoneksi()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
    } catch (Exception $e) {
        @unlink($berkas_uji);
        kembaliGagal('Gagal membuat salinan basis data aktif: ' . $e->getMessage());
    }
    getKoneksi(true);

    // 4) Ganti berkas basis data; hapus berkas -wal/-shm lama agar tidak diterapkan ke berkas baru
    foreach (['-wal', '-shm'] as $ext_wal) {
        if (is_file($db_path . $ext_wal)) {
            @unlink($db_path . $ext_wal);
        }
    }
    if (!copy($berkas_uji, $db_path)) {
        copy($cadangan_lama, $db_path);
        @unlink($berkas_uji);
        kembaliGagal('Gagal menimpa file database. Basis data lama telah dikembalikan.');
    }
    @unlink($berkas_uji);

    catatLog('Restore Database', 'Pemulihan dari berkas ' . $file['name'] . ' (lolos validasi). Salinan sebelum pemulihan: ' . basename($cadangan_lama));

    // Hancurkan sesi agar admin login ulang (akun pada cadangan mungkin berbeda)
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php?halaman=login&status=sukses&error=' . urlencode('Restore database berhasil. Salinan data sebelum pemulihan disimpan sebagai ' . basename($cadangan_lama) . '. Silakan login kembali.'));
    exit;
}
