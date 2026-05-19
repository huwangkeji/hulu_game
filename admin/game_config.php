<?php
/**
 * 后台管理 - 游戏概率设置
 */
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = ['win_probability', 'win_multiplier', 'min_bet', 'max_bet', 'new_user_gourds', 'daily_free_gourds', 'bet_options'];
    foreach ($keys as $key) {
        $value = postParam($key, '');
        if ($value !== '') {
            setGameConfig($key, $value);
        }
    }

    // 开奖间隔单独处理，需要校验范围
    $drawInterval = intval(postParam('draw_interval', 0));
    if ($drawInterval > 0 && $drawInterval < 10) {
        $drawInterval = 10;
    }
    if ($drawInterval > 300) {
        $drawInterval = 300;
    }
    setGameConfig('draw_interval', $drawInterval);

    // 发卡网址
    $cardShopUrl = trim(postParam('card_shop_url', ''));
    setGameConfig('card_shop_url', $cardShopUrl);

    $msg = '配置已保存';
}

$allConfig = getAllGameConfig();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>游戏设置 - 后台管理</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body style="padding-top:0;padding-bottom:0;">
<div class="admin-layout">
    <div class="admin-sidebar">
        <div class="admin-sidebar-brand">⚙️ 后台管理</div>
        <a href="index.php" class="admin-nav-item"><span class="admin-nav-icon">📊</span> 仪表盘</a>
        <a href="users.php" class="admin-nav-item"><span class="admin-nav-icon">👥</span> 用户管理</a>
        <a href="game_config.php" class="admin-nav-item active"><span class="admin-nav-icon">🎮</span> 游戏设置</a>
        <a href="announcements.php" class="admin-nav-item"><span class="admin-nav-icon">📢</span> 公告管理</a>
        <a href="cards.php" class="admin-nav-item"><span class="admin-nav-icon">🎫</span> 卡密管理</a>
        <a href="exchanges.php" class="admin-nav-item"><span class="admin-nav-icon">📦</span> 兑换管理</a>
        <a href="records.php" class="admin-nav-item"><span class="admin-nav-icon">📋</span> 游戏记录</a>
        <a href="../index.php" class="admin-nav-item"><span class="admin-nav-icon">🏠</span> 返回前台</a>
    </div>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">🎮 游戏设置</h1>
        </div>

        <?php if (isset($msg)): ?>
        <div style="background:rgba(76,175,80,0.15);color:var(--success);padding:12px 20px;border-radius:8px;margin-bottom:20px;">
            <?= $msg ?>
        </div>
        <?php endif; ?>

        <form method="post" class="card">
            <div class="card-title">核心参数配置</div>

            <div class="form-group">
                <label class="form-label">中奖概率 (%) — 建议设置在20-35之间，低于33.3%系统盈利</label>
                <input type="number" name="win_probability" class="form-input" value="<?= e($allConfig['win_probability']['value'] ?? '30') ?>" min="1" max="100" step="0.1">
                <small style="color:var(--text-muted);">当前: <?= e($allConfig['win_probability']['value'] ?? '30') ?>% — 概率越低，系统抽水越多</small>
            </div>

            <div class="form-group">
                <label class="form-label">中奖倍数 (含本金) — 例如2表示猜中获得2倍押注额</label>
                <input type="number" name="win_multiplier" class="form-input" value="<?= e($allConfig['win_multiplier']['value'] ?? '2') ?>" min="1" max="10" step="0.1">
                <small style="color:var(--text-muted);">当前: <?= e($allConfig['win_multiplier']['value'] ?? '2') ?>倍</small>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label class="form-label">最低押注</label>
                    <input type="number" name="min_bet" class="form-input" value="<?= e($allConfig['min_bet']['value'] ?? '5') ?>" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">最高押注</label>
                    <input type="number" name="max_bet" class="form-input" value="<?= e($allConfig['max_bet']['value'] ?? '300') ?>" min="1">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">押注选项 (逗号分隔)</label>
                <input type="text" name="bet_options" class="form-input" value="<?= e($allConfig['bet_options']['value'] ?? '5,10,20,50,100,200,300') ?>">
                <small style="color:var(--text-muted);">示例: 5,10,20,50,100,200,300</small>
            </div>

            <!-- 开奖间隔 -->
            <div class="form-group" style="background:var(--bg-dark);border-radius:8px;padding:16px;border:1px solid var(--border);">
                <label class="form-label" style="color:var(--gold);">⏱️ 开奖间隔 (秒)</label>
                <input type="number" name="draw_interval" class="form-input" value="<?= e($allConfig['draw_interval']['value'] ?? '0') ?>" min="0" max="300" step="1">
                <small style="color:var(--text-muted);">
                    0 = 无限制（可连续开奖）；设置后用户每局需等待指定秒数才能再次下注。<br>
                    范围: 10~300秒（5分钟），自动校正超范围值。
                </small>
                <?php
                $interval = intval($allConfig['draw_interval']['value'] ?? 0);
                if ($interval > 0):
                ?>
                <div style="margin-top:8px;padding:8px 12px;background:rgba(46,204,113,0.1);border-radius:6px;font-size:0.85rem;color:var(--primary);">
                    ✅ 当前已开启：每局间隔 <strong><?= $interval ?></strong> 秒（<?= $interval >= 60 ? intval($interval/60) . '分' . ($interval%60 > 0 ? $interval%60 . '秒' : '') : $interval . '秒' ?>）
                </div>
                <?php else: ?>
                <div style="margin-top:8px;padding:8px 12px;background:rgba(255,193,7,0.1);border-radius:6px;font-size:0.85rem;color:var(--warning);">
                    ⚠️ 当前未设置间隔，用户可连续开奖
                </div>
                <?php endif; ?>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label class="form-label">新用户赠送葫芦</label>
                    <input type="number" name="new_user_gourds" class="form-input" value="<?= e($allConfig['new_user_gourds']['value'] ?? '50') ?>" min="0">
                </div>
                <div class="form-group">
                    <label class="form-label">每日签到赠送葫芦 (0为关闭)</label>
                    <input type="number" name="daily_free_gourds" class="form-input" value="<?= e($allConfig['daily_free_gourds']['value'] ?? '5') ?>" min="0">
                </div>
            </div>

            <!-- 发卡网址 -->
            <div class="form-group" style="background:var(--bg-dark);border-radius:8px;padding:16px;border:1px solid var(--border);">
                <label class="form-label" style="color:var(--gold);">🛒 发卡网址</label>
                <input type="url" name="card_shop_url" class="form-input" value="<?= e($allConfig['card_shop_url']['value'] ?? '') ?>" placeholder="https://example.com/buy">
                <small style="color:var(--text-muted);">
                    设置后，用户在前台「个人中心」会显示「购买卡密」按钮，点击即跳转到该网址。<br>
                    留空则不显示购买入口。
                </small>
                <?php
                $cardShopUrl = trim($allConfig['card_shop_url']['value'] ?? '');
                if ($cardShopUrl):
                ?>
                <div style="margin-top:8px;padding:8px 12px;background:rgba(46,204,113,0.1);border-radius:6px;font-size:0.85rem;color:var(--primary);">
                    ✅ 当前已配置：<a href="<?= e($cardShopUrl) ?>" target="_blank" style="color:var(--primary);"><?= e($cardShopUrl) ?></a>
                </div>
                <?php else: ?>
                <div style="margin-top:8px;padding:8px 12px;background:rgba(255,193,7,0.1);border-radius:6px;font-size:0.85rem;color:var(--warning);">
                    ⚠️ 当前未配置发卡网址，前台不显示购买入口
                </div>
                <?php endif; ?>
            </div>

            <!-- 概率分析 -->
            <div style="background:var(--bg-dark);border-radius:8px;padding:16px;margin:20px 0;border:1px solid var(--border);">
                <h3 style="font-size:0.95rem;margin-bottom:10px;">📊 返奖率分析</h3>
                <?php
                $prob = floatval($allConfig['win_probability']['value'] ?? 30);
                $mult = floatval($allConfig['win_multiplier']['value'] ?? 2);
                $returnRate = $prob * $mult / 100;
                $houseEdge = 100 - $returnRate;
                ?>
                <p style="font-size:0.85rem;color:var(--text-secondary);">
                    当前设置下：玩家押注100葫芦的期望回报 = <strong style="color:<?= $returnRate < 100 ? 'var(--success)' : 'var(--danger)' ?>"><?= number_format($returnRate, 1) ?></strong> 葫芦<br>
                    系统抽水率 = <strong style="color:var(--gold)"><?= number_format($houseEdge, 1) ?>%</strong><br>
                    <span style="color:var(--text-muted);">计算: 返奖率 = 中奖概率(<?= $prob ?>%) × 倍数(<?= $mult ?>) = <?= number_format($returnRate, 1) ?>%</span>
                </p>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">保存配置</button>
        </form>
    </div>
</div>
</body>
</html>
