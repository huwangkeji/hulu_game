<?php
/**
 * 数据库升级脚本
 * 访问此文件自动添加缺少的字段
 */
require_once __DIR__ . '/includes/config.php';

echo '<h3>数据库升级</h3><pre>';

try {
    // 检查 address 字段是否存在
    $hasAddress = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'address'",
        [DB_NAME]
    )['cnt'];

    if ($hasAddress == 0) {
        db()->execute("ALTER TABLE users ADD COLUMN address VARCHAR(500) DEFAULT '' COMMENT '收货地址' AFTER avatar");
        echo "✅ 已添加 users.address 字段\n";
    } else {
        echo "✅ users.address 字段已存在\n";
    }

    // 检查 recharge_cards 表是否存在
    $hasRechargeTable = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'recharge_cards'",
        [DB_NAME]
    )['cnt'];

    if ($hasRechargeTable == 0) {
        db()->execute("CREATE TABLE IF NOT EXISTS `recharge_cards` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='充值卡密表'");
        echo "✅ 已创建 recharge_cards 充值卡密表\n";
    } else {
        echo "✅ recharge_cards 表已存在\n";
    }

    // 检查 draw_interval 配置是否存在
    $hasDrawInterval = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM game_config WHERE config_key = 'draw_interval'"
    )['cnt'];

    if ($hasDrawInterval == 0) {
        db()->execute(
            "INSERT INTO game_config (config_key, config_value, description) VALUES ('draw_interval', '0', '开奖间隔(秒) 0无限制 10~300')"
        );
        echo "✅ 已添加 draw_interval 游戏配置\n";
    } else {
        echo "✅ draw_interval 配置已存在\n";
    }

    // 检查 card_shop_url 配置是否存在
    $hasCardShopUrl = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM game_config WHERE config_key = 'card_shop_url'"
    )['cnt'];

    if ($hasCardShopUrl == 0) {
        db()->execute(
            "INSERT INTO game_config (config_key, config_value, description) VALUES ('card_shop_url', '', '发卡网址，前台显示购买卡密按钮')"
        );
        echo "✅ 已添加 card_shop_url 游戏配置\n";
    } else {
        echo "✅ card_shop_url 配置已存在\n";
    }

    // 检查 card_categories.stock 字段
    $hasStock = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'card_categories' AND COLUMN_NAME = 'stock'",
        [DB_NAME]
    )['cnt'];

    if ($hasStock == 0) {
        db()->execute("ALTER TABLE card_categories ADD COLUMN stock INT NOT NULL DEFAULT 0 COMMENT '库存数量' AFTER gourds_required");
        echo "✅ 已添加 card_categories.stock 字段\n";
    } else {
        echo "✅ card_categories.stock 字段已存在\n";
    }

    // 检查 card_categories.need_address 字段
    $hasNeedAddress = db()->fetchOne(
        "SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'card_categories' AND COLUMN_NAME = 'need_address'",
        [DB_NAME]
    )['cnt'];

    if ($hasNeedAddress == 0) {
        db()->execute("ALTER TABLE card_categories ADD COLUMN need_address TINYINT NOT NULL DEFAULT 1 COMMENT '是否需要收货地址 1需要0不需要' AFTER external_url");
        echo "✅ 已添加 card_categories.need_address 字段\n";
    } else {
        echo "✅ card_categories.need_address 字段已存在\n";
    }

    // 检查 exchange_records 发货相关字段
    $fieldsToAdd = [
        'delivery_status' => "ALTER TABLE exchange_records ADD COLUMN delivery_status TINYINT NOT NULL DEFAULT 0 COMMENT '发货状态 0待发货 1已发货 2已完成' AFTER status",
        'delivery_info' => "ALTER TABLE exchange_records ADD COLUMN delivery_info VARCHAR(500) DEFAULT '' COMMENT '发货信息(快递单号等)' AFTER delivery_status",
        'address' => "ALTER TABLE exchange_records ADD COLUMN address VARCHAR(500) DEFAULT '' COMMENT '收货地址快照' AFTER delivery_info",
        'phone' => "ALTER TABLE exchange_records ADD COLUMN phone VARCHAR(20) DEFAULT '' COMMENT '手机号快照' AFTER address"
    ];

    foreach ($fieldsToAdd as $field => $sql) {
        $hasField = db()->fetchOne(
            "SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'exchange_records' AND COLUMN_NAME = ?",
            [DB_NAME, $field]
        )['cnt'];

        if ($hasField == 0) {
            db()->execute($sql);
            echo "✅ 已添加 exchange_records.{$field} 字段\n";
        } else {
            echo "✅ exchange_records.{$field} 字段已存在\n";
        }
    }

    echo "\n升级完成，请删除此文件。\n";
} catch (Exception $e) {
    echo "❌ 升级失败: " . $e->getMessage() . "\n";
}

echo '</pre>';
