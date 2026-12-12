<?php
function cekLogin() {
    if (!isset($_SESSION['user_login'])) {
        header('Location: ' . BASE_URL . 'index.php?halaman=login');
        exit;
    }
}

function cekLoginAjax() {
    if (!isset($_SESSION['user_login'])) {
        http_response_code(401); 
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Sesi tidak valid atau telah berakhir. Silakan muat ulang halaman dan login kembali.']);
        exit;
    }
}

// 4. Perbaikan RBAC: Validasi akses berdasarkan Role pengguna
// [PERBAIKAN D-05] Parameter dapat berupa satu peran (string) atau daftar peran (array).
// Administrator selalu diizinkan. Tanpa parameter, fungsi hanya memeriksa login.
function cekAkses($permission = null) {
    cekLogin();
    if ($permission !== null && $permission !== '' && !punyaPeran($permission)) {
        catatLog('Akses Ditolak', 'Peran tidak berwenang membuka: ' . substr($_SERVER['REQUEST_URI'] ?? '-', 0, 150));
        header('Location: ' . BASE_URL . 'index.php?halaman=dasbor&status=akses_ditolak');
        exit;
    }
}

// [PERBAIKAN D-05] Memeriksa apakah peran pengguna aktif termasuk dalam peran yang diizinkan.
function punyaPeran($peran_diizinkan) {
    if (!isset($_SESSION['user_login'])) {
        return false;
    }
    $peran = $_SESSION['user_data']['role'] ?? '';
    if ($peran === 'admin') {
        return true;
    }
    if ($peran_diizinkan === '*') {
        return true;
    }
    return in_array($peran, (array)$peran_diizinkan, true);
}

// [PERBAIKAN D-01, D-05] Matriks peran-fungsi untuk halaman tampilan.
// Kunci berakhiran '/' berlaku untuk seluruh halaman dalam folder; kunci tanpa '/'
// di akhir berlaku untuk satu halaman. Kunci yang paling spesifik (terpanjang) dipakai.
// Halaman yang tidak tercantum hanya dapat dibuka Administrator (default tolak).
function matriksAksesHalaman() {
    return [
        'dasbor'                             => '*',
        'panduan'                            => '*',
        'tentang'                            => '*',
        '404'                                => '*',
        'pengguna/ubah_kata_sandi_sendiri'   => '*',
        'penjualan/'                         => ['transaksi_penjualan'],
        'pembelian/'                         => ['transaksi_pembelian'],
        'beban/'                             => ['transaksi_beban'],
        'pendapatan/'                        => ['transaksi_beban'],
        'produk_stok/'                       => ['kelola_produk_stok'],
        'anggota/'                           => ['kelola_anggota'],
        'simpanan/'                          => ['kelola_simpanan'],
        'simpanan_sukarela/'                 => ['kelola_simpanan'],
        'pinjaman_anggota/'                  => ['kelola_pinjaman'],
        'pinjaman/'                          => ['kelola_pinjaman'],
        'aset_tetap/'                        => ['kelola_aset_tetap'],
        'pemasok/'                           => ['kelola_pemasok'],
        'hibah/'                             => ['kelola_hibah'],
        'administrasi_laporan/'              => ['kelola_buku_administrasi'],
        'laporan/'                           => ['lihat_laporan', 'proses_tutup_buku', 'pengurus', 'pengawas'],
        'calk/lihat_calk'                    => ['lihat_laporan', 'proses_tutup_buku', 'pengurus', 'pengawas'],
        'calk/'                              => ['proses_tutup_buku'],
        'jurnal/lihat_jurnal'                => ['lihat_laporan', 'proses_penyesuaian_jurnal', 'proses_tutup_buku', 'pengurus', 'pengawas'],
        'jurnal/'                            => ['proses_penyesuaian_jurnal'],
        'tutup_buku/'                        => ['proses_tutup_buku'],
        'tutup_buku/lihat_histori'           => ['proses_tutup_buku', 'lihat_laporan', 'pengurus', 'pengawas'],
        'tutup_buku/laporan_distribusi_shu'  => ['proses_tutup_buku', 'lihat_laporan', 'pengurus', 'pengawas'],
        'administrasi/lihat_log_aktivitas'   => ['pengurus', 'pengawas'],
        'administrasi_laporan/lihat_catatan_pengawas' => ['kelola_buku_administrasi', 'pengurus', 'pengawas'],
        'administrasi_laporan/form_catatan_pengawas'  => ['kelola_buku_administrasi', 'pengawas'],
        'pengaturan/lihat_akun'              => ['kelola_daftar_akun'],
        'pengaturan/form_akun'               => ['kelola_daftar_akun'],
        'pengaturan/'                        => ['kelola_pengaturan'],
        'pengaturan/pemeliharaan'            => [],
        'pengaturan/form_migrasi'            => [],
        'pengaturan/proses_migrasi_saldo_awal' => [],
        'karyawan/'                          => [],
        'pengguna/'                          => [],
        'administrasi/'                      => [],
    ];
}

// [PERBAIKAN D-01, D-05] Matriks peran-fungsi untuk penangan aksi (folder sistem/proses).
function matriksAksesAksi() {
    return [
        'pengguna/proses_ubah_kata_sandi_sendiri.php' => '*',
        'transaksi/proses_penjualan.php'      => ['transaksi_penjualan'],
        'transaksi/proses_retur_penjualan.php'=> ['transaksi_penjualan'],
        'transaksi/'                          => ['transaksi_pembelian'],
        'beban/'                              => ['transaksi_beban'],
        'pendapatan/'                         => ['transaksi_beban'],
        'produk_stok/'                        => ['kelola_produk_stok'],
        'anggota/'                            => ['kelola_anggota'],
        'simpanan/'                           => ['kelola_simpanan'],
        'simpanan_sukarela/'                  => ['kelola_simpanan'],
        'pinjaman_anggota/'                   => ['kelola_pinjaman'],
        'pinjaman/'                           => ['kelola_pinjaman'],
        'aset_tetap/'                         => ['kelola_aset_tetap'],
        'pemasok/'                            => ['kelola_pemasok'],
        'hibah/'                              => ['kelola_hibah'],
        'administrasi_laporan/'               => ['kelola_buku_administrasi'],
        'administrasi_laporan/tambah_catatan_pengawas.php' => ['kelola_buku_administrasi', 'pengawas'],
        'administrasi_laporan/edit_catatan_pengawas.php'   => ['kelola_buku_administrasi', 'pengawas'],
        'administrasi_laporan/hapus_catatan_pengawas.php'  => ['kelola_buku_administrasi'],
        'jurnal/'                             => ['proses_penyesuaian_jurnal'],
        'tutup_buku/'                         => ['proses_tutup_buku'],
        'pengaturan/tambah_akun.php'          => ['kelola_daftar_akun'],
        'pengaturan/edit_akun.php'            => ['kelola_daftar_akun'],
        'pengaturan/hapus_akun.php'           => ['kelola_daftar_akun'],
        'pengaturan/import_akun_csv.php'      => ['kelola_daftar_akun'],
        'pengaturan/'                         => ['kelola_pengaturan'],
        'pengaturan/simpan_parameter_bunga.php' => ['kelola_pengaturan'],
        'pengaturan/backup_database.php'      => [],
        'pengaturan/restore_database.php'     => [],
        'pengaturan/reset_database.php'       => [],
        'pengaturan/vacuum_database.php'      => [],
        'pengaturan/proses_migrasi.php'       => [],
        'karyawan/'                           => [],
        'pengguna/'                           => [],
        'administrasi/'                       => [],
    ];
}

// Mencari aturan paling spesifik bagi suatu jalur pada matriks akses.
// Mengembalikan null bila tidak ada aturan yang cocok.
function aturanAkses(array $matriks, $jalur) {
    $terpilih = null;
    $panjang = -1;
    foreach ($matriks as $kunci => $peran) {
        $cocok = (substr($kunci, -1) === '/') ? (strpos($jalur, $kunci) === 0) : ($jalur === $kunci);
        if ($cocok && strlen($kunci) > $panjang) {
            $terpilih = $peran;
            $panjang = strlen($kunci);
        }
    }
    return $terpilih;
}

function bolehAksesHalaman($halaman) {
    $aturan = aturanAkses(matriksAksesHalaman(), $halaman);
    return punyaPeran($aturan === null ? [] : $aturan);
}

function bolehAksesAksi($aksi) {
    $aturan = aturanAkses(matriksAksesAksi(), $aksi);
    return punyaPeran($aturan === null ? [] : $aturan);
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function csrfInput() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

function verifyCsrfToken() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die("Aksi tidak diizinkan karena token tidak valid.");
    }
}

function catatLog($aksi, $keterangan = '', array $detail = []) {
    $koneksi = getKoneksi();
    $user_id = $_SESSION['user_data']['id'] ?? null;
    $nama_pengguna = $_SESSION['user_data']['nama_lengkap'] ?? 'Guest/Sistem';
    
    if ($aksi === 'Login Gagal' && empty($_SESSION['user_login'])) {
        if (isset($_POST['nama_pengguna'])) {
            $nama_pengguna = 'Percobaan: ' . substr($_POST['nama_pengguna'], 0, 50);
        }
    } else if (!isset($_SESSION['user_login'])) {
        return; 
    }

    $role = $_SESSION['user_data']['role'] ?? 'Guest'; 
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    
    // PERBAIKAN ZONA WAKTU:
    // Ambil waktu lokal PHP (Asia/Jakarta) lalu paksa simpan ke database.
    // Jika tidak diset manual, SQLite akan menggunakan CURRENT_TIMESTAMP bawaannya yang selalu UTC (GMT+0).
    $waktu_lokal = date('Y-m-d H:i:s');
    
    try {
        $kolom = ['timestamp', 'user_id', 'nama_pengguna', 'role_pengguna', 'aksi', 'keterangan', 'ip_address'];
        $nilai = [$waktu_lokal, $user_id, $nama_pengguna, $role, $aksi, $keterangan, $ip];
        // [T-09 fase B] Kolom terstruktur opsional; keterangan tetap ditulis.
        foreach (['objek_tabel', 'objek_id', 'nilai_lama', 'nilai_baru', 'alasan'] as $kolomTambahan) {
            if (array_key_exists($kolomTambahan, $detail)) {
                $kolom[] = $kolomTambahan;
                $nilai[] = $detail[$kolomTambahan];
            }
        }
        $sql = "INSERT INTO log_aktivitas (" . implode(', ', $kolom) . ") VALUES ("
            . implode(', ', array_fill(0, count($kolom), '?')) . ")";
        $stmt = $koneksi->prepare($sql);
        $stmt->execute($nilai);
    } catch (Exception $e) {
    }
}

// [PERBAIKAN D-05] Sebelumnya hanya memeriksa login; kini memeriksa peran.
function punyaAkses($permission = null) {
    if ($permission === null || $permission === '') {
        return isset($_SESSION['user_login']);
    }
    return punyaPeran($permission);
}

// [PERBAIKAN D-06] Pembatasan percobaan masuk disimpan di basis data per nama pengguna,
// sehingga penguncian tidak dapat dilepas dengan membuka sesi peramban baru.
define('MASUK_MAKS_PERCOBAAN', 15);   // percobaan gagal yang diizinkan
define('MASUK_JENDELA_DETIK', 900);   // dalam rentang 15 menit
define('MASUK_KUNCI_DETIK', 900);     // lama penguncian 15 menit

function kunciPercobaanMasuk($nama_pengguna) {
    return strtolower(trim((string)$nama_pengguna));
}

function sisaKunciMasuk($nama_pengguna) {
    $r = query("SELECT terkunci_sampai FROM percobaan_masuk WHERE kunci = ?", [kunciPercobaanMasuk($nama_pengguna)]);
    $sampai = (int)($r[0]['terkunci_sampai'] ?? 0);
    return max(0, $sampai - time());
}

function catatGagalMasuk($nama_pengguna) {
    $kunci = kunciPercobaanMasuk($nama_pengguna);
    $sekarang = time();
    $r = query("SELECT jumlah, waktu_awal FROM percobaan_masuk WHERE kunci = ?", [$kunci]);
    if (empty($r) || ($sekarang - (int)$r[0]['waktu_awal']) >= MASUK_JENDELA_DETIK) {
        $jumlah = 1;
        $awal = $sekarang;
    } else {
        $jumlah = (int)$r[0]['jumlah'] + 1;
        $awal = (int)$r[0]['waktu_awal'];
    }
    $terkunci_sampai = ($jumlah >= MASUK_MAKS_PERCOBAAN) ? $sekarang + MASUK_KUNCI_DETIK : 0;
    eksekusi("INSERT INTO percobaan_masuk (kunci, jumlah, waktu_awal, terkunci_sampai) VALUES (?, ?, ?, ?)
              ON CONFLICT(kunci) DO UPDATE SET jumlah = excluded.jumlah, waktu_awal = excluded.waktu_awal,
              terkunci_sampai = excluded.terkunci_sampai", [$kunci, $jumlah, $awal, $terkunci_sampai]);
    return $jumlah;
}

function resetPercobaanMasuk($nama_pengguna) {
    eksekusi("DELETE FROM percobaan_masuk WHERE kunci = ?", [kunciPercobaanMasuk($nama_pengguna)]);
}

function daftarRolePengguna() {
    return [
        'admin'                    => 'Administrator (akses penuh)',
        'transaksi_penjualan'      => 'Kasir Penjualan',
        'transaksi_pembelian'      => 'Staf Pembelian',
        'transaksi_beban'          => 'Staf Beban Operasional',
        'kelola_produk_stok'       => 'Staf Persediaan / Produk',
        'kelola_anggota'           => 'Staf Anggota',
        'kelola_simpanan'          => 'Staf Simpanan',
        'kelola_pinjaman'          => 'Staf Pinjaman',
        'kelola_aset_tetap'        => 'Staf Aset Tetap',
        'kelola_pemasok'           => 'Staf Pemasok',
        'kelola_daftar_akun'       => 'Staf Bagan Akun (COA)',
        'kelola_pengaturan'        => 'Pengaturan Sistem',
        'kelola_hibah'             => 'Staf Hibah',
        'kelola_buku_administrasi' => 'Staf Buku Administrasi',
        'lihat_laporan'            => 'Lihat Laporan Keuangan',
        'proses_tutup_buku'        => 'Proses Tutup Buku',
        'proses_penyesuaian_jurnal'=> 'Jurnal Penyesuaian',
        'pengurus'                 => 'Pengurus (jabatan, tanpa akses modul)',
        'pengawas'                 => 'Pengawas (jabatan, tanpa akses modul)',
    ];
}
