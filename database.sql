-- =============================================
-- 葫芦游戏系统 数据库建表脚本
-- 环境: MySQL 5.7 / PHP 7.4
-- =============================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------
-- 1. 用户表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL COMMENT '用户名',
  `password_hash` VARCHAR(255) NOT NULL COMMENT '密码hash',
  `nickname` VARCHAR(50) DEFAULT '' COMMENT '昵称',
  `avatar` VARCHAR(255) DEFAULT '' COMMENT '头像',
  `gourds` INT NOT NULL DEFAULT 0 COMMENT '葫芦余额',
  `total_bet` INT NOT NULL DEFAULT 0 COMMENT '总押注',
  `total_win` INT NOT NULL DEFAULT 0 COMMENT '总赢得',
  `games_played` INT NOT NULL DEFAULT 0 COMMENT '参与次数',
  `games_won` INT NOT NULL DEFAULT 0 COMMENT '押中次数',
  `is_admin` TINYINT NOT NULL DEFAULT 0 COMMENT '是否管理员 0否1是',
  `address` VARCHAR(500) DEFAULT '' COMMENT '收货地址',
  `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态 1正常0禁用',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- -------------------------------------------
-- 2. 游戏配置表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `game_config` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `config_key` VARCHAR(50) NOT NULL COMMENT '配置键',
  `config_value` VARCHAR(255) NOT NULL COMMENT '配置值',
  `description` VARCHAR(255) DEFAULT '' COMMENT '说明',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏配置表';

-- -------------------------------------------
-- 3. 游戏记录表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `game_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL COMMENT '用户ID',
  `bet_amount` INT NOT NULL COMMENT '押注葫芦数',
  `choice` TINYINT NOT NULL COMMENT '选择位置 1/2/3',
  `k_position` TINYINT NOT NULL COMMENT 'K卡位置 1/2/3',
  `result` TINYINT NOT NULL COMMENT '结果 1赢0输',
  `win_amount` INT NOT NULL DEFAULT 0 COMMENT '赢得葫芦数',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_time` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏记录表';

-- -------------------------------------------
-- 4. 公告表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL COMMENT '标题',
  `content` TEXT NOT NULL COMMENT '内容',
  `type` VARCHAR(20) NOT NULL DEFAULT 'info' COMMENT '类型 info/warning/success',
  `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态 1显示0隐藏',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公告表';

-- -------------------------------------------
-- 5. 卡密分类表（商品）
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `card_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT '商品名称',
  `description` VARCHAR(500) DEFAULT '' COMMENT '描述',
  `icon` VARCHAR(255) DEFAULT '' COMMENT '图标',
  `gourds_required` INT NOT NULL DEFAULT 0 COMMENT '所需葫芦数',
  `stock` INT NOT NULL DEFAULT 0 COMMENT '库存数量',
  `external_url` VARCHAR(500) DEFAULT '' COMMENT '自定义卡密地址(外链)',
  `need_address` TINYINT NOT NULL DEFAULT 1 COMMENT '是否需要收货地址 1需要0不需要',
  `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态 1上架0下架',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='卡密分类/商品表';

-- -------------------------------------------
-- 6. 卡密表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `card_keys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL COMMENT '分类ID',
  `card_code` VARCHAR(200) NOT NULL COMMENT '卡密内容',
  `status` TINYINT NOT NULL DEFAULT 0 COMMENT '状态 0未使用1已使用',
  `user_id` INT UNSIGNED DEFAULT NULL COMMENT '领取用户ID',
  `claimed_at` DATETIME DEFAULT NULL COMMENT '领取时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='卡密表';

-- -------------------------------------------
-- 7. 兑换记录表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `exchange_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL COMMENT '用户ID',
  `category_id` INT UNSIGNED NOT NULL COMMENT '分类ID',
  `card_key_id` INT UNSIGNED DEFAULT NULL COMMENT '卡密ID',
  `gourds_spent` INT NOT NULL COMMENT '消耗葫芦数',
  `card_code` VARCHAR(200) DEFAULT '' COMMENT '卡密内容',
  `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态 1成功0失败',
  `delivery_status` TINYINT NOT NULL DEFAULT 0 COMMENT '发货状态 0待发货 1已发货 2已完成',
  `delivery_info` VARCHAR(500) DEFAULT '' COMMENT '发货信息(快递单号等)',
  `address` VARCHAR(500) DEFAULT '' COMMENT '收货地址快照',
  `phone` VARCHAR(20) DEFAULT '' COMMENT '手机号快照',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_time` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='兑换记录表';

-- -------------------------------------------
-- 8. 勋章表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `medals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT '勋章名称',
  `description` VARCHAR(500) DEFAULT '' COMMENT '描述',
  `icon` VARCHAR(255) DEFAULT '' COMMENT '图标/emoji',
  `condition_type` VARCHAR(50) NOT NULL COMMENT '条件类型: games_played/games_won/gourds_earned/register_days/exchange_count/custom',
  `condition_value` INT NOT NULL DEFAULT 0 COMMENT '条件数值',
  `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态 1启用0禁用',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='勋章表';

-- -------------------------------------------
-- 9. 用户勋章表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `user_medals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL COMMENT '用户ID',
  `medal_id` INT UNSIGNED NOT NULL COMMENT '勋章ID',
  `earned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_medal` (`user_id`, `medal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户勋章表';

-- -------------------------------------------
-- 10. 充值卡密表
-- -------------------------------------------
CREATE TABLE IF NOT EXISTS `recharge_cards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `card_code` VARCHAR(64) NOT NULL COMMENT '卡密码',
  `gourds_amount` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '面值(葫芦数)',
  `status` TINYINT NOT NULL DEFAULT 0 COMMENT '状态 0未使用1已使用',
  `user_id` INT UNSIGNED DEFAULT NULL COMMENT '使用用户ID',
  `used_at` DATETIME DEFAULT NULL COMMENT '使用时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_card_code` (`card_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='充值卡密表';

-- =============================================
-- 初始数据
-- =============================================

-- 默认管理员 (密码: admin123)
INSERT INTO `users` (`username`, `password_hash`, `nickname`, `gourds`, `is_admin`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '管理员', 99999, 1);

-- 游戏默认配置
INSERT INTO `game_config` (`config_key`, `config_value`, `description`) VALUES
('win_probability', '30', '中奖概率(%)'),
('win_multiplier', '2', '中奖倍数(含本金)'),
('min_bet', '5', '最低押注'),
('max_bet', '300', '最高押注'),
('new_user_gourds', '50', '新用户赠送葫芦'),
('daily_free_gourds', '5', '每日登录赠送葫芦'),
('bet_options', '5,10,20,50,100,200,300', '押注选项(逗号分隔)'),
('draw_interval', '0', '开奖间隔(秒) 0无限制 10~300'),
('card_shop_url', '', '发卡网址，前台显示购买卡密按钮');

-- 示例公告
INSERT INTO `announcements` (`title`, `content`, `type`, `status`, `sort_order`) VALUES
('欢迎来到葫芦乐园', '玩游戏赚葫芦，兑换精美礼品！新用户注册即送50葫芦。', 'success', 1, 1),
('游戏规则说明', '猜K卡：三张卡牌中有一张是K，猜中即可获得对应倍数葫芦奖励！', 'info', 1, 2);

-- 示例卡密商品
INSERT INTO `card_categories` (`name`, `description`, `icon`, `gourds_required`, `stock`, `external_url`, `sort_order`) VALUES
('网易云音乐月卡', '网易云音乐VIP会员月卡', '🎵', 1600, 100, '', 1),
('QQ音乐月卡', 'QQ音乐绿钻会员月卡', '🎶', 1500, 100, '', 2),
('优酷视频月卡', '优酷VIP会员月卡', '📺', 1800, 50, '', 3),
('爱奇艺月卡', '爱奇艺黄金VIP月卡', '🎬', 2000, 50, '', 4),
('B站大会员月卡', '哔哩哔哩大会员月卡', '📱', 2000, 50, '', 5),
('梦江湖游戏礼包', '梦江湖游戏礼包', '🎮', 3000, 30, '', 6),
('电竞鼠标', '游戏电竞鼠标', '🖱️', 19999, 10, '', 7),
('智能手表', '智能运动手表', '⌚', 29999, 5, '', 8),
('蓝牙耳机', '无线蓝牙耳机', '🎧', 59999, 3, '', 9);

-- 示例勋章
INSERT INTO `medals` (`name`, `description`, `icon`, `condition_type`, `condition_value`, `sort_order`) VALUES
('初来乍到', '注册即可获得', '🌱', 'register_days', 0, 1),
('小试牛刀', '累计参与10次游戏', '🎯', 'games_played', 10, 2),
('游戏达人', '累计参与100次游戏', '🏆', 'games_played', 100, 3),
('运气爆棚', '累计押中20次', '🍀', 'games_won', 20, 4),
('葫芦大户', '累计赢得500葫芦', '💰', 'gourds_earned', 500, 5),
('兑换新手', '首次成功兑换', '🎁', 'exchange_count', 1, 6),
('兑换达人', '累计兑换5次', '🛍️', 'exchange_count', 5, 7),
('一周年纪念', '注册满1周年', '🎂', 'register_days', 365, 8);

SET FOREIGN_KEY_CHECKS = 1;
