<?php
/**
 * Auto-migration helper: Menambahkan kolom upload dokumen & checklist jika belum ada
 */
require_once __DIR__ . '/koneksi.php';

try {
    $columns = $pdo->query("DESCRIBE `pengajuan`")->fetchAll(PDO::FETCH_COLUMN);

    $queries = [];
    if (!in_array('file_polsek', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `file_polsek` VARCHAR(255) NULL AFTER `polsek_pengantar`";
    }
    if (!in_array('file_radio', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `file_radio` VARCHAR(255) NULL AFTER `file_polsek`";
    }
    if (!in_array('file_bpkb', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `file_bpkb` VARCHAR(255) NULL AFTER `file_radio`";
    }
    if (!in_array('file_ktp', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `file_ktp` VARCHAR(255) NULL AFTER `file_bpkb`";
    }

    if (!in_array('check_polsek', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `check_polsek` TINYINT(1) NOT NULL DEFAULT 0 AFTER `file_ktp`";
    }
    if (!in_array('check_radio', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `check_radio` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_polsek`";
    }
    if (!in_array('check_bpkb', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `check_bpkb` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_radio`";
    }
    if (!in_array('check_ktp', $columns)) {
        $queries[] = "ALTER TABLE `pengajuan` ADD COLUMN `check_ktp` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_bpkb`";
    }

    foreach ($queries as $q) {
        $pdo->exec($q);
    }
    echo "MIGRATION_OK: " . count($queries) . " column(s) added." . PHP_EOL;
} catch (Exception $e) {
    echo "MIGRATION_NOTE: " . $e->getMessage() . PHP_EOL;
}

