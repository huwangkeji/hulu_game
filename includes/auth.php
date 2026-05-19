<?php
/**
 * 认证系统
 */

/**
 * 用户登录
 */
function loginUser($userId) {
    $_SESSION['user_id'] = $userId;
    $_SESSION['login_time'] = time();
    db()->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$userId]);
}

/**
 * 获取当前登录用户ID
 */
function getUserId() {
    return $_SESSION['user_id'] ?? 0;
}

/**
 * 是否已登录
 */
function isLoggedIn() {
    if (empty($_SESSION['user_id'])) return false;
    if (time() - ($_SESSION['login_time'] ?? 0) > SESSION_LIFETIME) {
        logoutUser();
        return false;
    }
    return true;
}

/**
 * 获取当前用户信息
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return db()->fetchOne("SELECT * FROM users WHERE id = ? AND status = 1", [getUserId()]);
}

/**
 * 是否管理员
 */
function isAdmin() {
    $user = getCurrentUser();
    return $user && $user['is_admin'] == 1;
}

/**
 * 获取项目根路径前缀
 * 在admin子目录下返回上级路径，在根目录下返回空
 */
function getBasePath() {
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    // 如果在 admin/ 子目录下，去掉 /admin 部分
    if (basename($scriptDir) === 'admin') {
        $parent = dirname($scriptDir);
        return ($parent === DIRECTORY_SEPARATOR || $parent === '/') ? '/' : $parent . '/';
    }
    return '/';
}

/**
 * 要求登录
 */
function requireLogin() {
    if (!isLoggedIn()) {
        if (isAjaxRequest()) {
            error('请先登录', 401);
        }
        $base = getBasePath();
        header('Location: ' . $base . 'login.php');
        exit;
    }
}

/**
 * 要求管理员
 */
function requireAdmin() {
    if (!isLoggedIn()) {
        if (isAjaxRequest()) {
            error('请先登录', 401);
        }
        $base = getBasePath();
        header('Location: ' . $base . 'login.php');
        exit;
    }
    if (!isAdmin()) {
        if (isAjaxRequest()) {
            error('无管理员权限', 403);
        }
        // 非管理员：显示无权限提示
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>无权限</title>';
        echo '<style>body{background:#F5F7FA;color:#1A1A2E;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}';
        echo '.box{text-align:center;padding:40px;background:#FFF;border-radius:12px;border:1px solid #E4E7EF;box-shadow:0 4px 24px rgba(0,0,0,0.06);}';
        echo 'h1{font-size:3rem;margin:0 0 10px;}p{color:#5C5C7A;margin:0 0 20px;}';
        echo 'a{color:#4F6EF7;text-decoration:none;font-weight:600;}</style></head>';
        echo '<body><div class="box"><h1>🔒</h1><p>您没有管理员权限，无法访问后台</p>';
        echo '<a href="' . getBasePath() . 'index.php">返回首页</a>';
        echo '</div></body></html>';
        exit;
    }
}

/**
 * 退出登录
 */
function logoutUser() {
    unset($_SESSION['user_id'], $_SESSION['login_time']);
}

/**
 * 是否AJAX请求
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * 用户注册
 */
function registerUser($username, $password, $nickname = '') {
    // 验证
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['code' => 1, 'msg' => '用户名长度3-50个字符'];
    }
    if (strlen($password) < 6) {
        return ['code' => 1, 'msg' => '密码至少6个字符'];
    }

    // 检查用户名是否已存在
    $exists = db()->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
    if ($exists) {
        return ['code' => 1, 'msg' => '用户名已存在'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $newUserGourds = intval(getGameConfig('new_user_gourds', '50'));
    $nickname = $nickname ?: $username;

    db()->execute(
        "INSERT INTO users (username, password_hash, nickname, gourds) VALUES (?, ?, ?, ?)",
        [$username, $hash, $nickname, $newUserGourds]
    );

    $userId = db()->lastInsertId();

    // 检查注册勋章
    checkAndAwardMedals($userId);

    return ['code' => 0, 'msg' => '注册成功', 'data' => ['user_id' => $userId]];
}
