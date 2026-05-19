-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- 主机： localhost
-- 生成日期： 2026-05-18 23:19:55
-- 服务器版本： 5.7.26
-- PHP 版本： 7.3.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `hulu_game`
--

-- --------------------------------------------------------

--
-- 表的结构 `announcements`
--

CREATE TABLE `announcements` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL COMMENT '标题',
  `content` text NOT NULL COMMENT '内容',
  `type` varchar(20) NOT NULL DEFAULT 'info' COMMENT '类型 info/warning/success',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '状态 1显示0隐藏',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公告表';

--
-- 转存表中的数据 `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `type`, `status`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, '欢迎来到葫芦乐园', '玩游戏赚葫芦，兑换精美礼品！新用户注册即送50葫芦。', 'success', 1, 1, '2026-05-17 22:22:39', '2026-05-17 22:22:39'),
(2, '游戏规则说明', '猜K卡：三张卡牌中有一张是K，猜中即可获得对应倍数葫芦奖励！', 'info', 1, 2, '2026-05-17 22:22:39', '2026-05-17 22:22:39'),
(3, '注意：', '系统不具备找回密码功能，请妥善保存密码', 'warning', 1, 0, '2026-05-17 23:45:41', '2026-05-17 23:45:41');

-- --------------------------------------------------------

--
-- 表的结构 `card_categories`
--

CREATE TABLE `card_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '商品名称',
  `description` varchar(500) DEFAULT '' COMMENT '描述',
  `icon` varchar(255) DEFAULT '' COMMENT '图标',
  `gourds_required` int(11) NOT NULL DEFAULT '0' COMMENT '所需葫芦数',
  `stock` int(11) NOT NULL DEFAULT '0' COMMENT '库存数量',
  `external_url` varchar(500) DEFAULT '' COMMENT '自定义卡密地址(外链)',
  `need_address` tinyint(4) NOT NULL DEFAULT '1' COMMENT '是否需要收货地址 1需要0不需要',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '状态 1上架0下架',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='卡密分类/商品表';

--
-- 转存表中的数据 `card_categories`
--

INSERT INTO `card_categories` (`id`, `name`, `description`, `icon`, `gourds_required`, `stock`, `external_url`, `need_address`, `status`, `sort_order`, `created_at`) VALUES
(1, '网易云音乐月卡', '网易云音乐VIP会员月卡', '🎵', 1600, 3, '', 1, 1, 1, '2026-05-17 22:22:39'),
(2, 'QQ音乐月卡', 'QQ音乐绿钻会员月卡', '🎶', 1500, 100, '', 1, 1, 2, '2026-05-17 22:22:39'),
(3, '优酷视频月卡', '优酷VIP会员月卡', '📺', 1800, 50, '', 1, 1, 3, '2026-05-17 22:22:39'),
(4, '爱奇艺月卡', '爱奇艺黄金VIP月卡', '🎬', 2000, 50, '', 1, 1, 4, '2026-05-17 22:22:39'),
(5, 'B站大会员月卡', '哔哩哔哩大会员月卡', '📱', 2000, 50, '', 1, 1, 5, '2026-05-17 22:22:39'),
(6, '梦江湖游戏礼包', '梦江湖游戏礼包', '🎮', 3000, 30, '', 1, 1, 6, '2026-05-17 22:22:39'),
(7, '电竞鼠标', '游戏电竞鼠标', '🖱️', 19999, 10, '', 1, 1, 7, '2026-05-17 22:22:39'),
(8, '智能手表', '智能运动手表', '⌚', 29999, 5, '', 1, 1, 8, '2026-05-17 22:22:39'),
(9, '蓝牙耳机', '无线蓝牙耳机', '🎧', 59999, 3, '', 1, 1, 9, '2026-05-17 22:22:39'),
(10, 'iPhone11', '', '🎁', 1111, 0, '', 1, 1, 0, '2026-05-18 00:37:13');

-- --------------------------------------------------------

--
-- 表的结构 `card_keys`
--

CREATE TABLE `card_keys` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL COMMENT '分类ID',
  `card_code` varchar(200) NOT NULL COMMENT '卡密内容',
  `status` tinyint(4) NOT NULL DEFAULT '0' COMMENT '状态 0未使用1已使用',
  `user_id` int(10) UNSIGNED DEFAULT NULL COMMENT '领取用户ID',
  `claimed_at` datetime DEFAULT NULL COMMENT '领取时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='卡密表';

-- --------------------------------------------------------

--
-- 表的结构 `exchange_records`
--

CREATE TABLE `exchange_records` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL COMMENT '用户ID',
  `category_id` int(10) UNSIGNED NOT NULL COMMENT '分类ID',
  `card_key_id` int(10) UNSIGNED DEFAULT NULL COMMENT '卡密ID',
  `gourds_spent` int(11) NOT NULL COMMENT '消耗葫芦数',
  `card_code` varchar(200) DEFAULT '' COMMENT '卡密内容',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '状态 1成功0失败',
  `delivery_status` tinyint(4) NOT NULL DEFAULT '0' COMMENT '发货状态 0待发货 1已发货 2已完成',
  `delivery_info` varchar(500) DEFAULT '' COMMENT '发货信息(快递单号等)',
  `address` varchar(500) DEFAULT '' COMMENT '收货地址快照',
  `phone` varchar(20) DEFAULT '' COMMENT '手机号快照',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='兑换记录表';

--
-- 转存表中的数据 `exchange_records`
--

INSERT INTO `exchange_records` (`id`, `user_id`, `category_id`, `card_key_id`, `gourds_spent`, `card_code`, `status`, `delivery_status`, `delivery_info`, `address`, `phone`, `created_at`) VALUES
(1, 1, 0, NULL, 0, '每日签到+5葫芦', 1, 0, '', '', '', '2026-05-17 22:24:50'),
(2, 2, 0, NULL, 0, '每日签到+5葫芦', 1, 0, '', '', '', '2026-05-17 22:58:43'),
(3, 3, 0, NULL, 0, '每日签到+5葫芦', 1, 0, '', '', '', '2026-05-17 23:17:14'),
(4, 4, 0, NULL, 0, '每日签到+50葫芦', 1, 0, '', '', '', '2026-05-17 23:46:31'),
(5, 4, 0, NULL, 0, '每日签到+50葫芦', 1, 0, '', '', '', '2026-05-18 00:03:52'),
(6, 4, 1, NULL, 1600, '', 1, 2, '111', '蔡徐坤|13931707523|运河区', '13931707523', '2026-05-18 00:34:31'),
(7, 4, 10, NULL, 1111, '', 1, 0, '', '蔡徐坤|13931707523|运河区', '13931707523', '2026-05-18 00:37:18'),
(8, 4, 1, NULL, 1600, '', 1, 0, '', '蔡徐坤|13931707523|运河区', '13931707523', '2026-05-18 23:09:23');

-- --------------------------------------------------------

--
-- 表的结构 `game_config`
--

CREATE TABLE `game_config` (
  `id` int(10) UNSIGNED NOT NULL,
  `config_key` varchar(50) NOT NULL COMMENT '配置键',
  `config_value` varchar(255) NOT NULL COMMENT '配置值',
  `description` varchar(255) DEFAULT '' COMMENT '说明',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏配置表';

--
-- 转存表中的数据 `game_config`
--

INSERT INTO `game_config` (`id`, `config_key`, `config_value`, `description`, `updated_at`) VALUES
(1, 'win_probability', '30', '中奖概率(%)', '2026-05-17 22:22:39'),
(2, 'win_multiplier', '2', '中奖倍数(含本金)', '2026-05-17 22:22:39'),
(3, 'min_bet', '5', '最低押注', '2026-05-17 22:22:39'),
(4, 'max_bet', '300', '最高押注', '2026-05-17 22:22:39'),
(5, 'new_user_gourds', '5000', '新用户赠送葫芦', '2026-05-17 23:17:18'),
(6, 'daily_free_gourds', '50', '每日登录赠送葫芦', '2026-05-17 23:17:18'),
(7, 'bet_options', '5,10,20,50,100,200,300', '押注选项(逗号分隔)', '2026-05-17 22:22:39'),
(15, 'draw_interval', '10', '', '2026-05-17 23:03:11'),
(57, 'card_shop_url', 'https://zgs.chsi.com.cn/', '发卡网址，前台显示购买卡密按钮', '2026-05-18 00:36:32');

-- --------------------------------------------------------

--
-- 表的结构 `game_records`
--

CREATE TABLE `game_records` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL COMMENT '用户ID',
  `bet_amount` int(11) NOT NULL COMMENT '押注葫芦数',
  `choice` tinyint(4) NOT NULL COMMENT '选择位置 1/2/3',
  `k_position` tinyint(4) NOT NULL COMMENT 'K卡位置 1/2/3',
  `result` tinyint(4) NOT NULL COMMENT '结果 1赢0输',
  `win_amount` int(11) NOT NULL DEFAULT '0' COMMENT '赢得葫芦数',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏记录表';

--
-- 转存表中的数据 `game_records`
--

INSERT INTO `game_records` (`id`, `user_id`, `bet_amount`, `choice`, `k_position`, `result`, `win_amount`, `created_at`) VALUES
(1, 1, 10, 1, 2, 0, 0, '2026-05-17 22:24:50'),
(2, 1, 300, 2, 1, 0, 0, '2026-05-17 22:25:01'),
(3, 1, 200, 2, 2, 1, 200, '2026-05-17 22:27:11'),
(4, 1, 200, 1, 1, 1, 200, '2026-05-17 22:27:38'),
(5, 1, 300, 2, 3, 0, 0, '2026-05-17 22:28:37'),
(6, 1, 300, 3, 2, 0, 0, '2026-05-17 22:29:19'),
(7, 1, 200, 2, 3, 0, 0, '2026-05-17 22:29:32'),
(8, 1, 300, 2, 3, 0, 0, '2026-05-17 22:30:54'),
(9, 1, 300, 3, 3, 1, 300, '2026-05-17 22:31:03'),
(10, 1, 200, 3, 3, 1, 200, '2026-05-17 22:32:08'),
(11, 1, 300, 3, 1, 0, 0, '2026-05-17 22:48:03'),
(12, 1, 300, 3, 2, 0, 0, '2026-05-17 22:59:14'),
(13, 2, 10, 1, 2, 0, 0, '2026-05-17 22:59:18'),
(14, 1, 300, 2, 2, 1, 300, '2026-05-17 22:59:26'),
(15, 2, 50, 2, 1, 0, 0, '2026-05-17 22:59:33'),
(16, 2, 10, 1, 3, 0, 0, '2026-05-17 22:59:49'),
(17, 1, 200, 3, 1, 0, 0, '2026-05-17 22:59:58'),
(18, 2, 10, 2, 2, 1, 10, '2026-05-17 23:00:50'),
(19, 2, 50, 2, 2, 1, 50, '2026-05-17 23:01:03'),
(20, 1, 200, 2, 1, 0, 0, '2026-05-17 23:01:17'),
(21, 1, 300, 3, 2, 0, 0, '2026-05-17 23:01:33'),
(22, 2, 300, 2, 3, 0, 0, '2026-05-17 23:01:53'),
(23, 2, 300, 3, 2, 0, 0, '2026-05-17 23:02:04'),
(24, 1, 200, 2, 1, 0, 0, '2026-05-17 23:02:14'),
(25, 2, 300, 2, 2, 1, 300, '2026-05-17 23:02:28'),
(26, 2, 50, 2, 3, 0, 0, '2026-05-17 23:03:16'),
(27, 1, 300, 3, 3, 1, 300, '2026-05-17 23:05:22'),
(28, 3, 50, 2, 1, 0, 0, '2026-05-17 23:17:24'),
(29, 3, 5, 3, 2, 0, 0, '2026-05-17 23:17:56'),
(30, 1, 300, 2, 3, 0, 0, '2026-05-17 23:19:24'),
(31, 1, 300, 3, 3, 1, 300, '2026-05-17 23:19:38'),
(32, 3, 300, 2, 1, 0, 0, '2026-05-17 23:22:03'),
(33, 1, 300, 2, 3, 0, 0, '2026-05-17 23:22:11'),
(34, 3, 300, 3, 1, 0, 0, '2026-05-17 23:22:28'),
(35, 3, 300, 1, 2, 0, 0, '2026-05-17 23:22:53'),
(36, 3, 300, 2, 2, 1, 300, '2026-05-17 23:23:29'),
(37, 3, 300, 2, 1, 0, 0, '2026-05-17 23:23:46'),
(38, 3, 300, 2, 3, 0, 0, '2026-05-17 23:24:11'),
(39, 3, 300, 3, 2, 0, 0, '2026-05-17 23:25:11'),
(40, 3, 300, 3, 1, 0, 0, '2026-05-17 23:25:25'),
(41, 3, 300, 1, 2, 0, 0, '2026-05-17 23:25:43'),
(42, 3, 300, 3, 3, 1, 300, '2026-05-17 23:26:02'),
(43, 3, 300, 1, 3, 0, 0, '2026-05-17 23:26:24'),
(44, 3, 300, 1, 1, 1, 300, '2026-05-17 23:26:50'),
(45, 3, 300, 1, 1, 1, 300, '2026-05-17 23:27:52'),
(46, 3, 300, 1, 2, 0, 0, '2026-05-17 23:27:59'),
(47, 3, 300, 1, 1, 1, 300, '2026-05-17 23:28:11'),
(48, 3, 300, 1, 3, 0, 0, '2026-05-17 23:28:27'),
(49, 3, 300, 1, 2, 0, 0, '2026-05-17 23:28:57'),
(50, 3, 300, 1, 2, 0, 0, '2026-05-17 23:29:15'),
(51, 3, 300, 1, 3, 0, 0, '2026-05-17 23:29:43'),
(52, 3, 300, 2, 3, 0, 0, '2026-05-17 23:30:47'),
(53, 3, 300, 1, 3, 0, 0, '2026-05-17 23:31:17'),
(54, 3, 300, 2, 3, 0, 0, '2026-05-17 23:31:27'),
(55, 3, 300, 3, 3, 1, 300, '2026-05-17 23:32:16'),
(56, 3, 300, 1, 1, 1, 300, '2026-05-17 23:32:34'),
(57, 3, 300, 3, 1, 0, 0, '2026-05-17 23:33:48'),
(58, 3, 300, 3, 1, 0, 0, '2026-05-17 23:34:15'),
(59, 3, 300, 1, 1, 1, 300, '2026-05-17 23:34:24'),
(60, 3, 300, 1, 2, 0, 0, '2026-05-17 23:34:36'),
(61, 3, 300, 1, 1, 1, 300, '2026-05-17 23:34:46'),
(62, 3, 300, 1, 2, 0, 0, '2026-05-17 23:35:08'),
(63, 1, 300, 2, 3, 0, 0, '2026-05-17 23:35:41'),
(64, 1, 300, 2, 1, 0, 0, '2026-05-17 23:35:56'),
(65, 4, 200, 2, 1, 0, 0, '2026-05-17 23:46:36'),
(66, 4, 200, 2, 1, 0, 0, '2026-05-17 23:47:45'),
(67, 4, 300, 3, 3, 1, 300, '2026-05-17 23:47:54'),
(68, 4, 300, 1, 1, 1, 300, '2026-05-17 23:48:03'),
(69, 4, 300, 3, 2, 0, 0, '2026-05-17 23:48:15'),
(70, 4, 300, 3, 3, 1, 300, '2026-05-17 23:58:38'),
(71, 4, 300, 1, 3, 0, 0, '2026-05-18 00:04:29'),
(72, 4, 300, 2, 1, 0, 0, '2026-05-18 23:08:51'),
(73, 4, 300, 2, 2, 1, 300, '2026-05-18 23:09:09'),
(74, 4, 300, 2, 1, 0, 0, '2026-05-18 23:11:26'),
(75, 4, 300, 2, 3, 0, 0, '2026-05-18 23:12:36');

-- --------------------------------------------------------

--
-- 表的结构 `medals`
--

CREATE TABLE `medals` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '勋章名称',
  `description` varchar(500) DEFAULT '' COMMENT '描述',
  `icon` varchar(255) DEFAULT '' COMMENT '图标/emoji',
  `condition_type` varchar(50) NOT NULL COMMENT '条件类型: games_played/games_won/gourds_earned/register_days/exchange_count/custom',
  `condition_value` int(11) NOT NULL DEFAULT '0' COMMENT '条件数值',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '状态 1启用0禁用',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='勋章表';

--
-- 转存表中的数据 `medals`
--

INSERT INTO `medals` (`id`, `name`, `description`, `icon`, `condition_type`, `condition_value`, `status`, `sort_order`, `created_at`) VALUES
(1, '初来乍到', '注册即可获得', '🌱', 'register_days', 0, 1, 1, '2026-05-17 22:22:39'),
(2, '小试牛刀', '累计参与10次游戏', '🎯', 'games_played', 10, 1, 2, '2026-05-17 22:22:39'),
(3, '游戏达人', '累计参与100次游戏', '🏆', 'games_played', 100, 1, 3, '2026-05-17 22:22:39'),
(4, '运气爆棚', '累计押中20次', '🍀', 'games_won', 20, 1, 4, '2026-05-17 22:22:39'),
(5, '葫芦大户', '累计赢得500葫芦', '💰', 'gourds_earned', 500, 1, 5, '2026-05-17 22:22:39'),
(6, '兑换新手', '首次成功兑换', '🎁', 'exchange_count', 1, 1, 6, '2026-05-17 22:22:39'),
(7, '兑换达人', '累计兑换5次', '🛍️', 'exchange_count', 5, 1, 7, '2026-05-17 22:22:39'),
(8, '一周年纪念', '注册满1周年', '🎂', 'register_days', 365, 1, 8, '2026-05-17 22:22:39');

-- --------------------------------------------------------

--
-- 表的结构 `recharge_cards`
--

CREATE TABLE `recharge_cards` (
  `id` int(10) UNSIGNED NOT NULL,
  `card_code` varchar(64) NOT NULL COMMENT '卡密码',
  `gourds_amount` int(10) UNSIGNED NOT NULL DEFAULT '0' COMMENT '面值(葫芦数)',
  `status` tinyint(4) NOT NULL DEFAULT '0' COMMENT '状态 0未使用1已使用',
  `user_id` int(10) UNSIGNED DEFAULT NULL COMMENT '使用用户ID',
  `used_at` datetime DEFAULT NULL COMMENT '使用时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='充值卡密表';

--
-- 转存表中的数据 `recharge_cards`
--

INSERT INTO `recharge_cards` (`id`, `card_code`, `gourds_amount`, `status`, `user_id`, `used_at`, `created_at`) VALUES
(1, 'HLNDMB5RU8WFPZ', 8888, 0, NULL, NULL, '2026-05-17 23:52:55'),
(2, 'HLLVEWM7ZX2SA8', 8888, 0, NULL, NULL, '2026-05-17 23:52:55'),
(3, 'HL2XVEK3AQPU4Y', 8888, 0, NULL, NULL, '2026-05-17 23:52:55'),
(4, 'HLAWL54D9UKY7S', 8888, 0, NULL, NULL, '2026-05-17 23:52:55'),
(5, 'HL5Y3RGLET4PHA', 8888, 0, NULL, NULL, '2026-05-17 23:52:55');

-- --------------------------------------------------------

--
-- 表的结构 `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password_hash` varchar(255) NOT NULL COMMENT '密码hash',
  `nickname` varchar(50) DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) DEFAULT '' COMMENT '头像',
  `address` varchar(500) DEFAULT '' COMMENT '收货地址',
  `gourds` int(11) NOT NULL DEFAULT '0' COMMENT '葫芦余额',
  `total_bet` int(11) NOT NULL DEFAULT '0' COMMENT '总押注',
  `total_win` int(11) NOT NULL DEFAULT '0' COMMENT '总赢得',
  `games_played` int(11) NOT NULL DEFAULT '0' COMMENT '参与次数',
  `games_won` int(11) NOT NULL DEFAULT '0' COMMENT '押中次数',
  `is_admin` tinyint(4) NOT NULL DEFAULT '0' COMMENT '是否管理员 0否1是',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '状态 1正常0禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

--
-- 转存表中的数据 `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `nickname`, `avatar`, `address`, `gourds`, `total_bet`, `total_win`, `games_played`, `games_won`, `is_admin`, `status`, `created_at`, `last_login`) VALUES
(1, 'admin', '$2y$10$fU32GqhXesErX8OIZ4z2ieV6/UkpEz3ooa/pBlBVVTNCPYY46bqx2', '管理员', '', '', 97694, 5910, 1800, 23, 7, 1, 1, '2026-05-17 22:22:39', '2026-05-18 23:03:53'),
(2, 'Asc', '$2y$10$lAGFhFS2Rl/m65BcnqYdeeJPCBJq5QFt/ZHb/FZ7gBceJEnYVMo.6', 'Gffhh', '', '', 6000, 1080, 360, 9, 3, 0, 1, '2026-05-17 22:58:40', '2026-05-17 22:58:40'),
(3, '321', '$2y$10$TEJYq1sRKSp8GoSgEsoMPO87ilvR15M7cB5L.ZQrhMCqYiUXOeWWe', '32', '', '', 6399, 9055, 2700, 32, 9, 0, 1, '2026-05-17 23:16:56', '2026-05-17 23:16:56'),
(4, 'ikun', '$2y$10$ET5zwAuLqY/rF3ii66M7i.sjMifHCn6AIhWbvkVyy9iCkoqWZ2yjm', 'ikun', '', '蔡徐坤|13931707523|运河区', 89, 3100, 1200, 11, 4, 0, 1, '2026-05-17 23:46:19', '2026-05-18 23:07:17');

-- --------------------------------------------------------

--
-- 表的结构 `user_medals`
--

CREATE TABLE `user_medals` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL COMMENT '用户ID',
  `medal_id` int(10) UNSIGNED NOT NULL COMMENT '勋章ID',
  `earned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户勋章表';

--
-- 转存表中的数据 `user_medals`
--

INSERT INTO `user_medals` (`id`, `user_id`, `medal_id`, `earned_at`) VALUES
(1, 1, 1, '2026-05-17 22:24:50'),
(2, 1, 6, '2026-05-17 22:25:01'),
(3, 1, 5, '2026-05-17 22:31:03'),
(4, 1, 2, '2026-05-17 22:32:08'),
(5, 2, 1, '2026-05-17 22:58:40'),
(6, 2, 6, '2026-05-17 22:59:18'),
(7, 3, 1, '2026-05-17 23:16:56'),
(8, 3, 6, '2026-05-17 23:17:24'),
(9, 3, 2, '2026-05-17 23:25:25'),
(10, 3, 5, '2026-05-17 23:26:02'),
(11, 4, 1, '2026-05-17 23:46:19'),
(12, 4, 6, '2026-05-17 23:46:36'),
(13, 4, 5, '2026-05-17 23:48:03'),
(14, 4, 7, '2026-05-18 23:09:23'),
(15, 4, 2, '2026-05-18 23:11:26');

--
-- 转储表的索引
--

--
-- 表的索引 `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `card_categories`
--
ALTER TABLE `card_categories`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `card_keys`
--
ALTER TABLE `card_keys`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_status` (`status`);

--
-- 表的索引 `exchange_records`
--
ALTER TABLE `exchange_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_time` (`created_at`);

--
-- 表的索引 `game_config`
--
ALTER TABLE `game_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_key` (`config_key`);

--
-- 表的索引 `game_records`
--
ALTER TABLE `game_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_time` (`created_at`);

--
-- 表的索引 `medals`
--
ALTER TABLE `medals`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `recharge_cards`
--
ALTER TABLE `recharge_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_card_code` (`card_code`),
  ADD KEY `idx_status` (`status`);

--
-- 表的索引 `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_username` (`username`);

--
-- 表的索引 `user_medals`
--
ALTER TABLE `user_medals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_medal` (`user_id`,`medal_id`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 使用表AUTO_INCREMENT `card_categories`
--
ALTER TABLE `card_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- 使用表AUTO_INCREMENT `card_keys`
--
ALTER TABLE `card_keys`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `exchange_records`
--
ALTER TABLE `exchange_records`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用表AUTO_INCREMENT `game_config`
--
ALTER TABLE `game_config`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- 使用表AUTO_INCREMENT `game_records`
--
ALTER TABLE `game_records`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- 使用表AUTO_INCREMENT `medals`
--
ALTER TABLE `medals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用表AUTO_INCREMENT `recharge_cards`
--
ALTER TABLE `recharge_cards`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- 使用表AUTO_INCREMENT `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用表AUTO_INCREMENT `user_medals`
--
ALTER TABLE `user_medals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
