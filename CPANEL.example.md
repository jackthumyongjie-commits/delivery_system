# cPanel deployment guide (example — no real secrets)

Copy this file to `CPANEL.md` and fill in your own values locally. `CPANEL.md` is gitignored and must not be pushed to GitHub.

## 1. Upload code

- Upload source code and `config/config.example.php` only
- **Do not upload:** `config/config.php`, SQL dumps with real data, zip archives, or proof images in `uploads/`

## 2. Database

Create a database and user in cPanel → MySQL, then create `config/config.php` on the server:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'your_db_name';
const DB_USER = 'your_db_user';
const DB_PASS = 'your_db_password';

const DEFAULT_ADMIN_USERNAME = 'admin';
const DEFAULT_ADMIN_PASSWORD = 'your_strong_password';
```

Sign in after install and **change the admin password immediately**.

## 3. Cron jobs (if the project includes cron)

Use a placeholder URL — never write the real key:

```text
https://your-domain.com/Delivery-System/cron.php?key=YOUR_CRON_SECRET
```

Set `CRON_SECRET` in server `config/config.php` (if supported). After rotating keys, update both cPanel Cron and the config file.

## 4. Post-deploy checklist

Even if you have not pushed to GitHub yet, treat any secret that appeared in local files as potentially exposed. **Rotate immediately** in cPanel:

- Database password
- Admin password
- `CRON_SECRET`, `RECOVERY_KEY` (if used)
