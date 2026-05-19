<?php
/**
 * 葫芦游戏系统 - 配置文件
 * 由安装程序生成
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'hulu_game');
define('DB_USER', 'root');
define('DB_PASS', 'heicat');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', '葫芦乐园');
define('SITE_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1'));
define('ADMIN_PATH', 'admin');

define('SESSION_LIFETIME', 7200);

date_default_timezone_set('Asia/Shanghai');

// 启动Session（所有页面共用）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
