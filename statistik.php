<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

$uid = $user['id'];
$where_draft = "(status != 'draft' OR author_id = :uid)";

// 1. STATS BY REGION (Lanud)
$regions = [
    'Lanud Atang Sendjaja',
    'Lanud Dhomber',
    'Lanud Halim Perdanakusuma',
    'Lanud Iswahjudi'
];
$region_counts = [];
$max_count = 1;

foreach ($regions as $r) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE $where_draft AND wilayah = ?");
    $stmt->execute([$uid, $r]);
    $cnt = (int)$stmt->fetchColumn();
    $region_counts[$r] = $cnt;
    if ($cnt > $max_count) {
        $max_count = $cnt;
    }
}

// 2. STATS BY AUTHOR
$stmt = $pdo->prepare("
    SELECT users.nama, COUNT(news.id) AS count_news 
    FROM users 
    LEFT JOIN news ON news.author_id = users.id 
    GROUP BY users.id 
    ORDER BY count_news DESC
");
$stmt->execute();
$author_counts = $stmt->fetchAll();

// 3. STATS BY PRIORITY
$priorities = ['High', 'Medium', 'Low'];
$priority_counts = [];
$total_priority = 0;
foreach ($priorities as $p) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE $where_draft AND prioritas = ?");
    $stmt->execute([$uid, $p]);
    $cnt = (int)$stmt->fetchColumn();
    $priority_counts[$p] = $cnt;
    $total_priority += $cnt;
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-title-row">
    <h1 class="page-title">Statistik Berita</h1>
    <div style="font-size:12px; color:var(--text-muted);">
        Distribusi Geografis dan Kinerja Penulis
    </div>
</div>

<div class="layout-grid">
    <!-- Kolom Utama: Region & Author -->
    <div class="column-main">
        <div class="card">
            <h3 style="font-family:'Outfit', sans-serif; color:var(--navy); font-size:15px; border-bottom:1px solid var(--border); padding-bottom:8px; margin-bottom:16px;">Distribusi Berita Berdasarkan Wilayah Lanud</h3>
            
            <div class="chart-container">
                <?php foreach ($region_counts as $reg => $count): 
                    $pct = round(($count / $max_count) * 100);
                ?>
                    <div class="chart-row">
                        <div class="chart-label"><?= h($reg) ?></div>
                        <div class="chart-bar-outer">
                            <div class="chart-bar-inner blue" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <div class="chart-value"><?= $count ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h3 style="font-family:'Outfit', sans-serif; color:var(--navy); font-size:15px; border-bottom:1px solid var(--border); padding-bottom:8px; margin-bottom:16px;">Kinerja Kontribusi Redaktur</h3>
            <div class="table-container">
                <table class="news-table">
                    <thead>
                        <tr>
                            <th>Nama Redaktur</th>
                            <th>Total Berita yang Ditulis</th>
                            <th>Status Kinerja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($author_counts as $ac): ?>
                            <tr>
                                <td style="font-weight: 600;"><?= h($ac['nama']) ?></td>
                                <td><strong><?= $ac['count_news'] ?></strong> Berita</td>
                                <td>
                                    <?php if ($ac['count_news'] > 5): ?>
                                        <span class="badge-status green">Sangat Aktif</span>
                                    <?php elseif ($ac['count_news'] > 0): ?>
                                        <span class="badge-status blue">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge-status gray">Belum Berkontribusi</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kolom Samping: Prioritas -->
    <div class="column-side">
        <div class="card">
            <h3 style="font-family:'Outfit', sans-serif; color:var(--navy); font-size:14px; border-bottom:1px solid var(--border); padding-bottom:8px; margin-bottom:16px;">Skala Prioritas</h3>
            
            <div class="chart-container" style="gap: 12px;">
                <?php foreach ($priority_counts as $prio => $count): 
                    $pct = $total_priority > 0 ? round(($count / $total_priority) * 100) : 0;
                    $color_class = 'blue';
                    if ($prio === 'High') $color_class = 'red';
                    if ($prio === 'Medium') $color_class = 'yellow';
                    if ($prio === 'Low') $color_class = 'green';
                ?>
                    <div style="margin-bottom: 8px;">
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:4px;">
                            <span>Prioritas <?= $prio ?></span>
                            <span><?= $count ?> (<?= $pct ?>%)</span>
                        </div>
                        <div class="chart-bar-outer" style="height: 10px;">
                            <div class="chart-bar-inner <?= $color_class ?>" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
