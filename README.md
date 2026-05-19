# 🍈 葫芦乐园

**一款基于猜K卡玩法的互动游戏兑换平台**

> 玩游戏赚葫芦，兑换精美礼品！

开发单位：**沧州虎王科技**

---

## 📖 项目简介

葫芦乐园是一个轻量级的在线游戏兑换系统。用户通过「猜K卡」游戏赢取虚拟货币「葫芦」，再在兑换商城用葫芦兑换各类商品。系统包含完整的前台交互和后台管理功能，采用纯原生 PHP 开发，无框架依赖，部署简单，运行高效。

**核心玩法**：三张卡牌中隐藏一张 K，猜中位置即可获得倍数奖励的葫芦。

---

## 🛠️ 技术栈

| 组件 | 技术 | 版本 |
|------|------|------|
| 后端语言 | PHP | 7.4+ |
| 数据库 | MySQL | 5.7+ |
| Web 服务器 | Nginx | - |
| 字符集 | UTF-8 (utf8mb4) | - |
| 依赖 | 无框架、无Composer | 纯原生 |

---

## 📁 项目结构

```
├── admin/                      # 后台管理模块
│   ├── index.php               # 仪表盘（数据总览）
│   ├── users.php               # 用户管理（搜索、禁用/启用、调整葫芦）
│   ├── game_config.php         # 游戏设置（概率、倍数、押注、间隔、签到等）
│   ├── announcements.php       # 公告管理（增删改查、类型、排序）
│   ├── cards.php               # 卡密管理（商品管理+充值卡密管理）
│   ├── exchanges.php           # 兑换管理（发货、标记完成）
│   └── records.php             # 游戏记录 & 兑换记录（按用户搜索）
│
├── api/                        # 前台 API 接口
│   ├── game.php                # 游戏接口（下注开奖、历史记录、每日签到）
│   ├── exchange.php            # 兑换接口（商品列表、兑换、我的记录、勋章）
│   ├── user.php                # 用户接口（登录、注册、资料、地址、密码）
│   └── recharge.php            # 充值接口（卡密充值葫芦）
│
├── assets/                     # 静态资源
│   ├── css/style.css           # 全局样式（CSS变量主题、响应式布局）
│   └── js/app.js               # 全局JS（App请求封装、Game逻辑、Exchange逻辑）
│
├── includes/                   # 公共核心模块
│   ├── config.php              # 站点配置（数据库连接、常量定义）
│   ├── db.php                  # 数据库封装（PDO单例、fetchOne/fetchAll/execute）
│   ├── functions.php           # 公共函数（JSON响应、配置读写、勋章检查、分页、CSRF）
│   ├── auth.php                # 认证系统（登录/注册/Session/权限检查）
│   ├── header.php              # 前台公共头部（导航栏、用户信息栏、公告栏）
│   ├── footer.php              # 前台公共尾部
│   └── installed.lock          # 安装锁定标记
│
├── uploads/                    # 上传文件目录
│
├── index.php                   # 前台首页 - 游戏大厅（猜K卡）
├── exchange.php                # 前台 - 兑换商城
├── medals.php                  # 前台 - 我的勋章
├── records.php                 # 前台 - 游戏记录
├── user.php                    # 前台 - 个人中心
├── login.php                   # 前台 - 登录
├── register.php                # 前台 - 注册
├── logout.php                  # 退出登录
│
├── database.sql                # 数据库建表脚本（含初始数据）
├── update.sql                  # 增量更新脚本
├── upgrade.php                 # 自动升级脚本（字段检测与ALTER TABLE）
├── install.php                 # 安装向导（数据库配置、建表、管理员初始化）
├── nginx.conf                  # Nginx 配置参考
└── README.md                   # 本文件
```

---

## 🎮 功能清单

### 前台功能

| 功能 | 页面 | 说明 |
|------|------|------|
| 用户注册/登录 | `login.php` / `register.php` | 用户名+密码，新用户注册送葫芦 |
| 猜K卡游戏 | `index.php` | 三选一猜K卡，押注→开奖，支持开奖间隔控制 |
| 每日签到 | `index.php` | 每日登录领葫芦，后台可设金额或关闭 |
| 兑换商城 | `exchange.php` | 浏览商品、查看库存、葫芦兑换 |
| 兑换记录 | `exchange.php` | 查看个人兑换历史及发货状态 |
| 卡密充值 | `user.php` | 输入充值卡密，葫芦即时到账 |
| 我的勋章 | `medals.php` | 查看全部勋章及达成条件，已获/未获状态 |
| 游戏记录 | `records.php` | 个人游戏历史、统计数据（参与/押中/押注/赢得） |
| 个人中心 | `user.php` | 修改昵称、修改密码、收货地址管理、跳转后台 |
| 公告展示 | 全局头部 | 滚动公告栏，支持信息/成功/警告三种类型 |

### 后台功能

| 功能 | 页面 | 说明 |
|------|------|------|
| 仪表盘 | `admin/index.php` | 总用户、总游戏、总押注、总派奖、系统抽水、总兑换 |
| 用户管理 | `admin/users.php` | 搜索用户、禁用/启用、增加/减少葫芦余额 |
| 游戏设置 | `admin/game_config.php` | 中奖概率、倍数、押注范围、押注选项、开奖间隔、新用户赠送、签到赠送、发卡网址、返奖率分析 |
| 公告管理 | `admin/announcements.php` | 增删改查、类型(info/success/warning)、显示/隐藏、排序 |
| 商品管理 | `admin/cards.php` | 商品名称/图标/描述/价格/库存/上下架/排序 |
| 充值卡密 | `admin/cards.php` | 生成卡密（自定义面值/数量/前缀）、列表管理、导出纯卡密 |
| 兑换管理 | `admin/exchanges.php` | 查看兑换订单、填写发货信息、标记完成、按状态筛选 |
| 游戏记录 | `admin/records.php` | 全部游戏/兑换记录、按用户搜索、分页浏览 |

---

## 🗄️ 数据库设计

### 数据表结构（共 10 张表）

#### 1. `users` — 用户表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 用户ID |
| username | VARCHAR(50) UK | 用户名（唯一） |
| password_hash | VARCHAR(255) | 密码hash（bcrypt） |
| nickname | VARCHAR(50) | 昵称 |
| avatar | VARCHAR(255) | 头像 |
| gourds | INT | 葫芦余额（默认0） |
| total_bet | INT | 总押注数 |
| total_win | INT | 总赢得数 |
| games_played | INT | 参与次数 |
| games_won | INT | 押中次数 |
| is_admin | TINYINT | 是否管理员 0否1是 |
| address | VARCHAR(500) | 收货地址（格式：姓名\|电话\|详细地址） |
| status | TINYINT | 状态 1正常0禁用 |
| created_at | DATETIME | 注册时间 |
| last_login | DATETIME | 最后登录 |

#### 2. `game_config` — 游戏配置表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 配置ID |
| config_key | VARCHAR(50) UK | 配置键（唯一） |
| config_value | VARCHAR(255) | 配置值 |
| description | VARCHAR(255) | 说明 |
| updated_at | DATETIME | 更新时间 |

**预置配置项**：

| config_key | 默认值 | 说明 |
|------------|--------|------|
| win_probability | 30 | 中奖概率(%) |
| win_multiplier | 2 | 中奖倍数(含本金) |
| min_bet | 5 | 最低押注 |
| max_bet | 300 | 最高押注 |
| bet_options | 5,10,20,50,100,200,300 | 押注选项 |
| draw_interval | 0 | 开奖间隔(秒)，0=无限制 |
| new_user_gourds | 50 | 新用户赠送葫芦 |
| daily_free_gourds | 5 | 每日签到赠送(0=关闭) |
| card_shop_url | (空) | 发卡网址，前台显示购买入口 |

#### 3. `game_records` — 游戏记录表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 记录ID |
| user_id | INT UNSIGNED | 用户ID |
| bet_amount | INT | 押注葫芦数 |
| choice | TINYINT | 选择位置 1/2/3 |
| k_position | TINYINT | K卡位置 1/2/3 |
| result | TINYINT | 结果 1赢0输 |
| win_amount | INT | 赢得葫芦数 |
| created_at | DATETIME | 创建时间 |

#### 4. `announcements` — 公告表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 公告ID |
| title | VARCHAR(200) | 标题 |
| content | TEXT | 内容 |
| type | VARCHAR(20) | 类型：info/warning/success |
| status | TINYINT | 状态 1显示0隐藏 |
| sort_order | INT | 排序（越大越靠前） |
| created_at | DATETIME | 创建时间 |
| updated_at | DATETIME | 更新时间 |

#### 5. `card_categories` — 商品分类表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 商品ID |
| name | VARCHAR(100) | 商品名称 |
| description | VARCHAR(500) | 描述 |
| icon | VARCHAR(255) | 图标(emoji) |
| gourds_required | INT | 所需葫芦数 |
| stock | INT | 库存数量 |
| status | TINYINT | 状态 1上架0下架 |
| sort_order | INT | 排序 |
| created_at | DATETIME | 创建时间 |

#### 6. `card_keys` — 卡密表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 卡密ID |
| category_id | INT UNSIGNED | 分类ID |
| card_code | VARCHAR(200) | 卡密内容 |
| status | TINYINT | 状态 0未使用1已使用 |
| user_id | INT UNSIGNED | 领取用户ID |
| claimed_at | DATETIME | 领取时间 |
| created_at | DATETIME | 创建时间 |

#### 7. `exchange_records` — 兑换记录表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 记录ID |
| user_id | INT UNSIGNED | 用户ID |
| category_id | INT UNSIGNED | 商品ID（0=签到记录） |
| gourds_spent | INT | 消耗葫芦数 |
| status | TINYINT | 状态 1成功0失败 |
| delivery_status | TINYINT | 发货状态 0待发货 1已发货 2已完成 |
| delivery_info | VARCHAR(500) | 发货信息（快递单号等） |
| address | VARCHAR(500) | 收货地址快照 |
| phone | VARCHAR(20) | 手机号快照 |
| created_at | DATETIME | 创建时间 |

#### 8. `medals` — 勋章表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 勋章ID |
| name | VARCHAR(100) | 勋章名称 |
| description | VARCHAR(500) | 描述 |
| icon | VARCHAR(255) | 图标(emoji) |
| condition_type | VARCHAR(50) | 条件类型 |
| condition_value | INT | 条件数值 |
| status | TINYINT | 状态 1启用0禁用 |
| sort_order | INT | 排序 |

**勋章条件类型**：

| condition_type | 说明 | condition_value含义 |
|----------------|------|---------------------|
| games_played | 参与游戏次数 | 次数阈值 |
| games_won | 押中次数 | 次数阈值 |
| gourds_earned | 赢得葫芦总数 | 葫芦数阈值 |
| exchange_count | 兑换次数 | 次数阈值 |
| register_days | 注册天数 | 天数（0=注册即得） |
| custom | 特殊条件 | 手动颁发 |

#### 9. `user_medals` — 用户勋章表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 记录ID |
| user_id | INT UNSIGNED | 用户ID |
| medal_id | INT UNSIGNED | 勋章ID |
| earned_at | DATETIME | 获得时间 |

**唯一约束**：`(user_id, medal_id)`

#### 10. `recharge_cards` — 充值卡密表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT UNSIGNED PK | 卡密ID |
| card_code | VARCHAR(64) UK | 卡密码（唯一） |
| gourds_amount | INT UNSIGNED | 面值(葫芦数) |
| status | TINYINT | 状态 0未使用1已使用 |
| user_id | INT UNSIGNED | 使用用户ID |
| used_at | DATETIME | 使用时间 |
| created_at | DATETIME | 创建时间 |

---

### 表关系图

```
users ──1:N── game_records
  │
  ├──1:N── exchange_records ──N:1── card_categories
  │
  ├──1:N── user_medals ──N:1── medals
  │
  └──1:N── recharge_cards

card_categories ──1:N── card_keys

game_config (独立配置表)
announcements  (独立公告表)
```

---

## 🚀 安装部署

### 环境要求

- PHP 7.4+（需开启 PDO_mysql、session、json 扩展）
- MySQL 5.7+
- Nginx / Apache

### 安装步骤

1. **克隆/上传项目**到 Web 目录

2. **访问安装向导**

   浏览器打开 `http://你的域名/install.php`，按提示填写：
   - 数据库主机、端口、库名、用户名、密码
   - 管理员用户名和密码

3. **安装完成**

   安装成功后系统自动生成 `includes/config.php` 和 `includes/installed.lock`。
   **请删除 `install.php`** 以确保安全。

4. **Nginx 配置参考**

   项目根目录下提供了 `nginx.conf` 参考配置，核心规则：

   ```nginx
   server {
       listen 80;
       server_name your-domain.com;
       root /path/to/hulu;
       index index.php;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ \.php$ {
           fastcgi_pass 127.0.0.1:9000;
           fastcgi_index index.php;
           fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
           include fastcgi_params;
       }
   }
   ```

### 版本升级

访问 `upgrade.php` 可自动检测并执行数据库结构升级（新增字段等）。

---

## 🔐 安全设计

- **密码**：bcrypt 哈希存储（`password_hash` / `password_verify`）
- **SQL注入**：全局使用 PDO 预处理语句，禁止拼接SQL
- **XSS防护**：输出统一使用 `e()` 函数（`htmlspecialchars`）
- **Session**：登录状态有效期 7200 秒，超时自动失效
- **权限**：后台页面统一 `requireAdmin()` 检查，非管理员显示 403
- **并发**：关键操作（下注、兑换、充值）使用 `FOR UPDATE` 行锁 + 事务
- **CSRF**：内置 Token 生成/验证函数
- **安装锁**：安装完成后生成 `installed.lock`，防止重复安装

---

## 🎨 主题系统

系统采用 CSS 自定义属性（CSS Variables）实现主题切换，当前为白色主题：

```css
:root {
    --primary: #4F6EF7;
    --bg-dark: #F5F7FA;
    --bg-card: #FFFFFF;
    --text-primary: #1A1A2E;
    --gold: #FFB800;
    --success: #2ECC71;
    --danger: #E74C3C;
    --warning: #F39C12;
    --border: #E4E7EF;
}
```

---

## 📊 核心业务流程

### 猜K卡游戏流程

```
用户选择押注金额 → 选择卡牌位置(#1/#2/#3) → 确认下注
    ↓
系统根据概率判定输赢（mt_rand + win_probability）
    ↓
中奖 → K在玩家选择位置 → 赢得 = 押注 × 倍数 - 本金
未中 → K在另外两个位置随机 → 扣除押注
    ↓
更新用户葫芦余额 + 统计数据 + 写入game_records
    ↓
检查勋章达成条件 → 自动颁发
```

### 兑换发货流程

```
前台用户兑换商品 → 扣减葫芦 + 扣减库存 → 写入exchange_records(delivery_status=0)
    ↓
后台兑换管理 → 查看待发货订单 → 填写快递信息 → 发货(delivery_status=1)
    ↓
前台用户查看 → 看到发货信息 → 确认收货/后台标记完成(delivery_status=2)
```

### 充值卡密流程

```
后台生成充值卡密（自定义面值/数量/前缀） → 批量生成存入recharge_cards
    ↓
前台用户输入卡密 → 验证有效性 → 标记已使用 → 葫芦到账
    ↓
后台可导出卡密（纯卡密格式，每行一个）
```

---

## 📌 开发备注

- **纯原生开发**：无 Composer 依赖、无框架、无 URL 重写（`?action=xxx` 风格路由）
- **数据库封装**：`includes/db.php` 自定义 PDO 单例，提供 `fetchOne()`、`fetchAll()`、`execute()` 方法
- **前后端交互**：前台通过 `App.request()` JS 封装发起 AJAX 请求，后台 PHP 返回统一 JSON 格式 `{code, msg, data}`
- **地址格式**：收货地址以 `姓名|电话|详细地址` 管道符分隔存储于 `users.address` 字段
- **兼容性设计**：数据库新增字段采用 try/catch PDOException 降级模式，确保未升级数据库也能正常运行
- **默认管理员**：用户名 `admin`，密码 `admin123`（安装时可自定义）

---

## 📄 许可证

© 2025 沧州虎王科技 版权所有
