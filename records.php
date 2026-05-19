<?php
/**
 * 游戏记录页面
 */
$pageName = '游戏记录';
require_once __DIR__ . '/includes/header.php';

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

$userId = $currentUser['id'];
$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 20;

$total = db()->fetchOne("SELECT COUNT(*) as cnt FROM game_records WHERE user_id = ?", [$userId])['cnt'];
$pager = paginate($total, $page, $pageSize);
$records = db()->fetchAll(
    "SELECT * FROM game_records WHERE user_id = ? ORDER BY created_at DESC LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
    [$userId]
);
?>

<div class="page-header">
    <h1 class="page-title">📊 游戏记录</h1>
    <p class="page-desc">共 <?= $total ?> 条记录</p>
</div>

<!-- 统计 -->
<div class="stat-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-card-icon">🎮</div>
        <div class="stat-card-value"><?= $currentUser['games_played'] ?></div>
        <div class="stat-card-label">参与次数</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon">🎯</div>
        <div class="stat-card-value"><?= $currentUser['games_won'] ?></div>
        <div class="stat-card-label">押中次数</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon">📉</div>
        <div class="stat-card-value"><?= $currentUser['total_bet'] ?></div>
        <div class="stat-card-label">总押注</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon">📈</div>
        <div class="stat-card-value"><?= $currentUser['total_win'] ?></div>
        <div class="stat-card-label">总赢得</div>
    </div>
</div>

<?php if (empty($records)): ?>
<div class="empty-state">
    <div class="empty-state-icon">📋</div>
    <div class="empty-state-text">暂无游戏记录，快去玩两把吧！</div>
</div>
<?php else: ?>
<div class="record-list">
    <?php foreach ($records as $r): ?>
    <div class="record-item">
        <div class="record-left">
            <div class="record-title">选择 #<?= $r['choice'] ?> · K在 #<?= $r['k_position'] ?></div>
            <div class="record-time"><?= $r['created_at'] ?></div>
        </div>
        <div class="record-right">
            <div class="record-amount <?= $r['result'] ? 'positive' : 'negative' ?>">
                <?= $r['result'] ? '+' . $r['win_amount'] : '-' . $r['bet_amount'] ?>
            </div>
            <div class="record-label">
                押注<?= $r['bet_amount'] ?> · <?= $r['result'] ? '押中' : '未中' ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- 分页 -->
<?php if ($pager['totalPages'] > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
    <a href="?page=<?= $page - 1 ?>">上一页</a>
    <?php endif; ?>

    <?php
    $start = max(1, $page - 3);
    $end = min($pager['totalPages'], $page + 3);
    for ($i = $start; $i <= $end; $i++):
    ?>
    <?php if ($i == $page): ?>
    <span class="active"><?= $i ?></span>
    <?php else: ?>
    <a href="?page=<?= $i ?>"><?= $i ?></a>
    <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $pager['totalPages']): ?>
    <a href="?page=<?= $page + 1 ?>">下一页</a>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
