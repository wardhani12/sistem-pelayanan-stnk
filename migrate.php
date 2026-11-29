<?php
/**
 * Migrasi Database Aman (Additive Only — Mempertahankan Seluruh Data Lama)
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Jalankan melalui CLI (`php migrate.php`) atau browser (khusus Admin) saat upgrade cPanel / XAMPP.
 */
require_once __DIR__ . '/koneksi.php';

// Jika diakses lewat web (bukan CLI), wajib login sebagai admin
if (PHP_SAPI !== 'cli') {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        die('Akses ditolak! Hanya Administrator yang dapat menjalankan migrasi database.');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

try {
    $added = runSafeSchemaMigration($pdo);

    // Pastikan index pendukung tersedia (tanpa error jika sudah ada)
    $indexes = [
        'idx_user_id'       => "ALTER TABLE `pengajuan` ADD INDEX `idx_user_id` (`user_id`)",
        'idx_jenis_layanan' => "ALTER TABLE `pengajuan` ADD INDEX `idx_jenis_layanan` (`jenis_layanan`)",
        'idx_jadwal_bap'    => "ALTER TABLE `pengajuan` ADD INDEX `idx_jadwal_bap` (`jadwal_bap`)"
    ];
    $existingIdx = $pdo->query("SHOW INDEX FROM `pengajuan`")->fetchAll(PDO::FETCH_COLUMN, 2);
    $addedIdx = [];
    foreach ($indexes as $idxName => $sqlIdx) {
        if (!in_array($idxName, $existingIdx, true)) {
            $pdo->exec($sqlIdx);
            $addedIdx[] = $idxName;
        }
    }

    // Backfill user_id untuk data lama yang cocok nomor HP dengan tabel users
    $pdo->exec("
        UPDATE `pengajuan` p
        INNER JOIN `users` u ON p.no_hp = u.no_hp
        SET p.user_id = u.id
        WHERE p.user_id IS NULL
    ");

    echo "MIGRATION_OK: " . count($added) . " column(s) added, " . count($addedIdx) . " index(es) added. Data lama tetap aman." . PHP_EOL;
    if (!empty($added)) {
        echo "Columns added: " . implode(', ', $added) . PHP_EOL;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo "MIGRATION_ERROR: " . $e->getMessage() . PHP_EOL;
}
