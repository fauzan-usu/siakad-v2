<?php
// api/baca_notif.php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$id = (int)($_GET['id'] ?? 0);
$r  = sanitize($_GET['r'] ?? '');
if ($id) {
    getDB()->prepare("UPDATE notifikasi SET dibaca=1 WHERE id=? AND user_id=?")->execute([$id, $_SESSION['user_id']]);
}
$redirect = ($r && filter_var($r, FILTER_VALIDATE_URL)) ? $r : APP_URL . '/modules/' . $_SESSION['role'] . '/notifikasi.php';
header('Location: ' . $redirect);
exit;
