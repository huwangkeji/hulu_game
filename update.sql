-- =============================================
-- 葫芦乐园 - 数据库升级脚本
-- 为已有数据库添加收货地址字段
-- =============================================

-- MySQL 5.7 兼容写法
SET @dbname = DATABASE();
SET @tablename = 'users';
SET @columnname = 'address';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @dbname
      AND TABLE_NAME = @tablename
      AND COLUMN_NAME = @columnname
  ) > 0,
  'SELECT 1',
  'ALTER TABLE users ADD COLUMN address VARCHAR(500) DEFAULT "" COMMENT "收货地址" AFTER avatar'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;
