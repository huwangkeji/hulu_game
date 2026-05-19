<?php
/**
 * 用户中心
 */
$pageName = '个人中心';
require_once __DIR__ . '/includes/header.php';

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

$u = $currentUser;
$winRate = $u['games_played'] > 0 ? round($u['games_won'] / $u['games_played'] * 100, 1) : 0;

// 兑换次数
$exchangeCount = db()->fetchOne(
    "SELECT COUNT(*) as cnt FROM exchange_records WHERE user_id = ? AND category_id > 0 AND status = 1",
    [$u['id']]
)['cnt'];

// 勋章数
$medalCount = db()->fetchOne(
    "SELECT COUNT(*) as cnt FROM user_medals WHERE user_id = ?",
    [$u['id']]
)['cnt'];

// 发卡网址
$cardShopUrl = trim(getGameConfig('card_shop_url', ''));
?>

<div class="profile-header">
    <div class="profile-avatar"><?= mb_substr($u['nickname'] ?: $u['username'], 0, 1) ?></div>
    <div class="profile-name"><?= e($u['nickname'] ?: $u['username']) ?></div>
    <div class="profile-username">@<?= e($u['username']) ?></div>
    <div class="profile-stats">
        <div class="profile-stat">
            <div class="profile-stat-value"><?= $u['gourds'] ?></div>
            <div class="profile-stat-label">葫芦</div>
        </div>
        <div class="profile-stat">
            <div class="profile-stat-value"><?= $winRate ?>%</div>
            <div class="profile-stat-label">胜率</div>
        </div>
        <div class="profile-stat">
            <div class="profile-stat-value"><?= $exchangeCount ?></div>
            <div class="profile-stat-label">兑换</div>
        </div>
        <div class="profile-stat">
            <div class="profile-stat-value"><?= $medalCount ?></div>
            <div class="profile-stat-label">勋章</div>
        </div>
    </div>
</div>

<!-- 菜单 -->
<div class="profile-menu">
    <a href="exchange.php" class="profile-menu-item">
        <span class="menu-icon">🛒</span>
        <span class="menu-label">兑换商城</span>
        <span class="menu-arrow">→</span>
    </a>
    <div class="profile-menu-item" onclick="showRechargeModal()" style="cursor:pointer;">
        <span class="menu-icon">🎟️</span>
        <span class="menu-label">卡密充值</span>
        <span class="menu-arrow">→</span>
    </div>
    <?php if ($cardShopUrl): ?>
    <a href="<?= e($cardShopUrl) ?>" target="_blank" class="profile-menu-item" style="color:var(--primary);">
        <span class="menu-icon">🛒</span>
        <span class="menu-label">购买卡密</span>
        <span class="menu-arrow">→</span>
    </a>
    <?php endif; ?>
    <a href="medals.php" class="profile-menu-item">
        <span class="menu-icon">🏅</span>
        <span class="menu-label">我的勋章 (<?= $medalCount ?>)</span>
        <span class="menu-arrow">→</span>
    </a>
    <a href="records.php" class="profile-menu-item">
        <span class="menu-icon">📊</span>
        <span class="menu-label">游戏记录</span>
        <span class="menu-arrow">→</span>
    </a>

    <div style="margin-top:16px;"></div>

    <!-- 收货地址 -->
    <div class="profile-menu-item" onclick="showEditAddress()" style="cursor:pointer;">
        <span class="menu-icon">📍</span>
        <span class="menu-label">收货地址</span>
        <span style="color:var(--text-muted);font-size:0.8rem;flex:1;text-align:right;margin-right:8px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $u['address'] ? '✅ 已设置' : '未设置' ?></span>
        <span class="menu-arrow">→</span>
    </div>

    <!-- 修改昵称 -->
    <div class="profile-menu-item" onclick="showEditNickname()" style="cursor:pointer;">
        <span class="menu-icon">✏️</span>
        <span class="menu-label">修改昵称</span>
        <span class="menu-arrow">→</span>
    </div>

    <!-- 修改密码 -->
    <div class="profile-menu-item" onclick="showChangePassword()" style="cursor:pointer;">
        <span class="menu-icon">🔑</span>
        <span class="menu-label">修改密码</span>
        <span class="menu-arrow">→</span>
    </div>

    <?php if ($u['is_admin']): ?>
    <a href="admin/index.php" class="profile-menu-item">
        <span class="menu-icon">⚙️</span>
        <span class="menu-label">后台管理</span>
        <span class="menu-arrow">→</span>
    </a>
    <?php endif; ?>

    <a href="logout.php" class="profile-menu-item" style="color:var(--danger);">
        <span class="menu-icon">🚪</span>
        <span class="menu-label">退出登录</span>
        <span class="menu-arrow">→</span>
    </a>
</div>

<!-- 收货地址弹窗 -->
<div id="addressModal" style="display:none;">
    <div class="modal-overlay" onclick="this.parentElement.style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation();">
            <div class="modal-title">📍 收货地址</div>
            <div class="form-group">
                <label class="form-label" style="font-size:0.85rem;">收货人</label>
                <input type="text" id="addrName" class="form-input" placeholder="姓名" maxlength="50">
            </div>
            <div class="form-group">
                <label class="form-label" style="font-size:0.85rem;">联系电话</label>
                <input type="tel" id="addrPhone" class="form-input" placeholder="手机号" maxlength="20">
            </div>
            <div class="form-group">
                <label class="form-label" style="font-size:0.85rem;">详细地址</label>
                <textarea id="addrDetail" class="form-input" rows="2" placeholder="省/市/区/街道/门牌号"></textarea>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="this.closest('#addressModal').style.display='none'">取消</button>
                <button class="btn btn-primary" onclick="updateAddress()">保存</button>
            </div>
        </div>
    </div>
</div>

<!-- 修改昵称弹窗 -->
<div id="nicknameModal" style="display:none;">
    <div class="modal-overlay" onclick="this.parentElement.style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation();">
            <div class="modal-title">修改昵称</div>
            <div class="form-group">
                <input type="text" id="newNickname" class="form-input" placeholder="输入新昵称" value="<?= e($u['nickname']) ?>" maxlength="50">
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="this.closest('#nicknameModal').style.display='none'">取消</button>
                <button class="btn btn-primary" onclick="updateNickname()">确定</button>
            </div>
        </div>
    </div>
</div>

<!-- 修改密码弹窗 -->
<div id="passwordModal" style="display:none;">
    <div class="modal-overlay" onclick="this.parentElement.style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation();">
            <div class="modal-title">修改密码</div>
            <div class="form-group">
                <input type="password" id="oldPassword" class="form-input" placeholder="当前密码">
            </div>
            <div class="form-group">
                <input type="password" id="newPassword" class="form-input" placeholder="新密码(至少6位)">
            </div>
            <div class="form-group">
                <input type="password" id="confirmPassword" class="form-input" placeholder="确认新密码">
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="this.closest('#passwordModal').style.display='none'">取消</button>
                <button class="btn btn-primary" onclick="changePassword()">确定</button>
            </div>
        </div>
    </div>
</div>

<!-- 卡密充值弹窗 -->
<div id="rechargeModal" style="display:none;">
    <div class="modal-overlay" onclick="this.parentElement.style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation();">
            <div class="modal-title">🎟️ 卡密充值</div>
            <div style="text-align:center;color:var(--text-muted);font-size:0.85rem;margin-bottom:12px;">
                输入充值卡密，即刻到账
            </div>
            <div class="form-group">
                <input type="text" id="rechargeCardCode" class="form-input" placeholder="请输入卡密（如: HLXXXXXXXXXXXX）" style="text-align:center;font-family:monospace;letter-spacing:1px;text-transform:uppercase;">
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="this.closest('#rechargeModal').style.display='none'">取消</button>
                <button class="btn btn-primary" onclick="doRecharge()">立即充值</button>
            </div>
        </div>
    </div>
</div>

<script>
function showEditNickname() {
    document.getElementById('nicknameModal').style.display = '';
}

function showChangePassword() {
    document.getElementById('passwordModal').style.display = '';
}

function showEditAddress() {
    // 解析已有地址
    const raw = <?= json_encode($u['address'] ?? '') ?>;
    let name = '', phone = '', detail = '';
    if (raw) {
        // 格式: 姓名|电话|详细地址
        const parts = raw.split('|');
        if (parts.length >= 3) {
            name = parts[0];
            phone = parts[1];
            detail = parts.slice(2).join('|');
        } else {
            // 旧格式：整段作为详细地址
            detail = raw;
        }
    }
    document.getElementById('addrName').value = name;
    document.getElementById('addrPhone').value = phone;
    document.getElementById('addrDetail').value = detail;
    document.getElementById('addressModal').style.display = '';
}

async function updateAddress() {
    const name = document.getElementById('addrName').value.trim();
    const phone = document.getElementById('addrPhone').value.trim();
    const detail = document.getElementById('addrDetail').value.trim();

    if (!name) {
        showToast('请输入收货人姓名', 'warning');
        return;
    }
    if (!phone) {
        showToast('请输入联系电话', 'warning');
        return;
    }
    if (!detail) {
        showToast('请输入详细地址', 'warning');
        return;
    }

    // 格式化存储: 姓名|电话|详细地址
    const address = name + '|' + phone + '|' + detail;
    const res = await App.request('api/user.php?action=update_address', { address });
    if (res && res.code === 0) {
        showToast('地址保存成功', 'success');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(res ? res.msg : '保存失败', 'error');
    }
}

async function updateNickname() {
    const nickname = document.getElementById('newNickname').value.trim();
    const res = await App.request('api/user.php?action=update_profile', { nickname });
    if (res && res.code === 0) {
        showToast('昵称修改成功', 'success');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(res ? res.msg : '修改失败', 'error');
    }
}

async function changePassword() {
    const old_password = document.getElementById('oldPassword').value;
    const new_password = document.getElementById('newPassword').value;
    const confirm_password = document.getElementById('confirmPassword').value;

    if (!old_password || !new_password) {
        showToast('请填写完整', 'warning');
        return;
    }

    const res = await App.request('api/user.php?action=change_password', {
        old_password, new_password, confirm_password
    });

    if (res && res.code === 0) {
        showToast('密码修改成功', 'success');
        document.getElementById('passwordModal').style.display = 'none';
    } else {
        showToast(res ? res.msg : '修改失败', 'error');
    }
}

function showRechargeModal() {
    document.getElementById('rechargeModal').style.display = '';
    document.getElementById('rechargeCardCode').value = '';
    setTimeout(() => document.getElementById('rechargeCardCode').focus(), 100);
}

async function doRecharge() {
    const cardCode = document.getElementById('rechargeCardCode').value.trim();
    if (!cardCode) {
        showToast('请输入卡密', 'warning');
        return;
    }

    const res = await App.request('api/recharge.php?action=do_recharge', { card_code: cardCode });
    if (res && res.code === 0) {
        showToast(`充值成功！+${res.data.gourds_amount} 葫芦`, 'success');
        App.updateGourds(res.data.new_gourds);
        document.getElementById('rechargeModal').style.display = 'none';
    } else {
        showToast(res ? res.msg : '充值失败', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
