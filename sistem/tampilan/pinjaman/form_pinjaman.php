<?php
$judulHalaman = 'Formulir Pinjaman Diterima';
$daftar_metode_bunga = daftarMetodeBungaPinjaman();
?>
<?php  ?>

<h1 class="text-3xl font-bold mb-6">Catat Pinjaman Baru</h1>

<div class="card bg-base-100 shadow-xl">
    <div class="card-body">
        <form action="<?= BASE_URL ?>sistem/proses/pinjaman/tambah_pinjaman.php" method="POST">
    <?php csrfInput(); ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Nama Kreditur (Pemberi Pinjaman)</span></label>
                    <input type="text" name="nama_kreditur" placeholder="Contoh: Bank ABC" class="input input-bordered" required>
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Nomor Kontrak (Opsional)</span></label>
                    <input type="text" name="nomor_kontrak" placeholder="Contoh: 001/PK/BANK/2026" class="input input-bordered">
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Tanggal Pinjaman Diterima</span></label>
                    <input type="date" name="tanggal_pinjaman" class="input input-bordered" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Jumlah Pokok Pinjaman (Rp)</span></label>
                    <input type="text" name="jumlah_pokok" placeholder="0" class="input input-bordered format-rupiah" required>
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Bunga (% per tahun)</span></label>
                    <input type="number" step="0.01" min="0" max="100" name="bunga_persen_tahun" class="input input-bordered" value="0" required>
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Jangka Waktu (bulan)</span></label>
                    <input type="number" min="1" max="600" name="jangka_waktu_bulan" class="input input-bordered" value="12" required>
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Metode Bunga</span></label>
                    <select name="metode_bunga" class="select select-bordered">
                        <?php foreach ($daftar_metode_bunga as $kunci => $label): ?>
                            <option value="<?= htmlspecialchars($kunci) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Masa Tenggang (bulan)</span></label>
                    <input type="number" min="0" max="599" name="grace_periode_bulan" class="input input-bordered" value="0" required>
                </div>
                <div class="form-control mb-4">
                    <label class="label"><span class="label-text">Biaya Administrasi (Rp)</span></label>
                    <input type="text" name="biaya_admin" placeholder="0" class="input input-bordered format-rupiah" value="0">
                </div>
            </div>
            <div class="form-control mb-4">
                <label class="label"><span class="label-text">Keterangan (Opsional)</span></label>
                <textarea name="keterangan" class="textarea textarea-bordered" placeholder="Tujuan pinjaman, agunan, dll."></textarea>
            </div>
            <p class="text-sm opacity-70">Jadwal angsuran disusun otomatis dari tanggal pinjaman. Pada masa tenggang, pokok ditunda dan hanya bunga yang jatuh tempo; sisa pokok setelah tenggang diamortisasi sesuai metode yang dipilih.</p>
            <div class="flex justify-end gap-2 mt-4">
                <a href="index.php?halaman=pinjaman/lihat_pinjaman" class="btn">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php  ?>
