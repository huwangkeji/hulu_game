<?php
/**
 * 注册页面
 */
$pageName = '注册';
require_once __DIR__ . '/includes/header.php';

if ($isLoggedIn) {
    header('Location: index.php');
    exit;
}

$newUserGourds = getGameConfig('new_user_gourds', '50');
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-title">🍈 注册葫芦乐园</div>
        <div class="auth-subtitle">新用户注册即送 <?= e($newUserGourds) ?> 葫芦</div>

        <form onsubmit="event.preventDefault(); Auth.register(this);">
            <div class="form-group">
                <label class="form-label">用户名</label>
                <input type="text" name="username" class="form-input" placeholder="3-50个字符" required minlength="3" maxlength="50" autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label">昵称（选填）</label>
                <input type="text" name="nickname" class="form-input" placeholder="给自己取个名字吧" maxlength="50">
            </div>
            <div class="form-group">
                <label class="form-label">密码</label>
                <input type="password" name="password" class="form-input" placeholder="至少6个字符" required minlength="6" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label class="form-label">确认密码</label>
                <input type="password" name="confirm_password" class="form-input" placeholder="再次输入密码" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">注 册</button>
        </form>

        <div class="auth-footer">
            已有账号？<a href="login.php">立即登录</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
