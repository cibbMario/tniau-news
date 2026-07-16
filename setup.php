<?php
// Jalankan file ini SEKALI lewat browser untuk membuat 3 akun contoh.
// Setelah berhasil, sebaiknya file ini dihapus dari server.
require_once __DIR__ . '/config/db.php';

$default_password = 'password123';
$hash = password_hash($default_password, PASSWORD_DEFAULT);

$users = [
    ['User A - Redaktur', 'usera@tniau.mil.id', 'A'],
    ['User B - Korektor 1', 'userb@tniau.mil.id', 'B'],
    ['User C - Pejabat',   'userc@tniau.mil.id', 'C'],
];

$check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$insert = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");

$created = [];
foreach ($users as [$nama, $email, $role]) {
    $check->execute([$email]);
    if (!$check->fetch()) {
        $insert->execute([$nama, $email, $hash, $role]);
        $created[] = $email;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Setup</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="container">
    <div class="card">
        <h2>Setup akun contoh</h2>
        <?php if ($created): ?>
            <div class="alert alert-green">Akun berikut berhasil dibuat: <?= h(implode(', ', $created)) ?></div>
        <?php else: ?>
            <div class="alert alert-blue">Semua akun contoh sudah ada, tidak ada yang ditambahkan.</div>
        <?php endif; ?>
        <p>Password untuk ketiga akun: <b><?= h($default_password) ?></b></p>
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr style="text-align:left;border-bottom:1px solid #ddd;"><th>Role</th><th>Email</th></tr>
            <tr><td>User A</td><td>usera@tniau.mil.id</td></tr>
            <tr><td>User B</td><td>userb@tniau.mil.id</td></tr>
            <tr><td>User C</td><td>userc@tniau.mil.id</td></tr>
        </table>
        <p style="margin-top:16px;"><a class="btn btn-gold" href="login.php">Ke halaman login</a></p>
        <p style="font-size:12px;color:#b3261e;">Demi keamanan, hapus file setup.php ini setelah dipakai.</p>
    </div>
</div>
</body>
</html>
