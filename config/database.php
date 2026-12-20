<?php
/**
 * Konfigurasi Koneksi Database MySQL - PET-CARE
 * Menggunakan PDO dengan auto-inisialisasi database pet_care jika belum ada.
 */

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'pet_care';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$localConfigFile = __DIR__ . '/database.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $dbHost = $localConfig['host'] ?? $dbHost;
        $dbPort = $localConfig['port'] ?? $dbPort;
        $dbName = $localConfig['name'] ?? $dbName;
        $dbUser = $localConfig['user'] ?? $dbUser;
        $dbPass = $localConfig['pass'] ?? $dbPass;
    }
}

function getDB(): PDO {
    global $dbHost, $dbPort, $dbName, $dbUser, $dbPass;
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        ensureSchemaCompatibility($pdo);
        return $pdo;
    } catch (PDOException $e) {
        // Jika database pet_care belum dibuat (error 1049), coba inisialisasi otomatis dari file SQL
        if ((int)$e->getCode() === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
            try {
                $serverPdo = new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $sqlFile = __DIR__ . '/../database/pet_care.sql';
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $serverPdo->exec($sql);
                    $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]);
                    return $pdo;
                }
            } catch (PDOException $initEx) {
                die(renderDbError($initEx->getMessage()));
            }
        }
        die(renderDbError($e->getMessage()));
    }
}

function ensureSchemaCompatibility(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $col = $pdo->query("SHOW COLUMNS FROM pets LIKE 'jenis_hewan'")->fetch();
        if ($col && stripos($col['Type'], 'enum(') !== false) {
            $pdo->exec("ALTER TABLE pets MODIFY COLUMN jenis_hewan VARCHAR(80) NOT NULL");
        }
    } catch (PDOException $e) {
        // Abaikan jika tabel belum ada
    }
}

function renderDbError(string $message): string {
    $safe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    return "
    <div style='font-family:system-ui,sans-serif;max-width:680px;margin:60px auto;padding:28px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;'>
        <h2 style='margin-top:0;'>Koneksi Database MySQL Gagal</h2>
        <p>Pastikan service <strong>MySQL (Laragon / XAMPP)</strong> sudah dijalankan pada port <code>3306</code>.</p>
        <p><strong>Detail error:</strong> <code>{$safe}</code></p>
        <p style='margin-bottom:0;font-size:14px;color:#7f1d1d;'>Database target: <code>pet_care</code> (file skema: <code>database/pet_care.sql</code>)</p>
    </div>";
}

function formatRupiah(float|int|string $angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
