<?php
/**
 * 后台管理 - 用户管理
 */
$pageName = '用户管理';
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$action = getParam('action', postParam('action', ''));

if ($action === 'toggle_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = intval(postParam('user_id', 0));
    $user = db()->fetchOne("SELECT status FROM users WHERE id = ? AND is_admin = 0", [$uid]);
    if ($user) {
        $newStatus = $user['status'] ? 0 : 1;
        db()->execute("UPDATE users SET status = ? WHERE id = ?", [$newStatus, $uid]);
        success('操作成功');
    }
    error('用户不存在');
}

if ($action === 'adjust_gourds' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = intval(postParam('user_id', 0));
    $amount = intval(postParam('amount', 0));
    $type = postParam('type', 'add');

    if ($uid <= 0) error('无效用户');
    if ($amount <= 0) error('金额必须大于0');

    if ($type === 'add') {
        db()->execute("UPDATE users SET gourds = gourds + ? WHERE id = ?", [$amount, $uid]);
    } else {
        db()->execute("UPDATE users SET gourds = GREATEST(0, gourds - ?) WHERE id = ?", [$amount, $uid]);
    }
    success('调整成功');
}

$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 20;
$search = getParam('search', '');

$where = "WHERE is_admin = 0";
$params = [];
if ($search) {
    $where .= " AND (username LIKE ? OR nickname LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$total = db()->fetchOne("SELECT COUNT(*) as cnt FROM users {$where}", $params)['cnt'];
$pager = paginate($total, $page, $pageSize);
$users = db()->fetchAll(
    "SELECT * FROM users {$where} ORDER BY id DESC LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
    $params
);

function adminSidebar($active = 'users') {
    $items = [
        ['index.php', '📊', '仪表盘'],
        ['users.php', '👥', '用户管理'],
        ['game_config.php', '🎮', '游戏设置'],
        ['announcements.php', '📢', '公告管理'],
        ['cards.php', '🎫', '卡密管理'],
        ['exchanges.php', '📦', '兑换管理'],
        ['records.php', '📋', '游戏记录'],
        ['../index.php', '🏠', '返回前台'],
    ];
    $html = '<div class="admin-sidebar"><div class="admin-sidebar-brand">⚙️ 后台管理</div>';
    foreach ($items as $item) {
        $cls = ($item[0] === $active . '.php') || ($active === 'users' && $item[0] === 'users.php') ? ' active' : '';
        if ($active === basename($item[0], '.php')) $cls = ' active';
        $html .= "<a href=\"{$item[0]}\" class=\"admin-nav-item{$cls}\"><span class=\"admin-nav-icon\">{$item[1]}</span> {$item[2]}</a>";
    }
    $html .= '</div>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户管理 - 后台管理</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body style="padding-top:0;padding-bottom:0;">
<div class="admin-layout">
    <?= adminSidebar('users') ?>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">👥 用户管理</h1>
        </div>

        <!-- 搜索 -->
        <div class="card" style="margin-bottom:20px;">
            <form method="get" style="display:flex;gap:10px;align-items:center;">
                <input type="text" name="search" class="form-input" placeholder="搜索用户名/昵称" value="<?= e($search) ?>" style="max-width:300px;">
                <button type="submit" class="btn btn-primary btn-sm">搜索</button>
                <?php if ($search): ?>
                <a href="users.php" class="btn btn-secondary btn-sm">清除</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- 用户列表 -->
        <div class="card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>用户名</th>
                        <th>昵称</th>
                        <th>葫芦</th>
                        <th>游戏/押中</th>
                        <th>收货地址</th>
                        <th>状态</th>
                        <th>注册时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e($u['nickname']) ?></td>
                        <td style="color:var(--gold)"><?= $u['gourds'] ?></td>
                        <td><?= $u['games_played'] ?>/<?= $u['games_won'] ?></td>
                        <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:0.85rem;" title="<?= e($u['address'] ?? '') ?>">
                            <?php
                            $addr = $u['address'] ?? '';
                            if ($addr) {
                                $addrParts = explode('|', $addr);
                                if (count($addrParts) >= 3) {
                                    echo e($addrParts[0]) . ' ' . e($addrParts[1]) . ' ' . e($addrParts[2]);
                                } else {
                                    echo e($addr);
                                }
                            } else {
                                echo '<span style="color:var(--text-muted)">-</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <?= $u['status'] ? '<span class="badge badge-success">正常</span>' : '<span class="badge badge-danger">禁用</span>' ?>
                        </td>
                        <td style="font-size:0.8rem;"><?= $u['created_at'] ?></td>
                        <td class="actions">
                            <button class="btn btn-sm <?= $u['status'] ? 'btn-danger' : 'btn-success' ?>"
                                onclick="toggleUserStatus(<?= $u['id'] ?>)">
                                <?= $u['status'] ? '禁用' : '启用' ?>
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="showAdjustGourds(<?= $u['id'] ?>, '<?= e($u['nickname'] ?: $u['username']) ?>', <?= $u['gourds'] ?>)">
                                调整葫芦
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- 分页 -->
        <?php if ($pager['totalPages'] > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">上一页</a><?php endif; ?>
            <?php for ($i = max(1,$page-3); $i <= min($pager['totalPages'],$page+3); $i++): ?>
            <?php if ($i == $page): ?><span class="active"><?= $i ?></span>
            <?php else: ?><a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $pager['totalPages']): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">下一页</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- 调整葫芦弹窗 -->
<div id="adjustModal" style="display:none;">
    <div class="modal-overlay" onclick="document.getElementById('adjustModal').style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation();">
            <div class="modal-title">调整葫芦</div>
            <p style="color:var(--text-muted);margin-bottom:12px;" id="adjustUserInfo"></p>
            <div class="form-group">
                <select id="adjustType" class="form-input">
                    <option value="add">增加葫芦</option>
                    <option value="sub">减少葫芦</option>
                </select>
            </div>
            <div class="form-group">
                <input type="number" id="adjustAmount" class="form-input" placeholder="输入数量" min="1">
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="document.getElementById('adjustModal').style.display='none'">取消</button>
                <button class="btn btn-primary" onclick="doAdjustGourds()">确定</button>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/app.js?v=<?= time() ?>"></script>
<script>
let adjustUserId = 0;

async function toggleUserStatus(userId) {
    const res = await App.request('users.php?action=toggle_status', { user_id: userId });
    if (res && res.code === 0) {
        location.reload();
    } else {
        alert(res ? res.msg : '操作失败');
    }
}

function showAdjustGourds(userId, name, gourds) {
    adjustUserId = userId;
    document.getElementById('adjustUserInfo').textContent = `${name} (当前: ${gourds}葫芦)`;
    document.getElementById('adjustModal').style.display = '';
}

async function doAdjustGourds() {
    const amount = parseInt(document.getElementById('adjustAmount').value);
    const type = document.getElementById('adjustType').value;
    if (!amount || amount <= 0) { alert('请输入有效数量'); return; }

    const res = await App.request('users.php?action=adjust_gourds', { user_id: adjustUserId, amount, type });
    if (res && res.code === 0) {
        location.reload();
    } else {
        alert(res ? res.msg : '操作失败');
    }
}
</script>
</body>
</html>
