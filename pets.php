<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$pageTitle = 'Data Hewan Peliharaan';

$flash = null;
$error = null;
$editPet = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $idOwner = (int)($_POST['id_owner'] ?? 0);
    $namaHewan = trim($_POST['nama_hewan'] ?? '');
    $jenis = trim($_POST['jenis_hewan'] ?? '');
    $ras = trim($_POST['ras'] ?? '-');
    $kelamin = $_POST['jenis_kelamin'] ?? 'Jantan';
    $umur = max(0, (int)($_POST['umur_bulan'] ?? 1));
    $berat = max(0.1, (float)($_POST['berat_kg'] ?? 1.0));

    if ($action === 'create') {
        if ($idOwner <= 0 || $namaHewan === '' || $jenis === '') {
            $error = 'Pemilik, nama hewan, dan jenis hewan wajib diisi.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO pets (id_owner, nama_hewan, jenis_hewan, ras, jenis_kelamin, umur_bulan, berat_kg) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$idOwner, $namaHewan, $jenis, $ras !== '' ? $ras : '-', $kelamin, $umur, $berat]);
            $flash = 'Data hewan peliharaan berhasil ditambahkan.';
        }
    } elseif ($action === 'update') {
        $idPet = (int)($_POST['id_pet'] ?? 0);
        if ($idPet <= 0 || $idOwner <= 0 || $namaHewan === '' || $jenis === '') {
            $error = 'Data hewan tidak lengkap.';
        } else {
            $stmt = $pdo->prepare("UPDATE pets SET id_owner = ?, nama_hewan = ?, jenis_hewan = ?, ras = ?, jenis_kelamin = ?, umur_bulan = ?, berat_kg = ? WHERE id_pet = ?");
            $stmt->execute([$idOwner, $namaHewan, $jenis, $ras !== '' ? $ras : '-', $kelamin, $umur, $berat, $idPet]);
            $flash = 'Data hewan peliharaan berhasil diperbarui.';
        }
    } elseif ($action === 'delete') {
        $idPet = (int)($_POST['id_pet'] ?? 0);
        if ($idPet > 0) {
            $stmt = $pdo->prepare("DELETE FROM pets WHERE id_pet = ?");
            $stmt->execute([$idPet]);
            $flash = 'Data hewan berhasil dihapus.';
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pets WHERE id_pet = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editPet = $stmt->fetch() ?: null;
}

$ownersList = $pdo->query("SELECT id_owner, nama_pemilik FROM owners ORDER BY nama_pemilik ASC")->fetchAll();
$pets = $pdo->query("
    SELECT p.*, o.nama_pemilik, o.no_hp
    FROM pets p
    INNER JOIN owners o ON p.id_owner = o.id_owner
    ORDER BY p.id_pet DESC
")->fetchAll();

$jenisOptions = [
    'Kucing', 'Anjing', 'Kelinci', 'Burung', 'Hamster',
    'Kura-kura', 'Sugar Glider', 'Landak Mini', 'Iguana',
    'Marmut', 'Ikan Hias', 'Musang', 'Ular', 'Lainnya'
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Data Hewan Peliharaan</h1>
        <p class="page-subtitle">Kelola data pasien hewan peliharaan</p>
    </div>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="card">
    <h2 class="card-title"><?= $editPet ? 'Edit Data Hewan' : 'Tambah Hewan Baru' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="<?= $editPet ? 'update' : 'create' ?>">
        <?php if ($editPet): ?>
            <input type="hidden" name="id_pet" value="<?= (int)$editPet['id_pet'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>Pemilik *</label>
            <select name="id_owner" required>
                <option value="">-- Pilih Pemilik --</option>
                <?php foreach ($ownersList as $o): ?>
                    <option value="<?= (int)$o['id_owner'] ?>" <?= (($editPet['id_owner'] ?? 0) == $o['id_owner']) ? 'selected' : '' ?>>
                        <?= e($o['nama_pemilik']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Nama Hewan *</label>
            <input type="text" name="nama_hewan" required value="<?= e($editPet['nama_hewan'] ?? '') ?>" placeholder="Contoh: Mochi">
        </div>
        <div class="form-group">
            <label>Jenis Hewan * <small style="font-weight:400;color:#9d174d;">(Semua jenis hewan bisa didaftarkan)</small></label>
            <input type="text" name="jenis_hewan" list="jenis-hewan-list" required value="<?= e($editPet['jenis_hewan'] ?? '') ?>" placeholder="Pilih atau ketik jenis hewan apa saja...">
            <datalist id="jenis-hewan-list">
                <?php foreach ($jenisOptions as $j): ?>
                    <option value="<?= e($j) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="form-group">
            <label>Ras</label>
            <input type="text" name="ras" value="<?= e($editPet['ras'] ?? '') ?>" placeholder="Persian / Golden / Domestik">
        </div>
        <div class="form-group">
            <label>Jenis Kelamin *</label>
            <select name="jenis_kelamin" required>
                <option value="Jantan" <?= (($editPet['jenis_kelamin'] ?? '') === 'Jantan') ? 'selected' : '' ?>>Jantan</option>
                <option value="Betina" <?= (($editPet['jenis_kelamin'] ?? '') === 'Betina') ? 'selected' : '' ?>>Betina</option>
            </select>
        </div>
        <div class="form-group">
            <label>Umur (Bulan)</label>
            <input type="number" name="umur_bulan" min="0" value="<?= (int)($editPet['umur_bulan'] ?? 6) ?>">
        </div>
        <div class="form-group">
            <label>Berat (Kg)</label>
            <input type="number" step="0.01" min="0.1" name="berat_kg" value="<?= e((string)($editPet['berat_kg'] ?? '2.50')) ?>">
        </div>
        <div class="form-group full" style="flex-direction:row;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $editPet ? 'Simpan Perubahan' : 'Tambah Hewan' ?></button>
            <?php if ($editPet): ?>
                <a href="pets.php" class="btn btn-secondary">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card-title">Daftar Hewan Peliharaan</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Hewan</th>
                <th>Jenis &amp; Ras</th>
                <th>Kelamin</th>
                <th>Umur / Berat</th>
                <th>Pemilik</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($pets as $p): ?>
            <tr>
                <td>#<?= (int)$p['id_pet'] ?></td>
                <td><strong><?= e($p['nama_hewan']) ?></strong></td>
                <td><?= e($p['jenis_hewan']) ?> <span style="color:#64748b;">(<?= e($p['ras']) ?>)</span></td>
                <td><?= e($p['jenis_kelamin']) ?></td>
                <td><?= (int)$p['umur_bulan'] ?> bln / <?= e((string)$p['berat_kg']) ?> kg</td>
                <td><?= e($p['nama_pemilik']) ?><br><small style="color:#64748b;"><?= e($p['no_hp']) ?></small></td>
                <td>
                    <div class="actions-row">
                        <a href="pets.php?edit=<?= (int)$p['id_pet'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <form method="post" onsubmit="return confirm('Hapus data hewan ini?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_pet" value="<?= (int)$p['id_pet'] ?>">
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
