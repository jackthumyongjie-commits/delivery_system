# cPanel 部署说明（示例，不含真实密钥）

复制本文件为 `CPANEL.md` 后，在**本地**填写你自己的值。`CPANEL.md` 已在 `.gitignore` 中，不要提交到 GitHub。

## 1. 上传代码

- 只上传源代码与 `config/config.example.php`
- **不要**上传：`config/config.php`、带真实数据的 `.sql`、zip 包、`uploads/` 签收图

## 2. 数据库

在 cPanel → MySQL 中创建数据库与用户，然后在服务器上新建 `config/config.php`：

```php
const DB_HOST = 'localhost';
const DB_NAME = 'your_db_name';
const DB_USER = 'your_db_user';
const DB_PASS = 'your_db_password';

const DEFAULT_ADMIN_USERNAME = 'admin';
const DEFAULT_ADMIN_PASSWORD = 'your_strong_password';
```

安装后**立刻**登录并修改管理员密码。

## 3. 定时任务（若项目包含 cron）

Cron URL 使用占位符，不要写真实 key：

```text
https://your-domain.com/Delivery-System/cron.php?key=YOUR_CRON_SECRET
```

在服务器 `config/config.php` 中设置 `CRON_SECRET`（若应用支持）。轮换密钥后同步更新 cPanel Cron 与配置文件。

## 4. 上线后必做

即使尚未 push 到 GitHub，只要密钥曾出现在本地文件中，就视为可能泄露，请在 cPanel 中**立即轮换**：

- 数据库密码
- 后台管理员密码
- `CRON_SECRET`、`RECOVERY_KEY`（若使用）
