<?php
/**
 * 后台管理 - 公告管理
 */
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$action = getParam('action', postParam('action', ''));

// 添加/编辑公告
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    $title = postParam('title', '');
    $content = postParam('content', '');
    $type = postParam('type', 'info');
    $status = intval(postParam('status', 1));
    $sort_order = intval(postParam('sort_order', 0));

    if (empty($title) || empty($content)) {
        $errorMsg = '标题和内容不能为空';
    } else {
        if ($id > 0) {
            db()->execute(
                "UPDATE announcements SET title=?, content=?, type=?, status=?, sort_order=? WHERE id=?",
                [$title, $content, $type, $status, $sort_order, $id]
            );
        } else {
            db()->execute(
                "INSERT INTO announcements (title, content, type, status, sort_order) VALUES (?, ?, ?, ?, ?)",
                [$title, $content, $type, $status, $sort_order]
            );
        }
        $successMsg = '保存成功';
    }
}

// 删除公告
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval(postParam('id', 0));
    db()->execute("DELETE FROM announcements WHERE id = ?", [$id]);
    success('删除成功');
}

// 获取编辑的公告
$editAnn = null;
if ($action === 'edit') {
    $editId = intval(getParam('id', 0));
    $editAnn = db()->fetchOne("SELECT * FROM announcements WHERE id = ?", [$editId]);
}

$announcements = db()->fetchAll("SELECT * FROM announcements ORDER BY sort_order DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>公告管理 - 后台管理</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body style="padding-top:0;padding-bottom:0;">
<div class="admin-layout">
    <div class="admin-sidebar">
        <div class="admin-sidebar-brand">⚙️ 后台管理</div>
        <a href="index.php" class="admin-nav-item"><span class="admin-nav-icon">📊</span> 仪表盘</a>
        <a href="users.php" class="admin-nav-item"><span class="admin-nav-icon">👥</span> 用户管理</a>
        <a href="game_config.php" class="admin-nav-item"><span class="admin-nav-icon">🎮</span> 游戏设置</a>
        <a href="announcements.php" class="admin-nav-item active"><span class="admin-nav-icon">📢</span> 公告管理</a>
        <a href="cards.php" class="admin-nav-item"><span class="admin-nav-icon">🎫</span> 卡密管理</a>
        <a href="exchanges.php" class="admin-nav-item"><span class="admin-nav-icon">📦</span> 兑换管理</a>
        <a href="records.php" class="admin-nav-item"><span class="admin-nav-icon">📋</span> 游戏记录</a>
        <a href="../index.php" class="admin-nav-item"><span class="admin-nav-icon">🏠</span> 返回前台</a>
    </div>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">📢 公告管理</h1>
        </div>

        <?php if (isset($successMsg)): ?>
        <div style="background:rgba(76,175,80,0.15);color:var(--success);padding:12px 20px;border-radius:8px;margin-bottom:20px;"><?= $successMsg ?></div>
        <?php endif; ?>
        <?php if (isset($errorMsg)): ?>
        <div style="background:rgba(244,67,54,0.15);color:var(--danger);padding:12px 20px;border-radius:8px;margin-bottom:20px;"><?= $errorMsg ?></div>
        <?php endif; ?>

        <!-- 添加/编辑表单 -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title"><?= $editAnn ? '编辑公告' : '添加公告' ?></div>
            <form method="post" action="announcements.php?action=save">
                <?php if ($editAnn): ?>
                <input type="hidden" name="id" value="<?= $editAnn['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">标题</label>
                    <input type="text" name="title" class="form-input" value="<?= e($editAnn['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">内容</label>
                    <textarea name="content" class="form-input" required><?= e($editAnn['content'] ?? '') ?></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">类型</label>
                        <select name="type" class="form-input">
                            <option value="info" <?= ($editAnn['type'] ?? 'info') === 'info' ? 'selected' : '' ?>>信息</option>
                            <option value="success" <?= ($editAnn['type'] ?? '') === 'success' ? 'selected' : '' ?>>成功</option>
                            <option value="warning" <?= ($editAnn['type'] ?? '') === 'warning' ? 'selected' : '' ?>>警告</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">状态</label>
                        <select name="status" class="form-input">
                            <option value="1" <?= ($editAnn['status'] ?? 1) ? 'selected' : '' ?>>显示</option>
                            <option value="0" <?= !($editAnn['status'] ?? 1) ? 'selected' : '' ?>>隐藏</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">排序(越大越靠前)</label>
                        <input type="number" name="sort_order" class="form-input" value="<?= $editAnn['sort_order'] ?? 0 ?>" min="0">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><?= $editAnn ? '更新' : '添加' ?></button>
                <?php if ($editAnn): ?>
                <a href="announcements.php" class="btn btn-secondary">取消编辑</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- 公告列表 -->
        <div class="card">
            <div class="card-title">公告列表</div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>标题</th>
                        <th>类型</th>
                        <th>状态</th>
                        <th>排序</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($announcements as $ann): ?>
                    <tr>
                        <td><?= $ann['id'] ?></td>
                        <td><?= e($ann['title']) ?></td>
                        <td><span class="badge badge-<?= $ann['type'] ?>"><?= $ann['type'] ?></span></td>
                        <td><?= $ann['status'] ? '<span class="badge badge-success">显示</span>' : '<span class="badge badge-danger">隐藏</span>' ?></td>
                        <td><?= $ann['sort_order'] ?></td>
                        <td style="font-size:0.8rem;"><?= $ann['created_at'] ?></td>
                        <td class="actions">
                            <a href="announcements.php?action=edit&id=<?= $ann['id'] ?>" class="btn btn-sm btn-secondary">编辑</a>
                            <button class="btn btn-sm btn-danger" onclick="deleteAnnouncement(<?= $ann['id'] ?>)">删除</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function deleteAnnouncement(id) {
    if (!confirm('确定删除该公告？')) return;
    const res = await App.request('announcements.php?action=delete', { id });
    if (res && res.code === 0) location.reload();
    else alert(res ? res.msg : '删除失败');
}
</script>
</body>
</html>
