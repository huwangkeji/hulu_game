<?php
/**
 * 后台管理 - 游戏记录/用户记录
 */
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

// 标签切换
$tab = getParam('tab', 'games');

$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 30;
$searchUser = getParam('search_user', '');

if ($tab === 'exchanges') {
    // 兑换记录
    $where = "WHERE er.category_id > 0";
    $params = [];
    if ($searchUser) {
        $where .= " AND (u.username LIKE ? OR u.nickname LIKE ?)";
        $params[] = "%{$searchUser}%";
        $params[] = "%{$searchUser}%";
    }

    $total = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM exchange_records er LEFT JOIN users u ON er.user_id = u.id {$where}",
        $params
    )['cnt'];
    $pager = paginate($total, $page, $pageSize);

    $records = db()->fetchAll(
        "SELECT er.*, u.username, u.nickname, u.address, cc.name as category_name, cc.icon as category_icon
        FROM exchange_records er
        LEFT JOIN users u ON er.user_id = u.id
        LEFT JOIN card_categories cc ON er.category_id = cc.id
        {$where}
        ORDER BY er.created_at DESC
        LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
        $params
    );
} else {
    // 游戏记录
    $where = "";
    $params = [];
    if ($searchUser) {
        $where = "WHERE (u.username LIKE ? OR u.nickname LIKE ?)";
        $params[] = "%{$searchUser}%";
        $params[] = "%{$searchUser}%";
    }

    $total = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM game_records gr LEFT JOIN users u ON gr.user_id = u.id {$where}",
        $params
    )['cnt'];
    $pager = paginate($total, $page, $pageSize);

    $records = db()->fetchAll(
        "SELECT gr.*, u.username, u.nickname
        FROM game_records gr
        LEFT JOIN users u ON gr.user_id = u.id
        {$where}
        ORDER BY gr.created_at DESC
        LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
        $params
    );
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>游戏记录 - 后台管理</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body style="padding-top:0;padding-bottom:0;">
<div class="admin-layout">
    <div class="admin-sidebar">
        <div class="admin-sidebar-brand">⚙️ 后台管理</div>
        <a href="index.php" class="admin-nav-item"><span class="admin-nav-icon">📊</span> 仪表盘</a>
        <a href="users.php" class="admin-nav-item"><span class="admin-nav-icon">👥</span> 用户管理</a>
        <a href="game_config.php" class="admin-nav-item"><span class="admin-nav-icon">🎮</span> 游戏设置</a>
        <a href="announcements.php" class="admin-nav-item"><span class="admin-nav-icon">📢</span> 公告管理</a>
        <a href="cards.php" class="admin-nav-item"><span class="admin-nav-icon">🎫</span> 卡密管理</a>
        <a href="exchanges.php" class="admin-nav-item"><span class="admin-nav-icon">📦</span> 兑换管理</a>
        <a href="records.php" class="admin-nav-item active"><span class="admin-nav-icon">📋</span> 游戏记录</a>
        <a href="../index.php" class="admin-nav-item"><span class="admin-nav-icon">🏠</span> 返回前台</a>
    </div>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">📋 用户记录</h1>
        </div>

        <!-- 搜索 -->
        <div class="card" style="margin-bottom:20px;">
            <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <input type="text" name="search_user" class="form-input" placeholder="搜索用户名/昵称" value="<?= e($searchUser) ?>" style="max-width:250px;">
                <button type="submit" class="btn btn-primary btn-sm">搜索</button>
                <?php if ($searchUser): ?>
                <a href="records.php?tab=<?= $tab ?>" class="btn btn-secondary btn-sm">清除</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- 标签页 -->
        <div class="tabs">
            <a href="records.php?tab=games<?= $searchUser ? '&search_user=' . urlencode($searchUser) : '' ?>" class="tab <?= $tab === 'games' ? 'active' : '' ?>" style="text-decoration:none;">游戏记录 (<?= $tab === 'games' ? $total : '' ?>)</a>
            <a href="records.php?tab=exchanges<?= $searchUser ? '&search_user=' . urlencode($searchUser) : '' ?>" class="tab <?= $tab === 'exchanges' ? 'active' : '' ?>" style="text-decoration:none;">兑换记录</a>
        </div>

        <?php if ($tab === 'exchanges'): ?>
        <!-- 兑换记录 -->
        <div class="card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>用户</th>
                        <th>收货地址</th>
                        <th>商品</th>
                        <th>消耗葫芦</th>
                        <th>卡密</th>
                        <th>状态</th>
                        <th>时间</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= e($r['nickname'] ?: $r['username']) ?></td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:0.8rem;" title="<?= e($r['address']) ?>">
                            <?= $r['address'] ? e($r['address']) : '<span style="color:var(--text-muted)">-</span>' ?>
                        </td>
                        <td><?= e($r['category_icon'] ?? '🎁') ?> <?= e($r['category_name'] ?? '-') ?></td>
                        <td style="color:var(--gold)"><?= $r['gourds_spent'] ?></td>
                        <td style="font-family:monospace;font-size:0.8rem;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($r['card_code']) ?></td>
                        <td><?= $r['status'] ? '<span class="badge badge-success">成功</span>' : '<span class="badge badge-danger">失败</span>' ?></td>
                        <td style="font-size:0.8rem;"><?= $r['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
        <!-- 游戏记录 -->
        <div class="card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>用户</th>
                        <th>押注</th>
                        <th>选择</th>
                        <th>K位置</th>
                        <th>结果</th>
                        <th>赢得</th>
                        <th>时间</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= e($r['nickname'] ?: $r['username']) ?></td>
                        <td><?= $r['bet_amount'] ?></td>
                        <td>#<?= $r['choice'] ?></td>
                        <td>#<?= $r['k_position'] ?></td>
                        <td><?= $r['result'] ? '<span class="badge badge-success">押中</span>' : '<span class="badge badge-danger">未中</span>' ?></td>
                        <td style="color:<?= $r['result'] ? 'var(--success)' : 'var(--text-muted)' ?>">
                            <?= $r['result'] ? '+' . $r['win_amount'] : '0' ?>
                        </td>
                        <td style="font-size:0.8rem;"><?= $r['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- 分页 -->
        <?php if ($pager['totalPages'] > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?tab=<?= $tab ?>&page=<?= $page-1 ?>&search_user=<?= urlencode($searchUser) ?>">上一页</a>
            <?php endif; ?>
            <?php for ($i = max(1, $page-3); $i <= min($pager['totalPages'], $page+3); $i++): ?>
            <?php if ($i == $page): ?>
            <span class="active"><?= $i ?></span>
            <?php else: ?>
            <a href="?tab=<?= $tab ?>&page=<?= $i ?>&search_user=<?= urlencode($searchUser) ?>"><?= $i ?></a>
            <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $pager['totalPages']): ?>
            <a href="?tab=<?= $tab ?>&page=<?= $page+1 ?>&search_user=<?= urlencode($searchUser) ?>">下一页</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
