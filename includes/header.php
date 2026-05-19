<?php
/**
 * 公共头部
 */
require_once __DIR__ . '/config.php';

$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;
$siteName = SITE_NAME;
$pageName = $pageName ?? '葫芦乐园';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="description" content="葫芦乐园 - 玩游戏赚葫芦，兑换精美礼品">
    <title><?= e($pageName) ?> - <?= e($siteName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <?php if (isset($extraCss)): ?>
    <link rel="stylesheet" href="<?= $extraCss ?>">
    <?php endif; ?>
    <script src="assets/js/app.js?v=<?= time() ?>"></script>
</head>
<body>
    <!-- 顶部导航 -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">葫芦乐园</a>
            <button class="nav-toggle" id="navToggle" aria-label="菜单">
                <span></span><span></span><span></span>
            </button>
            <div class="nav-menu" id="navMenu">
                <?php if ($isLoggedIn): ?>
                <a href="index.php" class="nav-link">游戏大厅</a>
                <a href="exchange.php" class="nav-link">兑换商城</a>
                <a href="medals.php" class="nav-link">我的勋章</a>
                <a href="records.php" class="nav-link">游戏记录</a>
                <a href="user.php" class="nav-link">个人中心</a>
                <a href="logout.php" class="nav-link nav-link-logout">退出</a>
                <?php else: ?>
                <a href="login.php" class="nav-link">登录</a>
                <a href="register.php" class="nav-link">注册</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php if ($isLoggedIn): ?>
    <!-- 用户信息栏 -->
    <div class="user-bar">
        <div class="user-bar-inner">
            <span class="user-gourds">葫芦: <strong id="gourdsCount"><?= $currentUser ? $currentUser['gourds'] : 0 ?></strong></span>
            <span class="user-stats">参与<?= $currentUser ? $currentUser['games_played'] : 0 ?>次 | 押中<?= $currentUser ? $currentUser['games_won'] : 0 ?>次</span>
        </div>
    </div>
    <?php endif; ?>

    <!-- 公告栏 -->
    <?php
    if ($isLoggedIn) {
        $announcements = db()->fetchAll("SELECT * FROM announcements WHERE status = 1 ORDER BY sort_order DESC, id DESC LIMIT 3");
        if ($announcements):
    ?>
    <div class="announcement-bar">
        <div class="announcement-scroll">
            <?php foreach ($announcements as $ann): ?>
            <span class="announcement-item <?= $ann['type'] ?>">📢 <?= e($ann['content']) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; } ?>

    <main class="main-content">
