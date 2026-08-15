<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
$user = Auth::user();
if ($user !== null) {
    header('Location: ' . (Auth::isOwner($user) ? 'owner/dashboard.php' : 'cliente/cardapio.php'));
    exit;
}
header('Location: cliente/login.php');
exit;
