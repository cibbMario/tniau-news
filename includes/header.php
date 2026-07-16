<?php
require_once __DIR__ . '/functions.php';
$user = current_user();
$unread = $user ? count_unread($pdo, $user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal Berita TNI AU</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="topbar">
    <div class="brand">
        <img src="assets/img/logo.png" alt="Logo TNI AU">
        <span>PORTAL BERITA TNI AU</span>
    </div>
    <?php if ($user): ?>
    <nav>
        <a href="news_list.php">Beranda</a>
        <?php if ($user['role'] === 'A'): ?>
            <a href="news_create.php">Buat Berita</a>
        <?php endif; ?>
        <a href="notifications.php" class="notif-bell">Notifikasi<?php if ($unread > 0): ?><span class="notif-count"><?= $unread ?></span><?php endif; ?></a>
        <a href="logout.php">Keluar</a>
        <span class="role-badge"><?= h($user['nama']) ?> · Role <?= h($user['role']) ?></span>
    </nav>
    <?php endif; ?>
</div>
<div class="container">
