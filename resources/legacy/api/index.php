<?php

// API endpoint: POST /api?a=<action> (routed by Laravel, see routes/web.php). Every action is a POST with a JSON body.
// All rules are checked here; the browser is never trusted.

namespace Legacy;

use Throwable;

require_once __DIR__.'/lib.php';
require_once __DIR__.'/actions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // The custom header cannot be sent by another website's form, which blocks cross-site requests.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_PLH'] ?? '') !== '1') {
        reply(['error' => 'Bad request.'], 400);
    }

    start_session();

    $action = $_GET['a'] ?? '';
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $page = preg_replace('/[^a-z-]/', '', $_SERVER['HTTP_X_PAGE'] ?? 'menu') ?: 'menu';
    $wanted = $_SERVER['HTTP_X_ROLE'] ?? '';
    // The customer menu is always treated as a guest, even in a browser where staff are signed in.
    $staff = in_array($page, ['menu', 'index', 'login'], true) || str_starts_with($page, 'login-') ? null : current_staff($wanted, $page);

    $result = null;
    if ($action === 'login') {
        $result = login($in);
    } elseif ($action === 'logout') {
        unset($_SESSION['staff'][$staff['role'] ?? $wanted]);
    } elseif ($action !== 'state') {
        $result = run_action($action, $in, $staff);
    }
    session_write_close();

    $out = ['result' => $result];
    if ($action !== 'login' && $action !== 'logout') {
        $rev = (int) one("SELECT v FROM meta WHERE k = 'rev'")['v'];
        // Polling: nothing to send when the data has not changed since the browser's copy.
        if ($action === 'state' && (int) ($in['rev'] ?? 0) === $rev && ($in['who'] ?? '') === ($staff['id'] ?? 'guest')) {
            reply(['unchanged' => true]);
        }
        $out['rev'] = $rev;
        $out['who'] = $staff['id'] ?? 'guest';
        $out['state'] = snapshot($staff, $page);
        $menuRev = (int) (one("SELECT v FROM meta WHERE k = 'menu'")['v'] ?? 0) + 1;
        $out['menuRev'] = $menuRev;
        if ((int) ($in['menuRev'] ?? 0) !== $menuRev) {
            $out['menu'] = menu($staff !== null);
        }
    }
    reply($out);
} catch (Rule $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    reply(['error' => $e->getMessage()], $e->getCode() ?: 422);
} catch (Throwable $e) {
    error_log('pratapf api: '.$e);
    reply(['error' => 'Server error. Please tell your waiter or manager.'], 500);
}
