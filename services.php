<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$pageTitle = 'Layanan & Staff';

$flash = null;
$error = null;
$editService = null;
$editStaff = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['form_type'] ?? '';
    if ($type === 'add_service') {
        $nama = trim($_POST['nama_layanan'] ?? '');
        $kat = $_POST['kategori'] ?? 'Kesehatan';
        $harga = (float)($_POST['harga'] ?? 0);
        $durasi = max(5, (int)($_POST['durasi_menit'] ?? 30));
        $desk = trim($_POST['deskripsi'] ?? '');
        if ($nama === '' || $harga <= 0) {
            $error = 'Nama layanan dan harga valid wajib diisi.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO services (nama_layanan, kategori, harga, durasi_menit, deskripsi) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $kat, $harga, $durasi, $desk]);
            $flash = 'Layanan baru berhasil ditambahkan.';
        }
    } elseif ($type === 'update_service') {
        $id = (int)($_POST['id_service'] ?? 0);
        $nama = trim($_POST['nama_layanan'] ?? '');
        $kat = $_POST['kategori'] ?? 'Kesehatan';
        $harga = (float)($_POST['harga'] ?? 0);
        $durasi = max(5, (int)($_POST['durasi_menit'] ?? 30));
        $desk = trim($_POST['deskripsi'] ?? '');
        if ($id <= 0 || $nama === '' || $harga <= 0) {
            $error = 'Data layanan tidak valid.';
        } else {
            $stmt = $pdo->prepare("UPDATE services SET nama_layanan = ?, kategori = ?, harga = ?, durasi_menit = ?, deskripsi = ? WHERE id_service = ?");
            $stmt->execute([$nama, $kat, $harga, $durasi, $desk, $id]);
            $flash = 'Layanan berhasil diperbarui.';
        }
    } elseif ($type === 'delete_service') {
        try {
            $stmt = $pdo->prepare("DELETE FROM services WHERE id_service = ?");
            $stmt->execute([(int)$_POST['id_service']]);
            $flash = 'Layanan berhasil dihapus.';
        } catch (PDOException $ex) {
            $error = 'Layanan tidak dapat dihapus karena sudah digunakan pada transaksi kunjungan.';
        }
    } elseif ($type === 'add_staff') {
        $nama = trim($_POST['nama_staff'] ?? '');
        $jabatan = $_POST['jabatan'] ?? 'Dokter Hewan';
        $spes = trim($_POST['spesialisasi'] ?? 'Umum');
        $hp = trim($_POST['no_hp'] ?? '');
        $status = $_POST['status_aktif'] ?? 'Aktif';
        if ($nama === '' || $hp === '') {
            $error = 'Nama staff dan No. HP wajib diisi.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO staff (nama_staff, jabatan, spesialisasi, no_hp, status_aktif) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $jabatan, $spes !== '' ? $spes : 'Umum', $hp, $status]);
            $flash = 'Data petugas / dokter berhasil ditambahkan.';
        }
    } elseif ($type === 'update_staff') {
        $id = (int)($_POST['id_staff'] ?? 0);
        $nama = trim($_POST['nama_staff'] ?? '');
        $jabatan = $_POST['jabatan'] ?? 'Dokter Hewan';
        $spes = trim($_POST['spesialisasi'] ?? 'Umum');
        $hp = trim($_POST['no_hp'] ?? '');
        $status = $_POST['status_aktif'] ?? 'Aktif';
        if ($id <= 0 || $nama === '' || $hp === '') {
            $error = 'Data petugas tidak valid.';
        } else {
            $stmt = $pdo->prepare("UPDATE staff SET nama_staff = ?, jabatan = ?, spesialisasi = ?, no_hp = ?, status_aktif = ? WHERE id_staff = ?");
            $stmt->execute([$nama, $jabatan, $spes !== '' ? $spes : 'Umum', $hp, $status, $id]);
            $flash = 'Data petugas berhasil diperbarui.';
        }
    } elseif ($type === 'delete_staff') {
        try {
            $stmt = $pdo->prepare("DELETE FROM staff WHERE id_staff = ?");
            $stmt->execute([(int)$_POST['id_staff']]);
            $flash = 'Data petugas berhasil dihapus.';
        } catch (PDOException $ex) {
            $error = 'Petugas tidak dapat dihapus karena sudah menangani transaksi kunjungan.';
        }
    }
}

if (isset($_GET['edit_service'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id_service = ?");
    $stmt->execute([(int)$_GET['edit_service']]);
    $editService = $stmt->fetch() ?: null;
}

if (isset($_GET['edit_staff'])) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id_staff = ?");
    $stmt->execute([(int)$_GET['edit_staff']]);
    $editStaff = $stmt->fetch() ?: null;
}

$services = $pdo->query("SELECT * FROM services ORDER BY kategori, nama_layanan")->fetchAll();
$staffList = $pdo->query("SELECT * FROM staff ORDER BY jabatan, nama_staff")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Layanan &amp; Tenaga Medis</h1>
        <p class="page-subtitle">Daftar tarif layanan perawatan dan dokter/groomer</p>
    </div>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title"><?= $editService ? 'Edit Layanan' : 'Tambah Layanan Baru' ?></h2>
        <form method="post" class="form-grid">
            <input type="hidden" name="form_type" value="<?= $editService ? 'update_service' : 'add_service' ?>">
            <?php if ($editService): ?>
                <input type="hidden" name="id_service" value="<?= (int)$editService['id_service'] ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>Nama Layanan *</label>
                <input type="text" name="nama_layanan" required value="<?= e($editService['nama_layanan'] ?? '') ?>" placeholder="Contoh: Grooming Kucing">
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori">
                    <?php foreach (['Kesehatan', 'Grooming', 'Vaksinasi', 'Penitipan'] as $kat): ?>
                        <option value="<?= $kat ?>" <?= (($editService['kategori'] ?? '') === $kat) ? 'selected' : '' ?>><?= $kat ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Harga (Rp) *</label>
                <input type="number" name="harga" required min="1000" step="1000" value="<?= e((string)($editService['harga'] ?? '')) ?>" placeholder="100000">
            </div>
            <div class="form-group">
                <label>Durasi (Menit)</label>
                <input type="number" name="durasi_menit" value="<?= (int)($editService['durasi_menit'] ?? 30) ?>" min="5">
            </div>
            <div class="form-group full">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="2" placeholder="Keterangan layanan"><?= e($editService['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="form-group full" style="flex-direction:row;gap:10px;">
                <button type="submit" class="btn btn-primary"><?= $editService ? 'Simpan Perubahan' : 'Simpan Layanan' ?></button>
                <?php if ($editService): ?>
                    <a href="services.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title"><?= $editStaff ? 'Edit Dokter / Groomer' : 'Tambah Dokter / Groomer' ?></h2>
        <form method="post" class="form-grid">
            <input type="hidden" name="form_type" value="<?= $editStaff ? 'update_staff' : 'add_staff' ?>">
            <?php if ($editStaff): ?>
                <input type="hidden" name="id_staff" value="<?= (int)$editStaff['id_staff'] ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>Nama Petugas *</label>
                <input type="text" name="nama_staff" required value="<?= e($editStaff['nama_staff'] ?? '') ?>" placeholder="Contoh: drh. Andi">
            </div>
            <div class="form-group">
                <label>Jabatan</label>
                <select name="jabatan">
                    <?php foreach (['Dokter Hewan', 'Groomer', 'Perawat Hewan'] as $jab): ?>
                        <option value="<?= $jab ?>" <?= (($editStaff['jabatan'] ?? '') === $jab) ? 'selected' : '' ?>><?= $jab ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Spesialisasi</label>
                <input type="text" name="spesialisasi" value="<?= e($editStaff['spesialisasi'] ?? '') ?>" placeholder="Penyakit Dalam / Grooming">
            </div>
            <div class="form-group">
                <label>No. HP *</label>
                <input type="text" name="no_hp" required value="<?= e($editStaff['no_hp'] ?? '') ?>" placeholder="0812xxxxxxxx">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status_aktif">
                    <option value="Aktif" <?= (($editStaff['status_aktif'] ?? 'Aktif') === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="Nonaktif" <?= (($editStaff['status_aktif'] ?? '') === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="form-group full" style="flex-direction:row;gap:10px;">
                <button type="submit" class="btn btn-primary"><?= $editStaff ? 'Simpan Perubahan' : 'Simpan Petugas' ?></button>
                <?php if ($editStaff): ?>
                    <a href="services.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <h2 class="card-title">Katalog Layanan PET-CARE</h2>
    <table>
        <thead>
            <tr>
                <th>Layanan</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Durasi</th>
                <th>Deskripsi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($services as $s): ?>
            <tr>
                <td><strong><?= e($s['nama_layanan']) ?></strong></td>
                <td><span class="badge badge-info"><?= e($s['kategori']) ?></span></td>
                <td><?= formatRupiah($s['harga']) ?></td>
                <td><?= (int)$s['durasi_menit'] ?> menit</td>
                <td><?= e($s['deskripsi'] ?? '-') ?></td>
                <td>
                    <div class="actions-row">
                        <a href="services.php?edit_service=<?= (int)$s['id_service'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <form method="post" onsubmit="return confirm('Hapus layanan ini?');">
                            <input type="hidden" name="form_type" value="delete_service">
                            <input type="hidden" name="id_service" value="<?= (int)$s['id_service'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h2 class="card-title">Daftar Dokter &amp; Staff</h2>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Jabatan</th>
                <th>Spesialisasi</th>
                <th>No. HP</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($staffList as $st): ?>
            <tr>
                <td><strong><?= e($st['nama_staff']) ?></strong></td>
                <td><?= e($st['jabatan']) ?></td>
                <td><?= e($st['spesialisasi']) ?></td>
                <td><?= e($st['no_hp']) ?></td>
                <td><span class="badge <?= $st['status_aktif'] === 'Aktif' ? 'badge-success' : 'badge-muted' ?>"><?= e($st['status_aktif']) ?></span></td>
                <td>
                    <div class="actions-row">
                        <a href="services.php?edit_staff=<?= (int)$st['id_staff'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <form method="post" onsubmit="return confirm('Hapus petugas ini?');">
                            <input type="hidden" name="form_type" value="delete_staff">
                            <input type="hidden" name="id_staff" value="<?= (int)$st['id_staff'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
