<?php

/*
 * SQLite-Datenbank vor einem Update sichern: VACUUM INTO schreibt eine in sich stimmige Kopie, auch im laufenden Betrieb.
 * Aufruf: php docker/sicherung.php <datenbank> <ordner>
 */
[, $database, $directory] = $argv + [null, '', ''];
is_dir($directory) || mkdir($directory, 0700, true);
$target = $directory.'/vor-update-'.gmdate('Ymd\THis\Z').'.sqlite';
$pdo = new PDO('sqlite:'.$database, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 30]);
$pdo->exec('VACUUM INTO '.$pdo->quote($target));
chmod($target, 0600);

// nur die letzten zehn behalten
$files = glob($directory.'/vor-update-*.sqlite') ?: [];
rsort($files);
array_map(unlink(...), array_slice($files, 10));
echo '[flow] Sicherung erstellt: '.basename($target).PHP_EOL;
