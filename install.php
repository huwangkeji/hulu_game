<?php
/**
 * 数据库安装脚本
 * 首次运行时自动创建数据库和表
 */
session_start();

$step = isset($_POST['step']) ? intval($_POST['step']) : 0;
$message = '';
$error = '';
$installed = false;

// 检查是否已安装
if ($step === 0) {
    // 检测是否已有配置文件标记安装完成
    if (file_exists(__DIR__ . '/includes/installed.lock')) {
        $installed = true;
    }
}

// 执行安装
if ($step === 1) {
    $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
    $dbPort = trim($_POST['db_port'] ?? '3306');
    $dbName = trim($_POST['db_name'] ?? 'hulu_game');
    $dbUser = trim($_POST['db_user'] ?? 'root');
    $dbPass = trim($_POST['db_pass'] ?? '');
    $adminUser = trim($_POST['admin_user'] ?? 'admin');
    $adminPass = trim($_POST['admin_pass'] ?? 'admin123');

    try {
        // 连接MySQL
        $pdo = new PDO(
            "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
            $dbUser,
            $dbPass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // 创建数据库
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbName}`");

        // 读取SQL文件
        $sql = file_get_contents(__DIR__ . '/database.sql');

        // 移除注释和特殊命令
        $sql = preg_replace('/^--.*$/m', '', $sql);
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($s) { return !empty($s) && !preg_match('/^(SET|CREATE|INSERT)/', $s) === false || preg_match('/^(SET|CREATE|INSERT)/', $s); }
        );

        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if (empty($stmt)) continue;
            try {
                $pdo->exec($stmt);
            } catch (PDOException $e) {
                // 忽略已存在的错误
                if (strpos($e->getMessage(), 'already exists') === false) {
                    throw $e;
                }
            }
        }

        // 更新管理员密码
        $hash = password_hash($adminPass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, password_hash = ? WHERE is_admin = 1");
        $stmt->execute([$adminUser, $hash]);

        // 写入配置文件
        $configContent = "<?php\n"
            . "/**\n * 葫芦游戏系统 - 配置文件\n * 由安装程序生成\n */\n\n"
            . "define('DB_HOST', '{$dbHost}');\n"
            . "define('DB_PORT', '{$dbPort}');\n"
            . "define('DB_NAME', '{$dbName}');\n"
            . "define('DB_USER', '{$dbUser}');\n"
            . "define('DB_PASS', " . var_export($dbPass, true) . ");\n"
            . "define('DB_CHARSET', 'utf8mb4');\n\n"
            . "define('SITE_NAME', '葫芦乐园');\n"
            . "define('SITE_URL', 'http://' . (\$_SERVER['HTTP_HOST'] ?? '127.0.0.1'));\n"
            . "define('ADMIN_PATH', 'admin');\n\n"
            . "define('SESSION_LIFETIME', 7200);\n\n"
            . "date_default_timezone_set('Asia/Shanghai');\n\n"
            . "error_reporting(E_ALL);\n"
            . "ini_set('display_errors', '1');\n\n"
            . "require_once __DIR__ . '/db.php';\n"
            . "require_once __DIR__ . '/functions.php';\n"
            . "require_once __DIR__ . '/auth.php';\n";

        file_put_contents(__DIR__ . '/includes/config.php', $configContent);

        // 标记已安装
        file_put_contents(__DIR__ . '/includes/installed.lock', date('Y-m-d H:i:s'));

        $message = '安装成功！请删除 install.php 以确保安全。';

    } catch (PDOException $e) {
        $error = '数据库连接失败: ' . $e->getMessage();
    } catch (Exception $e) {
        $error = '安装失败: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安装 - 葫芦乐园</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body style="padding-top:0;">
<div class="auth-container">
    <div class="auth-card" style="max-width:550px;">
        <div class="auth-title">🍈 葫芦乐园 - 安装向导</div>
        <div class="auth-subtitle">首次使用请配置数据库信息</div>

        <?php if ($installed): ?>
        <div style="background:rgba(76,175,80,0.15);color:var(--success);padding:16px;border-radius:8px;margin-bottom:20px;">
            ✅ 系统已安装完成。如需重新安装，请删除 includes/installed.lock 文件。
        </div>
        <a href="login.php" class="btn btn-primary btn-block">进入系统</a>

        <?php elseif ($message): ?>
        <div style="background:rgba(76,175,80,0.15);color:var(--success);padding:16px;border-radius:8px;margin-bottom:20px;">
            ✅ <?= $message ?>
        </div>
        <a href="login.php" class="btn btn-primary btn-block">进入登录</a>

        <?php elseif ($error): ?>
        <div style="background:rgba(244,67,54,0.15);color:var(--danger);padding:16px;border-radius:8px;margin-bottom:20px;">
            ❌ <?= $error ?>
        </div>
        <a href="install.php" class="btn btn-secondary btn-block">重新安装</a>

        <?php else: ?>
        <form method="post">
            <input type="hidden" name="step" value="1">

            <h3 style="font-size:1rem;margin:16px 0 12px;color:var(--primary);">📦 数据库配置</h3>
            <div class="form-group">
                <label class="form-label">数据库主机</label>
                <input type="text" name="db_host" class="form-input" value="127.0.0.1" required>
            </div>
            <div class="form-group">
                <label class="form-label">数据库端口</label>
                <input type="text" name="db_port" class="form-input" value="3306" required>
            </div>
            <div class="form-group">
                <label class="form-label">数据库名称</label>
                <input type="text" name="db_name" class="form-input" value="hulu_game" required>
            </div>
            <div class="form-group">
                <label class="form-label">数据库用户名</label>
                <input type="text" name="db_user" class="form-input" value="root" required>
            </div>
            <div class="form-group">
                <label class="form-label">数据库密码</label>
                <input type="password" name="db_pass" class="form-input" value="">
            </div>

            <h3 style="font-size:1rem;margin:24px 0 12px;color:var(--primary);">👤 管理员账号</h3>
            <div class="form-group">
                <label class="form-label">管理员用户名</label>
                <input type="text" name="admin_user" class="form-input" value="admin" required>
            </div>
            <div class="form-group">
                <label class="form-label">管理员密码</label>
                <input type="password" name="admin_pass" class="form-input" value="admin123" required>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:24px;">开始安装</button>
        </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
