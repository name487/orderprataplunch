<?php

// Namespaced so these helpers (db, now, menu, ...) never clash with Laravel's global helpers.

namespace Legacy;

use Exception;
use PDO;
use PDOStatement;

// Database helpers, state snapshots and shared business rules.

const ROLES = ['admin', 'manager', 'waiter', 'kitchen', 'bar'];

class Rule extends Exception {}          // message is shown to the user

function db(): PDO
{
    static $pdo;
    if (! $pdo) {
        // Same database as Laravel: the DB_* settings in .env (tables come from database/migrations).
        $c = config('database.connections.'.config('database.default'));
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4", $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);

    return $s;
}
function all(string $sql, array $p = []): array
{
    return q($sql, $p)->fetchAll();
}
function one(string $sql, array $p = []): ?array
{
    return q($sql, $p)->fetch() ?: null;
}
function now(): int
{
    return (int) floor(microtime(true) * 1000);
}
function token(): string
{
    return bin2hex(random_bytes(12));
}
function uid(string $prefix): string
{
    return $prefix.bin2hex(random_bytes(8));
}
function text($v, int $max = 200): string
{
    return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max);
}
function marks(array $a): string
{
    return implode(',', array_fill(0, count($a), '?'));
}
function settings(): array
{
    return json_decode(one('SELECT data FROM settings WHERE id = 1')['data'], true);
}

/* ---------- Menu ---------- */
function save_item(array $i): void
{
    q('INSERT INTO items (id, section, cat, name, available, data) VALUES (?,?,?,?,?,?)
       ON DUPLICATE KEY UPDATE section = VALUES(section), cat = VALUES(cat), name = VALUES(name), available = VALUES(available), data = VALUES(data)',
        [$i['id'], $i['section'], $i['cat'], $i['name'], $i['available'] ? 1 : 0, json_encode($i, JSON_UNESCAPED_UNICODE)]);
}
function item_row(array $r): array
{
    return array_merge(json_decode($r['data'], true), ['available' => (bool) $r['available']]);
}
/**
 * The menu as the browser gets it. Guests only get items that are available,
 * so a sold-out dish disappears from the customer menu; staff screens get everything.
 */
function menu(bool $withUnavailable = true): array
{
    return [
        'categories' => array_map(fn ($c) => ['id' => $c['id'], 'name' => $c['name'], 'section' => $c['section'], 'order' => (int) $c['sort_order']],
            all('SELECT * FROM categories ORDER BY section, sort_order')),
        'items' => array_map(item_row(...), all('SELECT * FROM items'.($withUnavailable ? '' : ' WHERE available = 1').' ORDER BY pos')),
    ];
}

/* ---------- Orders ---------- */
function line_row(array $l): array
{
    return [
        'lid' => $l['lid'], 'itemId' => $l['item_id'], 'name' => $l['name'], 'brand' => $l['brand'], 'section' => $l['section'],
        'cat' => $l['cat'], 'alcohol' => (bool) $l['alcohol'], 'size' => $l['size'],
        'price' => $l['price'] === null ? null : (float) $l['price'], 'qty' => (int) $l['qty'], 'spice' => $l['spice'],
        'custom' => json_decode($l['custom'], true), 'note' => $l['note'], 'kot' => $l['kot'], 'removed' => (bool) $l['removed'],
    ];
}

/** Orders with their lines and history, oldest first. $where is trusted SQL. */
function orders(string $where, array $p = []): array
{
    $rows = all("SELECT * FROM orders WHERE $where ORDER BY seq", $p);
    if (! $rows) {
        return [];
    }
    $ids = array_column($rows, 'id');
    $lines = $history = [];
    foreach (all('SELECT * FROM order_items WHERE order_id IN ('.marks($ids).') ORDER BY pos', $ids) as $l) {
        $lines[$l['order_id']][] = line_row($l);
    }
    foreach (all('SELECT * FROM order_history WHERE order_id IN ('.marks($ids).') ORDER BY id', $ids) as $h) {
        $history[$h['order_id']][] = ['at' => (int) $h['at'], 'by' => $h['by_name'], 'text' => $h['note']];
    }

    return array_map(fn ($o) => [
        'id' => $o['id'], 'no' => 'PLH-'.$o['seq'], 'submitId' => $o['submit_id'], 'tableId' => $o['table_id'], 'tableNo' => $o['table_no'],
        'sessionId' => $o['session_id'], 'createdAt' => (int) $o['created_at'], 'state' => $o['state'], 'reason' => $o['reason'],
        'waiterNote' => $o['waiter_note'], 'ageDeclared' => (bool) $o['age_declared'], 'ageVerified' => (bool) $o['age_verified'],
        'items' => $lines[$o['id']] ?? [], 'history' => $history[$o['id']] ?? [],
    ], $rows);
}

function sessions(string $where, array $p = []): array
{
    $rows = all("SELECT * FROM table_sessions WHERE $where ORDER BY opened_at", $p);
    if (! $rows) {
        return [];
    }
    $ids = array_column($rows, 'id');
    $pays = [];
    foreach (all('SELECT * FROM payments WHERE session_id IN ('.marks($ids).') ORDER BY id', $ids) as $x) {
        $pays[$x['session_id']][] = ['at' => (int) $x['at'], 'amount' => (float) $x['amount'], 'method' => $x['method'], 'by' => $x['by_name']];
    }

    return array_map(fn ($s) => [
        'id' => $s['id'], 'tableId' => $s['table_id'], 'tableNo' => $s['table_no'], 'openedAt' => (int) $s['opened_at'],
        'closedAt' => $s['closed_at'] === null ? null : (int) $s['closed_at'], 'billRequested' => (bool) $s['bill_requested'],
        'payMethod' => $s['pay_method'], 'payments' => $pays[$s['id']] ?? [],
    ], $rows);
}

function requests(string $where, array $p = []): array
{
    return array_map(fn ($r) => [
        'id' => $r['id'], 'sessionId' => $r['session_id'], 'tableNo' => $r['table_no'], 'type' => $r['type'], 'method' => $r['method'],
        'at' => (int) $r['at'], 'doneAt' => $r['done_at'] === null ? null : (int) $r['done_at'], 'by' => $r['done_by'],
    ], all("SELECT * FROM requests WHERE $where ORDER BY at", $p));
}

function bill_totals(string $sessionId): array
{
    $s = settings();
    $food = $liquor = 0.0;
    foreach (orders("session_id = ? AND state = 'accepted'", [$sessionId]) as $o) {
        foreach ($o['items'] as $l) {
            if ($l['removed']) {
                continue;
            }
            if ($l['alcohol']) {
                $liquor += $l['price'] * $l['qty'];
            } else {
                $food += $l['price'] * $l['qty'];
            }
        }
    }
    $sub = $food + $liquor;
    $total = round($sub + round($sub * $s['serviceCharge'] / 100, 2) + round($food * $s['foodTax'] / 100, 2) + round($liquor * $s['liquorTax'] / 100, 2));
    $paid = (float) one('SELECT COALESCE(SUM(amount), 0) v FROM payments WHERE session_id = ?', [$sessionId])['v'];

    return ['total' => $total, 'paid' => $paid, 'due' => max(0, round($total - $paid, 2))];
}

/** Builds a line from the menu. Name and price never come from the browser. */
function make_line(array $in): array
{
    $row = one('SELECT * FROM items WHERE id = ?', [text($in['itemId'] ?? '', 30)]);
    if (! $row || ! $row['available']) {
        throw new Rule(($row ? $row['name'] : 'An item').' is no longer available.');
    }
    $i = item_row($row);
    $size = $i['sizes'][0];
    foreach ($i['sizes'] as $s) {
        if ($s['label'] === ($in['size'] ?? null)) {
            $size = $s;
        }
    }
    $spice = text($in['spice'] ?? '', 40);

    return [
        'lid' => uid('L'), 'itemId' => $i['id'], 'name' => $i['name'], 'brand' => $i['brand'], 'section' => $i['section'], 'cat' => $i['cat'],
        'alcohol' => (bool) $i['alcohol'], 'size' => $size['label'], 'price' => $size['price'],
        'qty' => max(1, min(50, (int) ($in['qty'] ?? 1))),
        'spice' => in_array($spice, $i['spiceOptions'], true) ? $spice : '',
        'custom' => array_values(array_intersect($i['custom'], (array) ($in['custom'] ?? []))),
        'note' => text($in['note'] ?? ''),
    ];
}
function insert_line(string $orderId, array $l): void
{
    q('INSERT INTO order_items (lid, order_id, item_id, name, brand, section, cat, alcohol, size, price, qty, spice, custom, note)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$l['lid'], $orderId, $l['itemId'], $l['name'], $l['brand'], $l['section'], $l['cat'],
        $l['alcohol'] ? 1 : 0, $l['size'], $l['price'], $l['qty'], $l['spice'], json_encode($l['custom'], JSON_UNESCAPED_UNICODE), $l['note']]);
}
function history(string $orderId, string $by, string $note): void
{
    q('INSERT INTO order_history (order_id, at, by_name, note) VALUES (?,?,?,?)', [$orderId, now(), $by, mb_substr($note, 0, 500)]);
}

/* ---------- Who is calling ---------- */
function start_session(): void
{
    session_set_cookie_params(['lifetime' => 0, 'httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_name('plh_staff');
    session_start();
}

/** Signed-in staff member for this request, or null. Each role keeps its own login. */
function current_staff(string $wanted, string $page): ?array
{
    $logins = $_SESSION['staff'] ?? [];
    $order = array_unique(array_merge([$wanted, strtok($page, '-')], ROLES));
    foreach ($order as $role) {
        if (! isset($logins[$role])) {
            continue;
        }
        $u = one('SELECT id, name, username, role FROM staff WHERE id = ? AND active = 1 AND role = ?', [$logins[$role], $role]);
        if ($u && can_open($u['role'], $page)) {
            return $u;
        }
    }

    return null;
}
function can_open(string $role, string $page): bool
{
    if ($role === 'admin') {
        return true;
    }
    if ($role === 'manager') {
        return $page !== 'admin-staff';
    }

    return $role === $page;
}

/** The guest's open table session, taken from the X-Table-Ref header "id:key". */
function guest_session(): ?array
{
    [$id, $key] = array_pad(explode(':', $_SERVER['HTTP_X_TABLE_REF'] ?? '', 2), 2, '');
    if ($id === '' || $key === '') {
        return null;
    }
    $s = one('SELECT s.*, t.number, t.id AS tid FROM table_sessions s JOIN dining_tables t ON t.id = s.table_id
              WHERE s.id = ? AND s.closed_at IS NULL AND t.active = 1', [$id]);

    return $s && hash_equals($s['access_key'], $key) ? $s : null;
}

/* ---------- Snapshot sent to the browser: only what this viewer may see ---------- */
function snapshot(?array $staff, string $page): array
{
    $s = settings();
    $role = $staff['role'] ?? null;
    $manage = $role === 'admin' || $role === 'manager';
    if (! $manage) {
        unset($s['managerPin']);
    }
    $out = ['settings' => $s, 'user' => $staff, 'staff' => [], 'tables' => [], 'sessions' => [], 'orders' => [], 'requests' => []];
    $table = fn ($t) => ['id' => $t['id'], 'number' => $t['number'], 'seats' => (int) $t['seats'], 'active' => (bool) $t['active']]
        + ($manage ? ['token' => $t['token']] : []);

    if ($staff) {
        $out['tables'] = array_map($table, all('SELECT * FROM dining_tables ORDER BY number'));
        if ($manage && str_starts_with($page, 'admin')) {
            $out['sessions'] = sessions('1');
            $out['orders'] = orders('1');
            $out['requests'] = requests('1');
        } else {                                    // floor screens: open tables and the last 24 hours
            $since = now() - 86400000;
            $recent = 'created_at > ? OR session_id IN (SELECT id FROM table_sessions WHERE closed_at IS NULL)';
            $out['sessions'] = sessions('closed_at IS NULL OR closed_at > ?', [$since]);
            $out['orders'] = orders($recent, [$since]);
            $out['requests'] = requests('done_at IS NULL');
        }
        if ($role === 'admin') {
            $out['staff'] = array_map(fn ($u) => ['id' => $u['id'], 'name' => $u['name'], 'username' => $u['username'], 'role' => $u['role'], 'active' => (bool) $u['active']],
                all('SELECT * FROM staff ORDER BY id'));
        }

        return $out;
    }

    $g = guest_session();
    if ($s['chooseTable'] ?? false) {
        $out['tables'] = array_map($table, all('SELECT * FROM dining_tables WHERE active = 1 ORDER BY number'));
    } elseif ($g) {
        $out['tables'] = [$table(one('SELECT * FROM dining_tables WHERE id = ?', [$g['tid']]))];
    }
    if ($g) {
        $out['sessions'] = sessions('id = ?', [$g['id']]);
        $out['orders'] = orders('session_id = ?', [$g['id']]);
        $out['requests'] = requests('session_id = ?', [$g['id']]);
    }

    return $out;
}
