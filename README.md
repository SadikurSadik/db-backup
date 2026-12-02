# DB Backup

A small web app that backs up MySQL and MariaDB databases on a schedule to S3-compatible storage — DigitalOcean Spaces, AWS S3, Cloudflare R2, Backblaze B2 or MinIO — and deletes old copies automatically.

## Features

- **Backup plans** — one database per plan, with its own schedule, storage, folder and file format.
- **Schedules** — presets (every hour, every 6 or 12 hours, daily at 21:00, 22:00, 00:00, 01:00, 02:00) or any cron expression. All times are UTC.
- **File formats** — `.sql` (plain), `.sql.gz` (gzip) or `.sql.zst` (Zstandard, smaller and faster).
- **Retention** — keep the last _N_ successful backups; older files are deleted from storage after each successful run. At least one backup is always kept.
- **Integrity checks** — every dump is checked before upload (not empty, archive is valid), a SHA-256 checksum is recorded and the uploaded size is compared.
- **Skipping tables** — leave tables out completely, or keep their structure and skip only their rows (for `sessions`, `cache`, `jobs`, logs…).
- **Run now and download** — start a backup by hand and download any stored backup through a link that expires after 15 minutes.
- **Security** — database passwords and storage keys are stored encrypted with `APP_KEY`; public sign-up is disabled; secrets are masked in error messages.

## How it works

```
cron (every minute) ──► backups:dispatch-due ──► RunBackup job (queue "backups")
                                                     │
                                                     ▼
            mysqldump ──► temp file ──► check ──► upload to S3 ──► prune old backups
```

1. `php artisan schedule:run` runs `backups:dispatch-due` every minute. It queues a `RunBackup` job for each active plan that is due and has no backup already queued or running.
2. The queue worker runs the job: it dumps the database with `mysqldump` (or MariaDB's `mariadb-dump`) into `storage/app/private/backup-tmp`, compresses it, checks it and uploads it.
3. After a successful upload, backups beyond the plan's "keep last" number are deleted from storage. The temporary file is always removed.

## Requirements

- PHP 8.3+ with `pdo_sqlite` (and `pdo_mysql` to list databases on a server)
- Composer and Node.js (current LTS)
- `mysqldump` or `mariadb-dump` on the PATH, plus `gzip` and `zstd`
    - "Skip data for these tables" needs a dump tool with `--ignore-table-data` (MariaDB's dump tool). The form tells you if yours doesn't support it.
- Free disk space for the largest backup (the runner requires 1.5× the database size)

The app keeps its own data in SQLite (`database/database.sqlite`). The databases you back up can be on any reachable MySQL or MariaDB server.

## Local development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # creates test@example.com / password
php artisan db:seed --class=DemoSeeder   # optional sample plans and history
composer run dev                    # app, queue worker, logs and Vite
```

Create a real login with:

```bash
php artisan users:create
```

### Tests and code style

```bash
php artisan test --compact
vendor/bin/pint --dirty
npx vp check
npx tsc --noEmit
```

## Production setup (first time)

The steps below assume an Ubuntu server with nginx, PHP-FPM 8.5 and Supervisor, the app in `/var/www/db-backup`, a `deploy` user that owns the code and the `www-data` web group. Replace `backup.example.com` with your own domain, and adjust paths and the PHP version to match your server.

1. **Clone and install**

    ```bash
    sudo -u deploy git clone https://github.com/SadikurSadik/db-backup.git /var/www/db-backup
    cd /var/www/db-backup
    sudo -u deploy composer install --no-dev --optimize-autoloader
    sudo -u deploy cp .env.example .env
    ```

2. **Configure `.env`**

    ```dotenv
    APP_NAME="DB Backup"
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://backup.example.com
    APP_TIMEZONE=UTC

    LOG_STACK=daily
    LOG_DAILY_DAYS=14

    DB_CONNECTION=sqlite
    QUEUE_CONNECTION=database
    DB_QUEUE_RETRY_AFTER=3700     # must be longer than BACKUP_TIMEOUT
    SESSION_SECURE_COOKIE=true
    ```

    Then:

    ```bash
    sudo -u deploy php8.5 artisan key:generate
    sudo -u deploy touch database/database.sqlite
    sudo -u deploy php8.5 artisan migrate --force
    sudo -u deploy bash -c 'npm ci && npm run build'
    sudo -u deploy php8.5 artisan optimize
    chown -R deploy:www-data storage bootstrap/cache database
    chmod -R ug+rwX storage bootstrap/cache database
    ```

    > **Keep `APP_KEY` safe.** Stored database passwords and storage keys are encrypted with it. If it changes, they can't be read and must be entered again.

3. **Queue worker** — `/etc/supervisor/conf.d/db-backup-worker.conf`

    ```ini
    [program:db-backup-worker]
    command=/usr/bin/php8.5 /var/www/db-backup/artisan queue:work database --queue=backups,default --sleep=5 --tries=1 --timeout=3700 --max-time=86400
    directory=/var/www/db-backup
    user=www-data
    umask=002
    autostart=true
    autorestart=true
    stopasgroup=true
    killasgroup=true
    stopwaitsecs=120
    redirect_stderr=true
    stdout_logfile=/var/www/db-backup/storage/logs/worker.log
    stdout_logfile_maxbytes=10MB
    stdout_logfile_backups=3
    ```

    ```bash
    supervisorctl reread && supervisorctl update
    ```

4. **Scheduler** — `/etc/cron.d/db-backup`

    ```cron
    * * * * * www-data cd /var/www/db-backup && umask 002 && php8.5 artisan schedule:run >> /dev/null 2>&1
    ```

5. **nginx and HTTPS** — point the site root at `/var/www/db-backup/public` (standard Laravel config with PHP-FPM), then:

    ```bash
    certbot --nginx -d backup.example.com --redirect
    ```

6. **Create your login** (sign-up is disabled):

    ```bash
    sudo -u deploy php8.5 artisan users:create
    ```

    Running it again with an existing email resets that user's password.

## Deploying updates

Push to `main`, then on the server run:

```bash
/var/www/db-backup/deploy.sh            # or: deploy.sh <branch>
```

The script puts the app in maintenance mode, pulls the branch, runs `composer install`, builds the assets, migrates, rebuilds the caches, fixes permissions, reloads PHP-FPM, restarts the worker and brings the app back up. A backup that is running is allowed to finish before the worker restarts.

If a step fails, the app stays in maintenance mode and the script prints how to bring it back (`php8.5 artisan up`).

Paths and binaries can be overridden: `APP_DIR`, `APP_USER`, `WEB_GROUP`, `PHP`, `PHP_FPM_SERVICE`, `WORKER`.

## Using the app

1. **Database servers** — add the MySQL/MariaDB server. Use a dedicated user that only needs `SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT, PROCESS`:

    ```sql
    CREATE USER 'backup'@'localhost' IDENTIFIED BY '…';
    GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT, PROCESS ON *.* TO 'backup'@'localhost';
    ```

    For databases on the same server, use host `127.0.0.1`. Click **Test connection** to check it.

2. **Storage** — add the bucket. For DigitalOcean Spaces choose the provider and region, then paste a Spaces access key (API → Spaces Keys), ideally limited to that bucket. Click **Test upload**.

3. **Backup plans** — choose the server and database, storage and folder, file format, schedule and how many backups to keep. Use **Run now** to check the plan works.

Files are stored as:

```
<storage folder>/<plan folder or database name>/<database>_<YYYY-MM-DD_HHMMSS>.<sql|sql.gz|sql.zst>
```

### Restoring a backup

Download the file from the plan page, then:

```bash
gunzip -c shop_2026-12-02_020000.sql.gz | mysql -u root -p shop       # .sql.gz
zstd -dc shop_2026-12-02_020000.sql.zst | mysql -u root -p shop       # .sql.zst
mysql -u root -p shop < shop_2026-12-02_020000.sql                    # .sql
```

Create the target database first if it doesn't exist. Tables listed under "Tables to skip" are not in the file at all; tables under "Tables to skip data for" are restored empty.

## Configuration

Optional settings in `.env` (see `config/backup.php`):

| Variable                       | Default                          | Meaning                                                                          |
| ------------------------------ | -------------------------------- | -------------------------------------------------------------------------------- |
| `BACKUP_TIMEOUT`               | `3600`                           | Longest a single backup may run, in seconds. Keep `DB_QUEUE_RETRY_AFTER` higher. |
| `BACKUP_QUEUE`                 | `backups`                        | Queue the backup jobs go to.                                                     |
| `BACKUP_DUMP_BINARY_PATH`      | _(PATH)_                         | Folder containing `mysqldump`, with a trailing slash.                            |
| `BACKUP_TEMPORARY_DIRECTORY`   | `storage/app/private/backup-tmp` | Where dumps are written before upload.                                           |
| `BACKUP_DOWNLOAD_LINK_MINUTES` | `15`                             | How long a download link stays valid.                                            |

## Troubleshooting

| Problem                      | Where to look                                                                               |
| ---------------------------- | ------------------------------------------------------------------------------------------- |
| A backup failed              | The plan page shows the error for each run.                                                 |
| Backups never start          | `supervisorctl status db-backup-worker`, `/etc/cron.d/db-backup`, `storage/logs/worker.log` |
| App errors                   | `storage/logs/laravel-YYYY-MM-DD.log`                                                       |
| "Not enough free disk space" | Free space on the server, or change `BACKUP_TEMPORARY_DIRECTORY` to a larger disk.          |
| The same backup ran twice    | `DB_QUEUE_RETRY_AFTER` must be longer than `BACKUP_TIMEOUT`.                                |

## Tech stack

Laravel 13, Inertia 3, React 19, Tailwind CSS 4 and shadcn/ui, Fortify for authentication, Pest for tests, [spatie/db-dumper](https://github.com/spatie/db-dumper) and Flysystem S3.

## Contributing

Issues and pull requests are welcome. Please run the tests, Pint and `npx vp check` before opening a pull request.

## Security

If you find a security problem, please report it privately through [GitHub security advisories](https://github.com/SadikurSadik/db-backup/security/advisories/new) instead of opening a public issue.

## License

DB Backup is open-source software licensed under the [MIT license](LICENSE).
