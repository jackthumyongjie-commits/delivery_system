# Parcel Delivery System

![License: MIT](assets/img/license-mit.svg)
![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)

A PHP delivery management platform for admins and riders. Admins manage parcels and riders; riders claim jobs, update status, upload proof of delivery, and share live location on a map.

## Features

- **Admin dashboard** — fleet stats, live rider map, parcel CRUD, rider directory, reports, activity logs
- **Rider portal** — available parcels, delivery workflow, GPS tracking, delivery history
- **i18n** — English, Simplified Chinese, Traditional Chinese (see `I18N_README.md`)
- **Security** — credentials live in gitignored `config/config.php`; schema-only SQL

## Screenshots

### Dashboard
![Dispatch Overview](docs/screenshots/dashboard.png)

### Parcels
![Parcel Management](docs/screenshots/parcels.png)

### Riders
![Rider Directory](docs/screenshots/riders.png)

### Reports
![Reports](docs/screenshots/reports.png)

### Activity Logs
![Activity Logs](docs/screenshots/activity-logs.png)

## Before going live

1. **Rotate secrets immediately** if they ever appeared in local files: database password, admin password, and any cron/recovery keys — treat them as compromised even before pushing to GitHub.
2. Copy `config/config.example.php` to `config/config.php` and fill in **your environment** credentials.
3. Set `DEFAULT_ADMIN_PASSWORD` to a strong password. On first run against an empty database, an admin account is created — **change the password again after first login**.
4. Confirm `config/config.php` is not committed (listed in `.gitignore`).

## Local setup

1. Requirements: PHP 8+, MySQL/MariaDB, Apache (e.g. XAMPP).
2. Copy config:

```text
copy config\config.example.php config\config.php
```

3. Edit `config/config.php`:

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'your_db_name';
const DB_USER = 'your_db_user';
const DB_PASS = 'your_db_password';

const DEFAULT_ADMIN_USERNAME = 'admin';
const DEFAULT_ADMIN_PASSWORD = 'your_admin_password';
```

4. Import schema (optional — the app can create tables on first visit):

```text
sql/database.sql
```

This file contains **schema only** — no real users, logs, or parcel data.

5. Open the project in your browser and sign in with the admin credentials from `config.php`.

## Deploy to cPanel

See `CPANEL.example.md` (placeholder version, safe to commit). Keep real paths and keys in local `CPANEL.md` / `上传说明.txt` — both are gitignored.

1. Upload source code only (not `config/config.php`, proof images in `uploads/`, data dumps, or zip archives).
2. Create `config/config.php` on the server with production database credentials.
3. Use **new** database and admin passwords on cPanel — do not reuse values that were ever written into source files.
4. If you add scheduled tasks, use a placeholder cron URL:

```text
https://your-domain.com/Delivery-System/cron.php?key=YOUR_CRON_SECRET
```

Never put real `CRON_SECRET`, `RECOVERY_KEY`, cPanel accounts, or server paths in README or deployment docs.

## Do not commit to GitHub

- Passwords, keys, tokens: database, Telegram Bot Token, API keys, SSH private keys, `.pem` / `.key`
- Real config: `.env`, `config/config.php` with real values, cPanel accounts
- SQL dumps with real users, logs, or alerts (schema-only files are fine)
- Runtime files: `*.pid`, `config/installed.lock`, logs, cache, uploaded files
- Zip archives (often contain full production config)
- Others’ copyrighted content, ID numbers, student IDs, phone numbers, customer lists

## Safe to commit

- Source code, CSS/JS
- `config/config.example.php` (placeholders)
- `sql/database.sql` (empty schema)
- `LICENSE`, license badge, and this README (no real secrets)

## License

This project is licensed under the [MIT License](LICENSE).
