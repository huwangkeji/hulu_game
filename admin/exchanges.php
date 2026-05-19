<?php
/**
 * 后台管理 - 兑换管理
 * 查看会员兑换记录，进行发货操作
 */
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$action = getParam('action', postParam('action', ''));

// 发货操作
if ($action === 'ship' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    $deliveryInfo = postParam('delivery_info', '');

    if ($id <= 0) error('参数错误');
    if (empty($deliveryInfo)) error('请输入发货信息');

    db()->execute(
        "UPDATE exchange_records SET delivery_status = 1, delivery_info = ? WHERE id = ? AND delivery_status = 0",
        [$deliveryInfo, $id]
    );
    success('发货成功');
}

// 标记完成
if ($action === 'complete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    if ($id <= 0) error('参数错误');

    db()->execute(
        "UPDATE exchange_records SET delivery_status = 2 WHERE id = ? AND delivery_status = 1",
        [$id]
    );
    success('标记完成成功');
}

// 筛选条件
$statusFilter = $_GET['status'] ?? '';
$where = "WHERE er.category_id > 0";
$params = [];

if ($statusFilter === '0') {
    $where .= " AND er.delivery_status = 0";
} elseif ($statusFilter === '1') {
    $where .= " AND er.delivery_status = 1";
} elseif ($statusFilter === '2') {
    $where .= " AND er.delivery_status = 2";
}

// 统计
$stats = db()->fetchOne(
    "SELECT
        COUNT(*) as total,
        SUM(er.delivery_status = 0) as pending,
        SUM(er.delivery_status = 1) as shipped,
        SUM(er.delivery_status = 2) as completed
    FROM exchange_records er
    LEFT JOIN card_categories cc ON er.category_id = cc.id
    {$where}",
    $params
);

// 分页
$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 20;
$total = $stats['total'] ?? 0;
$pager = paginate($total, $page, $pageSize);

// 兑换列表
$exchanges = db()->fetchAll(
    "SELECT er.*, cc.name as category_name, cc.icon as category_icon, cc.need_address, u.username, u.nickname
    FROM exchange_records er
    LEFT JOIN card_categories cc ON er.category_id = cc.id
    LEFT JOIN users u ON er.user_id = u.id
    {$where}
    ORDER BY er.created_at DESC
    LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
    $params
);

// 构建查询字符串（保留筛选条件）
$queryParams = [];
if ($statusFilter !== '') $queryParams[] = 'status=' . $statusFilter;
$queryString = empty($queryParams) ? '' : '&' . implode('&', $queryParams);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>兑换管理 - 后台管理</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
    .ship-modal .modal-content { max-width: 420px; }
    .address-box {
        background: var(--bg-dark);
        border-radius: 8px;
        padding: 12px;
        font-size: 0.85rem;
        line-height: 1.6;
        border: 1px solid var(--border);
    }
    .address-box .addr-label {
        color: var(--text-muted);
        display: inline-block;
        width: 60px;
    }
    </style>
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
        <a href="exchanges.php" class="admin-nav-item active"><span class="admin-nav-icon">📦</span> 兑换管理</a>
        <a href="records.php" class="admin-nav-item"><span class="admin-nav-icon">📋</span> 游戏记录</a>
        <a href="../index.php" class="admin-nav-item"><span class="admin-nav-icon">🏠</span> 返回前台</a>
    </div>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">📦 兑换管理</h1>
        </div>

        <!-- 统计卡片 -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:16px;margin-bottom:24px;">
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--primary);"><?= $stats['total'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">总兑换</div>
            </div>
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--warning);"><?= $stats['pending'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">待发货</div>
            </div>
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--info);"><?= $stats['shipped'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">已发货</div>
            </div>
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--success);"><?= $stats['completed'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">已完成</div>
            </div>
        </div>

        <!-- 筛选 -->
        <div style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center;">
            <span style="color:var(--text-muted);font-size:0.9rem;">筛选:</span>
            <select onchange="location.href='exchanges.php?status='+this.value+'<?= $typeFilter !== '' ? '&type=' . $typeFilter : '' ?>'" class="form-input" style="max-width:140px;">
                <option value="">全部状态</option>
                <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>待发货</option>
                <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>已发货</option>
                <option value="2" <?= $statusFilter === '2' ? 'selected' : '' ?>>已完成</option>
            </select>
            <span style="color:var(--text-muted);font-size:0.85rem;">共 <?= $total ?> 条</span>
        </div>

        <!-- 兑换列表 -->
        <div class="card">
            <div class="card-title">兑换记录列表</div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>商品</th>
                        <th>用户</th>
                        <th>消耗葫芦</th>
                        <th>收货信息</th>
                        <th>状态</th>
                        <th>时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($exchanges as $ex): ?>
                    <tr>
                        <td><?= $ex['id'] ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span style="font-size:1.2rem;"><?= e($ex['category_icon'] ?: '🎁') ?></span>
                                <div>
                                    <div style="font-weight:600;"><?= e($ex['category_name'] ?: '未知商品') ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?= e($ex['nickname'] ?: $ex['username']) ?>
                            <div style="font-size:0.75rem;color:var(--text-muted);">#<?= $ex['user_id'] ?></div>
                        </td>
                        <td style="color:var(--gold);font-weight:700;"><?= number_format($ex['gourds_spent']) ?></td>
                        <td style="max-width:200px;">
                            <?php if ($ex['address']): ?>
                            <div class="address-box">
                                <?php
                                $addrParts = explode('|', $ex['address']);
                                if (count($addrParts) >= 3):
                                ?>
                                <div><span class="addr-label">收货人:</span> <?= e($addrParts[0]) ?></div>
                                <div><span class="addr-label">手机:</span> <?= e($addrParts[1]) ?></div>
                                <div><span class="addr-label">地址:</span> <?= e($addrParts[2]) ?></div>
                                <?php else: ?>
                                <div><?= e($ex['address']) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <span style="color:var(--danger);font-size:0.8rem;">未填写地址</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($ex['delivery_status'] == 2): ?>
                            <span class="badge badge-success">已完成</span>
                            <?php elseif ($ex['delivery_status'] == 1): ?>
                            <span class="badge badge-info">已发货</span>
                            <?php else: ?>
                            <span class="badge badge-warning">待发货</span>
                            <?php endif; ?>
                            <?php if ($ex['delivery_info']): ?>
                            <div style="font-size:0.75rem;color:var(--text-muted);margin-top:4px;max-width:120px;overflow:hidden;text-overflow:ellipsis;">
                                <?= e($ex['delivery_info']) ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.8rem;"><?= $ex['created_at'] ?></td>
                        <td class="actions">
                            <?php if ($ex['delivery_status'] == 0): ?>
                            <button class="btn btn-sm btn-primary" onclick="showShipModal(<?= $ex['id'] ?>)">发货</button>
                            <?php elseif ($ex['delivery_status'] == 1): ?>
                            <button class="btn btn-sm btn-success" onclick="completeExchange(<?= $ex['id'] ?>)">完成</button>
                            <?php else: ?>
                            <span style="color:var(--text-muted);font-size:0.8rem;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($exchanges)): ?>
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:40px;">暂无兑换记录</td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <!-- 分页 -->
            <?php if ($pager['totalPages'] > 1): ?>
            <div style="display:flex;justify-content:center;gap:6px;margin-top:20px;">
                <?php if ($pager['page'] > 1): ?>
                <a href="exchanges.php?page=<?= $pager['page'] - 1 ?><?= e($queryString) ?>" class="btn btn-sm btn-secondary">上一页</a>
                <?php endif; ?>
                <span style="color:var(--text-muted);padding:6px 12px;">第 <?= $pager['page'] ?> / <?= $pager['totalPages'] ?> 页</span>
                <?php if ($pager['page'] < $pager['totalPages']): ?>
                <a href="exchanges.php?page=<?= $pager['page'] + 1 ?><?= e($queryString) ?>" class="btn btn-sm btn-secondary">下一页</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 发货弹窗 -->
<div id="shipModal" style="display:none;">
    <div class="modal-overlay ship-modal" onclick="this.parentElement.style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation();">
            <div class="modal-title">📦 确认发货</div>
            <div class="form-group">
                <label class="form-label">发货信息 <span style="color:var(--danger)">*</span></label>
                <input type="text" id="shipDeliveryInfo" class="form-input" placeholder="快递公司 + 运单号，如：顺丰 SF1234567890" maxlength="200">
                <small style="color:var(--text-muted);">请填写快递公司和运单号，用户可在兑换记录中查看</small>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="this.closest('#shipModal').style.display='none'">取消</button>
                <button class="btn btn-primary" onclick="doShip()">确认发货</button>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/app.js?v=<?= time() ?>"></script>
<script>
let currentShipId = 0;

function showShipModal(id) {
    currentShipId = id;
    document.getElementById('shipDeliveryInfo').value = '';
    document.getElementById('shipModal').style.display = '';
}

async function doShip() {
    const info = document.getElementById('shipDeliveryInfo').value.trim();
    if (!info) {
        alert('请输入发货信息');
        return;
    }
    const res = await App.request('exchanges.php?action=ship', { id: currentShipId, delivery_info: info });
    if (res && res.code === 0) {
        location.reload();
    } else {
        alert(res ? res.msg : '发货失败');
    }
}

async function completeExchange(id) {
    if (!confirm('确认标记该订单为已完成？')) return;
    const res = await App.request('exchanges.php?action=complete', { id });
    if (res && res.code === 0) {
        location.reload();
    } else {
        alert(res ? res.msg : '操作失败');
    }
}
</script>
</body>
</html>
