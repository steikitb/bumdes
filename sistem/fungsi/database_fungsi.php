<?php
// [PERBAIKAN D-03] Parameter $tutup menutup koneksi aktif (dipakai sebelum berkas basis data
// diganti saat pemulihan) agar tidak ada pegangan berkas yang tertinggal.
function getKoneksi($tutup = false) {
    static $koneksi = null;
    if ($tutup) {
        $koneksi = null;
        return null;
    }
    if ($koneksi === null) {
        try {
            $db_path = defined('DB_PATH') ? DB_PATH : SISTEM_PATH . '/database/koperasi.sqlite';
            $dir = dirname($db_path);
            
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0777, true)) {
                    throw new Exception("Gagal membuat direktori database di: $dir.");
                }
            }
            if (!is_writable($dir)) {
                throw new Exception("Folder database tidak dapat ditulis: $dir");
            }
            $koneksi = new PDO("sqlite:" . $db_path);
            $koneksi->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $koneksi->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $koneksi->exec('PRAGMA foreign_keys = ON;');
            $koneksi->exec('PRAGMA journal_mode = WAL;');
        } catch (Exception $e) {
            die("Koneksi ke database gagal: " . $e->getMessage());
        }
    }
    return $koneksi;
}

// 5. Perbaikan: Hapus parameter array binding type ala MySQLi untuk efisiensi
function query($sql, $params = []) {
    $koneksi = getKoneksi();
    try {
        $stmt = $koneksi->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("[DATABASE ERROR] query failed: " . $e->getMessage() . " | SQL: " . $sql);
        return [];
    }
}

function eksekusi($sql, $params = []) {
    $koneksi = getKoneksi();
    try {
        $stmt = $koneksi->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    } catch(Exception $e) {
        error_log("[DATABASE ERROR] eksekusi failed: " . $e->getMessage());
        throw new Exception("Terjadi kesalahan sistem saat menyimpan data.");
    }
}

function escape($string) {
    return $string;
}

function cekTutupBuku($tanggal) {
    global $_PENGATURAN;
    $tahun = date('Y', strtotime($tanggal));
    $cek = query("SELECT id FROM histori_shu WHERE tahun = ?", [$tahun]);
    if (!empty($cek)) {
        throw new Exception("Aksi ditolak: Tahun buku $tahun telah ditutup. Transaksi pada periode ini tidak dapat diubah.");
    }
    
    $bulan_kunci = $_PENGATURAN['periode_akuntansi_kunci_bulan'] ?? '';
    if (!empty($bulan_kunci)) {
        $waktu_trx = strtotime(date('Y-m', strtotime($tanggal)));
        $waktu_kunci = strtotime($bulan_kunci);
        if ($waktu_trx <= $waktu_kunci) {
            throw new Exception("Aksi ditolak: Bulan pembukuan ini telah dikunci (Lock Date) oleh Admin.");
        }
    }
}

// [PERBAIKAN D-08] Pemeriksaan kunci periode dipindahkan ke dalam buatJurnal() sehingga
// berlaku untuk SEMUA penangan yang membentuk jurnal. Parameter $abaikan_kunci hanya
// dipakai oleh proses tutup buku yang memang membentuk jurnal penutup pada periode itu.
// [PERBAIKAN D-17] Nilai debit/kredit negatif ditolak di tingkat jurnal.
function buatJurnal($nomor_bukti, $tanggal, $keterangan, $entri_jurnal, $abaikan_kunci = false) {
    $koneksi = getKoneksi();
    $total_debit = 0;
    $total_kredit = 0;
    $akuns = [];

    $dt = DateTime::createFromFormat('Y-m-d', (string)$tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
        throw new Exception("Tanggal jurnal tidak valid: " . $tanggal);
    }
    if (!$abaikan_kunci) {
        cekTutupBuku($tanggal);
    }
    if (trim((string)$nomor_bukti) === '') {
        throw new Exception("Nomor bukti jurnal wajib diisi.");
    }

    foreach ($entri_jurnal as $entri) {
        $d = (float)($entri['debit'] ?? 0);
        $k = (float)($entri['kredit'] ?? 0);
        if ($d < 0 || $k < 0) {
            throw new Exception("Nilai debit/kredit jurnal tidak boleh negatif.");
        }
        $total_debit += $d;
        $total_kredit += $k;
        $akuns[] = $entri['kode_akun'];
    }
    
    if (round($total_debit, 2) !== round($total_kredit, 2)) {
        throw new Exception("Jurnal tidak seimbang. Debit: $total_debit, Kredit: $total_kredit");
    }

    $akuns = array_unique($akuns);
    $placeholders = implode(',', array_fill(0, count($akuns), '?'));
    $cek_akun = query("SELECT kode_akun FROM daftar_akun WHERE kode_akun IN ($placeholders)", array_values($akuns));
    if (count($cek_akun) !== count($akuns)) {
        throw new Exception("Validasi Gagal: Terdapat Kode Akun yang tidak terdaftar di Master Data Akun.");
    }

    $sql = "INSERT INTO jurnal_umum (tanggal, nomor_bukti, kode_akun, keterangan, debit, kredit) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    foreach ($entri_jurnal as $entri) {
        $kode_akun = $entri['kode_akun'];
        $debit = $entri['debit'] ?? 0;
        $kredit = $entri['kredit'] ?? 0;
        if (!$stmt->execute([$tanggal, $nomor_bukti, $kode_akun, $keterangan, $debit, $kredit])) {
            throw new Exception("Gagal mengeksekusi jurnal.");
        }
    }
    return true;
}

// [PERBAIKAN D-10] Nomor bukti berurutan per jenis (awalan) dan per tahun, dijamin unik
// oleh kunci primer tabel nomor_urut. Menggantikan pola 'XXX/' . date() . '/' . time()
// yang menghasilkan nomor ganda bila dua transaksi terjadi pada detik yang sama.
// Parameter $pemisah memungkinkan format lama berbasis tanda hubung tetap dikenali
// laporan yang mencari pola nomor bukti (misalnya 'INC-%' dan 'BYR-UTANG-{id}-%').
function nomorBuktiBaru($awalan, $tanggal = null, $pemisah = '/') {
    $tahun = date('Y', strtotime($tanggal ?: date('Y-m-d')));
    $hasil = query("INSERT INTO nomor_urut (awalan, tahun, nilai) VALUES (?, ?, 1)
                    ON CONFLICT(awalan, tahun) DO UPDATE SET nilai = nilai + 1
                    RETURNING nilai", [$awalan, $tahun]);
    if (empty($hasil)) {
        throw new Exception("Gagal membentuk nomor bukti.");
    }
    return $awalan . $pemisah . $tahun . $pemisah . sprintf('%06d', (int)$hasil[0]['nilai']);
}

// [PERBAIKAN D-09] Mengambil tanggal peristiwa yang diisi pengguna (bukan tanggal komputer).
// Tanggal wajib berformat Y-m-d, tidak melewati hari ini, tidak sebelum tanggal transaksi
// asal (bila diberikan), dan berada pada periode yang belum dikunci/ditutup.
function ambilTanggalPeristiwa($nama_field = 'tanggal_transaksi', $paling_awal = null) {
    $t = trim((string)($_POST[$nama_field] ?? ''));
    $dt = DateTime::createFromFormat('Y-m-d', $t);
    if (!$dt || $dt->format('Y-m-d') !== $t) {
        throw new Exception("Tanggal peristiwa wajib diisi (format tahun-bulan-tanggal).");
    }
    if ($t > date('Y-m-d')) {
        throw new Exception("Tanggal peristiwa tidak boleh melewati tanggal hari ini.");
    }
    if ($paling_awal && $t < substr($paling_awal, 0, 10)) {
        throw new Exception("Tanggal peristiwa tidak boleh sebelum tanggal transaksi asal (" . substr($paling_awal, 0, 10) . ").");
    }
    cekTutupBuku($t);
    return $t;
}

// [PERBAIKAN D-25] Memeriksa apakah nomor bukti sudah dipakai pada jurnal.
function nomorBuktiTerpakai($nomor_bukti) {
    return !empty(query("SELECT 1 FROM jurnal_umum WHERE nomor_bukti = ? LIMIT 1", [$nomor_bukti]));
}

// [PERBAIKAN D-20] Pemetaan akun bawaan yang seluruhnya menunjuk akun pada bagan akun bawaan.
// Dipakai untuk mengisi parameter akun_map_* yang belum disimpan sehingga nilai cadangan
// lama berpola '1111', '2121', dan seterusnya (tidak ada di bagan akun) tidak pernah terpakai.
function pemetaanAkunBawaan() {
    return [
        'akun_map_kas' => '1.1.01.01', 'akun_map_bank' => '1.1.01.02',
        'akun_map_piutang_usaha_anggota' => '1.1.03.01', 'akun_map_piutang_pinjaman_anggota' => '1.1.03.04',
        'akun_map_piutang_karyawan' => '1.1.03.06', // [PERBAIKAN D-11] akun piutang karyawan untuk potongan kasbon pada jurnal penggajian bruto
        'akun_map_penyisihan_piutang' => '1.1.04.01', 'akun_map_persediaan' => '1.1.05.01',
        'akun_map_cadangan_penurunan_nilai_persediaan' => '1.1.05.05', 'akun_map_perlengkapan' => '1.1.06.01',
        'akun_map_aset_bangunan' => '1.3.05.01', 'akun_map_akumulasi_bangunan' => '1.3.07.04',
        'akun_map_aset_peralatan' => '1.3.03.01', 'akun_map_akumulasi_peralatan' => '1.3.07.02',
        'akun_map_akumulasi_kendaraan' => '1.3.07.01', 'akun_map_akumulasi_amortisasi' => '1.4.02.01',
        'akun_map_utang_usaha' => '2.1.01.01', 'akun_map_simpanan_sukarela' => '2.1.05.01',
        'akun_map_utang_jasa_anggota' => '2.1.05.99', 'akun_map_utang_dana_pengurus' => '2.1.03.01',
        'akun_map_utang_dana_sosial' => '2.1.09.99', 'akun_map_utang_pajak' => '2.1.02.04',
        'akun_map_utang_bank' => '2.2.01.01', 'akun_map_hibah_diterima_dimuka' => '2.2.99.99',
        'akun_map_utang_pades' => '2.2.99.99',
        'akun_map_simpanan_pokok' => '3.1.01.01', 'akun_map_simpanan_wajib' => '3.1.02.01',
        'akun_map_cadangan' => '3.3.01.02', 'akun_map_shu_belum_dibagi' => '3.3.01.01',
        'akun_map_ikhtisar_lr' => '3.9.01.01',
        'akun_map_pendapatan_penjualan_anggota' => '4.2.01.01', 'akun_map_potongan_penjualan' => '4.2.01.99',
        'akun_map_pendapatan_bunga_pinjaman' => '4.1.08.01', 'akun_map_pendapatan_admin_pinjaman' => '4.1.08.02',
        'akun_map_pendapatan_hibah' => '7.1.99.99', 'akun_map_pendapatan_stok_lebih' => '7.1.99.99',
        'akun_map_laba_pelepasan_aset' => '7.1.05.01',
        'akun_map_hpp' => '5.1.01.01', 'akun_map_beban_gaji' => '6.1.01.01', 'akun_map_beban_atk' => '6.1.02.01',
        'akun_map_beban_penyusutan' => '6.1.07.03', 'akun_map_beban_penyusutan_kendaraan' => '6.1.07.02',
        'akun_map_beban_penyusutan_gedung' => '6.1.07.05', 'akun_map_beban_amortisasi' => '6.1.07.06',
        'akun_map_beban_kerugian_piutang' => '6.1.07.01', 'akun_map_beban_pajak_kini' => '7.3.01.09',
        'akun_map_beban_stok_kurang' => '7.2.99.99', 'akun_map_rugi_pelepasan_aset' => '7.2.04.01',
        'akun_map_beban_bunga_simpanan' => '7.2.02.01', 'akun_map_beban_bunga_pinjaman' => '7.2.02.01',
        'akun_map_beban_penurunan_nilai_persediaan' => '7.2.05.01',
    ];
}

// [PERBAIKAN D-20] Daftar parameter pemetaan yang menunjuk akun tidak terdaftar.
function validasiPemetaanAkun($pengaturan) {
    $ada = array_column(query("SELECT kode_akun FROM daftar_akun"), 'kode_akun');
    $salah = [];
    foreach ($pengaturan as $kunci => $nilai) {
        if (strpos($kunci, 'akun_map_') === 0 && $nilai !== '' && !in_array($nilai, $ada, true)) {
            $salah[$kunci] = $nilai;
        }
    }
    return $salah;
}

// [PERBAIKAN D-14] Parameter $kecualikan_penutup dipakai laporan hasil usaha agar jurnal
// penutup (nomor bukti JT-tahun) tidak menihilkan pendapatan dan beban periode yang ditutup.
function getSaldoAkun($kode_akun, $tanggal_akhir, $tanggal_mulai = null, $unit_usaha = null, $kecualikan_penutup = false) {
    $info_akun_q = query("SELECT saldo_normal FROM daftar_akun WHERE kode_akun = ?", [$kode_akun]);
    if (empty($info_akun_q)) { return 0; }
    $saldo_normal = $info_akun_q[0]['saldo_normal'];
    $sql_jurnal = "
        SELECT SUM(ju.debit) as total_debit, SUM(ju.kredit) as total_kredit 
        FROM jurnal_umum ju
        JOIN daftar_akun da ON ju.kode_akun = da.kode_akun
        WHERE ju.kode_akun = ? AND ju.tanggal <= ?";
    $params = [$kode_akun, $tanggal_akhir];
    if ($tanggal_mulai) {
        $sql_jurnal .= " AND ju.tanggal >= ?";
        $params[] = $tanggal_mulai;
    }
    if ($unit_usaha && $unit_usaha !== 'Konsolidasi') {
        $sql_jurnal .= " AND (da.unit_usaha = ? OR da.unit_usaha = 'Konsolidasi')";
        $params[] = $unit_usaha;
    }
    if ($kecualikan_penutup) {
        $sql_jurnal .= " AND ju.nomor_bukti NOT LIKE 'JT-%'";
    }
    $data_q = query($sql_jurnal, $params);
    $data = $data_q[0] ?? ['total_debit' => 0, 'total_kredit' => 0];
    $total_debit = $data['total_debit'] ?? 0;
    $total_kredit = $data['total_kredit'] ?? 0;
    if ($saldo_normal === 'Debit') {
        $saldo = $total_debit - $total_kredit;
    } else {
        $saldo = $total_kredit - $total_debit;
    }
    return $saldo;
}

function getSemuaPengaturan() {
    $pengaturan = [];
    $rows = query("SELECT pengaturan_key, pengaturan_value FROM pengaturan");
    if (empty($rows)) { return []; }
    foreach ($rows as $row) {
        $pengaturan[$row['pengaturan_key']] = $row['pengaturan_value'];
    }
    return $pengaturan;
}

function query_paginasi($sql_select_from, $sql_where, $params = [], $default_per_halaman = 25) {
    $halaman_sekarang = isset($_GET['pg']) ? (int)$_GET['pg'] : 1;
    $per_halaman = isset($_GET['limit']) ? (int)$_GET['limit'] : $default_per_halaman;
    // Lindungi dari argumen non-numerik (mis. string binding PDO yang tak sengaja
    // diteruskan ke parameter $default_per_halaman). Tanpa guard ini, nilai
    // seperti 'sss' lolos dari perbandingan "< 1" lalu menggagalkan ceil() dengan
    // TypeError "int / string" -> halaman kosong tanpa pesan.
    if (!is_numeric($per_halaman)) $per_halaman = 25;
    $per_halaman = (int)$per_halaman;
    if ($halaman_sekarang < 1) $halaman_sekarang = 1;
    if ($per_halaman < 1 || $per_halaman > 500) $per_halaman = 25;

    if (!is_array($params)) $params = [];

    $sql_total = "SELECT COUNT(*) as total FROM ($sql_select_from $sql_where) as subquery";
    $total_rows_data = query($sql_total, $params);
    $total_rows = $total_rows_data[0]['total'] ?? 0;
    $total_halaman = $total_rows > 0 ? ceil($total_rows / $per_halaman) : 1;
    if ($halaman_sekarang > $total_halaman) $halaman_sekarang = $total_halaman;
    $offset = ($halaman_sekarang - 1) * $per_halaman;
    
    $sql_data = "$sql_select_from $sql_where LIMIT ? OFFSET ?";
    $data_params = array_merge($params, [$per_halaman, $offset]);
    $rows = query($sql_data, $data_params);
    
    return ['data' => $rows, 'total_halaman' => $total_halaman, 'halaman_sekarang' => $halaman_sekarang, 'limit' => $per_halaman];
}

function render_paginasi($total_halaman, $halaman_sekarang) {
    if ($total_halaman <= 1) return;
    $params = $_GET;
    echo '<div class="join mt-6">';
    if ($halaman_sekarang > 1) {
        $params['pg'] = $halaman_sekarang - 1;
        echo '<a href="?' . http_build_query($params) . '" class="join-item btn">«</a>';
    }
    $params['pg'] = $halaman_sekarang;
    echo '<button class="join-item btn">Halaman ' . $halaman_sekarang . ' dari ' . $total_halaman . '</button>';
    if ($halaman_sekarang < $total_halaman) {
        $params['pg'] = $halaman_sekarang + 1;
        echo '<a href="?' . http_build_query($params) . '" class="join-item btn">»</a>';
    }
    echo '</div>';
}

function mapKelasAsetAkun($kategori_aset) {
    global $_PENGATURAN;
    $default_map = [
        'Tanah'                      => ['1.3.01.01', null, null],
        'Kendaraan'                  => ['1.3.02.01', $_PENGATURAN['akun_map_akumulasi_kendaraan'] ?? '1.3.07.01', $_PENGATURAN['akun_map_beban_penyusutan_kendaraan'] ?? '6.1.07.02'],
        'Peralatan dan Mesin'        => ['1.3.03.01', $_PENGATURAN['akun_map_akumulasi_peralatan'] ?? '1.3.07.02', $_PENGATURAN['akun_map_beban_penyusutan'] ?? '6.1.07.03'],
        'Bangunan'                   => ['1.3.05.01', $_PENGATURAN['akun_map_akumulasi_bangunan'] ?? '1.3.07.04', $_PENGATURAN['akun_map_beban_penyusutan_gedung'] ?? '6.1.07.05'],
        'Aset Tak Berwujud'          => ['1.4.01.01', $_PENGATURAN['akun_map_akumulasi_amortisasi'] ?? '1.4.02.01', $_PENGATURAN['akun_map_beban_amortisasi'] ?? '6.1.07.06'],
    ];
    return $default_map[$kategori_aset] ?? ['1.3.03.01', $_PENGATURAN['akun_map_akumulasi_peralatan'] ?? '1.3.07.02', $_PENGATURAN['akun_map_beban_penyusutan'] ?? '6.1.07.03'];
}

// Akumulasi penyusutan PER ASET (dari tabel pelacakan), bukan per-kategori.
function getAkumulasiAset($aset_id) {
    $q = query("SELECT COALESCE(SUM(beban), 0) AS akum FROM aset_tetap_penyusutan WHERE aset_id = ?", [$aset_id]);
    return (float)($q[0]['akum'] ?? 0);
}

function tambahPoinPPA($anggota_id, $jenis, $poin, $keterangan, $transaksi_id = null, $tanggal = null) {
    if ($poin <= 0) return;
    $tanggal_perolehan = $tanggal ?? date('Y-m-d');
    $sql = "INSERT INTO histori_poin_ppa (anggota_id, jenis_poin, jumlah_poin, keterangan, id_transaksi_terkait, tanggal_perolehan) VALUES (?, ?, ?, ?, ?, ?)";
    eksekusi($sql, [$anggota_id, $jenis, $poin, $keterangan, $transaksi_id, $tanggal_perolehan]);
}

function hitungSkorKredit($id) {
    global $_PENGATURAN; 
    $skor = 0;
    $rincian = [];
    
    $pembayaran_q = query("SELECT COUNT(pa.id) as total FROM pembayaran_angsuran pa JOIN pinjaman_anggota p ON pa.pinjaman_anggota_id = p.id WHERE p.anggota_id = ?", [$id]);
    $poin_pembayaran = ($pembayaran_q[0]['total'] ?? 0) * (int)($_PENGATURAN['skor_kredit_poin_per_pembayaran'] ?? 10);
    $skor += $poin_pembayaran;
    $rincian['Poin dari Pembayaran Angsuran'] = $poin_pembayaran;
    
    $simpanan_q = query("SELECT (SELECT COALESCE(SUM(jumlah), 0) FROM simpanan WHERE anggota_id = ?) + (SELECT COALESCE(SUM(CASE WHEN jenis_transaksi = 'Setor' THEN jumlah ELSE -jumlah END), 0) FROM simpanan_sukarela_transaksi WHERE anggota_id = ?) AS total_simpanan", [$id, $id]);
    $total_pinjaman_q = query("SELECT COALESCE(SUM(jumlah_pokok), 0) as total_pokok FROM pinjaman_anggota WHERE anggota_id = ?", [$id]);
    $total_pembayaran_pokok_q = query("SELECT COALESCE(SUM(pa.pokok_dibayar), 0) as total_bayar FROM pembayaran_angsuran pa JOIN pinjaman_anggota p ON pa.pinjaman_anggota_id = p.id WHERE p.anggota_id = ?", [$id]);
    
    $total_simpanan = $simpanan_q[0]['total_simpanan'] ?? 0;
    $sisa_pinjaman = ($total_pinjaman_q[0]['total_pokok'] ?? 0) - ($total_pembayaran_pokok_q[0]['total_bayar'] ?? 0);
    $poin_rasio = 0;

    if ($sisa_pinjaman > 0 && $total_simpanan > 0) {
        $rasio = $total_simpanan / $sisa_pinjaman;
        if ($rasio > (float)($_PENGATURAN['skor_kredit_rasio_batas_atas'] ?? 1)) {
            $poin_rasio = (int)($_PENGATURAN['skor_kredit_poin_rasio_atas'] ?? 100);
        } elseif ($rasio > (float)($_PENGATURAN['skor_kredit_rasio_batas_bawah'] ?? 0.5)) {
            $poin_rasio = (int)($_PENGATURAN['skor_kredit_poin_rasio_bawah'] ?? 50);
        } else {
            $poin_rasio = (int)($_PENGATURAN['skor_kredit_poin_rasio_dasar'] ?? 20);
        }
    } elseif ($total_simpanan > 0) {
        $poin_rasio = (int)($_PENGATURAN['skor_kredit_poin_rasio_atas'] ?? 100);
    }
    $skor += $poin_rasio;
    $rincian['Poin dari Rasio Simpanan vs Pinjaman'] = $poin_rasio;

    $anggota_q = query("SELECT tanggal_bergabung FROM anggota WHERE id = ?", [$id]);
    if(!empty($anggota_q)){
        $tgl_gabung = new DateTime($anggota_q[0]['tanggal_bergabung']);
        $tgl_sekarang = new DateTime();
        $lama_tahun = $tgl_gabung->diff($tgl_sekarang)->y;
        $poin_keanggotaan = $lama_tahun * (int)($_PENGATURAN['skor_kredit_poin_per_tahun_anggota'] ?? 5);
        $skor += $poin_keanggotaan;
        $rincian['Poin dari Lama Keanggotaan'] = $poin_keanggotaan;
    }

    $tgl_3bln_lalu = date('Y-m-d', strtotime('-3 months'));
    $belanja_q = query("SELECT id FROM penjualan WHERE anggota_id = ? AND tanggal_penjualan >= ? LIMIT 1", [$id, $tgl_3bln_lalu]);
    $poin_belanja = 0;
    if(!empty($belanja_q)){
        $poin_belanja = (int)($_PENGATURAN['skor_kredit_poin_aktivitas_belanja'] ?? 50);
        $skor += $poin_belanja;
    }
    $rincian['Poin dari Aktivitas Belanja'] = $poin_belanja;

    $rekomendasi = 'Perlu Tinjauan Lanjut';
    if($skor > (int)($_PENGATURAN['skor_kredit_batas_sangat_baik'] ?? 85)) {
        $rekomendasi = 'Sangat Baik (Rekomendasi disetujui otomatis)';
    } elseif($skor > (int)($_PENGATURAN['skor_kredit_batas_baik'] ?? 70)) {
        $rekomendasi = 'Baik (Rekomendasi verifikasi oleh staf)';
    }

    return ['skor' => round($skor), 'rekomendasi' => $rekomendasi, 'rincian' => $rincian];
}

function db_begin_transaction($koneksi) { $koneksi->beginTransaction(); }
function db_commit($koneksi) { $koneksi->commit(); }
function db_rollback($koneksi) { $koneksi->rollBack(); }
function db_insert_id($koneksi) { return $koneksi->lastInsertId(); }
function db_query_raw($koneksi, $sql) { return $koneksi->query($sql); }

// 3. Solusi N+1 Query: Hitung SHU/Laba Bersih menggunakan 1 query agregasi langsung ke SQLite
// [PERBAIKAN D-14] Jurnal penutup dikecualikan sehingga SHU periode yang telah ditutup tetap benar.
function hitungSHU($tanggal_mulai, $tanggal_selesai, $unit_usaha = 'Konsolidasi') {
    $params = [$tanggal_mulai, $tanggal_selesai];
    $where_unit = "";
    if ($unit_usaha !== 'Konsolidasi') {
        $where_unit = " AND (da.unit_usaha = ? OR da.unit_usaha = 'Konsolidasi') ";
        $params[] = $unit_usaha;
    }
    
    $sql = "
        SELECT SUM(ju.kredit - ju.debit) as shu
        FROM jurnal_umum ju
        JOIN daftar_akun da ON ju.kode_akun = da.kode_akun
        WHERE (da.kelompok_akun LIKE 'Pendapatan%' OR da.kelompok_akun LIKE 'Beban%')
          AND ju.tanggal BETWEEN ? AND ? $where_unit
          AND ju.nomor_bukti NOT LIKE 'JT-%'  -- [PERBAIKAN D-14] abaikan jurnal penutup
    ";
    
    $result = query($sql, $params);
    return (float)($result[0]['shu'] ?? 0);
}

// [PERBAIKAN D-27] Kamus istilah entitas: label mode koperasi tidak boleh memakai
// istilah BUM Desa (BUMDes, SPP, UEP, PADes, Penyertaan Modal Desa).
function labelEntitas() {
    return (defined('MODE_ENTITAS') && MODE_ENTITAS === 'BUMDes') ? 'BUMDes' : 'Koperasi';
}

function istilahEntitas($untuk_bumdes, $untuk_koperasi) {
    return (defined('MODE_ENTITAS') && MODE_ENTITAS === 'BUMDes') ? $untuk_bumdes : $untuk_koperasi;
}

// [PERBAIKAN A-15] Mencatat nilai sebelum/sesudah pada perubahan data master.
// Nilai sensitif (kata sandi/token) tidak disimpan ke jejak audit.
function catatLogPerubahan($aksi, $tabel, $id, $sebelum, $sesudah, $alasan = '') {
    $saring = function ($baris) {
        if (!is_array($baris)) { return $baris; }
        foreach (['kata_sandi', 'password', 'csrf_token'] as $kunci) {
            if (array_key_exists($kunci, $baris)) { $baris[$kunci] = '[disembunyikan]'; }
        }
        return $baris;
    };
    // [T-09 fase B] Simpan JSON di kolom terstruktur sekaligus tetap di keterangan
    // (kompatibilitas laporan/uji lama).
    $jsonSebelum = $sebelum === null ? null : json_encode($saring($sebelum), JSON_UNESCAPED_UNICODE);
    $jsonSesudah = $sesudah === null ? null : json_encode($saring($sesudah), JSON_UNESCAPED_UNICODE);
    $alasan = trim((string)$alasan);
    catatLog($aksi, 'Perubahan ' . $tabel . ' ID ' . $id
        . ': sebelum=' . ($jsonSebelum ?? 'null')
        . '; sesudah=' . ($jsonSesudah ?? 'null')
        . ($alasan !== '' ? '; alasan=' . $alasan : ''),
        [
            'objek_tabel' => $tabel,
            'objek_id' => (int)$id,
            'nilai_lama' => $jsonSebelum,
            'nilai_baru' => $jsonSesudah,
            'alasan' => $alasan !== '' ? $alasan : null,
        ]);
}
