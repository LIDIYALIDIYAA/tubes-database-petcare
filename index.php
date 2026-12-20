<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$pageTitle = 'Dashboard';

// Statistik ringkasan menggunakan fungsi agregat SQL (COUNT, SUM)
$totalOwners = (int)$pdo->query("SELECT COUNT(*) FROM owners")->fetchColumn();
$totalPets = (int)$pdo->query("SELECT COUNT(*) FROM pets")->fetchColumn();
$totalAppointments = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_biaya), 0) FROM appointments WHERE status = 'Selesai'")->fetchColumn();

// Daftar layanan untuk showcase "Layanan Kami"
$servicesShowcase = $pdo->query("SELECT id_service, nama_layanan, kategori, harga FROM services ORDER BY id_service ASC LIMIT 5")->fetchAll();

// Pencarian kunjungan terbaru dengan INNER JOIN 5 tabel
$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT a.id_appointment, a.kode_booking, a.tanggal_kunjungan, a.status, a.total_biaya,
           p.nama_hewan, p.jenis_hewan, o.nama_pemilik, s.nama_layanan, st.nama_staff
    FROM appointments a
    INNER JOIN pets p ON a.id_pet = p.id_pet
    INNER JOIN owners o ON p.id_owner = o.id_owner
    INNER JOIN services s ON a.id_service = s.id_service
    INNER JOIN staff st ON a.id_staff = st.id_staff
";
$params = [];
if ($q !== '') {
    $sql .= " WHERE a.kode_booking LIKE ? OR p.nama_hewan LIKE ? OR o.nama_pemilik LIKE ? OR s.nama_layanan LIKE ?";
    $like = "%{$q}%";
    $params = [$like, $like, $like, $like];
}
$sql .= " ORDER BY a.tanggal_kunjungan DESC LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recentAppointments = $stmt->fetchAll();

// Distribusi jenis hewan (GROUP BY)
$petStats = $pdo->query("
    SELECT jenis_hewan, COUNT(*) AS jumlah, ROUND(AVG(umur_bulan), 1) AS rata_umur
    FROM pets
    GROUP BY jenis_hewan
    ORDER BY jumlah DESC
")->fetchAll();

function statusBadge(string $status): string {
    return match ($status) {
        'Selesai'   => 'badge-success',
        'Proses'    => 'badge-warning',
        'Terjadwal' => 'badge-info',
        'Batal'     => 'badge-danger',
        default     => 'badge-muted',
    };
}

function serviceIcon(string $kategori): string {
    return match ($kategori) {
        'Kesehatan' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#4f2c3a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>',
        'Grooming'  => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#4f2c3a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><path d="M8.12 8.12 12 12"/><path d="M20 4 8.12 15.88"/><circle cx="6" cy="18" r="3"/><path d="M14.8 14.8 20 20"/></svg>',
        'Vaksinasi' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#4f2c3a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m18 2 4 4"/><path d="m17 7 3-3"/><path d="M19 9 8.7 19.3c-1 1-2.5 1-3.4 0l-.6-.6c-1-1-1-2.5 0-3.4L15 5"/><path d="m9 11 4 4"/><path d="m5 19-3 3"/><path d="m14 4 6 6"/></svg>',
        'Penitipan' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#4f2c3a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>',
        default     => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#4f2c3a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg>',
    };
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div>
        <h1 class="hero-headline">
            Happy pets,<br>
            happy <span class="highlight">hearts.</span>
            <svg class="hero-heart-doodle" viewBox="0 0 42 36" width="38" height="32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M17 29C17 29 5 21 5 12.5C5 8.5 8.2 6 11.5 6C14 6 16 7.5 17 9.5C18 7.5 20 6 22.5 6C25.8 6 29 8.5 29 12.5C29 21 17 29 17 29Z" stroke="#d4897c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M33 7L36 4M35 12L39 11M34 17L37 19" stroke="#d4897c" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </h1>
        <svg class="hero-squiggle" width="76" height="10" viewBox="0 0 76 10" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M2 6C8 1 14 9 20 5C26 1 32 9 38 5C44 1 50 9 56 5C62 1 68 9 74 5" stroke="#f5b7a5" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <p class="hero-desc">
            Perawatan penuh kasih sayang oleh dokter hewan dan groomer berpengalaman. Semua jenis hewan peliharaan Anda dapat didaftarkan dan dirawat di <strong>PET-CARE</strong>.
        </p>
        <div class="hero-actions">
            <a href="services.php" class="btn-pill-dark">
                Jelajahi Layanan <span class="btn-pill-circle">&rarr;</span>
            </a>
            <a href="pets.php" class="btn btn-secondary">+ Daftarkan Hewan</a>
        </div>
    </div>

    <div class="hero-visual">
        <div class="blob-bg-mint">
            <svg viewBox="0 0 120 120" width="120" height="120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <circle cx="34" cy="24" r="2.6" fill="#5e7c66"/><circle cx="52" cy="18" r="2.2" fill="#5e7c66"/><circle cx="70" cy="26" r="2.8" fill="#5e7c66"/>
                <circle cx="24" cy="40" r="2.2" fill="#5e7c66"/><circle cx="44" cy="36" r="2.8" fill="#5e7c66"/><circle cx="62" cy="42" r="2.2" fill="#5e7c66"/><circle cx="80" cy="44" r="2.5" fill="#5e7c66"/>
                <circle cx="36" cy="56" r="2.2" fill="#5e7c66"/><circle cx="56" cy="58" r="2.6" fill="#5e7c66"/><circle cx="74" cy="62" r="2.2" fill="#5e7c66"/>
            </svg>
        </div>
        <div class="blob-bg-peach"></div>
        <div class="floating-trust-badge">
            <span>Dipercaya</span>
            <strong><?= $totalPets ?>+</strong>
            <span>Hewan Aktif</span>
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="#344e3c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-top:3px;" aria-hidden="true">
                <circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/>
                <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/>
            </svg>
        </div>
        <div class="hero-blob-frame">
            <svg width="0" height="0" style="position:absolute;" aria-hidden="true">
                <defs>
                    <clipPath id="heroOrganicMask" clipPathUnits="objectBoundingBox">
                        <path d="M 0.14,1 C 0.05,0.92 0.01,0.78 0.02,0.58 C 0.03,0.34 0.16,0.12 0.36,0.04 C 0.56,-0.03 0.80,0.02 0.93,0.16 C 0.99,0.23 1,0.34 1,0.48 L 1,0.94 C 1,0.98 0.96,1 0.90,1 Z" />
                    </clipPath>
                </defs>
            </svg>
            <img src="assets/cat-dog-hero.jpg" alt="Kucing dan Anjing Bahagia di PET-CARE" class="hero-blob-img">
        </div>
    </div>
</section>

<section class="services-showcase">
    <div class="services-intro">
        <h3>Layanan<br>Kami</h3>
        <svg width="64" height="10" viewBox="0 0 64 10" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M2 6C8 1 14 9 20 5C26 1 32 9 38 5C44 1 50 9 56 5" stroke="#f5b7a5" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <p style="font-size:13px;color:var(--muted);margin-top:8px;">Pilih layanan terbaik untuk sahabat kesayangan Anda.</p>
    </div>
    <div class="services-cards">
        <?php foreach ($servicesShowcase as $idx => $svc): ?>
            <a href="appointments.php" class="service-mini-card">
                <div class="service-blob-icon pastel-<?= $idx % 5 ?>">
                    <?= serviceIcon($svc['kategori']) ?>
                </div>
                <div class="service-mini-title"><?= e($svc['nama_layanan']) ?></div>
                <div class="service-mini-price"><?= formatRupiah($svc['harga']) ?></div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Pemilik Hewan</div>
        <div class="stat-value"><?= $totalOwners ?></div>
        <div class="stat-note">Pelanggan terdaftar</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Hewan Peliharaan</div>
        <div class="stat-value"><?= $totalPets ?></div>
        <div class="stat-note">Semua jenis hewan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Kunjungan</div>
        <div class="stat-value"><?= $totalAppointments ?></div>
        <div class="stat-note">Semua transaksi layanan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pendapatan Selesai</div>
        <div class="stat-value" style="font-size:22px;"><?= formatRupiah($totalRevenue) ?></div>
        <div class="stat-note">Status transaksi: Selesai</div>
    </div>
</div>

<div class="card">
    <div class="page-header" style="margin-bottom:14px;">
        <h2 class="card-title" style="margin:0;">Kunjungan Terbaru</h2>
        <form method="get" style="display:flex;gap:8px;max-width:340px;width:100%;">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kode, hewan, pemilik, layanan...">
            <button type="submit" class="btn btn-secondary">Cari</button>
            <?php if ($q !== ''): ?>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Hewan</th>
                <th>Pemilik</th>
                <th>Layanan</th>
                <th>Petugas</th>
                <th>Biaya</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($recentAppointments)): ?>
            <tr><td colspan="8" style="text-align:center;color:#7d646f;">Belum ada data kunjungan yang sesuai.</td></tr>
        <?php else: ?>
            <?php foreach ($recentAppointments as $row): ?>
                <tr>
                    <td><strong><?= e($row['kode_booking']) ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['tanggal_kunjungan'])) ?></td>
                    <td><?= e($row['nama_hewan']) ?> <span style="color:#7d646f;font-size:12px;">(<?= e($row['jenis_hewan']) ?>)</span></td>
                    <td><?= e($row['nama_pemilik']) ?></td>
                    <td><?= e($row['nama_layanan']) ?></td>
                    <td><?= e($row['nama_staff']) ?></td>
                    <td><?= formatRupiah($row['total_biaya']) ?></td>
                    <td><span class="badge <?= statusBadge($row['status']) ?>"><?= e($row['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h2 class="card-title">Statistik Jenis Hewan</h2>
    <table>
        <thead>
            <tr>
                <th>Jenis Hewan</th>
                <th>Jumlah Terdaftar</th>
                <th>Rata-rata Umur (Bulan)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($petStats as $ps): ?>
                <tr>
                    <td><strong><?= e($ps['jenis_hewan']) ?></strong></td>
                    <td><?= (int)$ps['jumlah'] ?> ekor</td>
                    <td><?= e((string)$ps['rata_umur']) ?> bulan</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
