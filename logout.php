<?php
/**
 * 退出登录
 */
require_once __DIR__ . '/includes/config.php';
logoutUser();
header('Location: login.php');
exit;
