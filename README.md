# Parcel Delivery System

PHP 配送后台：管理员可管理包裹与骑手，骑手可接单、更新状态并上传签收证明。

## 上线前必做

1. 在服务器上**立刻轮换**已经出现在本地文件里的密钥：数据库密码、后台管理员密码。本仓库曾经写死过生产库账号，即使还没 push，也当作已经泄露处理。
2. 复制 `config/config.example.php` 为 `config/config.php`，填入**当前环境**的库名、用户名、密码。
3. 把 `DEFAULT_ADMIN_PASSWORD` 改成强密码。空库首次访问时会创建管理员；**登录后请立刻再改一次密码**。
4. 确认 `config/config.php` 不会被提交（已在 `.gitignore` 中忽略）。

## 本地安装

1. PHP 8+、MySQL/MariaDB、Apache（例如 XAMPP）。
2. 复制配置：

```text
copy config\config.example.php config\config.php
```

3. 编辑 `config/config.php`：

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'your_db_name';
const DB_USER = 'your_db_user';
const DB_PASS = 'your_db_password';

const DEFAULT_ADMIN_USERNAME = 'admin';
const DEFAULT_ADMIN_PASSWORD = 'your_admin_password';
```

4. 导入表结构（可选；应用在空库上也会自动建表）：

```text
sql/database.sql
```

该文件**只有表结构**，不含真实用户、日志或包裹数据。

5. 浏览器打开项目目录，使用你在 `config.php` 里设置的管理员账号登录。

## 部署到 cPanel

详见 `CPANEL.example.md`（占位符版本，可提交）。含真实路径与密钥的 `CPANEL.md` / `上传说明.txt` 请放本地，已被 `.gitignore` 忽略。

1. 上传源代码（不要上传 `config/config.php`、`uploads/` 里的签收图、`.sql` 数据 dump、zip 包）。
2. 在服务器上单独创建 `config/config.php`，填生产库凭据。
3. 在 cPanel 里使用**新的**数据库密码和管理员密码，不要沿用曾经写进源码的旧值。
4. 若以后增加定时任务，Cron URL 写成：

```text
https://your-domain.com/Delivery-System/cron.php?key=YOUR_CRON_SECRET
```

不要把真实 `CRON_SECRET`、`RECOVERY_KEY`、cPanel 账号或服务器路径写进 README / 部署文档。

## 不要提交到 GitHub

- 密码、密钥、Token：数据库、Telegram Bot Token、API Key、SSH 私钥、`.pem` / `.key`
- 真实配置：`.env`、含真实值的 `config/config.php`、cPanel 账号
- 带真实用户、日志、告警的 `.sql` dump（表结构可以放）
- 运行时文件：`*.pid`、`config/installed.lock`、日志、缓存、上传文件
- 压缩包：往往带着完整配置
- 他人版权内容、身份证 / 学号 / 手机号 / 客户名单

## 仓库里可以放

- 源代码、CSS/JS
- `config/config.example.php`（占位符）
- `sql/database.sql`（空表）
- 本说明（不含真实密钥）
