<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// ---------- AUTH ----------
function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_role(array $roles) {
    require_login();
    if (!in_array(current_user()['role'], $roles, true)) {
        die('Akses ditolak. Fitur ini hanya untuk role: ' . implode(', ', $roles));
    }
}

// ---------- SLUG ----------
function make_slug($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug . '-' . substr(uniqid(), -5);
}

// ---------- NOTIFIKASI ----------
function notify(PDO $pdo, $user_id, $news_id, $tipe, $pesan) {
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (user_id, news_id, tipe, pesan) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$user_id, $news_id, $tipe, $pesan]);
}

// kirim notifikasi ke SEMUA user dengan role tertentu (mis. semua User B)
function notify_role(PDO $pdo, $role, $news_id, $tipe, $pesan) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ?");
    $stmt->execute([$role]);
    foreach ($stmt->fetchAll() as $u) {
        notify($pdo, $u['id'], $news_id, $tipe, $pesan);
    }
}

function count_unread(PDO $pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND dibaca = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetch()['c'];
}

// ---------- LABEL STATUS (untuk tampilan) ----------
function status_label($status) {
    $labels = [
        'draft'          => ['Draft', 'gray'],
        'diajukan'       => ['Menunggu review B', 'blue'],
        'revisi_b'       => ['Perlu revisi (dari B)', 'red'],
        'disetujui_b'    => ['Menunggu review C', 'blue'],
        'revisi_c'       => ['Perlu revisi (dari C)', 'red'],
        'disetujui_c'    => ['Disetujui C', 'green'],
        'dipublikasikan' => ['Dipublikasikan', 'green'],
        'ditolak'        => ['Ditolak', 'red'],
    ];
    return $labels[$status] ?? [$status, 'gray'];
}

function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
