<?php
require __DIR__ . '/inc/boot.php';
if ($id = admin_id()) q('UPDATE admins SET remember_hash = NULL WHERE id = ?', [$id]);
setcookie('qmrem', '', ['expires' => time() - 3600, 'path' => '/']);
$_SESSION = [];
session_destroy();
redirect(base_url() . '/admin/login.php');
