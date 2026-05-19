<?php
/**
 * 兑换API - 商品列表、兑换卡密、兑换记录
 */
session_start();
require_once __DIR__ . '/../includes/config.php';

$action = getParam('action', postParam('action', ''));

switch ($action) {
    case 'categories':
        handleCategories();
        break;
    case 'exchange':
        handleExchange();
        break;
    case 'my_records':
        handleMyRecords();
        break;
    case 'medals':
        handleMedals();
        break;
    default:
        error('无效的操作');
}

/**
 * 获取商品列表
 */
function handleCategories() {
    $categories = db()->fetchAll(
        "SELECT * FROM card_categories WHERE status = 1 ORDER BY sort_order, id"
    );

    success('获取成功', $categories);
}

/**
 * 兑换商品
 */
function handleExchange() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error('请求方法错误');
    }

    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();
    $categoryId = intval(postParam('category_id', 0));

    if ($categoryId <= 0) {
        error('请选择要兑换的商品');
    }

    try {
        db()->beginTransaction();

        // 获取用户信息
        $user = db()->fetchOne("SELECT * FROM users WHERE id = ? AND status = 1 FOR UPDATE", [$userId]);
        if (!$user) {
            db()->rollBack();
            error('用户不存在');
        }

        // 获取商品信息
        $category = db()->fetchOne("SELECT * FROM card_categories WHERE id = ? AND status = 1 FOR UPDATE", [$categoryId]);
        if (!$category) {
            db()->rollBack();
            error('商品不存在或已下架');
        }

        // 检查葫芦余额
        if ($user['gourds'] < $category['gourds_required']) {
            db()->rollBack();
            error('葫芦余额不足，还需' . ($category['gourds_required'] - $user['gourds']) . '个葫芦');
        }

        // 检查库存
        $stock = intval($category['stock'] ?? 0);
        if ($stock <= 0) {
            db()->rollBack();
            error('库存不足，暂无可兑换的商品');
        }

        // 记录地址和手机号快照（如有）
        $exchangeAddress = '';
        $exchangePhone = '';
        if (!empty($user['address'])) {
            $exchangeAddress = $user['address'];
            $addrParts = explode('|', $user['address']);
            if (count($addrParts) >= 3) {
                $exchangePhone = $addrParts[1];
            }
        }

        // 扣除葫芦
        db()->execute(
            "UPDATE users SET gourds = gourds - ? WHERE id = ?",
            [$category['gourds_required'], $userId]
        );

        // 扣减库存
        db()->execute(
            "UPDATE card_categories SET stock = stock - 1 WHERE id = ?",
            [$categoryId]
        );

        // 记录兑换（待发货状态，后台手动处理）
        db()->execute(
            "INSERT INTO exchange_records (user_id, category_id, gourds_spent, status, delivery_status, address, phone) VALUES (?, ?, ?, 1, 0, ?, ?)",
            [$userId, $categoryId, $category['gourds_required'], $exchangeAddress, $exchangePhone]
        );

        db()->commit();

        // 检查勋章
        checkAndAwardMedals($userId);

        $result = [
            'category_name' => $category['name'],
            'gourds_spent' => $category['gourds_required']
        ];

        success('兑换成功', $result);

    } catch (Exception $e) {
        db()->rollBack();
        error('兑换失败，请重试');
    }
}

/**
 * 我的兑换记录
 */
function handleMyRecords() {
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();
    $page = intval(getParam('page', 1));
    $pageSize = intval(getParam('pageSize', 20));

    $total = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM exchange_records WHERE user_id = ? AND category_id > 0",
        [$userId]
    )['cnt'];

    $pager = paginate($total, $page, $pageSize);

    $records = db()->fetchAll(
        "SELECT er.*, cc.name as category_name, cc.icon as category_icon
        FROM exchange_records er
        LEFT JOIN card_categories cc ON er.category_id = cc.id
        WHERE er.user_id = ? AND er.category_id > 0
        ORDER BY er.created_at DESC
        LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
        [$userId]
    );

    success('获取成功', [
        'records' => $records,
        'pager' => $pager
    ]);
}

/**
 * 获取勋章列表
 */
function handleMedals() {
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();

    $allMedals = db()->fetchAll("SELECT * FROM medals WHERE status = 1 ORDER BY sort_order, id");

    $earnedMedalIds = [];
    $earnedRows = db()->fetchAll("SELECT medal_id, earned_at FROM user_medals WHERE user_id = ?", [$userId]);
    foreach ($earnedRows as $row) {
        $earnedMedalIds[$row['medal_id']] = $row['earned_at'];
    }

    $result = [];
    foreach ($allMedals as $medal) {
        $isEarned = isset($earnedMedalIds[$medal['id']]);
        $result[] = [
            'id' => $medal['id'],
            'name' => $medal['name'],
            'description' => $medal['description'],
            'icon' => $medal['icon'],
            'condition_type' => $medal['condition_type'],
            'condition_value' => $medal['condition_value'],
            'is_earned' => $isEarned,
            'earned_at' => $isEarned ? $earnedMedalIds[$medal['id']] : null
        ];
    }

    success('获取成功', $result);
}
