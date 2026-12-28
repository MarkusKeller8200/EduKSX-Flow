<?php

/*
 * SQLite-Sicherung zurückspielen, bei gestoppter Anwendung (docs/BETRIEB.md): prüft die Sicherung, legt den jetzigen Stand
 * daneben ab und ersetzt die Datenbank.
 * Aufruf: php docker/wiederherstellen.php <sicherung> <datenbank>
 */
[, $backup, $database] = $argv + [null, '', ''];
$stop = function (string $message): never {
    fwrite(STDERR, '[flow] '.$message.' Es wurde nichts geändert.'.PHP_EOL);
    exit(1);
};
is_file($backup) || $stop('Die Sicherung gibt es nicht.');
try {
    $pdo = new PDO('sqlite:'.$backup, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
    $intact = $pdo->query('pragma integrity_check')->fetchColumn() === 'ok' && $pdo->query("select count(*) from sqlite_master where name = 'migrations'")->fetchColumn() > 0;
    $pdo = null;
} catch (PDOException) {
    $intact = false;
}
$intact || $stop('Die Sicherung ist beschädigt oder stammt nicht von Flow.');

// zuerst vollständig daneben schreiben, dann in einem Schritt tauschen
$new = $database.'.neu';
copy($backup, $new) || $stop('Die Sicherung liess sich nicht kopieren.');
if (is_file($database)) {
    // offene Teile der Schreibliste gehören zum bisherigen Stand und kommen mit in dessen Kopie
    $current = new PDO('sqlite:'.$database, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $kept = $database.'.vorher-'.gmdate('Ymd\THis\Z');
    $current->exec('VACUUM INTO '.$current->quote($kept));
    $current = null;
    chmod($kept, 0600);
}
foreach (['-wal', '-shm'] as $part) {
    is_file($database.$part) && unlink($database.$part);
}
chmod($new, 0600);
if (is_file($database)) {
    chown($new, (int) fileowner($database));
}
rename($new, $database);
echo '[flow] Zurückgespielt: '.basename($backup).(isset($kept) ? '. Der bisherige Stand liegt unter '.basename($kept) : '').PHP_EOL;
