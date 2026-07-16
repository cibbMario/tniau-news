<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

// tandai semua sudah dibaca saat halaman dibuka
$pdo->prepare("UPDATE notifications SET dibaca = 1 WHERE user_id = ?")->execute([$user['id']]);

$stmt = $pdo->prepare("SELECT notifications.*, news.judul FROM notifications JOIN news ON news.id = notifications.news_id WHERE notifications.user_id = ? ORDER BY notifications.created_at DESC");
$stmt->execute([$user['id']]);
$list = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1>Notifikasi</h1>
<div class="card">
    <?php if (!$list): ?>
        <p style="color:#888;">Belum ada notifikasi.</p>
    <?php endif; ?>
    <?php foreach ($list as $n): ?>
        <div class="notif-item">
            <a href="news_detail.php?id=<?= $n['news_id'] ?>"><b><?= h($n['judul']) ?></b></a>
            <div><?= h($n['pesan']) ?></div>
            <div style="color:#999;font-size:12px;"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
