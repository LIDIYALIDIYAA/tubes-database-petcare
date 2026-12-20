<?php
$currentPage = basename($_SERVER['PHP_SELF']);
function navActive(string $page, string $current): string {
    return $page === $current ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - PET-CARE' : 'PET-CARE | Care. Love. Wag.' ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-logo" aria-hidden="true">
                <svg viewBox="0 0 40 40" width="36" height="36" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="20" cy="20" r="18" fill="#fae8ef" stroke="#d47492" stroke-width="1.8"/>
                    <ellipse cx="20" cy="24" rx="5.5" ry="4.5" fill="#d47492"/>
                    <circle cx="13.5" cy="17.5" r="2.3" fill="#d47492"/>
                    <circle cx="17.8" cy="14" r="2.3" fill="#d47492"/>
                    <circle cx="22.8" cy="14" r="2.3" fill="#d47492"/>
                    <circle cx="26.8" cy="17.5" r="2.3" fill="#d47492"/>
                </svg>
            </span>
            <span>
                <span class="brand-title">PET-CARE</span>
                <span class="brand-sub">Care. Love. Wag.</span>
            </span>
        </a>

        <nav class="topnav">
            <a class="nav-link <?= navActive('index.php', $currentPage) ?>" href="index.php">Dashboard</a>
            <a class="nav-link <?= navActive('owners.php', $currentPage) ?>" href="owners.php">Pemilik</a>
            <a class="nav-link <?= navActive('pets.php', $currentPage) ?>" href="pets.php">Hewan</a>
            <a class="nav-link <?= navActive('services.php', $currentPage) ?>" href="services.php">Layanan &amp; Staff</a>
            <a class="nav-link <?= navActive('appointments.php', $currentPage) ?>" href="appointments.php">Kunjungan</a>
            <a class="nav-link <?= navActive('reports.php', $currentPage) ?>" href="reports.php">Laporan</a>
        </nav>

        <a href="appointments.php" class="btn btn-cta" style="display:inline-flex;align-items:center;gap:7px;">
            Buat Kunjungan
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/>
                <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/>
            </svg>
        </a>
    </div>
</header>
<main class="container main">
