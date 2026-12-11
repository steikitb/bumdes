<?php
require_once __DIR__ . '/../sistem/inti/inisialisasi.php';
$aksi = $_GET['aksi'] ?? '';

if (substr(strtolower($aksi), -4) === '.php') {
    $aksi_filename = $aksi;
} else {
    $aksi_filename = $aksi . '.php';
}

// E2. Otomatisasi Routing proses.php (Mencegah Hardcode)
$baseProsesPath = realpath(SISTEM_PATH . '/proses/');
$aksiFilePath = realpath(SISTEM_PATH . '/proses/' . $aksi_filename);

if ($aksiFilePath && strpos($aksiFilePath, $baseProsesPath) === 0 && file_exists($aksiFilePath)) {
    // [PERBAIKAN D-01, D-05] Penjagaan terpusat sebelum penangan aksi dijalankan:
    // (1) wajib login kecuali aksi publik; (2) peran harus sesuai matriks peran-fungsi.
    $aksi_relatif = ltrim(str_replace('\\', '/', substr($aksiFilePath, strlen($baseProsesPath))), '/');
    $aksi_publik = ['proses_login.php', 'proses_logout.php'];
    if (!in_array($aksi_relatif, $aksi_publik, true)) {
        if (!isset($_SESSION['user_login'])) {
            header('Location: ' . BASE_URL . 'index.php?halaman=login');
            exit;
        }
        if (!bolehAksesAksi($aksi_relatif)) {
            catatLog('Akses Ditolak', 'Menjalankan aksi di luar peran: ' . $aksi_relatif);
            header('Location: ' . BASE_URL . 'index.php?halaman=dasbor&status=akses_ditolak');
            exit;
        }
    }
    require_once $aksiFilePath;
} else {
    http_response_code(404);
    echo "Aksi tidak ditemukan atau tidak valid.";
    exit;
}
