<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$pageTitle = 'Kunjungan & Rekam Medis';

$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_appointment') {
        $idPet = (int)($_POST['id_pet'] ?? 0);
        $idStaff = (int)($_POST['id_staff'] ?? 0);
        $idService = (int)($_POST['id_service'] ?? 0);
        $tanggal = str_replace('T', ' ', trim($_POST['tanggal_kunjungan'] ?? ''));
        $keluhan = trim($_POST['keluhan_catatan'] ?? '');

        if ($idPet <= 0 || $idStaff <= 0 || $idService <= 0 || $tanggal === '') {
            $error = 'Hewan, petugas, layanan, dan tanggal kunjungan wajib diisi.';
        } else {
            $svcStmt = $pdo->prepare("SELECT harga FROM services WHERE id_service = ?");
            $svcStmt->execute([$idService]);
            $harga = (float)$svcStmt->fetchColumn();
            $kode = 'PC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));

            $stmt = $pdo->prepare("INSERT INTO appointments (kode_booking, id_pet, id_staff, id_service, tanggal_kunjungan, keluhan_catatan, status, total_biaya) VALUES (?, ?, ?, ?, ?, ?, 'Terjadwal', ?)");
            $stmt->execute([$kode, $idPet, $idStaff, $idService, $tanggal, $keluhan, $harga]);
            $flash = "Kunjungan berhasil didaftarkan dengan kode {$kode}.";
        }
    } elseif ($action === 'update_status') {
        $idApp = (int)($_POST['id_appointment'] ?? 0);
        $status = $_POST['status'] ?? 'Terjadwal';
        if ($idApp > 0) {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id_appointment = ?");
            $stmt->execute([$status, $idApp]);
            $flash = 'Status kunjungan berhasil diperbarui.';
        }
    } elseif ($action === 'save_medical') {
        $idApp = (int)($_POST['id_appointment'] ?? 0);
        $diagnosa = trim($_POST['diagnosa'] ?? '');
        $tindakan = trim($_POST['tindakan'] ?? '');
        $obat = trim($_POST['obat_resep'] ?? '');
        $kontrol = trim($_POST['kontrol_berikutnya'] ?? '');

        if ($idApp <= 0 || $diagnosa === '' || $tindakan === '') {
            $error = 'Diagnosa dan tindakan wajib diisi.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO medical_records (id_appointment, diagnosa, tindakan, obat_resep, kontrol_berikutnya)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    diagnosa = VALUES(diagnosa),
                    tindakan = VALUES(tindakan),
                    obat_resep = VALUES(obat_resep),
                    kontrol_berikutnya = VALUES(kontrol_berikutnya)
            ");
            $stmt->execute([
                $idApp,
                $diagnosa,
                $tindakan,
                $obat !== '' ? $obat : null,
                $kontrol !== '' ? $kontrol : null
            ]);
            $pdo->prepare("UPDATE appointments SET status = 'Selesai' WHERE id_appointment = ?")->execute([$idApp]);
            $flash = 'Rekam medis berhasil disimpan dan status kunjungan ditandai Selesai.';
        }
    } elseif ($action === 'delete_appointment') {
        $idApp = (int)($_POST['id_appointment'] ?? 0);
        if ($idApp > 0) {
            $pdo->prepare("DELETE FROM appointments WHERE id_appointment = ?")->execute([$idApp]);
            $flash = 'Data kunjungan berhasil dihapus.';
        }
    }
}

$petsList = $pdo->query("SELECT p.id_pet, p.nama_hewan, p.jenis_hewan, o.nama_pemilik FROM pets p INNER JOIN owners o ON p.id_owner = o.id_owner ORDER BY p.nama_hewan")->fetchAll();
$staffList = $pdo->query("SELECT id_staff, nama_staff, jabatan FROM staff WHERE status_aktif = 'Aktif' ORDER BY nama_staff")->fetchAll();
$servicesList = $pdo->query("SELECT id_service, nama_layanan, harga FROM services ORDER BY nama_layanan")->fetchAll();

$appointments = $pdo->query("
    SELECT a.*, p.nama_hewan, p.jenis_hewan, o.nama_pemilik, s.nama_layanan, st.nama_staff,
           mr.diagnosa, mr.tindakan, mr.obat_resep, mr.kontrol_berikutnya
    FROM appointments a
    INNER JOIN pets p ON a.id_pet = p.id_pet
    INNER JOIN owners o ON p.id_owner = o.id_owner
    INNER JOIN services s ON a.id_service = s.id_service
    INNER JOIN staff st ON a.id_staff = st.id_staff
    LEFT JOIN medical_records mr ON a.id_appointment = mr.id_appointment
    ORDER BY a.tanggal_kunjungan DESC
")->fetchAll();

$medApp = null;
if (isset($_GET['medical'])) {
    $stmt = $pdo->prepare("
        SELECT a.id_appointment, a.kode_booking, p.nama_hewan, mr.diagnosa, mr.tindakan, mr.obat_resep, mr.kontrol_berikutnya
        FROM appointments a
        INNER JOIN pets p ON a.id_pet = p.id_pet
        LEFT JOIN medical_records mr ON a.id_appointment = mr.id_appointment
        WHERE a.id_appointment = ?
    ");
    $stmt->execute([(int)$_GET['medical']]);
    $medApp = $stmt->fetch() ?: null;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kunjungan &amp; Rekam Medis</h1>
        <p class="page-subtitle">Transaksi perawatan hewan dan pencatatan rekam medis</p>
    </div>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<?php if ($medApp): ?>
<div class="card" style="border-color:#0f766e;">
    <h2 class="card-title">Input / Update Rekam Medis: <?= e($medApp['kode_booking']) ?> (<?= e($medApp['nama_hewan']) ?>)</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="save_medical">
        <input type="hidden" name="id_appointment" value="<?= (int)$medApp['id_appointment'] ?>">
        <div class="form-group full">
            <label>Diagnosa / Kondisi Awal *</label>
            <textarea name="diagnosa" rows="2" required><?= e($medApp['diagnosa'] ?? '') ?></textarea>
        </div>
        <div class="form-group full">
            <label>Tindakan Perawatan *</label>
            <textarea name="tindakan" rows="2" required><?= e($medApp['tindakan'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label>Obat / Vitamin / Resep</label>
            <input type="text" name="obat_resep" value="<?= e($medApp['obat_resep'] ?? '') ?>" placeholder="Contoh: Vitamin Omega-3">
        </div>
        <div class="form-group">
            <label>Jadwal Kontrol Berikutnya</label>
            <input type="date" name="kontrol_berikutnya" value="<?= e($medApp['kontrol_berikutnya'] ?? '') ?>">
        </div>
        <div class="form-group full" style="flex-direction:row;gap:10px;">
            <button type="submit" class="btn btn-primary">Simpan Rekam Medis</button>
            <a href="appointments.php" class="btn btn-secondary">Tutup</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">Buat Jadwal Kunjungan Baru</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="create_appointment">
        <div class="form-group">
            <label>Hewan Peliharaan *</label>
            <select name="id_pet" required>
                <option value="">-- Pilih Hewan --</option>
                <?php foreach ($petsList as $p): ?>
                    <option value="<?= (int)$p['id_pet'] ?>"><?= e($p['nama_hewan']) ?> (<?= e($p['jenis_hewan']) ?> - <?= e($p['nama_pemilik']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Layanan *</label>
            <select name="id_service" required>
                <option value="">-- Pilih Layanan --</option>
                <?php foreach ($servicesList as $s): ?>
                    <option value="<?= (int)$s['id_service'] ?>"><?= e($s['nama_layanan']) ?> (<?= formatRupiah($s['harga']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Dokter / Petugas *</label>
            <select name="id_staff" required>
                <option value="">-- Pilih Petugas --</option>
                <?php foreach ($staffList as $st): ?>
                    <option value="<?= (int)$st['id_staff'] ?>"><?= e($st['nama_staff']) ?> (<?= e($st['jabatan']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Tanggal &amp; Jam Kunjungan *</label>
            <input type="datetime-local" name="tanggal_kunjungan" required value="<?= date('Y-m-d\TH:i') ?>">
        </div>
        <div class="form-group full">
            <label>Keluhan / Catatan Pemilik</label>
            <input type="text" name="keluhan_catatan" placeholder="Contoh: Grooming rutin / Nafsu makan turun">
        </div>
        <div class="form-group full">
            <button type="submit" class="btn btn-primary">Simpan Kunjungan</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card-title">Daftar Kunjungan &amp; Status Perawatan</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Waktu</th>
                <th>Hewan &amp; Pemilik</th>
                <th>Layanan &amp; Petugas</th>
                <th>Biaya</th>
                <th>Status</th>
                <th>Rekam Medis</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($appointments as $a): ?>
            <tr>
                <td><strong><?= e($a['kode_booking']) ?></strong></td>
                <td><?= date('d/m/Y H:i', strtotime($a['tanggal_kunjungan'])) ?></td>
                <td>
                    <strong><?= e($a['nama_hewan']) ?></strong> (<?= e($a['jenis_hewan']) ?>)<br>
                    <small style="color:#64748b;">Pemilik: <?= e($a['nama_pemilik']) ?></small>
                </td>
                <td>
                    <?= e($a['nama_layanan']) ?><br>
                    <small style="color:#64748b;">Oleh: <?= e($a['nama_staff']) ?></small>
                </td>
                <td><?= formatRupiah($a['total_biaya']) ?></td>
                <td>
                    <form method="post" style="display:flex;gap:4px;align-items:center;">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id_appointment" value="<?= (int)$a['id_appointment'] ?>">
                        <select name="status" onchange="this.form.submit()" style="padding:4px 8px;font-size:12px;">
                            <?php foreach (['Terjadwal', 'Proses', 'Selesai', 'Batal'] as $st): ?>
                                <option value="<?= $st ?>" <?= $a['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td>
                    <?php if ($a['diagnosa']): ?>
                        <small><strong>Diagnosa:</strong> <?= e($a['diagnosa']) ?></small>
                    <?php else: ?>
                        <span style="color:#94a3b8;font-size:12px;">Belum diisi</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="actions-row">
                        <a href="appointments.php?medical=<?= (int)$a['id_appointment'] ?>" class="btn btn-secondary btn-sm">Rekam Medis</a>
                        <form method="post" onsubmit="return confirm('Hapus kunjungan ini?');">
                            <input type="hidden" name="action" value="delete_appointment">
                            <input type="hidden" name="id_appointment" value="<?= (int)$a['id_appointment'] ?>">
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
