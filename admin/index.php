<?php
/**
 * 后台管理 - 入口/仪表盘
 */
$pageName = '后台管理';
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

// 统计数据
$totalUsers = db()->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE is_admin = 0")['cnt'];
$totalGames = db()->fetchOne("SELECT COUNT(*) as cnt FROM game_records")['cnt'];
$totalBet = db()->fetchOne("SELECT COALESCE(SUM(bet_amount), 0) as cnt FROM game_records")['cnt'];
$totalWin = db()->fetchOne("SELECT COALESCE(SUM(win_amount), 0) as cnt FROM game_records")['cnt'];
$totalExchange = db()->fetchOne("SELECT COUNT(*) as cnt FROM exchange_records WHERE category_id > 0")['cnt'];
$todayGames = db()->fetchOne("SELECT COUNT(*) as cnt FROM game_records WHERE DATE(created_at) = CURDATE()")['cnt'];
$todayUsers = db()->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE DATE(created_at) = CURDATE()")['cnt'];
$profit = $totalBet - $totalWin;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台管理 - 葫芦乐园</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body style="padding-top:0;padding-bottom:0;">
<div class="admin-layout">
    <!-- 侧边栏 -->
    <div class="admin-sidebar">
        <div class="admin-sidebar-brand">⚙️ 后台管理</div>
        <a href="index.php" class="admin-nav-item active">
            <span class="admin-nav-icon">📊</span> 仪表盘
        </a>
        <a href="users.php" class="admin-nav-item">
            <span class="admin-nav-icon">👥</span> 用户管理
        </a>
        <a href="game_config.php" class="admin-nav-item">
            <span class="admin-nav-icon">🎮</span> 游戏设置
        </a>
        <a href="announcements.php" class="admin-nav-item">
            <span class="admin-nav-icon">📢</span> 公告管理
        </a>
        <a href="cards.php" class="admin-nav-item">
            <span class="admin-nav-icon">🎫</span> 卡密管理
        </a>
        <a href="exchanges.php" class="admin-nav-item">
            <span class="admin-nav-icon">📦</span> 兑换管理
        </a>
        <a href="records.php" class="admin-nav-item">
            <span class="admin-nav-icon">📋</span> 游戏记录
        </a>
        <a href="../index.php" class="admin-nav-item">
            <span class="admin-nav-icon">🏠</span> 返回前台
        </a>
    </div>

    <!-- 主内容 -->
    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">仪表盘</h1>
            <span style="color:var(--text-muted);font-size:0.9rem;"><?= date('Y-m-d H:i') ?></span>
        </div>

        <!-- 统计卡片 -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-card-icon">👥</div>
                <div class="stat-card-value"><?= $totalUsers ?></div>
                <div class="stat-card-label">总用户数 (今日+<?= $todayUsers ?>)</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">🎮</div>
                <div class="stat-card-value"><?= $totalGames ?></div>
                <div class="stat-card-label">总游戏次数 (今日+<?= $todayGames ?>)</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">📉</div>
                <div class="stat-card-value"><?= number_format($totalBet) ?></div>
                <div class="stat-card-label">总押注葫芦</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">📈</div>
                <div class="stat-card-value"><?= number_format($totalWin) ?></div>
                <div class="stat-card-label">总派奖葫芦</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">💰</div>
                <div class="stat-card-value" style="color:<?= $profit >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                    <?= number_format($profit) ?>
                </div>
                <div class="stat-card-label">系统抽水 (押注-派奖)</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">🎫</div>
                <div class="stat-card-value"><?= $totalExchange ?></div>
                <div class="stat-card-label">总兑换次数</div>
            </div>
        </div>

        <!-- 最近游戏记录 -->
        <div class="card">
            <div class="card-title">最近游戏记录</div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>用户</th>
                        <th>押注</th>
                        <th>选择</th>
                        <th>K位置</th>
                        <th>结果</th>
                        <th>时间</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $recentGames = db()->fetchAll(
                    "SELECT gr.*, u.username, u.nickname FROM game_records gr JOIN users u ON gr.user_id = u.id ORDER BY gr.created_at DESC LIMIT 10"
                );
                foreach ($recentGames as $r):
                ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= e($r['nickname'] ?: $r['username']) ?></td>
                        <td><?= $r['bet_amount'] ?></td>
                        <td>#<?= $r['choice'] ?></td>
                        <td>#<?= $r['k_position'] ?></td>
                        <td><?= $r['result'] ? '<span class="badge badge-success">押中</span>' : '<span class="badge badge-danger">未中</span>' ?></td>
                        <td><?= $r['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
