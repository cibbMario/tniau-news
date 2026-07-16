<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT news.*, users.nama AS author_nama FROM news JOIN users ON users.id = news.author_id WHERE news.id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();
if (!$news) { die('Berita tidak ditemukan.'); }
if ($news['status'] === 'draft' && $news['author_id'] != $user['id']) {
    die('Berita ini masih draft dan hanya bisa dilihat oleh pembuatnya.');
}

$notice = '';

// ---------- HANDLE POST ACTIONS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    // Tambah komentar (semua role)
    if ($formType === 'comment') {
        $isi = trim($_POST['isi_komentar'] ?? '');
        if ($isi !== '') {
            $stmt = $pdo->prepare("INSERT INTO comments (news_id, user_id, isi_komentar) VALUES (?, ?, ?)");
            $stmt->execute([$id, $user['id'], $isi]);
            notify($pdo, $news['author_id'], $id, 'komentar_baru', "{$user['nama']} berkomentar pada berita \"{$news['judul']}\".");
            $notice = 'Komentar ditambahkan.';
        }
    }

    // Tambah koreksi (role B / C)
    if ($formType === 'correction' && in_array($user['role'], ['B', 'C'], true)) {
        $asli = trim($_POST['teks_asli'] ?? '');
        $koreksi = trim($_POST['teks_koreksi'] ?? '');
        $catatan = trim($_POST['catatan'] ?? '');
        if ($asli !== '' && $koreksi !== '') {
            $stmt = $pdo->prepare("INSERT INTO corrections (news_id, user_id, teks_asli, teks_koreksi, catatan) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id, $user['id'], $asli, $koreksi, $catatan ?: null]);
            notify($pdo, $news['author_id'], $id, 'koreksi_baru', "{$user['nama']} memberi koreksi pada berita \"{$news['judul']}\".");
            $notice = 'Koreksi ditambahkan.';
        }
    }

    // Keputusan review: oke / tidak_oke / proses (role B saat 'diajukan', role C saat 'disetujui_b')
    if ($formType === 'decision') {
        $decision = $_POST['decision'] ?? '';
        $catatan = trim($_POST['catatan_keputusan'] ?? '');
        $canB = $user['role'] === 'B' && $news['status'] === 'diajukan';
        $canC = $user['role'] === 'C' && $news['status'] === 'disetujui_b';

        if (($canB || $canC) && in_array($decision, ['oke', 'tidak_oke', 'proses'], true)) {
            $stmt = $pdo->prepare("INSERT INTO news_reviews (news_id, reviewer_id, reviewer_role, decision, catatan) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id, $user['id'], $user['role'], $decision, $catatan ?: null]);

            if ($decision === 'proses') {
                $notice = 'Status berita ditandai sedang diproses.';
            } elseif ($canB && $decision === 'tidak_oke') {
                $pdo->prepare("UPDATE news SET status='revisi_b' WHERE id=?")->execute([$id]);
                notify($pdo, $news['author_id'], $id, 'perlu_revisi', "User B meminta revisi pada berita \"{$news['judul']}\".");
                $notice = 'Berita dikembalikan ke User A untuk revisi.';
            } elseif ($canB && $decision === 'oke') {
                $pdo->prepare("UPDATE news SET status='disetujui_b' WHERE id=?")->execute([$id]);
                notify_role($pdo, 'C', $id, 'review_masuk', "Berita \"{$news['judul']}\" telah disetujui User B dan menunggu review Anda.");
                $notice = 'Berita disetujui dan diteruskan ke User C.';
            } elseif ($canC && $decision === 'tidak_oke') {
                $pdo->prepare("UPDATE news SET status='revisi_c' WHERE id=?")->execute([$id]);
                notify($pdo, $news['author_id'], $id, 'perlu_revisi', "User C meminta revisi pada berita \"{$news['judul']}\".");
                $notice = 'Berita dikembalikan ke User A untuk revisi.';
            } elseif ($canC && $decision === 'oke') {
                $pdo->prepare("UPDATE news SET status='dipublikasikan' WHERE id=?")->execute([$id]);
                notify($pdo, $news['author_id'], $id, 'dipublikasikan', "Berita \"{$news['judul']}\" telah dipublikasikan.");
                $notice = 'Berita dipublikasikan.';
            }
        }
    }

    // User A mengajukan berita draft langsung dari halaman detail
    if ($formType === 'ajukan' && $user['role'] === 'A' && $news['author_id'] == $user['id'] && $news['status'] === 'draft') {
        $pdo->prepare("UPDATE news SET status='diajukan' WHERE id=?")->execute([$id]);
        notify_role($pdo, 'B', $id, 'review_masuk', "Berita baru \"{$news['judul']}\" menunggu review Anda.");
        $notice = 'Berita diajukan untuk direview User B.';
    }

    // refresh data berita setelah aksi
    $stmt = $pdo->prepare("SELECT news.*, users.nama AS author_nama FROM news JOIN users ON users.id = news.author_id WHERE news.id = ?");
    $stmt->execute([$id]);
    $news = $stmt->fetch();
}

// ---------- AMBIL DATA PENDUKUNG ----------
$comments = $pdo->prepare("SELECT comments.*, users.nama, users.role AS user_role FROM comments JOIN users ON users.id = comments.user_id WHERE news_id = ? ORDER BY comments.created_at ASC");
$comments->execute([$id]);
$comments = $comments->fetchAll();

$corrections = $pdo->prepare("SELECT corrections.*, users.nama, users.role AS user_role FROM corrections JOIN users ON users.id = corrections.user_id WHERE news_id = ? ORDER BY corrections.created_at ASC");
$corrections->execute([$id]);
$corrections = $corrections->fetchAll();

[$label, $color] = status_label($news['status']);

require __DIR__ . '/includes/header.php';
?>

<a href="news_list.php">&larr; Kembali ke daftar berita</a>

<?php if ($notice): ?><div class="alert alert-green" style="margin-top:12px;"><?= h($notice) ?></div><?php endif; ?>

<div class="card" style="margin-top:12px;">
    <span class="badge badge-<?= $color ?>"><?= h($label) ?></span>
    <h1><?= h($news['judul']) ?></h1>
    <div class="meta" style="color:#6b7280;font-size:13px;margin-bottom:12px;">
        Oleh <?= h($news['author_nama']) ?> · diperbarui <?= date('d M Y H:i', strtotime($news['updated_at'])) ?>
    </div>
    <?php if ($news['gambar']): ?><img src="<?= h($news['gambar']) ?>" style="max-width:100%;border-radius:6px;margin-bottom:12px;"><?php endif; ?>
    <div class="news-content"><?= $news['konten'] ?></div>

    <?php if ($user['role'] === 'A' && $news['author_id'] == $user['id']): ?>
        <div style="margin-top:14px;display:flex;gap:8px;">
            <?php if (in_array($news['status'], ['draft', 'revisi_b', 'revisi_c'], true)): ?>
                <a class="btn btn-outline" href="news_edit.php?id=<?= $id ?>">Edit berita</a>
            <?php endif; ?>
            <?php if ($news['status'] === 'draft'): ?>
                <form method="post" onsubmit="return confirm('Ajukan berita ini ke User B?');">
                    <input type="hidden" name="form_type" value="ajukan">
                    <button class="btn btn-gold" type="submit">Ajukan ke User B</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (in_array($news['status'], ['revisi_b', 'revisi_c'], true) && $user['role'] === 'A'): ?>
    <div class="alert alert-red">Berita ini perlu direvisi. Silakan cek koreksi &amp; komentar di bawah, lalu klik "Edit berita".</div>
<?php endif; ?>

<?php
$canB = $user['role'] === 'B' && $news['status'] === 'diajukan';
$canC = $user['role'] === 'C' && $news['status'] === 'disetujui_b';
if ($canB || $canC):
?>
<div class="card">
    <h3>Keputusan review (<?= $user['role'] ?>)</h3>
    <form method="post">
        <input type="hidden" name="form_type" value="decision">
        <label>Catatan (opsional)</label>
        <textarea name="catatan_keputusan" rows="2"></textarea>
        <div class="decision-actions">
            <button class="btn btn-green" type="submit" name="decision" value="oke">Oke</button>
            <button class="btn btn-red" type="submit" name="decision" value="tidak_oke">Tidak oke</button>
            <button class="btn btn-gray" type="submit" name="decision" value="proses">Proses</button>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if (in_array($user['role'], ['B', 'C'], true)): ?>
<div class="card">
    <h3>Tambah koreksi kata/kalimat</h3>
    <form method="post">
        <input type="hidden" name="form_type" value="correction">
        <label>Teks asli (yang salah)</label>
        <input type="text" name="teks_asli" required>
        <label>Teks koreksi (perbaikan)</label>
        <input type="text" name="teks_koreksi" required>
        <label>Catatan (opsional)</label>
        <input type="text" name="catatan">
        <button class="btn btn-gold" type="submit">Simpan koreksi</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h3>Koreksi (<?= count($corrections) ?>)</h3>
    <?php if (!$corrections): ?><p style="color:#888;">Belum ada koreksi.</p><?php endif; ?>
    <?php foreach ($corrections as $c): ?>
        <div class="correction">
            <div class="meta"><?= h($c['nama']) ?> (User <?= h($c['user_role']) ?>) · <?= date('d M Y H:i', strtotime($c['created_at'])) ?></div>
            <div><span class="original"><?= h($c['teks_asli']) ?></span> &rarr; <span class="fixed"><?= h($c['teks_koreksi']) ?></span></div>
            <?php if ($c['catatan']): ?><div class="meta">Catatan: <?= h($c['catatan']) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h3>Komentar (<?= count($comments) ?>)</h3>
    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <div class="meta"><?= h($c['nama']) ?> (User <?= h($c['user_role']) ?>) · <?= date('d M Y H:i', strtotime($c['created_at'])) ?></div>
            <div><?= h($c['isi_komentar']) ?></div>
        </div>
    <?php endforeach; ?>
    <?php if (!$comments): ?><p style="color:#888;">Belum ada komentar.</p><?php endif; ?>

    <form method="post" style="margin-top:12px;">
        <input type="hidden" name="form_type" value="comment">
        <textarea name="isi_komentar" rows="2" placeholder="Tulis komentar..." required></textarea>
        <button class="btn btn-outline" type="submit">Kirim komentar</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
