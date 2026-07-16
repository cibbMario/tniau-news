<?php
require_once __DIR__ . '/includes/functions.php';
require_role(['A']);
$user = current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();

if (!$news) { die('Berita tidak ditemukan.'); }
if ($news['author_id'] != $user['id']) { die('Anda hanya bisa mengedit berita milik Anda sendiri.'); }
if (!in_array($news['status'], ['draft', 'revisi_b', 'revisi_c'], true)) {
    die('Berita ini sedang dalam proses review / sudah dipublikasikan sehingga tidak bisa diedit.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $konten = trim($_POST['konten'] ?? '');
    $gambar = trim($_POST['gambar'] ?? '');
    $action = $_POST['action'] ?? 'draft';

    if ($judul === '' || strip_tags($konten) === '') {
        $error = 'Judul dan isi berita wajib diisi.';
    } else {
        $newStatus = $action === 'ajukan' ? 'diajukan' : $news['status'];

        $stmt = $pdo->prepare(
            "UPDATE news SET judul=?, konten=?, gambar=?, status=? WHERE id=?"
        );
        $stmt->execute([$judul, $konten, $gambar ?: null, $newStatus, $id]);

        if ($newStatus === 'diajukan') {
            // baik revisi dari B maupun C, pengajuan ulang kembali dicek dari User B dulu
            notify_role($pdo, 'B', $id, 'review_masuk', "Berita \"{$judul}\" telah direvisi dan diajukan ulang untuk direview.");
        }

        header('Location: news_detail.php?id=' . $id);
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Edit Berita</h1>
<div class="card">
    <?php if ($error): ?><div class="alert alert-red"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
        <label>Judul</label>
        <input type="text" name="judul" required value="<?= h($_POST['judul'] ?? $news['judul']) ?>">
        <label>Gambar (URL, opsional)</label>
        <input type="text" name="gambar" value="<?= h($_POST['gambar'] ?? $news['gambar']) ?>">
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
        <div class="editor-content" id="editor-konten" contenteditable="true"><?= $_POST['konten'] ?? $news['konten'] ?></div>
        <textarea name="konten" id="hidden-konten" style="display:none;"></textarea>

        <div style="display:flex;gap:8px;">
            <button class="btn btn-gray" type="submit" name="action" value="draft">Simpan sebagai draft</button>
            <button class="btn btn-gold" type="submit" name="action" value="ajukan">Simpan &amp; ajukan ulang</button>
        </div>
    </form>
</div>
<script src="assets/js/editor.js"></script>
<script>initRichEditor('hidden-konten', 'editor-konten', 'toolbar-konten');</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
