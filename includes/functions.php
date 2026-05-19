<?php
/**
 * 公共函数库
 */

/**
 * JSON响应
 */
function jsonResponse($code, $msg, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    $res = ['code' => $code, 'msg' => $msg];
    if ($data !== null) {
        $res['data'] = $data;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 成功响应
 */
function success($msg = '操作成功', $data = null) {
    jsonResponse(0, $msg, $data);
}

/**
 * 失败响应
 */
function error($msg = '操作失败', $code = 1) {
    jsonResponse($code, $msg);
}

/**
 * 获取GET参数
 */
function getParam($key, $default = '') {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}

/**
 * 获取POST参数
 */
function postParam($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

/**
 * 获取游戏配置
 */
function getGameConfig($key, $default = '') {
    $row = db()->fetchOne("SELECT config_value FROM game_config WHERE config_key = ?", [$key]);
    return $row ? $row['config_value'] : $default;
}

/**
 * 设置游戏配置
 */
function setGameConfig($key, $value) {
    return db()->execute(
        "INSERT INTO game_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?",
        [$key, $value, $value]
    );
}

/**
 * 获取所有游戏配置
 */
function getAllGameConfig() {
    $rows = db()->fetchAll("SELECT config_key, config_value, description FROM game_config ORDER BY id");
    $config = [];
    foreach ($rows as $row) {
        $config[$row['config_key']] = [
            'value' => $row['config_value'],
            'description' => $row['description']
        ];
    }
    return $config;
}

/**
 * 检查并发放勋章
 */
function checkAndAwardMedals($userId) {
    $user = db()->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
    if (!$user) return;

    $medals = db()->fetchAll("SELECT * FROM medals WHERE status = 1");
    foreach ($medals as $medal) {
        // 检查是否已获得
        $exists = db()->fetchOne(
            "SELECT id FROM user_medals WHERE user_id = ? AND medal_id = ?",
            [$userId, $medal['id']]
        );
        if ($exists) continue;

        $earned = false;
        switch ($medal['condition_type']) {
            case 'games_played':
                $earned = $user['games_played'] >= $medal['condition_value'];
                break;
            case 'games_won':
                $earned = $user['games_won'] >= $medal['condition_value'];
                break;
            case 'gourds_earned':
                $earned = $user['total_win'] >= $medal['condition_value'];
                break;
            case 'exchange_count':
                $count = db()->fetchOne(
                    "SELECT COUNT(*) as cnt FROM exchange_records WHERE user_id = ? AND status = 1",
                    [$userId]
                );
                $earned = $count['cnt'] >= $medal['condition_value'];
                break;
            case 'register_days':
                if ($medal['condition_value'] == 0) {
                    $earned = true; // 注册即得
                } else {
                    $regDate = new DateTime($user['created_at']);
                    $now = new DateTime();
                    $diff = $regDate->diff($now)->days;
                    $earned = $diff >= $medal['condition_value'];
                }
                break;
            case 'custom':
                $earned = false; // 手动颁发
                break;
        }

        if ($earned) {
            db()->execute(
                "INSERT IGNORE INTO user_medals (user_id, medal_id) VALUES (?, ?)",
                [$userId, $medal['id']]
            );
        }
    }
}

/**
 * 生成CSRF Token
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * 验证CSRF Token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * 分页处理
 */
function paginate($total, $page = 1, $pageSize = 20) {
    $page = max(1, intval($page));
    $pageSize = max(1, min(100, intval($pageSize)));
    $totalPages = ceil($total / $pageSize);
    $offset = ($page - 1) * $pageSize;
    return [
        'total' => $total,
        'page' => $page,
        'pageSize' => $pageSize,
        'totalPages' => $totalPages,
        'offset' => $offset
    ];
}

/**
 * 安全输出HTML
 */
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * 获取客户端IP
 */
function getClientIp() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * 时间格式化
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . '年前';
    if ($diff->m > 0) return $diff->m . '个月前';
    if ($diff->d > 0) return $diff->d . '天前';
    if ($diff->h > 0) return $diff->h . '小时前';
    if ($diff->i > 0) return $diff->i . '分钟前';
    return '刚刚';
}
