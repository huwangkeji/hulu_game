<?php
/**
 * 快速修复 - 将指定用户设为管理员
 * 使用后请删除此文件
 */
session_start();
require_once __DIR__ . '/includes/config.php';

$userId = intval($_GET['user_id'] ?? 0);

if ($userId <= 0) {
    echo '<h3>用法: fix_admin.php?user_id=1</h3>';
    echo '<p>请访问 <a href="debug.php">debug.php</a> 查看用户ID</p>';
    exit;
}

$user = db()->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
if (!$user) {
    echo '<h3>用户不存在</h3>';
    exit;
}

if ($user['is_admin'] == 1) {
    echo "<h3>用户 {$user['username']} 已经是管理员了</h3>";
    echo '<a href="admin/index.php">进入后台</a>';
    exit;
}

// 设为管理员
db()->execute("UPDATE users SET is_admin = 1 WHERE id = ?", [$userId]);

echo "<h3>✅ 已将用户 {$user['username']} (ID:{$userId}) 设为管理员</h3>";
echo '<a href="admin/index.php">进入后台管理</a> | <a href="debug.php">查看用户列表</a>';
