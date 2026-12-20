<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$pageTitle = 'Data Pemilik Hewan';

$flash = null;
$error = null;
$editOwner = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $nama = trim($_POST['nama_pemilik'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($action === 'create') {
        if ($nama === '' || $noHp === '' || $alamat === '') {
            $error = 'Nama pemilik, No. HP, dan Alamat wajib diisi.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO owners (nama_pemilik, no_hp, email, alamat) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nama, $noHp, $email !== '' ? $email : null, $alamat]);
            $flash = 'Data pemilik berhasil ditambahkan.';
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id_owner'] ?? 0);
        if ($id <= 0 || $nama === '' || $noHp === '' || $alamat === '') {
            $error = 'Data pemilik tidak lengkap.';
        } else {
            $stmt = $pdo->prepare("UPDATE owners SET nama_pemilik = ?, no_hp = ?, email = ?, alamat = ? WHERE id_owner = ?");
            $stmt->execute([$nama, $noHp, $email !== '' ? $email : null, $alamat, $id]);
            $flash = 'Data pemilik berhasil diperbarui.';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id_owner'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM owners WHERE id_owner = ?");
            $stmt->execute([$id]);
            $flash = 'Data pemilik beserta hewan terkait berhasil dihapus.';
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM owners WHERE id_owner = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editOwner = $stmt->fetch() ?: null;
}

$owners = $pdo->query("
    SELECT o.*, COUNT(p.id_pet) AS jumlah_hewan
    FROM owners o
    LEFT JOIN pets p ON o.id_owner = p.id_owner
    GROUP BY o.id_owner
    ORDER BY o.id_owner DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Data Pemilik Hewan</h1>
        <p class="page-subtitle">Kelola data pelanggan dan pemilik hewan peliharaan</p>
    </div>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="card">
    <h2 class="card-title"><?= $editOwner ? 'Edit Pemilik Hewan' : 'Tambah Pemilik Baru' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="<?= $editOwner ? 'update' : 'create' ?>">
        <?php if ($editOwner): ?>
            <input type="hidden" name="id_owner" value="<?= (int)$editOwner['id_owner'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>Nama Pemilik *</label>
            <input type="text" name="nama_pemilik" required value="<?= e($editOwner['nama_pemilik'] ?? '') ?>" placeholder="Contoh: Andi Pratama">
        </div>
        <div class="form-group">
            <label>No. HP / WhatsApp *</label>
            <input type="text" name="no_hp" required value="<?= e($editOwner['no_hp'] ?? '') ?>" placeholder="0812xxxxxxxx">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= e($editOwner['email'] ?? '') ?>" placeholder="nama@email.com">
        </div>
        <div class="form-group full">
            <label>Alamat *</label>
            <textarea name="alamat" rows="2" required placeholder="Alamat lengkap pemilik"><?= e($editOwner['alamat'] ?? '') ?></textarea>
        </div>
        <div class="form-group full" style="flex-direction:row;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $editOwner ? 'Simpan Perubahan' : 'Tambah Pemilik' ?></button>
            <?php if ($editOwner): ?>
                <a href="owners.php" class="btn btn-secondary">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card-title">Daftar Pemilik Hewan</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Pemilik</th>
                <th>No. HP</th>
                <th>Email</th>
                <th>Alamat</th>
                <th>Jumlah Hewan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($owners as $o): ?>
            <tr>
                <td>#<?= (int)$o['id_owner'] ?></td>
                <td><strong><?= e($o['nama_pemilik']) ?></strong></td>
                <td><?= e($o['no_hp']) ?></td>
                <td><?= e($o['email'] ?? '-') ?></td>
                <td><?= e($o['alamat']) ?></td>
                <td><span class="badge badge-info"><?= (int)$o['jumlah_hewan'] ?> ekor</span></td>
                <td>
                    <div class="actions-row">
                        <a href="owners.php?edit=<?= (int)$o['id_owner'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <form method="post" onsubmit="return confirm('Hapus pemilik ini? Data hewan terkait juga akan terhapus.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_owner" value="<?= (int)$o['id_owner'] ?>">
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
