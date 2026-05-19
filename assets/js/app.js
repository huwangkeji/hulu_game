/**
 * 葫芦乐园 - 前端核心JS
 */

// ============= 工具函数 =============
const App = {
    // API基础路径
    apiBase: '',

    // AJAX请求封装
    async request(url, data = {}, method = 'POST') {
        try {
            const options = {
                method: method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded'
                }
            };

            if (method === 'GET') {
                const params = new URLSearchParams(data).toString();
                url = url + (url.includes('?') ? '&' : '?') + params;
            } else {
                options.body = new URLSearchParams(data).toString();
            }

            const response = await fetch(url, options);
            const result = await response.json();

            if (result.code === 401) {
                showToast('请先登录', 'error');
                setTimeout(() => window.location.href = 'login.php', 1500);
                return null;
            }

            return result;
        } catch (e) {
            console.error('请求失败:', e);
            showToast('网络请求失败', 'error');
            return null;
        }
    },

    // 更新葫芦数量显示
    updateGourds(count) {
        const el = document.getElementById('gourdsCount');
        if (el) el.textContent = count;
    }
};

// ============= Toast通知 =============
function showToast(message, type = 'info', duration = 3000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(50px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// ============= 导航菜单切换 =============
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('navToggle');
    const menu = document.getElementById('navMenu');

    if (toggle && menu) {
        toggle.addEventListener('click', function() {
            menu.classList.toggle('active');
        });

        // 点击其他区域关闭菜单
        document.addEventListener('click', function(e) {
            if (!toggle.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.remove('active');
            }
        });
    }
});

// ============= 游戏核心逻辑 =============
const Game = {
    isPlaying: false,
    selectedAmount: 0,
    betOptions: [],
    drawInterval: 0,        // 下注后到开奖的等待时间(秒)
    countdownTimer: null,    // 倒计时定时器

    // 初始化
    async init() {
        await this.loadConfig();
        this.renderBetOptions();
    },

    // 加载游戏配置
    async loadConfig() {
        const res = await App.request('api/game.php?action=config', {}, 'GET');
        if (res && res.code === 0) {
            this.betOptions = res.data.bet_options.split(',').map(Number);
            this.drawInterval = parseInt(res.data.draw_interval) || 0;
        } else {
            this.betOptions = [5, 10, 20, 50, 100, 200, 300];
            this.drawInterval = 0;
        }
    },

    // 锁定游戏界面（下注倒计时/开奖期间）
    lockGame() {
        const confirmBtn = document.getElementById('confirmBetBtn');
        if (confirmBtn) {
            if (!confirmBtn.dataset.originText) {
                confirmBtn.dataset.originText = confirmBtn.textContent.trim();
            }
            confirmBtn.disabled = true;
            confirmBtn.classList.add('btn-cooldown');
            confirmBtn.textContent = '⏱️ 开奖中...';
        }
        document.querySelectorAll('.bet-option').forEach(btn => {
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.pointerEvents = 'none';
        });
        document.querySelectorAll('.game-card').forEach(card => {
            card.style.opacity = '0.5';
            card.style.pointerEvents = 'none';
        });
    },

    // 解锁游戏界面
    unlockGame() {
        const confirmBtn = document.getElementById('confirmBetBtn');
        if (confirmBtn) {
            confirmBtn.disabled = false;
            confirmBtn.classList.remove('btn-cooldown');
            confirmBtn.textContent = confirmBtn.dataset.originText || '确认下注';
        }
        document.querySelectorAll('.bet-option').forEach(btn => {
            btn.disabled = false;
            btn.style.opacity = '';
            btn.style.pointerEvents = '';
        });
        document.querySelectorAll('.game-card').forEach(card => {
            card.style.opacity = '';
            card.style.pointerEvents = '';
        });
    },

    // 渲染押注选项
    renderBetOptions() {
        const container = document.getElementById('betOptions');
        if (!container) return;

        container.innerHTML = this.betOptions.map(amount =>
            `<button class="bet-option" data-amount="${amount}" onclick="Game.selectBet(${amount})">${amount}葫芦</button>`
        ).join('');
    },

    // 选择押注金额
    selectBet(amount) {
        if (this.isPlaying) return;
        this.selectedAmount = amount;

        document.querySelectorAll('.bet-option').forEach(btn => {
            btn.classList.toggle('active', parseInt(btn.dataset.amount) === amount);
        });
    },

    // 确认下注
    async confirmBet() {
        if (this.isPlaying) return;
        if (!this.selectedAmount) {
            showToast('请先选择押注金额', 'warning');
            return;
        }

        const selectedCard = document.querySelector('.game-card.selected');
        if (!selectedCard) {
            showToast('请先选择一张卡牌', 'warning');
            return;
        }

        const choice = parseInt(selectedCard.dataset.index);
        this.isPlaying = true;

        // 锁定界面
        this.lockGame();

        // 开奖倒计时（根据后台设置，未设置则默认3秒）
        const countdownSec = this.drawInterval > 0 ? this.drawInterval : 3;
        await this.countdown(countdownSec);

        // 倒计时结束，发送开奖请求
        const res = await App.request('api/game.php?action=bet', {
            amount: this.selectedAmount,
            choice: choice
        });

        if (res && res.code === 0) {
            // 翻牌动画
            this.revealCards(res.data);

            // 更新葫芦显示
            App.updateGourds(res.data.gourds);

            // 显示结果
            setTimeout(() => {
                this.showResult(res.data);
            }, 800);

            // 结果展示3秒后重置，解锁界面
            setTimeout(() => {
                this.resetCards();
                this.isPlaying = false;
                this.unlockGame();
            }, 3800);
        } else {
            showToast(res ? res.msg : '操作失败', 'error');
            this.resetCards();
            this.isPlaying = false;
            this.unlockGame();
        }
    },

    // 开奖倒计时
    countdown(seconds) {
        return new Promise(resolve => {
            const container = document.getElementById('gameStatus');
            if (!container) { resolve(); return; }

            let count = seconds;
            container.innerHTML = `<div class="cooldown-timer">⏱️ 开奖倒计时 <span class="cooldown-time">${count}秒</span></div>`;

            if (this.countdownTimer) clearInterval(this.countdownTimer);

            this.countdownTimer = setInterval(() => {
                count--;
                if (count <= 0) {
                    clearInterval(this.countdownTimer);
                    this.countdownTimer = null;
                    container.innerHTML = '';
                    resolve();
                } else {
                    container.innerHTML = `<div class="cooldown-timer">⏱️ 开奖倒计时 <span class="cooldown-time">${count}秒</span></div>`;
                }
            }, 1000);
        });
    },

    // 翻牌揭示
    revealCards(data) {
        const cards = document.querySelectorAll('.game-card');
        cards.forEach((card, index) => {
            const pos = index + 1;
            const back = card.querySelector('.game-card-back');

            if (pos === data.k_position) {
                back.classList.add('is-k');
                back.innerHTML = '<span class="card-content">K</span><span class="card-back-deco">👑</span>';
            } else {
                back.innerHTML = '<span class="card-content">✕</span>';
            }

            // 翻牌（依次翻，有节奏感）
            setTimeout(() => {
                card.classList.add('flipped');
            }, pos * 250);
        });
    },

    // 显示游戏结果
    showResult(data) {
        const container = document.getElementById('gameResult');
        if (!container) return;

        const isWin = data.is_win;
        container.innerHTML = `
            <div class="game-result ${isWin ? 'win' : 'lose'}">
                <div class="game-result-icon">${isWin ? '🎉' : '😔'}</div>
                <div class="game-result-text">${isWin ? '恭喜猜中！' : '很遗憾，未猜中'}</div>
                <div class="game-result-amount">
                    ${isWin ? '+' + data.win_amount : '-' + data.bet_amount} 葫芦
                </div>
            </div>
        `;

        // 更新统计
        const playedEl = document.querySelector('.user-stats');
        if (playedEl) {
            playedEl.textContent = `参与${data.games_played}次 | 押中${data.games_won}次`;
        }
    },

    // 重置卡牌
    resetCards() {
        const cards = document.querySelectorAll('.game-card');
        cards.forEach(card => {
            card.classList.remove('flipped', 'selected');
            const back = card.querySelector('.game-card-back');
            if (back) {
                back.classList.remove('is-k');
                back.innerHTML = '';
            }
        });

        const result = document.getElementById('gameResult');
        if (result) result.innerHTML = '';

        this.selectedAmount = 0;
        document.querySelectorAll('.bet-option').forEach(btn => {
            btn.classList.remove('active');
        });
    },

    // 选择卡牌
    selectCard(index) {
        if (this.isPlaying) return;
        document.querySelectorAll('.game-card').forEach(card => {
            card.classList.toggle('selected', parseInt(card.dataset.index) === index);
        });
    }
};

// ============= 兑换功能 =============
const Exchange = {
    // 兑换卡密
    async doExchange(categoryId) {
        if (!confirm('确认兑换此商品？葫芦将不可退回。')) return;

        const res = await App.request('api/exchange.php?action=exchange', {
            category_id: categoryId
        });

        if (res && res.code === 0) {
            const data = res.data;
            App.updateGourds(parseInt(document.getElementById('gourdsCount').textContent) - data.gourds_spent);
            this.showCardModal(data);
        } else {
            showToast(res ? res.msg : '兑换失败', 'error');
        }
    },

    // 显示兑换成功弹窗
    showCardModal(data) {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal-content">
                <div class="modal-title">🎉 兑换成功</div>
                <div class="modal-body">
                    <p style="text-align:center;color:var(--text-secondary);margin-bottom:8px;font-weight:600;">${data.category_name}</p>
                    <p style="text-align:center;color:var(--text-muted);font-size:0.85rem;margin-top:8px;">
                        消耗 ${data.gourds_spent} 葫芦
                    </p>
                    <p style="text-align:center;color:var(--warning);font-size:0.8rem;margin-top:12px;background:var(--bg-dark);padding:8px 12px;border-radius:6px;">
                        后台将尽快处理您的订单，请留意兑换记录中的状态更新
                    </p>
                </div>
                <div class="modal-actions">
                    <button class="btn btn-primary" onclick="this.closest('.modal-overlay').remove()">确定</button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) overlay.remove();
        });
    }
};

// ============= 每日签到 =============
async function dailyCheckIn() {
    const res = await App.request('api/game.php?action=daily_bonus', {}, 'POST');
    if (res && res.code === 0) {
        showToast(`签到成功，+${res.data.bonus}葫芦`, 'success');
        App.updateGourds(res.data.gourds);
        const btn = document.getElementById('dailyBonusBtn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = '今日已签到';
        }
    } else {
        showToast(res ? res.msg : '签到失败', 'error');
    }
}

// ============= 用户认证 =============
const Auth = {
    // 登录
    async login(form) {
        const username = form.username.value.trim();
        const password = form.password.value;

        if (!username || !password) {
            showToast('请输入用户名和密码', 'warning');
            return;
        }

        const res = await App.request('api/user.php?action=login', {
            username, password
        });

        if (res && res.code === 0) {
            showToast('登录成功', 'success');
            setTimeout(() => {
                window.location.href = res.data.is_admin ? 'admin/index.php' : 'index.php';
            }, 1000);
        } else {
            showToast(res ? res.msg : '登录失败', 'error');
        }
    },

    // 注册
    async register(form) {
        const username = form.username.value.trim();
        const password = form.password.value;
        const confirmPassword = form.confirm_password.value;
        const nickname = form.nickname.value.trim();

        if (!username || !password) {
            showToast('请输入用户名和密码', 'warning');
            return;
        }

        const res = await App.request('api/user.php?action=register', {
            username, password, confirm_password: confirmPassword, nickname
        });

        if (res && res.code === 0) {
            showToast('注册成功', 'success');
            setTimeout(() => window.location.href = 'index.php', 1000);
        } else {
            showToast(res ? res.msg : '注册失败', 'error');
        }
    }
};
