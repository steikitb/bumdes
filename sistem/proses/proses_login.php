<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();

    // [PERBAIKAN D-06] Pembatasan percobaan masuk per nama pengguna disimpan di basis data
    // (tabel percobaan_masuk), bukan di sesi. Membuka sesi baru tidak melepas penguncian.
    $nama_pengguna_kunci = $_POST['nama_pengguna'] ?? '';
    if (sisaKunciMasuk($nama_pengguna_kunci) > 0) {
        usleep(500000); // perlambat respons
        header('Location: ' . BASE_URL . 'index.php?halaman=login&status=terlalu_banyak_percobaan');
        exit;
    }

    $nama_pengguna = $_POST['nama_pengguna'] ?? '';
    $kata_sandi = $_POST['kata_sandi'] ?? '';

    // Perbaikan RBAC: Tarik data role dan simpan di session
    $sql = "SELECT id, nama_lengkap, kata_sandi, wajib_ganti_sandi, role FROM pengguna WHERE nama_pengguna = ?";
    $users = query($sql, [$nama_pengguna]);
    $user = $users[0] ?? null;

    if ($user && password_verify($kata_sandi, $user['kata_sandi'])) {
        // login sukses — hapus catatan percobaan gagal
        resetPercobaanMasuk($nama_pengguna);

        // ==== Enforce ubah password default/lemah ====
        // Daftar password yang dianggap default (untuk akun admin baru / yang belum diubah).
        $default_passwords = ['admin', 'admin123', 'password', '123456', '12345678', 'koperasi', 'bumdes'];
        $password_is_default = false;
        foreach ($default_passwords as $dp) {
            if (password_verify($dp, $user['kata_sandi'])) { $password_is_default = true; break; }
        }
        if ($password_is_default) {
            // Paksa ganti password pada sesi ini + persist ke DB
            eksekusi("UPDATE pengguna SET wajib_ganti_sandi = 1 WHERE id = ?", [$user['id']]);
            $user['wajib_ganti_sandi'] = 1;
        }

        session_regenerate_id(true);
        $_SESSION['user_login'] = true;
        $_SESSION['user_data'] = ['id' => $user['id'], 'nama_lengkap' => $user['nama_lengkap'], 'role' => $user['role']];
        $_SESSION['wajib_ganti_sandi'] = $user['wajib_ganti_sandi'];
        generateCsrfToken();
        catatLog('Login Berhasil', 'Pengguna berhasil masuk ke sistem.');
        header('Location: ' . BASE_URL . 'index.php?halaman=dasbor');
    } else {
        // login gagal — tambah penghitung di basis data
        catatGagalMasuk($nama_pengguna);

        usleep(300000); // perlambat respons
        catatLog('Login Gagal', 'Percobaan login gagal untuk nama pengguna: ' . $nama_pengguna);
        header('Location: ' . BASE_URL . 'index.php?halaman=login&status=login_gagal');
    }
    exit;
}
