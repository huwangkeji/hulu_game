<?php
/**
 * 登录页面
 */
$pageName = '登录';
require_once __DIR__ . '/includes/header.php';

if ($isLoggedIn) {
    header('Location: index.php');
    exit;
}
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-title">🍈 登录葫芦乐园</div>
        <div class="auth-subtitle">玩游戏赚葫芦，兑换精美礼品</div>

        <form onsubmit="event.preventDefault(); Auth.login(this);">
            <div class="form-group">
                <label class="form-label">用户名</label>
                <input type="text" name="username" class="form-input" placeholder="请输入用户名" required autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label">密码</label>
                <input type="password" name="password" class="form-input" placeholder="请输入密码" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">登 录</button>
        </form>

        <div class="auth-footer">
            还没有账号？<a href="register.php">立即注册</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
