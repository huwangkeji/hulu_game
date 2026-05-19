<?php
/**
 * 游戏主页面 - 猜K卡
 */
$pageName = '游戏大厅';
require_once __DIR__ . '/includes/header.php';

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

// 获取游戏配置
$betOptions = explode(',', getGameConfig('bet_options', '5,10,20,50,100,200,300'));
$winMultiplier = getGameConfig('win_multiplier', '2');
$dailyFreeGourds = intval(getGameConfig('daily_free_gourds', '5'));

// 检查今日是否已签到
$todaySigned = false;
if ($dailyFreeGourds > 0 && $currentUser) {
    $todaySigned = db()->fetchOne(
        "SELECT id FROM exchange_records WHERE user_id = ? AND category_id = 0 AND DATE(created_at) = CURDATE()",
        [$currentUser['id']]
    ) ? true : false;
}
?>

<!-- 每日签到 -->
<?php if ($dailyFreeGourds > 0): ?>
<div class="daily-bonus">
    <div class="daily-bonus-text">每日签到可领取 <strong style="color:var(--gold)"><?= $dailyFreeGourds ?></strong> 葫芦</div>
    <button class="btn btn-primary btn-sm" id="dailyBonusBtn" onclick="dailyCheckIn()" <?= $todaySigned ? 'disabled' : '' ?>>
        <?= $todaySigned ? '今日已签到' : '立即签到' ?>
    </button>
</div>
<?php endif; ?>

<!-- 游戏区 -->
<div class="game-container">
    <div class="card" style="width:100%;max-width:600px;">
        <div class="card-title">🎴 猜K卡 · 中奖<?= e($winMultiplier) ?>倍</div>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:20px;">
            三张卡牌中隐藏着一张K，猜中位置即可获得<?= e($winMultiplier) ?>倍葫芦！
        </p>

        <!-- 三张卡牌 -->
        <div class="game-cards" id="gameCards">
            <div class="game-card" data-index="1" onclick="Game.selectCard(1)">
                <div class="game-card-front">
                    <span class="card-number">#1</span>
                    <span class="card-deco card-deco-tl">◆</span>
                    <span class="card-deco card-deco-tr">◆</span>
                    <span class="card-deco card-deco-bl">◆</span>
                    <span class="card-deco card-deco-br">◆</span>
                </div>
                <div class="game-card-back"></div>
            </div>
            <div class="game-card" data-index="2" onclick="Game.selectCard(2)">
                <div class="game-card-front">
                    <span class="card-number">#2</span>
                    <span class="card-deco card-deco-tl">◆</span>
                    <span class="card-deco card-deco-tr">◆</span>
                    <span class="card-deco card-deco-bl">◆</span>
                    <span class="card-deco card-deco-br">◆</span>
                </div>
                <div class="game-card-back"></div>
            </div>
            <div class="game-card" data-index="3" onclick="Game.selectCard(3)">
                <div class="game-card-front">
                    <span class="card-number">#3</span>
                    <span class="card-deco card-deco-tl">◆</span>
                    <span class="card-deco card-deco-tr">◆</span>
                    <span class="card-deco card-deco-bl">◆</span>
                    <span class="card-deco card-deco-br">◆</span>
                </div>
                <div class="game-card-back"></div>
            </div>
        </div>

        <!-- 倒计时/状态 -->
        <div id="gameStatus" style="min-height:40px;margin-top:16px;"></div>

        <!-- 游戏结果 -->
        <div id="gameResult"></div>

        <!-- 押注选项 -->
        <div class="bet-section">
            <div class="bet-title">选择押注金额</div>
            <div class="bet-options" id="betOptions">
                <?php foreach ($betOptions as $opt): ?>
                <button class="bet-option" data-amount="<?= e(trim($opt)) ?>" onclick="Game.selectBet(<?= e(trim($opt)) ?>)"><?= e(trim($opt)) ?>葫芦</button>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:20px;">
                <button class="btn btn-primary btn-lg btn-block" id="confirmBetBtn" onclick="Game.confirmBet()">
                    确认下注
                </button>
            </div>
        </div>
    </div>

    <!-- 最近记录 -->
    <div class="card" style="width:100%;max-width:600px;">
        <div class="card-title">📊 最近记录</div>
        <div id="recentRecords" class="record-list">
            <div class="loading-text"><span class="loading"></span> 加载中...</div>
        </div>
    </div>
</div>

<script>
// 初始化游戏
Game.betOptions = [<?= implode(',', array_map('intval', $betOptions)) ?>];
Game.init();

// 加载最近记录
(async function() {
    const res = await App.request('api/game.php?action=history&page=1&pageSize=5', {}, 'GET');
    const container = document.getElementById('recentRecords');

    if (res && res.code === 0 && res.data.records.length > 0) {
        container.innerHTML = res.data.records.map(r => `
            <div class="record-item">
                <div class="record-left">
                    <div class="record-title">选择 #${r.choice} · K在 #${r.k_position}</div>
                    <div class="record-time">${r.created_at}</div>
                </div>
                <div class="record-right">
                    <div class="record-amount ${r.result == 1 ? 'positive' : 'negative'}">
                        ${r.result == 1 ? '+' + r.win_amount : '-' + r.bet_amount}
                    </div>
                    <div class="record-label">${r.result == 1 ? '押中' : '未中'}</div>
                </div>
            </div>
        `).join('');
    } else {
        container.innerHTML = '<div class="empty-state"><div class="empty-state-icon">🎮</div><div class="empty-state-text">暂无游戏记录</div></div>';
    }
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
