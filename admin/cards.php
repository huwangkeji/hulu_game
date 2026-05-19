<?php
/**
 * 后台管理 - 卡密管理
 * 含: 分类管理、卡密添加、自定义卡密地址
 */
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$action = getParam('action', postParam('action', ''));
$sub = getParam('sub', postParam('sub', 'categories'));

// ========== 分类操作 ==========
if ($action === 'save_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    $name = postParam('name', '');
    $description = postParam('description', '');
    $icon = postParam('icon', '🎁');
    $gourds_required = intval(postParam('gourds_required', 0));
    $stock = intval(postParam('stock', 0));
    $status = intval(postParam('status', 1));
    $sort_order = intval(postParam('sort_order', 0));

    if (empty($name)) {
        $errorMsg = '商品名称不能为空';
    } else {
        // 尝试写入 stock，若字段不存在则降级（兼容未跑 upgrade.php 的情况）
        $saveWithStock = function ($isUpdate, $params) use ($id) {
            if ($isUpdate) {
                db()->execute(
                    "UPDATE card_categories SET name=?, description=?, icon=?, gourds_required=?, stock=?, status=?, sort_order=? WHERE id=?",
                    $params
                );
            } else {
                db()->execute(
                    "INSERT INTO card_categories (name, description, icon, gourds_required, stock, status, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    $params
                );
            }
        };
        $saveWithoutStock = function ($isUpdate, $params) use ($id) {
            if ($isUpdate) {
                db()->execute(
                    "UPDATE card_categories SET name=?, description=?, icon=?, gourds_required=?, status=?, sort_order=? WHERE id=?",
                    $params
                );
            } else {
                db()->execute(
                    "INSERT INTO card_categories (name, description, icon, gourds_required, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)",
                    $params
                );
            }
        };

        try {
            if ($id > 0) {
                $saveWithStock(true, [$name, $description, $icon, $gourds_required, $stock, $status, $sort_order, $id]);
            } else {
                $saveWithStock(false, [$name, $description, $icon, $gourds_required, $stock, $status, $sort_order]);
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), "Unknown column 'stock'") !== false) {
                if ($id > 0) {
                    $saveWithoutStock(true, [$name, $description, $icon, $gourds_required, $status, $sort_order, $id]);
                } else {
                    $saveWithoutStock(false, [$name, $description, $icon, $gourds_required, $status, $sort_order]);
                }
            } else {
                throw $e;
            }
        }

        $successMsg = '保存成功';
    }
}

// 删除分类
if ($action === 'delete_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    db()->execute("DELETE FROM card_categories WHERE id = ?", [$id]);
    success('删除成功');
}

// ========== 卡密操作 ==========
if ($action === 'add_cards' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = intval(postParam('category_id', 0));
    $cards_text = postParam('cards_text', '');

    if ($category_id <= 0) error('请选择分类');
    if (empty($cards_text)) error('请输入卡密内容');

    $lines = array_filter(array_map('trim', explode("\n", $cards_text)));
    $added = 0;
    foreach ($lines as $line) {
        if (!empty($line)) {
            db()->execute(
                "INSERT INTO card_keys (category_id, card_code) VALUES (?, ?)",
                [$category_id, $line]
            );
            $added++;
        }
    }
    $successMsg = "成功添加 {$added} 个卡密";
}

// 删除卡密
if ($action === 'delete_card' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    db()->execute("DELETE FROM card_keys WHERE id = ? AND status = 0", [$id]);
    success('删除成功');
}

// ========== 充值卡密操作 ==========
if ($action === 'generate_recharge_cards' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $gourds_amount = intval(postParam('gourds_amount', 0));
    $quantity = intval(postParam('quantity', 0));
    $prefix = postParam('prefix', 'HL');

    if ($gourds_amount <= 0) error('面值必须大于0');
    if ($quantity <= 0 || $quantity > 100) error('一次最多生成100个卡密');
    if (strlen($prefix) > 6) error('前缀最多6个字符');

    $prefix = preg_replace('/[^A-Za-z0-9]/', '', $prefix);
    if (empty($prefix)) $prefix = 'HL';

    $generated = 0;
    $codes = [];
    $maxAttempts = $quantity * 10;
    $attempts = 0;

    while ($generated < $quantity && $attempts < $maxAttempts) {
        $attempts++;
        // 生成随机卡密: 前缀 + 大写字母数字组合
        $random = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 12));
        $code = $prefix . $random;

        // 检查是否已存在
        $exists = db()->fetchOne("SELECT id FROM recharge_cards WHERE card_code = ?", [$code]);
        if ($exists) continue;

        db()->execute(
            "INSERT INTO recharge_cards (card_code, gourds_amount) VALUES (?, ?)",
            [$code, $gourds_amount]
        );
        $generated++;
    }

    if ($generated > 0) {
        header("Location: cards.php?sub=recharge&success=" . urlencode("成功生成 {$generated} 个充值卡密（面值 {$gourds_amount} 葫芦）"));
        exit;
    } else {
        $errorMsg = '卡密生成失败，请重试';
    }
}

// 删除充值卡密
if ($action === 'delete_recharge_card' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    db()->execute("DELETE FROM recharge_cards WHERE id = ? AND status = 0", [$id]);
    success('删除成功');
}

// URL 成功消息
if (empty($successMsg) && !empty($_GET['success'])) {
    $successMsg = $_GET['success'];
}

// 获取编辑的分类
$editCat = null;
if ($action === 'edit_category') {
    $editId = intval(getParam('id', 0));
    $editCat = db()->fetchOne("SELECT * FROM card_categories WHERE id = ?", [$editId]);
}

$categories = db()->fetchAll(
    "SELECT * FROM card_categories ORDER BY sort_order, id"
);

// 卡密列表
$cardPage = max(1, intval($_GET['card_page'] ?? 1));
$cardCatFilter = intval($_GET['cat_filter'] ?? 0);
$cardWhere = $cardCatFilter > 0 ? "WHERE category_id = {$cardCatFilter}" : "";
$cardTotal = db()->fetchOne("SELECT COUNT(*) as cnt FROM card_keys {$cardWhere}")['cnt'];
$cardPager = paginate($cardTotal, $cardPage, 30);
$cardKeys = db()->fetchAll(
    "SELECT ck.*, cc.name as category_name FROM card_keys ck LEFT JOIN card_categories cc ON ck.category_id = cc.id {$cardWhere} ORDER BY ck.id DESC LIMIT " . intval($cardPager['pageSize']) . " OFFSET " . intval($cardPager['offset'])
);

// 充值卡密统计
$rechargeStats = db()->fetchOne(
    "SELECT COUNT(*) as total, SUM(rc.status=0) as unused, SUM(rc.status=1) as used, SUM(CASE WHEN rc.status=0 THEN rc.gourds_amount ELSE 0 END) as total_unused_value FROM recharge_cards rc"
);

// 充值卡密筛选条件
$rechargeStatusFilter = $_GET['recharge_status'] ?? '';
$rechargeWhere = '';
if ($rechargeStatusFilter === '0') {
    $rechargeWhere = "WHERE rc.status = 0";
} elseif ($rechargeStatusFilter === '1') {
    $rechargeWhere = "WHERE rc.status = 1";
}

// 导出充值卡密
if ($action === 'export_recharge_cards') {
    $exportCards = db()->fetchAll(
        "SELECT rc.card_code, rc.gourds_amount, rc.status FROM recharge_cards rc {$rechargeWhere} ORDER BY rc.id DESC"
    );
    $filename = 'recharge_cards_' . date('Ymd_His') . '.txt';
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $lines = [];
    foreach ($exportCards as $ec) {
        $lines[] = $ec['card_code'];
    }
    echo implode("\r\n", $lines);
    exit;
}

// 充值卡密列表
$rechargePage = max(1, intval($_GET['recharge_page'] ?? 1));
$rechargeTotal = db()->fetchOne("SELECT COUNT(*) as cnt FROM recharge_cards rc {$rechargeWhere}")['cnt'];
$rechargePager = paginate($rechargeTotal, $rechargePage, 30);
$rechargeCards = db()->fetchAll(
    "SELECT rc.*, u.username as used_username FROM recharge_cards rc LEFT JOIN users u ON rc.user_id = u.id {$rechargeWhere} ORDER BY rc.id DESC LIMIT " . intval($rechargePager['pageSize']) . " OFFSET " . intval($rechargePager['offset'])
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>卡密管理 - 后台管理</title>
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
        <a href="cards.php" class="admin-nav-item active"><span class="admin-nav-icon">🎫</span> 卡密管理</a>
        <a href="exchanges.php" class="admin-nav-item"><span class="admin-nav-icon">📦</span> 兑换管理</a>
        <a href="records.php" class="admin-nav-item"><span class="admin-nav-icon">📋</span> 游戏记录</a>
        <a href="../index.php" class="admin-nav-item"><span class="admin-nav-icon">🏠</span> 返回前台</a>
    </div>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">🎫 卡密管理</h1>
        </div>

        <?php if (isset($successMsg)): ?>
        <div style="background:rgba(76,175,80,0.15);color:var(--success);padding:12px 20px;border-radius:8px;margin-bottom:20px;"><?= $successMsg ?></div>
        <?php endif; ?>
        <?php if (isset($errorMsg)): ?>
        <div style="background:rgba(244,67,54,0.15);color:var(--danger);padding:12px 20px;border-radius:8px;margin-bottom:20px;"><?= $errorMsg ?></div>
        <?php endif; ?>

        <!-- 标签页 -->
        <div class="tabs">
            <button class="tab <?= $sub !== 'keys' && $sub !== 'add' && $sub !== 'recharge' && $sub !== 'recharge_add' ? 'active' : '' ?>" onclick="location.href='cards.php'">商品分类</button>
            <button class="tab <?= $sub === 'keys' ? 'active' : '' ?>" onclick="location.href='cards.php?sub=keys'">卡密列表</button>
            <button class="tab <?= $sub === 'add' ? 'active' : '' ?>" onclick="location.href='cards.php?sub=add'">批量添加</button>
            <button class="tab <?= $sub === 'recharge' || $sub === 'recharge_add' ? 'active' : '' ?>" onclick="location.href='cards.php?sub=recharge'">充值卡密</button>
        </div>

        <?php if ($sub === 'keys'): ?>
        <!-- 卡密列表 -->
        <div class="card">
            <div style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center;">
                <span style="color:var(--text-muted);font-size:0.9rem;">筛选:</span>
                <select onchange="location.href='cards.php?sub=keys&cat_filter='+this.value" class="form-input" style="max-width:200px;">
                    <option value="0">全部分类</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $cardCatFilter == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span style="color:var(--text-muted);font-size:0.85rem;">共 <?= $cardTotal ?> 条</span>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>分类</th>
                        <th>卡密内容</th>
                        <th>状态</th>
                        <th>领取用户</th>
                        <th>领取时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cardKeys as $ck): ?>
                    <tr>
                        <td><?= $ck['id'] ?></td>
                        <td><?= e($ck['category_name']) ?></td>
                        <td style="font-family:monospace;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($ck['card_code']) ?></td>
                        <td><?= $ck['status'] ? '<span class="badge badge-danger">已使用</span>' : '<span class="badge badge-success">未使用</span>' ?></td>
                        <td><?= $ck['user_id'] ? '#' . $ck['user_id'] : '-' ?></td>
                        <td style="font-size:0.8rem;"><?= $ck['claimed_at'] ?? '-' ?></td>
                        <td>
                            <?php if (!$ck['status']): ?>
                            <button class="btn btn-sm btn-danger" onclick="deleteCard(<?= $ck['id'] ?>)">删除</button>
                            <?php else: ?>
                            <span style="color:var(--text-muted);">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php elseif ($sub === 'add'): ?>
        <!-- 批量添加卡密 -->
        <div class="card">
            <div class="card-title">批量添加卡密</div>
            <form method="post" action="cards.php?action=add_cards&sub=add">
                <div class="form-group">
                    <label class="form-label">选择分类(商品)</label>
                    <select name="category_id" class="form-input" required>
                        <option value="">请选择</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?> (<?= $cat['gourds_required'] ?>葫芦)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">卡密内容 (每行一个)</label>
                    <textarea name="cards_text" class="form-input" rows="10" placeholder="卡密1&#10;卡密2&#10;卡密3&#10;..." required></textarea>
                    <small style="color:var(--text-muted);">每行一个卡密，支持批量导入</small>
                </div>
                <button type="submit" class="btn btn-primary">批量添加</button>
            </form>
        </div>

        <?php elseif ($sub === 'recharge' || $sub === 'recharge_add'): ?>
        <!-- 充值卡密管理 -->
        <?php if ($sub === 'recharge_add'): ?>
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title">🎟️ 生成充值卡密</div>
            <form method="post" action="cards.php?action=generate_recharge_cards&sub=recharge_add">
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">面值 (葫芦数) <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="gourds_amount" class="form-input" min="1" max="999999" required placeholder="如: 100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">生成数量 <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="quantity" class="form-input" min="1" max="100" required placeholder="1-100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">卡密前缀</label>
                        <input type="text" name="prefix" class="form-input" value="HL" maxlength="6" placeholder="如: HL">
                        <small style="color:var(--text-muted);">仅支持字母数字</small>
                    </div>
                </div>
                <div style="display:flex;gap:10px;margin-top:8px;">
                    <button type="submit" class="btn btn-primary">生成卡密</button>
                    <a href="cards.php?sub=recharge" class="btn btn-secondary">返回列表</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($sub === 'recharge'): ?>
        <!-- 统计卡片 -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:16px;margin-bottom:24px;">
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--primary);"><?= $rechargeStats['total'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">卡密总数</div>
            </div>
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--success);"><?= $rechargeStats['unused'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">未使用</div>
            </div>
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--danger);"><?= $rechargeStats['used'] ?? 0 ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">已使用</div>
            </div>
            <div class="card" style="text-align:center;padding:20px;">
                <div style="font-size:2rem;font-weight:700;color:var(--gold);"><?= number_format($rechargeStats['total_unused_value'] ?? 0) ?></div>
                <div style="color:var(--text-muted);font-size:0.9rem;">未使用面值</div>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
            <div style="display:flex;gap:10px;align-items:center;">
                <span style="color:var(--text-muted);font-size:0.9rem;">筛选:</span>
                <select onchange="location.href='cards.php?sub=recharge&recharge_status='+this.value" class="form-input" style="max-width:150px;">
                    <option value="">全部</option>
                    <option value="0" <?= $rechargeStatusFilter === '0' ? 'selected' : '' ?>>未使用</option>
                    <option value="1" <?= $rechargeStatusFilter === '1' ? 'selected' : '' ?>>已使用</option>
                </select>
                <span style="color:var(--text-muted);font-size:0.85rem;">共 <?= $rechargeTotal ?> 条</span>
            </div>
            <div style="display:flex;gap:10px;">
                <a href="cards.php?action=export_recharge_cards&sub=recharge&recharge_status=<?= e($rechargeStatusFilter) ?>" class="btn btn-secondary">📥 导出</a>
                <a href="cards.php?sub=recharge_add" class="btn btn-primary">+ 生成卡密</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($sub === 'recharge'): ?>
        <div class="card">
            <div class="card-title">充值卡密列表</div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>卡密</th>
                        <th>面值</th>
                        <th>状态</th>
                        <th>使用用户</th>
                        <th>使用时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rechargeCards as $rc): ?>
                    <tr>
                        <td><?= $rc['id'] ?></td>
                        <td style="font-family:monospace;font-weight:700;color:var(--primary);letter-spacing:1px;"><?= e($rc['card_code']) ?></td>
                        <td style="color:var(--gold);font-weight:700;"><?= number_format($rc['gourds_amount']) ?> 葫芦</td>
                        <td>
                            <?php if ($rc['status'] == 1): ?>
                            <span class="badge badge-danger">已使用</span>
                            <?php else: ?>
                            <span class="badge badge-success">未使用</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $rc['used_username'] ? e($rc['used_username']) : ($rc['user_id'] ? '#' . $rc['user_id'] : '-') ?></td>
                        <td style="font-size:0.8rem;"><?= $rc['used_at'] ?? '-' ?></td>
                        <td>
                            <?php if ($rc['status'] == 0): ?>
                            <button class="btn btn-sm btn-danger" onclick="deleteRechargeCard(<?= $rc['id'] ?>)" title="删除">删除</button>
                            <?php else: ?>
                            <span style="color:var(--text-muted);">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($rechargeCards)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px;">暂无充值卡密，<a href="cards.php?sub=recharge_add" style="color:var(--primary);">点击生成</a></td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <!-- 分页 -->
            <?php if ($rechargePager['totalPages'] > 1): ?>
            <div style="display:flex;justify-content:center;gap:6px;margin-top:20px;">
                <?php if ($rechargePager['page'] > 1): ?>
                <a href="cards.php?sub=recharge&recharge_status=<?= e($rechargeStatusFilter) ?>&recharge_page=<?= $rechargePager['page'] - 1 ?>" class="btn btn-sm btn-secondary">上一页</a>
                <?php endif; ?>
                <span style="color:var(--text-muted);padding:6px 12px;">第 <?= $rechargePager['page'] ?> / <?= $rechargePager['totalPages'] ?> 页</span>
                <?php if ($rechargePager['page'] < $rechargePager['totalPages']): ?>
                <a href="cards.php?sub=recharge&recharge_status=<?= e($rechargeStatusFilter) ?>&recharge_page=<?= $rechargePager['page'] + 1 ?>" class="btn btn-sm btn-secondary">下一页</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <!-- 商品分类管理 -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title"><?= $editCat ? '编辑商品' : '添加商品' ?></div>
            <form method="post" action="cards.php?action=save_category">
                <?php if ($editCat): ?>
                <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">商品名称</label>
                        <input type="text" name="name" class="form-input" value="<?= e($editCat['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">图标 (emoji)</label>
                        <input type="text" name="icon" class="form-input" value="<?= e($editCat['icon'] ?? '🎁') ?>" maxlength="10">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">描述</label>
                    <input type="text" name="description" class="form-input" value="<?= e($editCat['description'] ?? '') ?>">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">所需葫芦数</label>
                        <input type="number" name="gourds_required" class="form-input" value="<?= $editCat['gourds_required'] ?? 0 ?>" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">排序(越大越靠前)</label>
                        <input type="number" name="sort_order" class="form-input" value="<?= $editCat['sort_order'] ?? 0 ?>" min="0">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">库存数量</label>
                        <input type="number" name="stock" class="form-input" value="<?= $editCat['stock'] ?? 0 ?>" min="0" required>
                        <small style="color:var(--text-muted);">直接设置商品库存，兑换时自动扣减</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">状态</label>
                        <select name="status" class="form-input">
                            <option value="1" <?= ($editCat['status'] ?? 1) ? 'selected' : '' ?>>上架</option>
                            <option value="0" <?= !($editCat['status'] ?? 1) ? 'selected' : '' ?>>下架</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><?= $editCat ? '更新' : '添加' ?></button>
                <?php if ($editCat): ?>
                <a href="cards.php" class="btn btn-secondary">取消编辑</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- 分类列表 -->
        <div class="card">
            <div class="card-title">商品分类列表</div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>图标</th>
                        <th>名称</th>
                        <th>葫芦</th>
                        <th>库存</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= $cat['id'] ?></td>
                        <td><?= e($cat['icon']) ?></td>
                        <td><?= e($cat['name']) ?></td>
                        <td style="color:var(--gold)"><?= number_format($cat['gourds_required']) ?></td>
                        <td>
                            <?php
                            $stockVal = $cat['stock'] ?? 0;
                            $stockColor = $stockVal <= 0 ? 'var(--danger)' : ($stockVal <= 5 ? 'var(--warning)' : 'var(--success)');
                            $stockBadge = $stockVal <= 0 ? '<span class="badge badge-danger">缺货</span>' : ($stockVal <= 5 ? '<span class="badge badge-warning">紧张</span>' : '');
                            ?>
                            <span style="color:<?= $stockColor ?>;font-weight:700;"><?= $stockVal ?></span> <?= $stockBadge ?>
                        </td>
                        <td><?= $cat['status'] ? '<span class="badge badge-success">上架</span>' : '<span class="badge badge-danger">下架</span>' ?></td>
                        <td class="actions">
                            <a href="cards.php?action=edit_category&id=<?= $cat['id'] ?>" class="btn btn-sm btn-secondary">编辑</a>
                            <button class="btn btn-sm btn-danger" onclick="deleteCategory(<?= $cat['id'] ?>)">删除</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="../assets/js/app.js?v=<?= time() ?>"></script>
<script>
async function deleteCategory(id) {
    if (!confirm('确定删除该商品？')) return;
    const res = await App.request('cards.php?action=delete_category', { id });
    if (res && res.code === 0) location.reload();
    else alert(res ? res.msg : '删除失败');
}

async function deleteCard(id) {
    if (!confirm('确定删除该卡密？')) return;
    const res = await App.request('cards.php?action=delete_card', { id });
    if (res && res.code === 0) location.reload();
    else alert(res ? res.msg : '删除失败');
}

async function deleteRechargeCard(id) {
    if (!confirm('确定删除该充值卡密？')) return;
    const res = await App.request('cards.php?action=delete_recharge_card', { id });
    if (res && res.code === 0) location.reload();
    else alert(res ? res.msg : '删除失败');
}
</script>
</body>
</html>
