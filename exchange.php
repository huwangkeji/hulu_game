<?php
/**
 * 兑换商城页面
 */
$pageName = '兑换商城';
require_once __DIR__ . '/includes/header.php';

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

$categories = db()->fetchAll(
    "SELECT * FROM card_categories WHERE status = 1 ORDER BY sort_order, id"
);
?>

<div class="page-header">
    <h1 class="page-title">🛒 兑换商城</h1>
    <p class="page-desc">用葫芦兑换心仪的礼品</p>
</div>

<!-- 标签页 -->
<div class="tabs">
    <button class="tab active" onclick="switchTab(this, 'all')">全部商品</button>
    <button class="tab" onclick="switchTab(this, 'my-records')">兑换记录</button>
</div>

<!-- 商品列表 -->
<div id="tab-all">
    <?php if (empty($categories)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">🛒</div>
        <div class="empty-state-text">暂无可兑换的商品</div>
    </div>
    <?php else: ?>
    <div class="exchange-grid">
        <?php foreach ($categories as $cat): ?>
        <div class="exchange-item">
            <div class="exchange-icon"><?= e($cat['icon']) ?></div>
            <div class="exchange-name"><?= e($cat['name']) ?></div>
            <div class="exchange-desc"><?= e($cat['description']) ?></div>
            <div class="exchange-price"><?= number_format($cat['gourds_required']) ?> 葫芦</div>
            <div class="exchange-stock">
                <?php if (($cat['stock'] ?? 0) > 0): ?>
                库存: <span style="color:var(--success)"><?= $cat['stock'] ?></span>
                <?php else: ?>
                <span style="color:var(--danger)">已售罄</span>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary exchange-btn"
                onclick="Exchange.doExchange(<?= $cat['id'] ?>)"
                <?= (($cat['stock'] ?? 0) <= 0 || $currentUser['gourds'] < $cat['gourds_required']) ? 'disabled' : '' ?>>
                <?= ($cat['stock'] ?? 0) <= 0 ? '已售罄' : '立即兑换' ?>
            </button>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 兑换记录 -->
<div id="tab-my-records" style="display:none;">
    <div id="exchangeRecords" class="record-list">
        <div class="loading-text"><span class="loading"></span> 加载中...</div>
    </div>
</div>

<script>
// 标签页切换
function switchTab(btn, tabId) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    document.getElementById('tab-all').style.display = tabId === 'all' ? '' : 'none';
    document.getElementById('tab-my-records').style.display = tabId === 'my-records' ? '' : 'none';

    if (tabId === 'my-records') {
        loadExchangeRecords();
    }
}

// 加载兑换记录
async function loadExchangeRecords() {
    const res = await App.request('api/exchange.php?action=my_records&page=1&pageSize=20', {}, 'GET');
    const container = document.getElementById('exchangeRecords');

    if (res && res.code === 0 && res.data.records.length > 0) {
        container.innerHTML = res.data.records.map(r => {
            let statusLabel = '';
            if (r.delivery_status == 2) statusLabel = '<span style="color:var(--success);font-size:0.75rem;">✅ 已完成</span>';
            else if (r.delivery_status == 1) statusLabel = '<span style="color:var(--primary);font-size:0.75rem;">🚚 已发货</span>';
            else statusLabel = '<span style="color:var(--warning);font-size:0.75rem;">⏳ 待发货</span>';
            return `
            <div class="record-item">
                <div class="record-left">
                    <div class="record-title">${r.category_icon || '🎁'} ${r.category_name || '未知商品'}</div>
                    <div class="record-time">${r.created_at}</div>
                    ${r.delivery_info ? '<div class="record-label" style="font-size:0.75rem;color:var(--text-muted);">发货: ' + r.delivery_info + '</div>' : ''}
                </div>
                <div class="record-right">
                    <div class="record-amount negative">-${r.gourds_spent} 葫芦</div>
                    <div>${statusLabel}</div>
                </div>
            </div>
        `}).join('');
    } else {
        container.innerHTML = '<div class="empty-state"><div class="empty-state-icon">📋</div><div class="empty-state-text">暂无兑换记录</div></div>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
