<?php
cekLogin();
cekAkses(['kelola_buku_administrasi', 'pengawas']);
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCsrfToken();
    $id = (int)$_POST['id'];
    $tanggal = $_POST['tanggal'];
    $pengawas_id = (int)$_POST['pengawas_id'];
    $isi_catatan = $_POST['isi_catatan'];
    $tanggapan_pengurus = $_POST['tanggapan_pengurus'] ?? null;
    
    $role_saya = $_SESSION['user_data']['role'] ?? '';
    if ($role_saya === 'pengawas') {
        $pemilik = query("SELECT pengawas_id FROM adm_catatan_pengawas WHERE id = ?", [$id], 'i');
        if (empty($pemilik) || (int)$pemilik[0]['pengawas_id'] !== (int)$_SESSION['user_data']['id']) {
            header('Location: ' . BASE_URL . 'index.php?halaman=administrasi_laporan/lihat_catatan_pengawas&status=akses_ditolak');
            exit;
        }
        $pengawas_id = (int)$_SESSION['user_data']['id'];
        $tanggapan_pengurus = null;
    }

    $ditanggapi_oleh = null;
    $tanggal_tanggapan = null;

    if (!empty($tanggapan_pengurus)) {
        $ditanggapi_oleh = $_SESSION['user_data']['id'];
        $tanggal_tanggapan = date('Y-m-d');
    }

    $sql = "UPDATE adm_catatan_pengawas SET tanggal=?, pengawas_id=?, isi_catatan=?, tanggapan_pengurus=?, ditanggapi_oleh=?, tanggal_tanggapan=? WHERE id = ?";
    $affected_rows = eksekusi($sql, [$tanggal, $pengawas_id, $isi_catatan, $tanggapan_pengurus, $ditanggapi_oleh, $tanggal_tanggapan, $id], 'sissssi');

    if ($affected_rows > 0) {
        header('Location: ' . BASE_URL . 'index.php?halaman=administrasi_laporan/lihat_catatan_pengawas&status=edit_sukses');
    } else {
        header('Location: ' . BASE_URL . 'index.php?halaman=administrasi_laporan/lihat_catatan_pengawas&status=edit_tidak_ada_perubahan');
    }
    exit;
}