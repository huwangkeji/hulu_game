<?php
/**
 * 充值API - 卡密充值葫芦
 */
require_once __DIR__ . '/../includes/config.php';

$action = getParam('action', postParam('action', ''));

switch ($action) {
    case 'do_recharge':
        handleDoRecharge();
        break;
    default:
        error('无效的操作');
}

/**
 * 使用卡密充值葫芦
 */
function handleDoRecharge() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error('请求方法错误');
    }

    if (!isLoggedIn()) {
        error('请先登录', 401);
    }

    $userId = getUserId();
    $cardCode = strtoupper(trim(postParam('card_code', '')));

    if (empty($cardCode)) {
        error('请输入卡密');
    }

    try {
        db()->beginTransaction();

        // 查询卡密（加锁）
        $card = db()->fetchOne(
            "SELECT * FROM recharge_cards WHERE card_code = ? FOR UPDATE",
            [$cardCode]
        );

        if (!$card) {
            db()->rollBack();
            error('卡密不存在，请检查输入');
        }

        if ($card['status'] == 1) {
            db()->rollBack();
            error('该卡密已被使用');
        }

        // 获取用户信息
        $user = db()->fetchOne(
            "SELECT * FROM users WHERE id = ? AND status = 1 FOR UPDATE",
            [$userId]
        );
        if (!$user) {
            db()->rollBack();
            error('用户不存在');
        }

        // 增加用户葫芦
        db()->execute(
            "UPDATE users SET gourds = gourds + ? WHERE id = ?",
            [$card['gourds_amount'], $userId]
        );

        // 标记卡密已使用
        db()->execute(
            "UPDATE recharge_cards SET status = 1, user_id = ?, used_at = NOW() WHERE id = ?",
            [$userId, $card['id']]
        );

        db()->commit();

        $newGourds = $user['gourds'] + $card['gourds_amount'];

        success('充值成功', [
            'gourds_amount' => $card['gourds_amount'],
            'new_gourds' => $newGourds
        ]);

    } catch (Exception $e) {
        db()->rollBack();
        error('充值失败，请重试');
    }
}
