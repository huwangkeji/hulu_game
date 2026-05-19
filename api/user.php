<?php
/**
 * 用户API - 登录、注册、用户信息
 */
session_start();
require_once __DIR__ . '/../includes/config.php';

$action = getParam('action', postParam('action', ''));

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'info':
        handleInfo();
        break;
    case 'update_profile':
        handleUpdateProfile();
        break;
    case 'change_password':
        handleChangePassword();
        break;
    case 'update_address':
        handleUpdateAddress();
        break;
    default:
        error('无效的操作');
}

/**
 * 用户登录
 */
function handleLogin() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error('请求方法错误');
    }

    $username = postParam('username', '');
    $password = postParam('password', '');

    if (empty($username) || empty($password)) {
        error('请输入用户名和密码');
    }

    $user = db()->fetchOne("SELECT * FROM users WHERE username = ?", [$username]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        error('用户名或密码错误');
    }

    if ($user['status'] != 1) {
        error('账号已被禁用');
    }

    loginUser($user['id']);

    success('登录成功', [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'nickname' => $user['nickname'],
        'gourds' => $user['gourds'],
        'is_admin' => $user['is_admin']
    ]);
}

/**
 * 用户注册
 */
function handleRegister() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error('请求方法错误');
    }

    $username = postParam('username', '');
    $password = postParam('password', '');
    $confirmPassword = postParam('confirm_password', '');
    $nickname = postParam('nickname', '');

    if ($password !== $confirmPassword) {
        error('两次密码不一致');
    }

    $result = registerUser($username, $password, $nickname);

    if ($result['code'] === 0) {
        loginUser($result['data']['user_id']);
    }

    jsonResponse($result['code'], $result['msg'], $result['data'] ?? null);
}

/**
 * 获取用户信息
 */
function handleInfo() {
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $user = getCurrentUser();
    if (!$user) {
        error('用户不存在');
    }

    // 获取勋章
    $medals = db()->fetchAll(
        "SELECT m.*, um.earned_at FROM user_medals um JOIN medals m ON um.medal_id = m.id WHERE um.user_id = ? ORDER BY m.sort_order",
        [$user['id']]
    );

    success('获取成功', [
        'id' => $user['id'],
        'username' => $user['username'],
        'nickname' => $user['nickname'],
        'gourds' => $user['gourds'],
        'games_played' => $user['games_played'],
        'games_won' => $user['games_won'],
        'total_bet' => $user['total_bet'],
        'total_win' => $user['total_win'],
        'is_admin' => $user['is_admin'],
        'created_at' => $user['created_at'],
        'medals' => $medals
    ]);
}

/**
 * 更新个人资料
 */
function handleUpdateProfile() {
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();
    $nickname = postParam('nickname', '');

    if (mb_strlen($nickname) > 50) {
        error('昵称不能超过50个字符');
    }

    db()->execute("UPDATE users SET nickname = ? WHERE id = ?", [$nickname, $userId]);
    success('更新成功');
}

/**
 * 更新收货地址
 */
function handleUpdateAddress() {
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();
    $address = postParam('address', '');

    if (mb_strlen($address) > 500) {
        error('地址不能超过500个字符');
    }

    // 验证格式：姓名|电话|详细地址
    if (!empty($address)) {
        $parts = explode('|', $address);
        if (count($parts) < 3 || empty($parts[0]) || empty($parts[1]) || empty($parts[2])) {
            error('地址格式不完整，请填写收货人、电话和详细地址');
        }
    }

    db()->execute("UPDATE users SET address = ? WHERE id = ?", [$address, $userId]);
    success('地址保存成功');
}

/**
 * 修改密码
 */
function handleChangePassword() {
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();
    $oldPassword = postParam('old_password', '');
    $newPassword = postParam('new_password', '');
    $confirmPassword = postParam('confirm_password', '');

    if (empty($oldPassword) || empty($newPassword)) {
        error('请输入密码');
    }

    if ($newPassword !== $confirmPassword) {
        error('两次密码不一致');
    }

    if (strlen($newPassword) < 6) {
        error('新密码至少6个字符');
    }

    $user = db()->fetchOne("SELECT password_hash FROM users WHERE id = ?", [$userId]);
    if (!password_verify($oldPassword, $user['password_hash'])) {
        error('原密码错误');
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    db()->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $userId]);

    success('密码修改成功');
}
