<?php
/**
 * 勋章页面
 */
$pageName = '我的勋章';
require_once __DIR__ . '/includes/header.php';

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

$userId = $currentUser['id'];

// 获取所有勋章
$allMedals = db()->fetchAll("SELECT * FROM medals WHERE status = 1 ORDER BY sort_order, id");

// 获取已获得勋章
$earnedMedalIds = [];
$earnedRows = db()->fetchAll("SELECT medal_id, earned_at FROM user_medals WHERE user_id = ?", [$userId]);
foreach ($earnedRows as $row) {
    $earnedMedalIds[$row['medal_id']] = $row['earned_at'];
}

$earnedCount = count($earnedMedalIds);
$totalCount = count($allMedals);
?>

<div class="page-header">
    <h1 class="page-title">🏅 我的勋章</h1>
    <p class="page-desc">已获得 <?= $earnedCount ?>/<?= $totalCount ?> 枚勋章</p>
</div>

<?php if (empty($allMedals)): ?>
<div class="empty-state">
    <div class="empty-state-icon">🏅</div>
    <div class="empty-state-text">暂无勋章</div>
</div>
<?php else: ?>
<div class="medal-grid">
    <?php foreach ($allMedals as $medal):
        $isEarned = isset($earnedMedalIds[$medal['id']]);
        $conditionText = '';
        switch ($medal['condition_type']) {
            case 'games_played': $conditionText = "参与{$medal['condition_value']}次游戏"; break;
            case 'games_won': $conditionText = "押中{$medal['condition_value']}次"; break;
            case 'gourds_earned': $conditionText = "赢得{$medal['condition_value']}葫芦"; break;
            case 'exchange_count': $conditionText = "兑换{$medal['condition_value']}次"; break;
            case 'register_days':
                $conditionText = $medal['condition_value'] == 0 ? '注册即可获得' : "注册满{$medal['condition_value']}天";
                break;
            case 'custom': $conditionText = '特殊条件'; break;
        }
    ?>
    <div class="medal-item <?= $isEarned ? 'earned' : 'locked' ?>">
        <div class="medal-icon"><?= e($medal['icon']) ?></div>
        <div class="medal-name"><?= e($medal['name']) ?></div>
        <div class="medal-desc"><?= e($conditionText) ?></div>
        <div class="medal-status <?= $isEarned ? 'earned' : 'locked' ?>">
            <?= $isEarned ? '已获得' : '未获得' ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
