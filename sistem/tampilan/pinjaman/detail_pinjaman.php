<?php
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: ' . BASE_URL . 'index.php?halaman=pinjaman/lihat_pinjaman');
    exit;
}
$id = (int)$_GET['id'];
$pinjaman = query("SELECT * FROM pinjaman_diterima WHERE id = ?", [$id]);
if (empty($pinjaman)) {
    header('Location: ' . BASE_URL . 'index.php?halaman=pinjaman/lihat_pinjaman');
    exit;
}
$pinjaman = $pinjaman[0];
$pembayaran = query("SELECT * FROM pembayaran_pinjaman WHERE pinjaman_id = ? ORDER BY tanggal_bayar DESC", [$id]);

$total_dibayar = query("SELECT SUM(pokok_dibayar) as total FROM pembayaran_pinjaman WHERE pinjaman_id = ?", [$id])[0]['total'] ?? 0;
$sisa_pokok = max(0, $pinjaman['jumlah_pokok'] - $total_dibayar);
$judulHalaman = 'Detail Pinjaman';

// [PERBAIKAN A-07] Jadwal kontrak, sisa per angsuran, dan reklasifikasi bagian lancar.
$alokasi_jadwal = alokasiPokokJadwal($id);
$reklasifikasi = empty($alokasi_jadwal) ? null : ringkasanReklasifikasiPinjaman($id);
$angsuran_berikut = angsuranBerikutnya($id);
$metode_bunga = daftarMetodeBungaPinjaman();
$riwayat_kontrak = query("SELECT tanggal_perubahan, keterangan FROM riwayat_kontrak_pinjaman WHERE pinjaman_id = ? ORDER BY tanggal_perubahan DESC, id DESC", [$id]);
$sisa_angsuran = 0;
foreach ($alokasi_jadwal as $baris_jadwal) {
    if ((float)$baris_jadwal['sisa_pokok'] > 0) { $sisa_angsuran++; }
}
$status = $_GET['status'] ?? '';
$error = $_GET['error'] ?? '';
?>
<?php  ?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Detail Pinjaman dari <?= htmlspecialchars($pinjaman['nama_kreditur']) ?></h1>
    <a href="index.php?halaman=pinjaman/lihat_pinjaman" class="btn btn-ghost">← Kembali ke Daftar</a>
</div>

<?php if ($status === 'kontrak_sukses'): ?>
<div class="alert alert-success mb-4"><span>Kontrak dan jadwal angsuran berhasil disimpan.</span></div>
<?php elseif ($status === 'kontrak_gagal'): ?>
<div class="alert alert-error mb-4"><span><?= htmlspecialchars($error ?: 'Gagal menyimpan kontrak.') ?></span></div>
<?php elseif ($status === 'ubah_sukses'): ?>
<div class="alert alert-success mb-4"><span>Perubahan kontrak tersimpan dan jadwal angsuran disusun ulang dari sisa pokok.</span></div>
<?php elseif ($status === 'ubah_gagal'): ?>
<div class="alert alert-error mb-4"><span><?= htmlspecialchars($error ?: 'Gagal mengubah kontrak.') ?></span></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <div class="card bg-base-100 shadow-xl mb-6">
            <div class="card-body">
                <h2 class="card-title">Kontrak & Jadwal Angsuran</h2>
                <?php if (empty($alokasi_jadwal)): ?>
                    <p class="text-sm opacity-80">Pinjaman ini belum memiliki jadwal angsuran. Lengkapi ketentuan kontrak agar jadwal dan reklasifikasi bagian lancar dapat dihitung.</p>
                    <?php if ($total_dibayar <= 0): ?>
                    <form action="<?= BASE_URL ?>sistem/proses/pinjaman/simpan_kontrak_pinjaman.php" method="POST" class="mt-2">
                        <?php csrfInput(); ?>
                        <input type="hidden" name="pinjaman_id" value="<?= $id ?>">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="form-control"><label class="label"><span class="label-text">Bunga (% per tahun)</span></label><input type="number" step="0.01" min="0" max="100" name="bunga_persen_tahun" class="input input-bordered input-sm" value="0" required></div>
                            <div class="form-control"><label class="label"><span class="label-text">Jangka waktu (bulan)</span></label><input type="number" min="1" max="600" name="jangka_waktu_bulan" class="input input-bordered input-sm" value="12" required></div>
                            <div class="form-control"><label class="label"><span class="label-text">Masa tenggang (bulan)</span></label><input type="number" min="0" max="599" name="grace_periode_bulan" class="input input-bordered input-sm" value="0" required></div>
                            <div class="form-control"><label class="label"><span class="label-text">Metode bunga</span></label>
                                <select name="metode_bunga" class="select select-bordered select-sm">
                                    <?php foreach ($metode_bunga as $kunci => $label): ?>
                                        <option value="<?= htmlspecialchars($kunci) ?>"><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-control"><label class="label"><span class="label-text">Nomor kontrak (opsional)</span></label><input type="text" name="nomor_kontrak" class="input input-bordered input-sm"></div>
                        </div>
                        <div class="card-actions justify-end mt-3"><button type="submit" class="btn btn-primary btn-sm">Simpan Kontrak</button></div>
                    </form>
                    <?php else: ?>
                    <p class="text-sm text-warning">Sudah ada pembayaran, sehingga jadwal tidak dapat disusun otomatis.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="flex flex-wrap gap-2 text-sm">
                        <span class="badge badge-outline">Metode: <?= htmlspecialchars($metode_bunga[$pinjaman['metode_bunga']] ?? $pinjaman['metode_bunga']) ?></span>
                        <span class="badge badge-outline">Bunga: <?= number_format((float)$pinjaman['bunga_persen_tahun'], 2, ',', '.') ?>% / tahun</span>
                        <span class="badge badge-outline">Jangka: <?= (int)$pinjaman['jangka_waktu_bulan'] ?> bulan</span>
                        <span class="badge badge-outline">Tenggang: <?= (int)$pinjaman['grace_periode_bulan'] ?> bulan</span>
                        <?php if (!empty($pinjaman['nomor_kontrak'])): ?><span class="badge badge-outline">Kontrak: <?= htmlspecialchars($pinjaman['nomor_kontrak']) ?></span><?php endif; ?>
                    </div>
                    <div class="overflow-x-auto mt-3">
                        <table class="table table-xs">
                            <thead>
                                <tr>
                                    <th>Ke</th><th>Jatuh Tempo</th>
                                    <th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Total</th>
                                    <th class="text-right">Dibayar</th><th class="text-right">Sisa Pokok</th><th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $hari_ini = date('Y-m-d'); ?>
                                <?php foreach ($alokasi_jadwal as $r): ?>
                                    <?php
                                        $sisa_baris = (float)$r['sisa_pokok'];
                                        $lunas = $sisa_baris <= 0;
                                        $terlambat = !$lunas && $r['tanggal_jatuh_tempo'] < $hari_ini;
                                    ?>
                                    <tr class="<?= $angsuran_berikut && (int)$angsuran_berikut['angsuran_ke'] === (int)$r['angsuran_ke'] ? 'bg-base-200' : '' ?>">
                                        <td><?= (int)$r['angsuran_ke'] ?></td>
                                        <td class="font-mono"><?= htmlspecialchars($r['tanggal_jatuh_tempo']) ?></td>
                                        <td class="text-right">Rp <?= number_format((float)$r['pokok'], 2, ',', '.') ?></td>
                                        <td class="text-right">Rp <?= number_format((float)$r['bunga'], 2, ',', '.') ?></td>
                                        <td class="text-right">Rp <?= number_format((float)$r['total'], 2, ',', '.') ?></td>
                                        <td class="text-right">Rp <?= number_format((float)$r['pokok_dibayar'], 2, ',', '.') ?></td>
                                        <td class="text-right font-bold">Rp <?= number_format($sisa_baris, 2, ',', '.') ?></td>
                                        <td>
                                            <?php if ($lunas): ?><span class="badge badge-success badge-xs">Lunas</span>
                                            <?php elseif ($terlambat): ?><span class="badge badge-error badge-xs">Terlambat</span>
                                            <?php else: ?><span class="badge badge-ghost badge-xs">Belum</span><?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($sisa_angsuran > 0): ?>
                    <details class="collapse collapse-arrow bg-base-200 mt-4">
                        <summary class="collapse-title text-sm font-medium">Ubah Kontrak (tarif/tenor) — sisa <?= $sisa_angsuran ?> angsuran, pokok Rp <?= number_format(array_sum(array_column($alokasi_jadwal, 'sisa_pokok')), 0, ',', '.') ?></summary>
                        <div class="collapse-content">
                            <p class="text-xs opacity-70 mb-2">Jadwal baru dihitung dari sisa pokok dan dimulai pada angsuran ke-<?= (int)$angsuran_berikut['angsuran_ke'] ?>. Jadwal dan ketentuan lama diarsipkan.</p>
                            <form action="<?= BASE_URL ?>sistem/proses/pinjaman/ubah_kontrak_pinjaman.php" method="POST">
                                <?php csrfInput(); ?>
                                <input type="hidden" name="pinjaman_id" value="<?= $id ?>">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div class="form-control"><label class="label"><span class="label-text">Tanggal perubahan</span></label><input type="date" name="tanggal_perubahan" class="input input-bordered input-sm" value="<?= date('Y-m-d') ?>" required></div>
                                    <div class="form-control"><label class="label"><span class="label-text">Bunga baru (% / tahun)</span></label><input type="number" step="0.01" min="0" max="100" name="bunga_persen_tahun" class="input input-bordered input-sm" value="<?= htmlspecialchars((string)$pinjaman['bunga_persen_tahun']) ?>" required></div>
                                    <div class="form-control"><label class="label"><span class="label-text">Sisa jangka (bulan)</span></label><input type="number" min="1" max="600" name="jangka_waktu_bulan" class="input input-bordered input-sm" value="<?= max(1, $sisa_angsuran) ?>" required></div>
                                    <div class="form-control"><label class="label"><span class="label-text">Metode bunga</span></label>
                                        <select name="metode_bunga" class="select select-bordered select-sm">
                                            <?php foreach ($metode_bunga as $kunci => $label): ?>
                                                <option value="<?= htmlspecialchars($kunci) ?>" <?= $pinjaman['metode_bunga'] === $kunci ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-control"><label class="label"><span class="label-text">Masa tenggang baru (bulan)</span></label><input type="number" min="0" max="599" name="grace_periode_bulan" class="input input-bordered input-sm" value="0" required></div>
                                    <div class="form-control"><label class="label"><span class="label-text">Nomor kontrak</span></label><input type="text" name="nomor_kontrak" class="input input-bordered input-sm" value="<?= htmlspecialchars((string)($pinjaman['nomor_kontrak'] ?? '')) ?>"></div>
                                </div>
                                <div class="form-control mt-3"><label class="label"><span class="label-text">Alasan perubahan (wajib)</span></label><input type="text" name="alasan" class="input input-bordered input-sm" placeholder="Contoh: addendum restrukturisasi 2026" required></div>
                                <div class="card-actions justify-end mt-3"><button type="submit" class="btn btn-warning btn-sm">Simpan Perubahan Kontrak</button></div>
                            </form>
                        </div>
                    </details>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($riwayat_kontrak)): ?>
        <div class="card bg-base-100 shadow-xl mb-6">
            <div class="card-body">
                <h2 class="card-title">Riwayat Perubahan Kontrak</h2>
                <table class="table table-xs">
                    <thead><tr><th>Tanggal</th><th>Alasan</th></tr></thead>
                    <tbody>
                    <?php foreach ($riwayat_kontrak as $rk): ?>
                        <tr><td class="font-mono"><?= htmlspecialchars($rk['tanggal_perubahan']) ?></td><td><?= htmlspecialchars((string)$rk['keterangan']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="card bg-base-100 shadow-xl">
            <div class="card-body">
                <h2 class="card-title">Riwayat Pembayaran</h2>
                 <div class="overflow-x-auto">
                    <table class="table w-full">
                        <thead>
                            <tr>
                                <th>Tanggal</th><th>Pokok Dibayar</th><th>Bunga Dibayar</th><th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pembayaran)): ?>
                                <tr><td colspan="4" class="text-center">Belum ada pembayaran.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pembayaran as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars(date('d M Y', strtotime($item['tanggal_bayar']))) ?></td>
                                    <td>Rp <?= number_format($item['pokok_dibayar'], 0, ',', '.') ?></td>
                                    <td>Rp <?= number_format($item['bunga_dibayar'], 0, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($item['keterangan']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card bg-base-100 shadow-xl mb-6">
            <div class="card-body">
                <h2 class="card-title">Informasi Pinjaman</h2>
                <p><strong>Pokok Awal:</strong><br>Rp <?= number_format($pinjaman['jumlah_pokok'], 0, ',', '.') ?></p>
                <p><strong>Sisa Pokok:</strong><br><span class="text-2xl font-bold">Rp <?= number_format($sisa_pokok, 0, ',', '.') ?></span></p>
                <?php if ((float)$pinjaman['biaya_admin'] > 0): ?>
                <p><strong>Biaya Administrasi:</strong><br>Rp <?= number_format((float)$pinjaman['biaya_admin'], 0, ',', '.') ?></p>
                <?php endif; ?>
                <p><strong>Keterangan:</strong><br><?= htmlspecialchars($pinjaman['keterangan']) ?></p>
            </div>
        </div>

        <?php if ($reklasifikasi): ?>
        <div class="card bg-base-100 shadow-xl mb-6">
            <div class="card-body">
                <h2 class="card-title">Reklasifikasi Bagian Lancar</h2>
                <p class="text-sm opacity-80">Berdasarkan jatuh tempo sampai <span class="font-mono"><?= htmlspecialchars($reklasifikasi['batas']) ?></span> (12 bulan).</p>
                <p class="mt-2"><strong>Bagian lancar:</strong><br>Rp <?= number_format($reklasifikasi['bagian_lancar'], 0, ',', '.') ?></p>
                <p><strong>Jangka panjang:</strong><br>Rp <?= number_format($reklasifikasi['bagian_jangka_panjang'], 0, ',', '.') ?></p>
                <p class="text-sm opacity-70">Total sisa pokok: Rp <?= number_format($reklasifikasi['total'], 0, ',', '.') ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="card bg-base-100 shadow-xl">
            <div class="card-body">
                <h2 class="card-title">Catat Pembayaran Baru</h2>
                <?php if ($angsuran_berikut): ?>
                <p class="text-xs opacity-70">Angsuran berikutnya ke-<?= (int)$angsuran_berikut['angsuran_ke'] ?>, jatuh tempo <?= htmlspecialchars($angsuran_berikut['tanggal_jatuh_tempo']) ?>.</p>
                <?php endif; ?>
                <form action="<?= BASE_URL ?>sistem/proses/pinjaman/proses_pembayaran.php" method="POST">
    <?php csrfInput(); ?>
                     <input type="hidden" name="pinjaman_id" value="<?= $id ?>">
                     <div class="form-control mb-2"><label class="label"><span class="label-text">Tanggal Bayar</span></label><input type="date" name="tanggal_bayar" class="input input-sm input-bordered" required value="<?= date('Y-m-d') ?>"></div>
                     <div class="form-control mb-2"><label class="label"><span class="label-text">Pokok Dibayar (Rp)</span></label><input type="text" name="pokok_dibayar" placeholder="0" class="input input-sm input-bordered format-rupiah" required value="<?= $angsuran_berikut ? (int)round($angsuran_berikut['pokok']) : '' ?>"></div>
                     <div class="form-control mb-2"><label class="label"><span class="label-text">Bunga Dibayar (Rp)</span></label><input type="text" name="bunga_dibayar" placeholder="0" class="input input-sm input-bordered format-rupiah" required value="<?= $angsuran_berikut ? (int)round($angsuran_berikut['bunga']) : '' ?>"></div>
                     <div class="form-control mb-2"><label class="label"><span class="label-text">Keterangan</span></label><input type="text" name="keterangan" placeholder="Angsuran ke-X" class="input input-sm input-bordered"></div>
                     <button type="submit" class="btn btn-primary btn-block mt-4" <?= ($sisa_pokok <= 0) ? 'disabled' : '' ?>>Simpan Pembayaran</button>
                </form>
                <?php if ($sisa_pokok > 0): ?>
                <div class="divider my-3 text-xs">atau</div>
                <form action="<?= BASE_URL ?>sistem/proses/pinjaman/proses_pembayaran.php" method="POST" onsubmit="return confirm('Lunasi seluruh sisa pokok Rp <?= number_format($sisa_pokok, 0, ',', '.') ?>?');">
                    <?php csrfInput(); ?>
                    <input type="hidden" name="pinjaman_id" value="<?= $id ?>">
                    <input type="hidden" name="tanggal_bayar" value="<?= date('Y-m-d') ?>">
                    <input type="hidden" name="pokok_dibayar" value="<?= (int)round($sisa_pokok) ?>">
                    <input type="hidden" name="keterangan" value="Pelunasan dipercepat">
                    <div class="form-control mb-2"><label class="label"><span class="label-text">Bunga pelunasan (opsional)</span></label><input type="text" name="bunga_dibayar" class="input input-sm input-bordered format-rupiah" value="0"></div>
                    <button type="submit" class="btn btn-warning btn-sm btn-block">Pelunasan Dipercepat (sisa pokok)</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php  ?>
