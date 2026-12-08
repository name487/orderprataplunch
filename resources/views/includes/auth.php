<?php
// Staff pages only: checks the sign-in. Set $staffPage before including.
require_once dirname(__DIR__) . '/api/lib.php';
start_session();
$user = current_staff('', $staffPage);
session_write_close();
if (!$user) {
    header('Location: login-' . (str_starts_with($staffPage, 'admin') ? 'admin' : $staffPage) . '.php');
    exit;
}
header('Cache-Control: no-store');
