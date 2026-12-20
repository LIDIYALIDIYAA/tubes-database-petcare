<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$pageTitle = 'Laporan';

// 1. Rekap pendapatan per kategori layanan (GROUP BY, COUNT, SUM, AVG)
$categoryReport = $pdo->query("
    SELECT s.kategori,
           COUNT(a.id_appointment) AS total_kunjungan,
           COALESCE(SUM(CASE WHEN a.status = 'Selesai' THEN a.total_biaya ELSE 0 END), 0) AS pendapatan_selesai,
           ROUND(AVG(s.harga), 0) AS rata_tarif
    FROM services s
    LEFT JOIN appointments a ON s.id_service = a.id_service
    GROUP BY s.kategori
    ORDER BY pendapatan_selesai DESC
")->fetchAll();

// 2. Rekap produktivitas staff (JOIN + GROUP BY)
$staffReport = $pdo->query("
    SELECT st.nama_staff, st.jabatan,
           COUNT(a.id_appointment) AS jumlah_penanganan,
           SUM(CASE WHEN a.status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM staff st
    LEFT JOIN appointments a ON st.id_staff = a.id_staff
    GROUP BY st.id_staff, st.nama_staff, st.jabatan
    ORDER BY jumlah_penanganan DESC
")->fetchAll();

// 3. Riwayat rekam medis lengkap (INNER JOIN 5 tabel)
$medicalHistory = $pdo->query("
    SELECT a.kode_booking, a.tanggal_kunjungan, p.nama_hewan, o.nama_pemilik,
           st.nama_staff, mr.diagnosa, mr.tindakan, mr.obat_resep, mr.kontrol_berikutnya
    FROM medical_records mr
    INNER JOIN appointments a ON mr.id_appointment = a.id_appointment
    INNER JOIN pets p ON a.id_pet = p.id_pet
    INNER JOIN owners o ON p.id_owner = o.id_owner
    INNER JOIN staff st ON a.id_staff = st.id_staff
    ORDER BY a.tanggal_kunjungan DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Laporan</h1>
        <p class="page-subtitle">Ringkasan pendapatan layanan, kinerja petugas, dan riwayat rekam medis pasien</p>
    </div>
    <button onclick="window.print()" class="btn btn-secondary">Cetak Laporan</button>
</div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title">Pendapatan per Kategori Layanan</h2>
        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Kunjungan</th>
                    <th>Rata-rata Tarif</th>
                    <th>Pendapatan (Selesai)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categoryReport as $cr): ?>
                <tr>
                    <td><strong><?= e($cr['kategori']) ?></strong></td>
                    <td><?= (int)$cr['total_kunjungan'] ?>x</td>
                    <td><?= formatRupiah($cr['rata_tarif']) ?></td>
                    <td><strong><?= formatRupiah($cr['pendapatan_selesai']) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2 class="card-title">Rekap Penanganan Dokter &amp; Groomer</h2>
        <table>
            <thead>
                <tr>
                    <th>Nama Petugas</th>
                    <th>Jabatan</th>
                    <th>Total Tugas</th>
                    <th>Selesai</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($staffReport as $sr): ?>
                <tr>
                    <td><strong><?= e($sr['nama_staff']) ?></strong></td>
                    <td><?= e($sr['jabatan']) ?></td>
                    <td><?= (int)$sr['jumlah_penanganan'] ?></td>
                    <td><span class="badge badge-success"><?= (int)$sr['selesai'] ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2 class="card-title">Laporan Riwayat Rekam Medis Pasien</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Hewan / Pemilik</th>
                <th>Petugas</th>
                <th>Diagnosa</th>
                <th>Tindakan &amp; Obat</th>
                <th>Kontrol</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($medicalHistory)): ?>
            <tr><td colspan="7" style="text-align:center;color:#64748b;">Belum ada rekam medis tercatat.</td></tr>
        <?php else: ?>
            <?php foreach ($medicalHistory as $mh): ?>
                <tr>
                    <td><strong><?= e($mh['kode_booking']) ?></strong></td>
                    <td><?= date('d/m/Y', strtotime($mh['tanggal_kunjungan'])) ?></td>
                    <td><?= e($mh['nama_hewan']) ?><br><small style="color:#64748b;"><?= e($mh['nama_pemilik']) ?></small></td>
                    <td><?= e($mh['nama_staff']) ?></td>
                    <td><?= e($mh['diagnosa']) ?></td>
                    <td>
                        <?= e($mh['tindakan']) ?>
                        <?php if ($mh['obat_resep']): ?>
                            <br><small style="color:#0f766e;">Resep: <?= e($mh['obat_resep']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= $mh['kontrol_berikutnya'] ? date('d/m/Y', strtotime($mh['kontrol_berikutnya'])) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
