<?php
require_once __DIR__ . '/includes/functions.php';
require_role(['A']);
$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $konten = trim($_POST['konten'] ?? '');
    $gambar = trim($_POST['gambar'] ?? '');
    $action = $_POST['action'] ?? 'draft'; // 'draft' atau 'ajukan'

    if ($judul === '' || strip_tags($konten) === '') {
        $error = 'Judul dan isi berita wajib diisi.';
    } else {
        $slug = make_slug($judul);
        $status = $action === 'ajukan' ? 'diajukan' : 'draft';

        $stmt = $pdo->prepare(
            "INSERT INTO news (judul, slug, konten, gambar, author_id, status) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$judul, $slug, $konten, $gambar ?: null, $user['id'], $status]);
        $newsId = $pdo->lastInsertId();

        if ($status === 'diajukan') {
            notify_role($pdo, 'B', $newsId, 'review_masuk', "Berita baru \"{$judul}\" menunggu review Anda.");
        }

        header('Location: news_detail.php?id=' . $newsId);
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Buat Berita Baru</h1>
<div class="card">
    <?php if ($error): ?><div class="alert alert-red"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
        <label>Judul</label>
        <input type="text" name="judul" required value="<?= h($_POST['judul'] ?? '') ?>">
        <label>Gambar (URL, opsional)</label>
        <input type="text" name="gambar" placeholder="https://..." value="<?= h($_POST['gambar'] ?? '') ?>">
        <label>Isi berita</label>
        <div class="editor-toolbar" id="toolbar-konten">
            <button type="button" data-cmd="bold"><b>B</b></button>
            <button type="button" data-cmd="italic"><i>I</i></button>
            <button type="button" data-cmd="underline"><u>U</u></button>
            <span class="sep"></span>
            <select data-fontsize title="Ukuran font">
                <option value="2">Kecil</option>
                <option value="3" selected>Normal</option>
                <option value="5">Besar</option>
                <option value="7">Sangat besar</option>
            </select>
            <span class="sep"></span>
            <button type="button" data-cmd="createLink">Link</button>
            <button type="button" data-cmd="insertUnorderedList">&bull; List</button>
            <button type="button" data-cmd="insertOrderedList">1. List</button>
            <span class="sep"></span>
            <button type="button" data-cmd="justifyLeft">Kiri</button>
            <button type="button" data-cmd="justifyCenter">Tengah</button>
            <button type="button" data-cmd="justifyRight">Kanan</button>
            <span class="sep"></span>
            <button type="button" data-cmd="removeFormat">Hapus format</button>
        </div>
        <div class="editor-content" id="editor-konten" contenteditable="true"></div>
        <textarea name="konten" id="hidden-konten" style="display:none;"></textarea>

        <div style="display:flex;gap:8px;">
            <button class="btn btn-gray" type="submit" name="action" value="draft">Simpan sebagai draft</button>
            <button class="btn btn-gold" type="submit" name="action" value="ajukan">Simpan &amp; ajukan ke User B</button>
        </div>
    </form>
</div>
<script src="assets/js/editor.js"></script>
<script>initRichEditor('hidden-konten', 'editor-konten', 'toolbar-konten');</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
