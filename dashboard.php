<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

// Fetch statistics
$uid = $user['id'];
$where_draft = "(status != 'draft' OR author_id = :uid)";

// Status counts
$total = $pdo->prepare("SELECT COUNT(*) FROM news WHERE $where_draft");
$total->execute(['uid' => $uid]);
$c_total = $total->fetchColumn();

$draft = $pdo->prepare("SELECT COUNT(*) FROM news WHERE status = 'draft' AND author_id = :uid");
$draft->execute(['uid' => $uid]);
$c_draft = $draft->fetchColumn();

$review = $pdo->prepare("SELECT COUNT(*) FROM news WHERE status IN ('diajukan', 'disetujui_b')");
$review->execute();
$c_review = $review->fetchColumn();

$revisi = $pdo->prepare("SELECT COUNT(*) FROM news WHERE status IN ('revisi_b', 'revisi_c') AND author_id = :uid");
$revisi->execute(['uid' => $uid]);
$c_revisi = $revisi->fetchColumn();

$pub = $pdo->prepare("SELECT COUNT(*) FROM news WHERE status = 'dipublikasikan'");
$pub->execute();
$c_pub = $pub->fetchColumn();

// Sentiment counts
$pos = $pdo->prepare("SELECT COUNT(*) FROM news WHERE $where_draft AND sentiment = 'Positif'");
$pos->execute(['uid' => $uid]);
$c_pos = $pos->fetchColumn();

$neg = $pdo->prepare("SELECT COUNT(*) FROM news WHERE $where_draft AND sentiment = 'Negatif'");
$neg->execute(['uid' => $uid]);
$c_neg = $neg->fetchColumn();

$neu = $pdo->prepare("SELECT COUNT(*) FROM news WHERE $where_draft AND sentiment = 'Netral'");
$neu->execute(['uid' => $uid]);
$c_neu = $neu->fetchColumn();

$pos_pct = $c_total > 0 ? round(($c_pos / $c_total) * 100) : 0;
$neg_pct = $c_total > 0 ? round(($c_neg / $c_total) * 100) : 0;
$neu_pct = $c_total > 0 ? round(($c_neu / $c_total) * 100) : 0;

// Recent news list
$recent = $pdo->prepare("SELECT news.*, users.nama AS author_nama FROM news JOIN users ON users.id = news.author_id WHERE $where_draft ORDER BY news.updated_at DESC LIMIT 5");
$recent->execute(['uid' => $uid]);
$recent_news = $recent->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="page-title-row">
    <h1 class="page-title">Dashboard Monitoring</h1>
    <div style="font-size:12px; color:var(--text-muted);">
        Status Realtime Portal Berita TNI AU
    </div>
</div>

<!-- Stat Grid -->
<div class="stat-grid">
    <div class="stat-card total">
        <div class="stat-label">Total Dipantau</div>
        <div class="stat-value-row">
            <div class="stat-value"><?= $c_total ?></div>
            <div class="stat-percentage">Berita</div>
        </div>
    </div>
    <div class="stat-card neutral">
        <div class="stat-label">Sedang Direview</div>
        <div class="stat-value-row">
            <div class="stat-value"><?= $c_review ?></div>
            <div class="stat-percentage">Menunggu</div>
        </div>
    </div>
    <div class="stat-card negative">
        <div class="stat-label">Perlu Revisi</div>
        <div class="stat-value-row">
            <div class="stat-value"><?= $c_revisi ?></div>
            <div class="stat-percentage">Draf A</div>
        </div>
    </div>
    <div class="stat-card positive">
        <div class="stat-label">Dipublikasikan</div>
        <div class="stat-value-row">
            <div class="stat-value"><?= $c_pub ?></div>
            <div class="stat-percentage">Aktif</div>
        </div>
    </div>
</div>

<div class="layout-grid">
    <!-- Kolom Kiri: Charts Visual -->
    <div class="column-main">
        <div class="card">
            <h3 style="font-family:'Outfit', sans-serif; color:var(--navy); font-size:15px; border-bottom:1px solid var(--border); padding-bottom:8px;">Statistik Sentimen Monitoring</h3>
            
            <div class="chart-container">
                <div class="chart-row">
                    <div class="chart-label">Sentimen Positif</div>
                    <div class="chart-bar-outer">
                        <div class="chart-bar-inner green" style="width: <?= $pos_pct ?>%;"></div>
                    </div>
                    <div class="chart-value"><?= $c_pos ?></div>
                </div>
                <div class="chart-row">
                    <div class="chart-label">Sentimen Netral</div>
                    <div class="chart-bar-outer">
                        <div class="chart-bar-inner yellow" style="width: <?= $neu_pct ?>%;"></div>
                    </div>
                    <div class="chart-value"><?= $c_neu ?></div>
                </div>
                <div class="chart-row">
                    <div class="chart-label">Sentimen Negatif</div>
                    <div class="chart-bar-outer">
                        <div class="chart-bar-inner red" style="width: <?= $neg_pct ?>%;"></div>
                    </div>
                    <div class="chart-value"><?= $c_neg ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 style="font-family:'Outfit', sans-serif; color:var(--navy); font-size:15px; border-bottom:1px solid var(--border); padding-bottom:8px; margin-bottom:16px;">Berita Terbaru Masuk</h3>
            <div class="table-container">
                <table class="news-table">
                    <thead>
                        <tr>
                            <th>Subjek Berita</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Sentimen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_news as $n): [$lbl, $clr] = status_label($n['status']); ?>
                            <tr>
                                <td class="subject-col">
                                    <a href="news_detail.php?id=<?= $n['id'] ?>"><?= h($n['judul']) ?></a>
                                </td>
                                <td><?= h($n['author_nama']) ?></td>
                                <td><span class="badge-status <?= $clr ?>"><?= h($lbl) ?></span></td>
                                <td><span class="badge-sentiment <?= strtolower($n['sentiment'] ?? 'netral') ?>"><?= h($n['sentiment'] ?: 'NETRAL') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Rincian Tambahan -->
    <div class="column-side">
        <div class="widget-box" style="margin-bottom:16px;">
            <div class="widget-header">
                <span>Rangkuman Tugas</span>
            </div>
            <div class="widget-body" style="font-size:13px; line-height: 1.6; color:var(--text);">
                <p>Halo <strong><?= h($user['nama']) ?></strong>,</p>
                <p style="margin-top: 8px;">Berikut adalah daftar tugas ringkas Anda berdasarkan role <strong><?= h($user['role'] === 'A' ? 'Redaktur (A)' : ($user['role'] === 'B' ? 'Korektor (B)' : 'Pejabat (C)')) ?></strong>:</p>
                <ul style="padding-left: 18px; margin-top: 8px;">
                    <?php if ($user['role'] === 'A'): ?>
                        <li>Membuat entri berita baru</li>
                        <li>Memperbaiki draf berita berstatus revisi</li>
                        <li>Memantau hasil publikasi berita</li>
                    <?php elseif ($user['role'] === 'B'): ?>
                        <li>Memeriksa ejaan berita berstatus diajukan</li>
                        <li>Menambahkan koreksi kata/kalimat salah</li>
                        <li>Meneruskan berita ke Pejabat C</li>
                    <?php else: ?>
                        <li>Melakukan review akhir sebelum dipublikasikan</li>
                        <li>Memberikan tanda disetujui untuk rilis</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="widget-box">
            <div class="widget-header">
                <span>Alur Kerja Monitoring</span>
            </div>
            <div class="widget-body" style="font-size:12px; color:var(--text-muted); line-height:1.5;">
                <ol style="padding-left: 16px;">
                    <li style="margin-bottom: 4px;"><strong>Redaktur A</strong> membuat draf berita utama dan mengirimkannya.</li>
                    <li style="margin-bottom: 4px;"><strong>Korektor B</strong> memeriksa kualitas bahasa dan memberikan saran koreksi.</li>
                    <li style="margin-bottom: 4px;"><strong>Pejabat C</strong> meninjau keputusan akhir dan menyetujui untuk dipublikasikan secara resmi.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
