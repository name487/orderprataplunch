<?php
// Creates the database and loads the menu. Run once from a terminal:
//   php resources/legacy/api/install.php
// Safe to run again: existing data is kept.
namespace Legacy;

use PDO;

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run from the command line.'); }

require __DIR__ . '/lib.php';
$c = require __DIR__ . '/config.php';

$root = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$root->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql'))))) as $sql) {
    db()->exec($sql);
}

if (!one('SELECT 1 FROM settings')) {
    $seed = json_decode(file_get_contents(__DIR__ . '/seed.json'), true);
    db()->beginTransaction();
    q('INSERT INTO settings (id, data) VALUES (1, ?)', [json_encode($seed['settings'])]);
    foreach ($seed['categories'] as $x) q('INSERT INTO categories VALUES (?,?,?,?)', [$x['id'], $x['name'], $x['section'], $x['order']]);
    foreach ($seed['items'] as $x) save_item($x);
    for ($i = 1; $i <= 10; $i++) {
        q('INSERT INTO dining_tables VALUES (?,?,4,1,?)', ["t$i", str_pad((string)$i, 2, '0', STR_PAD_LEFT), token()]);
    }
    foreach (['admin', 'manager', 'waiter', 'kitchen', 'bar'] as $i => $role) {
        q('INSERT INTO staff VALUES (?,?,?,?,?,1)', ['s' . ($i + 1), ucfirst($role), $role, password_hash($role . '123', PASSWORD_DEFAULT), $role]);
    }
    q("INSERT INTO meta VALUES ('rev', 1), ('seq', 1000)");
    db()->commit();
    echo "Installed: " . count($seed['items']) . " menu items, 10 tables, 5 staff accounts.\n";
} else {
    echo "Already installed. Nothing changed.\n";
}
