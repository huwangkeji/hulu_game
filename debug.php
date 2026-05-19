<?php
/**
 * 快速诊断脚本 - 检查当前用户状态
 * 使用后请删除此文件
 */
session_start();
require_once __DIR__ . '/includes/config.php';

echo '<h2>葫芦乐园 - 诊断信息</h2>';
echo '<pre>';

// 检查数据库连接
try {
    $pdo = db()->getPdo();
    echo "✅ 数据库连接成功\n\n";
} catch (Exception $e) {
    echo "❌ 数据库连接失败: " . $e->getMessage() . "\n";
    echo '</pre>';
    exit;
}

// 列出所有用户
echo "=== 用户列表 ===\n";
$users = db()->fetchAll("SELECT id, username, nickname, gourds, is_admin, status FROM users ORDER BY id");
foreach ($users as $u) {
    $admin = $u['is_admin'] ? '👑管理员' : '👤普通用户';
    $status = $u['status'] ? '✅正常' : '❌禁用';
    echo "ID:{$u['id']} | {$u['username']} | {$u['nickname']} | 葫芦:{$u['gourds']} | {$admin} | {$status}\n";
}

// 当前登录状态
echo "\n=== 当前登录状态 ===\n";
if (isLoggedIn()) {
    $user = getCurrentUser();
    echo "已登录: ID={$user['id']}, 用户名={$user['username']}, is_admin={$user['is_admin']}\n";
} else {
    echo "未登录\n";
}

echo "\n=== 快速修复 ===\n";
echo "如需将某用户设为管理员，访问: fix_admin.php?user_id=用户ID\n";

echo '</pre>';
