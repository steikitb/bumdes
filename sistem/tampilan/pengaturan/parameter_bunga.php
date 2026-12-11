<?php
$judulHalaman = 'Parameter Bunga & Imbalan';
cekAkses('kelola_pengaturan');

$hari_ini = date('Y-m-d');
$bunga_kini = parameterBungaBerlaku('bunga_pinjaman_anggota', $hari_ini);
$imbalan_kini = parameterBungaBerlaku('imbalan_simpanan', $hari_ini);
$riwayat_bunga = riwayatParameterBunga('bunga_pinjaman_anggota');
$riwayat_imbalan = riwayatParameterBunga('imbalan_simpanan');
$status = $_GET['status'] ?? '';
$error = $_GET['error'] ?? '';
?>
<h1 class="text-3xl font-bold mb-2"><?= $judulHalaman ?></h1>
<p class="mb-6 text-base-content/80">Tarif dipakai menurut <strong>tanggal transaksi</strong>, bukan tanggal hari ini. Perubahan tarif disimpan bertanggal efektif agar transaksi lama tetap memakai tarif yang berlaku saat itu.</p>

<?php if ($status === 'sukses'): ?>
<div class="alert alert-success mb-4"><span>Parameter berhasil disimpan.</span></div>
<?php elseif ($status === 'gagal'): ?>
<div class="alert alert-error mb-4"><span><?= htmlspecialchars($error ?: 'Gagal menyimpan parameter.') ?></span></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <h2 class="card-title">Bunga Pinjaman Anggota</h2>
            <p class="text-sm">Berlaku hari ini: <strong><?= number_format($bunga_kini, 2, ',', '.') ?>% per tahun</strong></p>
            <form action="<?= BASE_URL ?>sistem/proses/pengaturan/simpan_parameter_bunga.php" method="POST" class="mt-2">
                <?php csrfInput(); ?>
                <input type="hidden" name="jenis" value="bunga_pinjaman_anggota">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="form-control"><label class="label"><span class="label-text">Nilai (% per tahun)</span></label><input type="number" step="0.01" min="0" max="100" name="nilai_persen" class="input input-bordered" required></div>
                    <div class="form-control"><label class="label"><span class="label-text">Berlaku mulai</span></label><input type="date" name="tanggal_efektif" class="input input-bordered" value="<?= $hari_ini ?>" required></div>
                </div>
                <div class="form-control mt-3"><label class="label"><span class="label-text">Keterangan (opsional)</span></label><input type="text" name="keterangan" class="input input-bordered" placeholder="Contoh: perubahan Permenkop"></div>
                <div class="card-actions justify-end mt-3"><button class="btn btn-primary btn-sm" type="submit">Simpan</button></div>
            </form>
            <div class="overflow-x-auto mt-4">
                <table class="table table-xs">
                    <thead><tr><th>Berlaku mulai</th><th class="text-right">Nilai</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    <?php if (empty($riwayat_bunga)): ?><tr><td colspan="3" class="opacity-60">Belum ada riwayat.</td></tr><?php endif; ?>
                    <?php foreach ($riwayat_bunga as $r): ?>
                        <tr><td class="font-mono"><?= htmlspecialchars($r['tanggal_efektif']) ?></td><td class="text-right"><?= number_format((float)$r['nilai_persen'], 2, ',', '.') ?>%</td><td><?= htmlspecialchars($r['keterangan'] ?? '') ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <h2 class="card-title">Imbalan Simpanan</h2>
            <p class="text-sm">Berlaku hari ini: <strong><?= number_format($imbalan_kini, 2, ',', '.') ?>% per tahun</strong></p>
            <form action="<?= BASE_URL ?>sistem/proses/pengaturan/simpan_parameter_bunga.php" method="POST" class="mt-2">
                <?php csrfInput(); ?>
                <input type="hidden" name="jenis" value="imbalan_simpanan">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="form-control"><label class="label"><span class="label-text">Nilai (% per tahun)</span></label><input type="number" step="0.01" min="0" max="100" name="nilai_persen" class="input input-bordered" required></div>
                    <div class="form-control"><label class="label"><span class="label-text">Berlaku mulai</span></label><input type="date" name="tanggal_efektif" class="input input-bordered" value="<?= $hari_ini ?>" required></div>
                </div>
                <div class="form-control mt-3"><label class="label"><span class="label-text">Keterangan (opsional)</span></label><input type="text" name="keterangan" class="input input-bordered" placeholder="Contoh: perubahan Permenkop"></div>
                <div class="card-actions justify-end mt-3"><button class="btn btn-primary btn-sm" type="submit">Simpan</button></div>
            </form>
            <div class="overflow-x-auto mt-4">
                <table class="table table-xs">
                    <thead><tr><th>Berlaku mulai</th><th class="text-right">Nilai</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    <?php if (empty($riwayat_imbalan)): ?><tr><td colspan="3" class="opacity-60">Belum ada riwayat.</td></tr><?php endif; ?>
                    <?php foreach ($riwayat_imbalan as $r): ?>
                        <tr><td class="font-mono"><?= htmlspecialchars($r['tanggal_efektif']) ?></td><td class="text-right"><?= number_format((float)$r['nilai_persen'], 2, ',', '.') ?>%</td><td><?= htmlspecialchars($r['keterangan'] ?? '') ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
