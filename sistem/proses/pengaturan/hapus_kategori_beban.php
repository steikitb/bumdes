<?php
cekLogin();
cekAkses('kelola_pengaturan');
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    verifyCsrfToken();
    $id = (int)$_POST['id'];
    
    $sebelum_kategori = query("SELECT * FROM kategori_beban WHERE id = ?", [$id])[0] ?? null;

    // [A-04/R-11] FK kategori->beban memakai SET NULL. Tanpa penjagaan ini,
    // menghapus kategori akan mengosongkan kategori 47 beban secara diam-diam.
    // Tolak dulu; pemilik bisa memilih SET NULL dengan menghapus guard ini.
    $dipakai = (int)(query("SELECT COUNT(*) AS n FROM beban_operasional WHERE kategori_beban_id = ?", [$id])[0]['n'] ?? 0);
    if ($dipakai > 0) {
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/lihat_kategori_beban&status=hapus_gagal&error=' .
            urlencode("Kategori masih dipakai oleh $dipakai beban. Pindahkan beban itu ke kategori lain dulu."));
        exit;
    }

    $sql = "DELETE FROM kategori_beban WHERE id = ?";
    $affected_rows = eksekusi($sql, [$id], 'i');
    
    if ($affected_rows > 0) {
        catatLogPerubahan('Hapus kategori beban', 'kategori_beban', $id, $sebelum_kategori, null);
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/lihat_kategori_beban&status=hapus_sukses');
    } else {
        header('Location: ' . BASE_URL . 'index.php?halaman=pengaturan/lihat_kategori_beban&status=hapus_gagal');
    }
    exit;
}