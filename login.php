<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    header('Location: news_list.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u && password_verify($password, $u['password'])) {
        $_SESSION['user'] = [
            'id' => $u['id'],
            'nama' => $u['nama'],
            'email' => $u['email'],
            'role' => $u['role'],
        ];
        header('Location: news_list.php');
        exit;
    } else {
        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Portal Berita TNI AU</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="login-box card">
        <img src="assets/img/logo.png" alt="Logo TNI AU">
        <h1>PORTAL BERITA TNI AU</h1>
        <?php if ($error): ?><div class="alert alert-red"><?= h($error) ?></div><?php endif; ?>
        <form method="post">
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button class="btn btn-gold" type="submit" style="width:100%">Masuk</button>
        </form>
        <p style="font-size:12px;color:#888;margin-top:10px;">
            Belum ada akun? Jalankan <a href="setup.php">setup.php</a> sekali untuk membuat 3 akun contoh (User A/B/C).
        </p>
    </div>
</div>
</body>
</html>
