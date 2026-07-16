<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

// draft cuma boleh dilihat oleh pembuatnya sendiri (User A)
$where = ["(news.status != 'draft' OR news.author_id = :uid)"];
$params = ['uid' => $user['id']];

if ($q !== '') {
    $where[] = "MATCH(news.judul, news.konten) AGAINST (:q IN NATURAL LANGUAGE MODE)";
    $params['q'] = $q;
}
if ($statusFilter !== '') {
    $where[] = "news.status = :status";
    $params['status'] = $statusFilter;
}

$sql = "SELECT news.*, users.nama AS author_nama
        FROM news JOIN users ON users.id = news.author_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY news.updated_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$newsList = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1>Daftar Berita</h1>

<form class="search-bar" method="get">
    <input type="text" name="q" placeholder="Cari judul atau isi berita..." value="<?= h($q) ?>">
    <select name="status" style="max-width:220px;">
        <option value="">Semua status</option>
        <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
        <option value="diajukan" <?= $statusFilter === 'diajukan' ? 'selected' : '' ?>>Menunggu review B</option>
        <option value="revisi_b" <?= $statusFilter === 'revisi_b' ? 'selected' : '' ?>>Revisi dari B</option>
        <option value="disetujui_b" <?= $statusFilter === 'disetujui_b' ? 'selected' : '' ?>>Menunggu review C</option>
        <option value="revisi_c" <?= $statusFilter === 'revisi_c' ? 'selected' : '' ?>>Revisi dari C</option>
        <option value="dipublikasikan" <?= $statusFilter === 'dipublikasikan' ? 'selected' : '' ?>>Dipublikasikan</option>
    </select>
    <button class="btn btn-outline" type="submit">Cari</button>
</form>

<div class="card">
<?php if (!$newsList): ?>
    <p>Belum ada berita.</p>
<?php endif; ?>
<?php foreach ($newsList as $n): [$label, $color] = status_label($n['status']); ?>
    <div class="news-item">
        <h3><a href="news_detail.php?id=<?= $n['id'] ?>"><?= h($n['judul']) ?></a></h3>
        <div class="meta">
            Oleh <?= h($n['author_nama']) ?> · <?= date('d M Y H:i', strtotime($n['updated_at'])) ?>
            · <span class="badge badge-<?= $color ?>"><?= h($label) ?></span>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
