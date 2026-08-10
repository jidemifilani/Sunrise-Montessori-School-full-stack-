<?php
// Run from the command line only, e.g. via a nightly cron job:
//   php database/backup.php
// Dumps the full database (schema + data) and zips the uploads/ folder into
// /backups, then prunes backups older than BACKUP_KEEP_DAYS. Pure PHP + PDO —
// no mysqldump binary required, so this works on hosts without shell access.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script must be run from the command line, not a browser.\n");
}

require_once __DIR__ . '/../includes/db.php';

const BACKUP_KEEP_DAYS = 14;

$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) mkdir($backupDir, 0750, true);
if (!is_file("$backupDir/.htaccess")) file_put_contents("$backupDir/.htaccess", "Require all denied\n");

$stamp = date('Y-m-d_His');
$sqlFile = "$backupDir/db_$stamp.sql";

$fh = fopen($sqlFile, 'w');
fwrite($fh, "-- Backup of " . DB_NAME . " taken " . date('c') . "\n");
fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n\n");

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
    fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n");

    foreach ($pdo->query("SELECT * FROM `$table`") as $row) {
        $cols = array_keys($row);
        $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote($v), array_values($row));
        fwrite($fh, "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $vals) . ");\n");
    }
    fwrite($fh, "\n");
}
fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($fh);
echo "Database backup written to $sqlFile\n";

// Zip the uploads directory (gallery photos etc.) alongside it, if present and non-empty.
$uploadsDir = __DIR__ . '/../uploads';
if (is_dir($uploadsDir) && class_exists('ZipArchive')) {
    $zipFile = "$backupDir/uploads_$stamp.zip";
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS));
        $added = 0;
        foreach ($files as $file) {
            if ($file->isFile()) {
                $zip->addFile($file->getPathname(), 'uploads/' . substr($file->getPathname(), strlen($uploadsDir) + 1));
                $added++;
            }
        }
        $zip->close();
        if ($added > 0) echo "Uploads backup written to $zipFile ($added file(s))\n";
        elseif (is_file($zipFile)) unlink($zipFile);
    }
}

// Prune backups older than BACKUP_KEEP_DAYS.
$cutoff = time() - BACKUP_KEEP_DAYS * 86400;
$pruned = 0;
foreach (glob("$backupDir/*") as $f) {
    if (is_file($f) && basename($f) !== '.htaccess' && filemtime($f) < $cutoff) { unlink($f); $pruned++; }
}
if ($pruned) echo "Pruned $pruned old backup file(s).\n";