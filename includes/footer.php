<?php
/**
 * 公共底部
 */
?>
    </main>

    <!-- 底部导航(移动端) -->
    <?php if (isLoggedIn()): ?>
    <nav class="bottom-nav">
        <a href="index.php" class="bottom-nav-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            <span class="bottom-nav-icon">🎮</span>
            <span class="bottom-nav-label">游戏</span>
        </a>
        <a href="exchange.php" class="bottom-nav-item <?= basename($_SERVER['PHP_SELF']) == 'exchange.php' ? 'active' : '' ?>">
            <span class="bottom-nav-icon">🛒</span>
            <span class="bottom-nav-label">兑换</span>
        </a>
        <a href="medals.php" class="bottom-nav-item <?= basename($_SERVER['PHP_SELF']) == 'medals.php' ? 'active' : '' ?>">
            <span class="bottom-nav-icon">🏅</span>
            <span class="bottom-nav-label">勋章</span>
        </a>
        <a href="user.php" class="bottom-nav-item <?= basename($_SERVER['PHP_SELF']) == 'user.php' ? 'active' : '' ?>">
            <span class="bottom-nav-icon">👤</span>
            <span class="bottom-nav-label">我的</span>
        </a>
    </nav>
    <?php endif; ?>

    <!-- Toast通知 -->
    <div class="toast-container" id="toastContainer"></div>

    <?php if (isset($extraJs)): ?>
    <script src="<?= $extraJs ?>"></script>
    <?php endif; ?>
</body>
</html>
