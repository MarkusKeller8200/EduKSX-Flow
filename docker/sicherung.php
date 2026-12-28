<?php

/*
 * SQLite-Datenbank sichern: VACUUM INTO schreibt eine in sich stimmige Kopie, auch im laufenden Betrieb.
 * Aufruf: php docker/sicherung.php <datenbank> <ordner> [vor-update|taeglich]
 */
[, $database, $directory, $kind] = $argv + [null, '', '', 'vor-update'];
if (! in_array($kind, ['vor-update', 'taeglich'], true) || ! is_file($database)) {
    fwrite(STDERR, '[flow] Datenbank oder Art der Sicherung fehlt.'.PHP_EOL);
    exit(1);
}
is_dir($directory) || mkdir($directory, 0700, true);
$target = $directory.'/'.$kind.'-'.gmdate('Ymd\THis\Z').'.sqlite';
$pdo = new PDO('sqlite:'.$database, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 30]);
$pdo->exec('VACUUM INTO '.$pdo->quote($target));
chmod($target, 0600);

// je Art nur die letzten zehn behalten
$files = glob($directory.'/'.$kind.'-*.sqlite') ?: [];
rsort($files);
array_map(unlink(...), array_slice($files, 10));
echo '[flow] Sicherung erstellt: '.basename($target).PHP_EOL;
