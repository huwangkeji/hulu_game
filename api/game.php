<?php
/**
 * 游戏API - 下注、开奖
 */
session_start();
require_once __DIR__ . '/../includes/config.php';

// 验证登录
if (!isLoggedIn()) {
    error('请先登录', 401);
}

$action = getParam('action', postParam('action', ''));

switch ($action) {
    case 'bet':
        handleBet();
        break;
    case 'history':
        handleHistory();
        break;
    case 'config':
        handleConfig();
        break;
    case 'daily_bonus':
        handleDailyBonus();
        break;
    default:
        error('无效的操作');
}

/**
 * 下注开奖
 */
function handleBet() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error('请求方法错误');
    }

    $userId = getUserId();
    $amount = intval(postParam('amount', 0));
    $choice = intval(postParam('choice', 0));

    // 验证选择
    if (!in_array($choice, [1, 2, 3])) {
        error('请选择1-3号卡牌');
    }

    // 读取配置
    $minBet = intval(getGameConfig('min_bet', '5'));
    $maxBet = intval(getGameConfig('max_bet', '300'));
    $betOptions = explode(',', getGameConfig('bet_options', '5,10,20,50,100,200,300'));

    // 验证金额
    if ($amount < $minBet || $amount > $maxBet) {
        error("押注金额需在{$minBet}-{$maxBet}之间");
    }
    if (!in_array($amount, $betOptions)) {
        error('请选择有效的押注金额');
    }

    // 获取用户信息（加锁）
    $user = db()->fetchOne("SELECT * FROM users WHERE id = ? AND status = 1 FOR UPDATE", [$userId]);
    if (!$user) {
        error('用户不存在或已禁用');
    }
    if ($user['gourds'] < $amount) {
        error('葫芦余额不足');
    }

    try {
        db()->beginTransaction();

        // 概率计算
        $winProbability = floatval(getGameConfig('win_probability', '30'));
        $winMultiplier = floatval(getGameConfig('win_multiplier', '2'));

        // 根据概率决定是否中奖
        $random = mt_rand(1, 100);
        $isWin = $random <= $winProbability;

        if ($isWin) {
            // 中奖：K在玩家选择的位置
            $kPosition = $choice;
            $winAmount = intval($amount * $winMultiplier) - $amount; // 净赢
            $totalWinAmount = intval($amount * $winMultiplier); // 总获得（含本金）
        } else {
            // 未中奖：K在另外两个位置中随机一个
            $otherPositions = array_diff([1, 2, 3], [$choice]);
            $otherPositions = array_values($otherPositions);
            $kPosition = $otherPositions[mt_rand(0, 1)];
            $winAmount = 0;
            $totalWinAmount = 0;
        }

        // 更新用户葫芦
        $newGourds = $user['gourds'] - $amount + $totalWinAmount;
        $newTotalBet = $user['total_bet'] + $amount;
        $newTotalWin = $user['total_win'] + $winAmount;
        $newGamesPlayed = $user['games_played'] + 1;
        $newGamesWon = $user['games_won'] + ($isWin ? 1 : 0);

        db()->execute(
            "UPDATE users SET gourds = ?, total_bet = ?, total_win = ?, games_played = ?, games_won = ? WHERE id = ?",
            [$newGourds, $newTotalBet, $newTotalWin, $newGamesPlayed, $newGamesWon, $userId]
        );

        // 记录游戏结果
        db()->execute(
            "INSERT INTO game_records (user_id, bet_amount, choice, k_position, result, win_amount) VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $amount, $choice, $kPosition, $isWin ? 1 : 0, $winAmount]
        );

        db()->commit();

        // 检查勋章
        checkAndAwardMedals($userId);

        success($isWin ? '恭喜猜中！' : '很遗憾，未猜中', [
            'is_win' => $isWin,
            'k_position' => $kPosition,
            'choice' => $choice,
            'bet_amount' => $amount,
            'win_amount' => $winAmount,
            'gourds' => $newGourds,
            'games_played' => $newGamesPlayed,
            'games_won' => $newGamesWon,
            'draw_interval' => intval(getGameConfig('draw_interval', '0')),
            'game_time' => date('Y-m-d H:i:s'),
        ]);

    } catch (Exception $e) {
        db()->rollBack();
        error('游戏异常，请重试');
    }
}

/**
 * 游戏历史记录
 */
function handleHistory() {
    $userId = getUserId();
    $page = intval(getParam('page', 1));
    $pageSize = intval(getParam('pageSize', 20));

    $total = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM game_records WHERE user_id = ?",
        [$userId]
    )['cnt'];

    $pager = paginate($total, $page, $pageSize);

    $records = db()->fetchAll(
        "SELECT * FROM game_records WHERE user_id = ? ORDER BY created_at DESC LIMIT " . intval($pager['pageSize']) . " OFFSET " . intval($pager['offset']),
        [$userId]
    );

    success('获取成功', [
        'records' => $records,
        'pager' => $pager
    ]);
}

/**
 * 获取游戏配置（前端展示用）
 */
function handleConfig() {
    $drawInterval = intval(getGameConfig('draw_interval', '0'));

    $config = [
        'win_probability' => getGameConfig('win_probability', '30'),
        'win_multiplier' => getGameConfig('win_multiplier', '2'),
        'min_bet' => getGameConfig('min_bet', '5'),
        'max_bet' => getGameConfig('max_bet', '300'),
        'bet_options' => getGameConfig('bet_options', '5,10,20,50,100,200,300'),
        'draw_interval' => $drawInterval,
    ];
    success('获取成功', $config);
}

/**
 * 每日签到领葫芦
 */
function handleDailyBonus() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error('请求方法错误');
    }

    $userId = getUserId();
    $dailyGourds = intval(getGameConfig('daily_free_gourds', '5'));

    if ($dailyGourds <= 0) {
        error('每日签到功能未开启');
    }

    // 检查今天是否已签到
    $today = date('Y-m-d');
    $signed = db()->fetchOne(
        "SELECT id FROM game_records WHERE user_id = ? AND DATE(created_at) = ? AND bet_amount = 0",
        [$userId, $today]
    );

    // 用exchange_records来记录签到
    $signed2 = db()->fetchOne(
        "SELECT id FROM exchange_records WHERE user_id = ? AND category_id = 0 AND DATE(created_at) = ?",
        [$userId, $today]
    );

    if ($signed2) {
        error('今天已签到');
    }

    try {
        db()->beginTransaction();

        db()->execute(
            "UPDATE users SET gourds = gourds + ? WHERE id = ?",
            [$dailyGourds, $userId]
        );

        db()->execute(
            "INSERT INTO exchange_records (user_id, category_id, gourds_spent, card_code, status) VALUES (?, 0, 0, ?, 1)",
            [$userId, "每日签到+{$dailyGourds}葫芦"]
        );

        db()->commit();

        $user = getCurrentUser();
        success('签到成功', [
            'gourds' => $user['gourds'] + $dailyGourds,
            'bonus' => $dailyGourds
        ]);

    } catch (Exception $e) {
        db()->rollBack();
        error('签到失败');
    }
}
