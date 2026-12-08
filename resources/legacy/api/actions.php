<?php
namespace Legacy;

// Everything that changes data.

function login(array $in): array
{
    $name = strtolower(text($in['username'] ?? '', 40));
    $role = text($in['role'] ?? '', 10);
    $key = substr($name . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 100);
    $f = one('SELECT * FROM login_failures WHERE k = ?', [$key]);
    if ($f && $f['fails'] >= 5 && now() - $f['last_at'] < 300000) throw new Rule('Too many wrong attempts. Wait 5 minutes.', 429);

    $u = one('SELECT * FROM staff WHERE username = ? AND active = 1', [$name]);
    // Each login page accepts only its own role.
    if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash']) || $u['role'] !== $role) {
        q('INSERT INTO login_failures VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE fails = IF(? - last_at > 300000, 1, fails + 1), last_at = ?', [$key, now(), now(), now()]);
        throw new Rule('Wrong username or password for the ' . (in_array($role, ROLES, true) ? $role : 'staff') . ' login.', 401);
    }
    q('DELETE FROM login_failures WHERE k = ?', [$key]);
    session_regenerate_id(true);
    $_SESSION['staff'][$u['role']] = $u['id'];
    return ['role' => $u['role']];
}

/** Runs one change inside a transaction. The revision row lock makes writes happen one at a time. */
function run_action(string $action, array $in, ?array $staff)
{
    db()->beginTransaction();
    q("UPDATE meta SET v = v + 1 WHERE k = 'rev'");
    $result = apply_action($action, $in, $staff);
    db()->commit();
    return $result;
}

function need(?array $staff, string ...$roles): array
{
    if (!$staff) throw new Rule('Please sign in again.', 401);
    if ($staff['role'] !== 'admin' && !in_array($staff['role'], $roles, true)) throw new Rule('You are not allowed to do this.', 403);
    return $staff;
}
function need_pin(array $staff, array $in, string $what): void
{
    if ($staff['role'] === 'waiter' && !hash_equals((string)settings()['managerPin'], (string)($in['pin'] ?? ''))) {
        throw new Rule("Wrong manager PIN. It is required to $what.", 403);
    }
}
function menu_changed(): void { q("INSERT INTO meta VALUES ('menu', 1) ON DUPLICATE KEY UPDATE v = v + 1"); }

function open_order(array $in): array
{
    $o = orders('id = ?', [text($in['id'] ?? '', 30)])[0] ?? null;
    if (!$o) throw new Rule('Order not found.');
    if ($o['state'] === 'rejected' || $o['state'] === 'cancelled') throw new Rule('This order is closed.');
    if (one('SELECT 1 FROM table_sessions WHERE id = ? AND closed_at IS NOT NULL', [$o['sessionId']])) throw new Rule('This bill is already closed.');
    return $o;
}
function order_line(array $o, array $in): array
{
    foreach ($o['items'] as $l) if ($l['lid'] === ($in['line'] ?? '') && !$l['removed']) return $l;
    throw new Rule('Item not found in this order.');
}
function session_for(string $tableId): array
{
    $t = one('SELECT * FROM dining_tables WHERE id = ? AND active = 1', [$tableId]);
    if (!$t) throw new Rule('That table is not available.');
    $s = one('SELECT id, access_key FROM table_sessions WHERE table_id = ? AND closed_at IS NULL', [$t['id']]);
    if (!$s) {
        $s = ['id' => uid('S'), 'access_key' => token()];
        q('INSERT INTO table_sessions (id, access_key, table_id, table_no, opened_at) VALUES (?,?,?,?,?)', [$s['id'], $s['access_key'], $t['id'], $t['number'], now()]);
    }
    return ['id' => $s['id'], 'key' => $s['access_key'], 'number' => $t['number']];
}
/** So the reply to this request already describes the new table. */
function use_session(array $ref): array
{
    $_SERVER['HTTP_X_TABLE_REF'] = $ref['id'] . ':' . $ref['key'];
    return $ref;
}

function apply_action(string $action, array $in, ?array $staff)
{
    $id = text($in['id'] ?? '', 60);
    switch ($action) {

    /* ---------- Customer ---------- */
    case 'scan': {
        $t = one('SELECT id FROM dining_tables WHERE token = ? AND active = 1', [text($in['token'] ?? '', 24)]);
        if (!$t) throw new Rule('This QR code is not recognised. Please ask your waiter.');
        return use_session(session_for($t['id']));
    }
    case 'chooseTable': {
        if (!(settings()['chooseTable'] ?? false)) throw new Rule('Please scan the QR code on your table.', 403);
        $old = guest_session();
        $ref = session_for($id);
        if ($old && $old['id'] !== $ref['id']) {          // free the previous table if nothing was done there
            q('DELETE FROM table_sessions WHERE id = ? AND NOT EXISTS (SELECT 1 FROM orders WHERE session_id = ?)
               AND NOT EXISTS (SELECT 1 FROM requests WHERE session_id = ?)', [$old['id'], $old['id'], $old['id']]);
        }
        return use_session($ref);
    }
    case 'place': {
        $g = guest_session();
        if (!$g) throw new Rule('Your table session has ended. Please scan the QR code again.');
        $submit = text($in['submitId'] ?? '', 40);
        if ($submit === '') throw new Rule('Bad request.');
        $dup = orders('submit_id = ? AND session_id = ?', [$submit, $g['id']]);
        if ($dup) return $dup[0];                          // duplicate submission
        $cart = array_slice((array)($in['cart'] ?? []), 0, 60);
        if (!$cart) throw new Rule('Your cart is empty.');
        if (one("SELECT COUNT(*) n FROM orders WHERE session_id = ? AND state = 'pending'", [$g['id']])['n'] >= 5) {
            throw new Rule('Please wait for your waiter to confirm your earlier orders.');
        }
        $lines = array_map(fn($c) => make_line((array)$c), array_values($cart));
        $alcohol = (bool)array_filter($lines, fn($l) => $l['alcohol']);
        if ($alcohol && !settings()['alcoholOrdering']) throw new Rule('Alcohol cannot be ordered online. Please ask your waiter.');
        if ($alcohol && empty($in['ageDeclared'])) throw new Rule('Please confirm your age for alcoholic beverages.');
        q("UPDATE meta SET v = v + 1 WHERE k = 'seq'");
        $seq = (int)one("SELECT v FROM meta WHERE k = 'seq'")['v'];
        $oid = uid('O');
        q("INSERT INTO orders (id, seq, submit_id, session_id, table_id, table_no, created_at, state, age_declared) VALUES (?,?,?,?,?,?,?,'pending',?)",
            [$oid, $seq, $submit, $g['id'], $g['table_id'], $g['number'], now(), $alcohol ? 1 : 0]);
        foreach ($lines as $l) insert_line($oid, $l);
        history($oid, 'Customer', 'Order placed');
        return orders('id = ?', [$oid])[0];
    }
    case 'request': {
        $g = guest_session();
        if (!$g) throw new Rule('Your table session has ended. Please scan the QR code again.');
        $type = text($in['type'] ?? '', 30);
        if (!in_array($type, ['Call Waiter', 'Request Water', 'Request Bill', 'Need Assistance', 'Request Cutlery'], true)) throw new Rule('Unknown request.');
        $method = text($in['method'] ?? '', 30);
        if (empty(settings()['payments'][$method])) $method = '';
        if ($type === 'Request Bill') {
            q('UPDATE table_sessions SET bill_requested = 1, pay_method = IF(? = \'\', pay_method, ?) WHERE id = ?', [$method, $method, $g['id']]);
        }
        if (one('SELECT 1 FROM requests WHERE session_id = ? AND type = ? AND done_at IS NULL', [$g['id'], $type])) return false;
        q('INSERT INTO requests (id, session_id, table_no, type, method, at) VALUES (?,?,?,?,?,?)', [uid('R'), $g['id'], $g['number'], $type, $method, now()]);
        return true;
    }

    /* ---------- Waiter ---------- */
    case 'done': {
        $u = need($staff, 'waiter', 'manager');
        q('UPDATE requests SET done_at = ?, done_by = ? WHERE id = ? AND done_at IS NULL', [now(), $u['name'], $id]);
        return true;
    }
    case 'accept': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        if ($o['state'] !== 'pending') throw new Rule('Order is no longer pending.');
        q("UPDATE orders SET state = 'accepted' WHERE id = ?", [$o['id']]);
        history($o['id'], $u['name'], 'Order accepted');
        return true;
    }
    case 'send': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $section = $in['section'] ?? null;
        $lines = array_filter($o['items'], fn($l) => !$l['removed'] && !$l['kot'] && (!$section || $l['section'] === $section));
        if (!$lines) throw new Rule('Nothing new to send.');
        if (array_filter($lines, fn($l) => $l['price'] === null)) throw new Rule('Set the price of "as per catch" items first.');
        if (array_filter($lines, fn($l) => $l['alcohol'])) {
            if (!settings()['alcoholOrdering']) throw new Rule('Alcohol ordering is disabled in Settings.');
            if (!$o['ageVerified'] && empty($in['ageVerified'])) throw new Rule('Check the guest\'s ID and tick "Age verified" first.');
            q('UPDATE orders SET age_verified = 1 WHERE id = ?', [$o['id']]);
        }
        q("UPDATE orders SET state = 'accepted' WHERE id = ?", [$o['id']]);
        foreach ($lines as $l) q("UPDATE order_items SET kot = 'new' WHERE lid = ?", [$l['lid']]);
        $k = count(array_filter($lines, fn($l) => $l['section'] === 'food'));
        history($o['id'], $u['name'], "Confirmed and sent: $k item(s) to kitchen, " . (count($lines) - $k) . ' to bar');
        return true;
    }
    case 'served': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        q("UPDATE order_items SET kot = 'served' WHERE order_id = ? AND kot = 'ready' AND removed = 0", [$o['id']]);
        history($o['id'], $u['name'], 'Marked served');
        return true;
    }
    case 'reject': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $reason = text($in['reason'] ?? '');
        if ($o['state'] !== 'pending') throw new Rule('Order is no longer pending.');
        if ($reason === '') throw new Rule('Give a reason.');
        q("UPDATE orders SET state = 'rejected', reason = ? WHERE id = ?", [$reason, $o['id']]);
        history($o['id'], $u['name'], "Rejected: $reason");
        return true;
    }
    case 'qty': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $l = order_line($o, $in);
        $step = ($in['step'] ?? 0) > 0 ? 1 : -1;
        $qty = $l['qty'] + $step;
        if ($qty < 1 || $qty > 50) return false;
        if ($l['kot']) {
            if ($step > 0) throw new Rule('Already sent: add a new item instead.');
            need_pin($u, $in, 'reduce a sent item');
        }
        q('UPDATE order_items SET qty = ? WHERE lid = ?', [$qty, $l['lid']]);
        history($o['id'], $u['name'], "{$l['name']}: quantity {$l['qty']} → $qty");
        return true;
    }
    case 'remove': {
        $u = need($staff, 'waiter', 'manager');
        need_pin($u, $in, 'remove an item');
        $o = open_order($in);
        $l = order_line($o, $in);
        q('UPDATE order_items SET removed = 1 WHERE lid = ?', [$l['lid']]);
        history($o['id'], $u['name'], "Removed {$l['qty']} × {$l['name']}");
        if (!one('SELECT 1 FROM order_items WHERE order_id = ? AND removed = 0', [$o['id']])) {
            q("UPDATE orders SET state = 'cancelled', reason = 'All items removed' WHERE id = ?", [$o['id']]);
            history($o['id'], $u['name'], 'Order cancelled');
        }
        return true;
    }
    case 'price': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $l = order_line($o, $in);
        $price = round((float)($in['price'] ?? 0), 2);
        if ($l['price'] !== null) throw new Rule('This item already has a price.');
        if (!($price > 0 && $price < 100000)) throw new Rule('Enter a valid price.');
        q('UPDATE order_items SET price = ? WHERE lid = ?', [$price, $l['lid']]);
        history($o['id'], $u['name'], "{$l['name']}: price set to ₹$price");
        return true;
    }
    case 'customise': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $l = order_line($o, $in);
        if ($l['kot']) throw new Rule('Item was already sent.');
        q('UPDATE order_items SET spice = ?, custom = ?, note = ? WHERE lid = ?',
            [text($in['spice'] ?? '', 40), json_encode(array_values(array_map(fn($c) => text($c, 60), (array)($in['custom'] ?? []))), JSON_UNESCAPED_UNICODE), text($in['note'] ?? ''), $l['lid']]);
        history($o['id'], $u['name'], "{$l['name']}: customisation changed");
        return true;
    }
    case 'addItem': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $l = make_line($in);
        insert_line($o['id'], $l);
        history($o['id'], $u['name'], "Added {$l['qty']} × {$l['name']}");
        return true;
    }
    case 'note': {
        $u = need($staff, 'waiter', 'manager');
        $o = open_order($in);
        $note = text($in['note'] ?? '');
        q('UPDATE orders SET waiter_note = ? WHERE id = ?', [$note, $o['id']]);
        history($o['id'], $u['name'], 'Waiter note: ' . ($note ?: '(cleared)'));
        return true;
    }
    case 'pay': {
        $u = need($staff, 'waiter', 'manager');
        $refund = !empty($in['refund']);
        if ($refund) need_pin($u, $in, 'issue a refund');
        if (!one('SELECT 1 FROM table_sessions WHERE id = ? AND closed_at IS NULL', [$id])) throw new Rule('This bill is already closed.');
        $amount = round((float)($in['amount'] ?? 0), 2);
        $method = text($in['method'] ?? '', 30);
        $b = bill_totals($id);
        if (!($amount > 0)) throw new Rule('Enter an amount.');
        if (empty(settings()['payments'][$method])) throw new Rule('That payment method is not enabled.');
        if (!$refund && $amount > $b['due']) throw new Rule('Amount is more than the balance due.');
        if ($refund && $amount > $b['paid']) throw new Rule('Cannot refund more than was paid.');
        q('INSERT INTO payments (session_id, at, amount, method, by_name) VALUES (?,?,?,?,?)', [$id, now(), $refund ? -$amount : $amount, $method, $u['name']]);
        return true;
    }
    case 'closeTable': {
        $u = need($staff, 'waiter', 'manager');
        $list = orders('session_id = ?', [$id]);
        if (array_filter($list, fn($o) => $o['state'] === 'pending')) throw new Rule('Accept or reject pending orders first.');
        if (bill_totals($id)['due'] > 0) throw new Rule('Balance is still due.');
        foreach ($list as $o) {
            if ($o['state'] === 'accepted' && array_filter($o['items'], fn($l) => !$l['removed'] && $l['kot'] !== 'served')) {
                throw new Rule('Some items are not served yet.');
            }
        }
        q('UPDATE table_sessions SET closed_at = ? WHERE id = ? AND closed_at IS NULL', [now(), $id]);
        q('UPDATE requests SET done_at = ?, done_by = ? WHERE session_id = ? AND done_at IS NULL', [now(), $u['name'], $id]);
        return true;
    }

    /* ---------- Kitchen and bar ---------- */
    case 'next': {
        $station = ($in['station'] ?? '') === 'bar' ? 'bar' : 'kitchen';
        $u = need($staff, $station, 'manager');
        $o = open_order($in);
        $flow = $station === 'bar' ? ['new', 'preparing', 'ready', 'served'] : ['new', 'accepted', 'preparing', 'ready'];
        $at = array_search($in['from'] ?? '', $flow, true);
        if ($at === false || $at === count($flow) - 1) throw new Rule('Nothing to update.');
        $n = q('UPDATE order_items SET kot = ? WHERE order_id = ? AND section = ? AND kot = ? AND removed = 0',
            [$flow[$at + 1], $o['id'], $station === 'bar' ? 'bar' : 'food', $flow[$at]])->rowCount();
        if ($n) history($o['id'], $u['name'], "$station: $n item(s) {$flow[$at + 1]}");
        return true;
    }

    /* ---------- Admin ---------- */
    case 'cancelOrder': {
        $u = need($staff, 'manager');
        $o = open_order($in);
        $reason = text($in['reason'] ?? '');
        if ($reason === '') throw new Rule('Give a reason.');
        q("UPDATE orders SET state = 'cancelled', reason = ? WHERE id = ?", [$reason, $o['id']]);
        history($o['id'], $u['name'], "Cancelled: $reason");
        return true;
    }
    case 'categoryAdd': case 'categoryRename': case 'categoryMove': case 'categoryDelete': {
        need($staff, 'manager');
        $name = text($in['name'] ?? '', 80);
        if ($action === 'categoryAdd') {
            $section = ($in['section'] ?? '') === 'bar' ? 'bar' : 'food';
            if ($name === '') throw new Rule('Name is required.');
            q('INSERT INTO categories SELECT ?, ?, ?, COALESCE(MAX(sort_order), -1) + 1 FROM categories WHERE section = ?', [uid('C'), $name, $section, $section]);
        } elseif ($action === 'categoryRename') {
            if ($name === '') throw new Rule('Name is required.');
            q('UPDATE categories SET name = ? WHERE id = ?', [$name, $id]);
        } elseif ($action === 'categoryMove') {
            $c = one('SELECT * FROM categories WHERE id = ?', [$id]);
            if (!$c) throw new Rule('Category not found.');
            $ids = array_column(all('SELECT id FROM categories WHERE section = ? ORDER BY sort_order', [$c['section']]), 'id');
            $i = array_search($id, $ids, true);
            $j = $i + (($in['step'] ?? 0) > 0 ? 1 : -1);
            if ($j >= 0 && $j < count($ids)) [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $cid) q('UPDATE categories SET sort_order = ? WHERE id = ?', [$n, $cid]);
        } else {
            if (one('SELECT 1 FROM items WHERE cat = ?', [$id])) throw new Rule('Move or delete the items in this category first.');
            q('DELETE FROM categories WHERE id = ?', [$id]);
        }
        menu_changed();
        return true;
    }
    case 'itemSave': {
        need($staff, 'manager');
        $d = (array)($in['item'] ?? []);
        $name = text($d['name'] ?? '', 150);
        if ($name === '') throw new Rule('Name is required.');
        $cat = one('SELECT * FROM categories WHERE id = ?', [text($d['cat'] ?? '', 60)]);
        if (!$cat) throw new Rule('Choose a category.');
        $sizes = [];
        foreach ((array)($d['sizes'] ?? []) as $s) {
            $label = text($s['label'] ?? '', 40);
            $price = ($s['price'] ?? null) === null ? null : (float)$s['price'];
            if ($label === '' || ($price !== null && !($price > 0 && $price < 100000))) throw new Rule('Check the sizes and prices. Use Label:Price.');
            $sizes[] = ['label' => $label, 'price' => $price];
        }
        if (!$sizes) throw new Rule('Add at least one size and price.');
        $list = fn($v) => array_values(array_filter(array_map(fn($x) => text($x, 60), (array)$v)));
        $alcohol = !empty($d['alcohol']);
        $item = [
            'id' => $id ?: uid('I'), 'section' => $cat['section'], 'cat' => $cat['id'], 'name' => $name, 'brand' => text($d['brand'] ?? '', 80),
            'veg' => !empty($d['veg']), 'sizes' => $sizes, 'desc' => text($d['desc'] ?? '', 500), 'ingredients' => text($d['ingredients'] ?? '', 500),
            'prep' => text($d['prep'] ?? '', 500), 'style' => text($d['style'] ?? '', 100), 'serving' => text($d['serving'] ?? '', 100),
            'spice' => max(0, min(3, (int)($d['spice'] ?? 0))), 'spiceOptions' => $list($d['spiceOptions'] ?? []), 'custom' => $list($d['custom'] ?? []),
            'photos' => save_photos((array)($d['photos'] ?? [])), 'best' => !empty($d['best']), 'chef' => !empty($d['chef']),
            'available' => !empty($d['available']), 'alcohol' => $alcohol, 'minAge' => $alcohol ? max(18, (int)($d['minAge'] ?? 0) ?: 25) : 0,
        ];
        save_item($item);
        menu_changed();
        return true;
    }
    case 'itemAvailable': {
        need($staff, 'manager');
        q('UPDATE items SET available = ? WHERE id = ?', [empty($in['available']) ? 0 : 1, $id]);
        menu_changed();
        return true;
    }
    case 'itemDelete': {
        need($staff, 'manager');
        q('DELETE FROM items WHERE id = ?', [$id]);
        menu_changed();
        return true;
    }
    case 'tableSave': case 'tableToggle': case 'tableCode': case 'tableDelete': {
        need($staff, 'manager');
        $busy = fn() => one('SELECT 1 FROM table_sessions WHERE table_id = ? AND closed_at IS NULL', [$id])
            ? throw new Rule('Close this table\'s session first (Waiter screen).') : null;
        if ($action === 'tableSave') {
            $n = text($in['number'] ?? '', 20);
            if (!preg_match('/^[A-Za-z0-9-]{1,8}$/', $n)) throw new Rule('Use up to 8 letters or digits.');
            if (one('SELECT 1 FROM dining_tables WHERE number = ? AND id <> ?', [$n, $id])) throw new Rule('That table number already exists.');
            if ($id) q('UPDATE dining_tables SET number = ? WHERE id = ?', [$n, $id]);
            else q('INSERT INTO dining_tables VALUES (?,?,4,1,?)', [uid('T'), $n, token()]);
        } elseif ($action === 'tableToggle') {
            if (one('SELECT 1 FROM dining_tables WHERE id = ? AND active = 1', [$id])) $busy();
            q('UPDATE dining_tables SET active = 1 - active WHERE id = ?', [$id]);
        } elseif ($action === 'tableCode') {
            q('UPDATE dining_tables SET token = ? WHERE id = ?', [token(), $id]);
        } else {
            $busy();
            q('DELETE FROM dining_tables WHERE id = ?', [$id]);
        }
        return true;
    }
    case 'staffSave': {
        $u = need($staff);                                  // admin only
        $name = text($in['name'] ?? '', 80);
        $username = strtolower(text($in['username'] ?? '', 40));
        $role = text($in['role'] ?? '', 10);
        $active = empty($in['active']) ? 0 : 1;
        $pass = (string)($in['password'] ?? '');
        if ($name === '' || $username === '') throw new Rule('Name and username are required.');
        if (!in_array($role, ROLES, true)) throw new Rule('Choose a role.');
        if (!$id && $pass === '') throw new Rule('Set a password.');
        if ($pass !== '' && strlen($pass) < 6) throw new Rule('Password must be at least 6 characters.');
        if (one('SELECT 1 FROM staff WHERE username = ? AND id <> ?', [$username, $id])) throw new Rule('Username is taken.');
        if ($id === $u['id'] && (!$active || $role !== $u['role'])) throw new Rule('You cannot disable or change your own role.');
        if ($id) {
            q('UPDATE staff SET name = ?, username = ?, role = ?, active = ? WHERE id = ?', [$name, $username, $role, $active, $id]);
            if ($pass !== '') q('UPDATE staff SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
        } else {
            q('INSERT INTO staff VALUES (?,?,?,?,?,?)', [uid('U'), $name, $username, password_hash($pass, PASSWORD_DEFAULT), $role, $active]);
        }
        return true;
    }
    case 'settingsSave': {
        need($staff, 'manager');
        $d = (array)($in['settings'] ?? []);
        $s = settings();
        foreach (['foodTax', 'liquorTax', 'serviceCharge'] as $k) {
            $v = $d[$k] ?? null;
            if (!is_numeric($v) || $v < 0 || $v > 100) throw new Rule('Rates must be between 0 and 100.');
            $s[$k] = (float)$v;
        }
        $pin = (string)($d['managerPin'] ?? '');
        if (!preg_match('/^\d{4,8}$/', $pin)) throw new Rule('PIN must be 4 to 8 digits.');
        $s['managerPin'] = $pin;
        $s['upiId'] = text($d['upiId'] ?? '', 80);
        foreach (['chooseTable', 'showAlcohol', 'alcoholOrdering'] as $k) $s[$k] = !empty($d[$k]);
        foreach ($s['payments'] as $m => $on) $s['payments'][$m] = !empty($d['payments'][$m]);
        q('UPDATE settings SET data = ? WHERE id = 1', [json_encode($s)]);
        return true;
    }
    case 'clearOrders': {
        need($staff);                                       // admin only
        foreach (['orders', 'order_items', 'order_history', 'requests', 'payments', 'table_sessions'] as $t) q("DELETE FROM $t");
        return true;
    }
    }
    throw new Rule('Unknown action.', 404);
}

/** New uploads arrive as JPEG data URLs and are saved as files; existing paths are kept. */
function save_photos(array $photos): array
{
    $out = [];
    foreach (array_slice($photos, 0, 8) as $p) {
        if (!is_string($p)) continue;
        if (preg_match('#^assets/img/(uploads/)?[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#', $p)) { $out[] = $p; continue; }
        if (!str_starts_with($p, 'data:image/jpeg;base64,')) continue;
        $bytes = base64_decode(substr($p, 23), true);
        $info = $bytes && strlen($bytes) < 2000000 ? @getimagesizefromstring($bytes) : false;
        if (!$info || $info[2] !== IMAGETYPE_JPEG) throw new Rule('That photo could not be read.');
        $dir = dirname(__DIR__, 3) . '/public/assets/img/uploads';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $file = bin2hex(random_bytes(10)) . '.jpg';
        file_put_contents("$dir/$file", $bytes);
        $out[] = "assets/img/uploads/$file";
    }
    return $out;
}
