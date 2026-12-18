# Abhivyakti Production Deployment

This guide covers the initial production deployment and later releases of the Abhivyakti Laravel and Filament application.

## 1. Production architecture

Recommended minimum stack:

- Linux server with Nginx or Apache
- PHP 8.3 or newer with PHP-FPM
- MySQL 8 or newer
- Composer 2
- Node.js 22 and npm when assets are built on the server
- HTTPS certificate for `www.aatmabhivyakti.in`
- Cron access for the Laravel scheduler
- Persistent storage for uploaded media and backups

The web-server document root **must** point to the project's `public` directory. Never expose the repository root, `.env`, `storage`, or `vendor` directly.

## 2. Required PHP extensions

Install the extensions required by the locked Composer packages:

```text
ctype, dom, fileinfo, filter, intl, json, mbstring, openssl,
pdo_mysql, session, simplexml, tokenizer, xml, xmlreader,
xmlwriter, zip
```

The server should also include GD or Imagick for image processing.

Verify the server before deployment:

```bash
php -v
composer check-platform-reqs
```

## 3. Directory layout

Example:

```text
/var/www/abhivyakti/current       current application release
/var/www/abhivyakti/shared/.env   production environment file
/var/www/abhivyakti/shared/public-media
/var/www/abhivyakti/shared/backups
```

A simple single-directory deployment also works, but `storage/app/public` and the production `.env` must survive releases.

## 4. Production environment

Create `.env` on the server. Do not copy the local development values unchanged and never commit this file.

```dotenv
APP_NAME="Abhivyakti"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://www.aatmabhivyakti.in

APP_LOCALE=hi
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=abhivyakti
DB_USERNAME=abhivyakti_app
DB_PASSWORD=REPLACE_WITH_A_STRONG_PASSWORD

CACHE_STORE=database
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
QUEUE_CONNECTION=database

FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=REPLACE_WITH_SMTP_HOST
MAIL_PORT=587
MAIL_USERNAME=REPLACE_WITH_SMTP_USERNAME
MAIL_PASSWORD=REPLACE_WITH_SMTP_PASSWORD
MAIL_SCHEME=null
MAIL_FROM_ADDRESS=hello@mditech.net
MAIL_FROM_NAME="Abhivyakti"

SERVER_IDENTITY=abhivyakti-production-web-01
FAILURE_EMAIL_ENABLED=true
FAILURE_EMAIL_TO=operations@example.com

PUBLICATION_NAME="अभिव्यक्ति"
PUBLICATION_TAGLINE="The Voice of Soul"
PUBLICATION_DESCRIPTION="हिंदी कहानियाँ, कविताएँ, शायरी, व्यंग्य और विचार।"
PUBLICATION_CONTACT_EMAIL=hello@mditech.net
PUBLICATION_FACEBOOK_URL=https://www.facebook.com/aatmabhivyakti.in
PUBLICATION_TWITTER_URL=https://twitter.com/aatmabhivyakti
DEVELOPER_NAME="Your development company"
DEVELOPER_URL=https://example.com

ANALYTICS_ID=
TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=REPLACE_WITH_CLOUDFLARE_TURNSTILE_SITE_KEY
TURNSTILE_SECRET_KEY=REPLACE_WITH_CLOUDFLARE_TURNSTILE_SECRET_KEY
```

`SERVER_IDENTITY` must be a stable, human-readable identifier that survives deployments and restarts. Use a different value for each production node, such as `abhivyakti-production-web-01`; do not derive it from an ephemeral container or automatically generated hostname. Reportable production exceptions include this identity in both the failure-email subject and body. Failure emails are disabled outside the `production` environment and are skipped when `FAILURE_EMAIL_ENABLED=false`.

Create a Cloudflare Turnstile widget for the production hostname. The site key is rendered in the public submission form; the secret key must remain only in the server environment. Production launch checks fail when Turnstile is enabled without both keys.

Generate `APP_KEY` only for the first installation:

```bash
php artisan key:generate
```

Keep the same key for all future releases. Changing it invalidates encrypted cookies and other encrypted application data.

Use a restricted MySQL account with access only to the Abhivyakti database. Do not use the MySQL `root` account.

## 5. First deployment

From the application directory:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan storage:link
php artisan migrate --force
php artisan optimize
```

If assets are built in CI and `public/build` is included in the release artifact, Node.js is not required on the production server.

Run the application checks:

```bash
php artisan aatmabhivyakti:launch-check --strict
```

For a WordPress cutover, also require the expected imported record counts:

```bash
php artisan aatmabhivyakti:launch-check --strict --require-import-counts
```

Older imports stored under `media/wordpress` should be previewed and normalized once:

```bash
php artisan media:migrate-wordpress --dry-run
php artisan media:migrate-wordpress
```

The migration converts raster images to WebP under `media/YYYY/MM`, updates database and rich-content references, creates matching thumbnails, and keeps private originals under `storage/app/private/media-migration-backups`.

## 6. Permissions and persistent files

The PHP-FPM/web-server user must be able to write to:

```text
storage/
bootstrap/cache/
```

Typical Linux setup, replacing `www-data` if the server uses another account:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

Do not grant write access to the entire project. Ensure `public/storage` points to `storage/app/public` and that uploaded media persists between deployments.

## 7. Nginx example

```nginx
server {
    listen 80;
    server_name aatmabhivyakti.in www.aatmabhivyakti.in;
    return 301 https://www.aatmabhivyakti.in$request_uri;
}

server {
    listen 443 ssl http2;
    server_name www.aatmabhivyakti.in;

    root /var/www/abhivyakti/current/public;
    index index.php;

    client_max_body_size 10M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\. {
        deny all;
    }

    location ~* \.(css|js|jpg|jpeg|png|gif|webp|svg|ico|woff2)$ {
        expires 7d;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }
}
```

Configure the TLS certificate using the hosting provider or Certbot. Confirm that both the apex domain and `www` redirect to one canonical HTTPS hostname.

For Apache, enable `mod_rewrite`, allow the `public/.htaccess` file, and set `DocumentRoot` to the project's `public` directory.

## 8. Scheduler

The scheduler is required for scheduled post publication and daily editorial backups.

Add one cron entry for the web-server user:

```cron
* * * * * cd /var/www/abhivyakti/current && php artisan schedule:run >> /dev/null 2>&1
```

Configured schedules:

- `posts:publish-scheduled` every minute
- `abhivyakti:backup` daily at 02:00 Asia/Kolkata

Verify them with:

```bash
php artisan schedule:list
```

The built-in backup is stored on the local disk under `storage/app/private/backups`. Copy backups and uploaded media to encrypted off-server storage. A backup kept only on the application server is not sufficient disaster recovery.

## 9. Queue worker

The application is configured for the database queue. Run a supervised worker if queued jobs are introduced or enabled:

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

Example Supervisor command:

```ini
[program:abhivyakti-worker]
command=php /var/www/abhivyakti/current/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/abhivyakti/current
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/abhivyakti/current/storage/logs/worker.log
stopwaitsecs=3600
```

After every release, restart long-running workers:

```bash
php artisan queue:restart
```

## 10. Deploying an update

Take database and media backups first. Then enable maintenance mode with a secret bypass:

```bash
php artisan down --secret="REPLACE_WITH_RANDOM_SECRET"
```

Deploy the new release and run:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan aatmabhivyakti:launch-check --strict
php artisan up
```

Open the secret URL in a browser while maintenance mode is active to verify the release before public traffic is restored:

```text
https://www.aatmabhivyakti.in/REPLACE_WITH_RANDOM_SECRET
```

## 11. Post-deployment verification

Confirm each item after deployment:

- `https://www.aatmabhivyakti.in/health` returns HTTP 200 and `{"status":"ok"}`.
- Homepage, category, post, author, search, sitemap, feed and legal pages load over HTTPS.
- `/admin` requires authentication and an administrator can sign in.
- Hindi and English switching works on both the public site and admin panel.
- A draft post can be created, edited, previewed and published.
- Featured images upload and display through `public/storage`.
- Comment submission, moderation and newsletter subscription work.
- A scheduled post is published by cron.
- `storage/logs/laravel.log` has no new production errors.
- SMTP delivery works with a test recipient.
- The canonical domain does not produce redirect loops.

Run these server checks:

```bash
php artisan about --only=environment,cache,drivers
php artisan migrate:status
php artisan aatmabhivyakti:launch-check --strict
composer audit --locked --no-dev
npm audit --omit=dev
```

Expected environment values are `production`, debug disabled, and configuration/routes/views cached.

## 12. Rollback

Do not run `migrate:rollback` automatically: a database rollback can destroy data when a release contains irreversible migrations.

Preferred rollback procedure:

1. Put the application into maintenance mode.
2. Restore the previous application release.
3. Keep the current `.env` and persistent media directory.
4. Restore the pre-deployment database backup if the failed release changed the schema or data incompatibly.
5. Run `php artisan optimize` and `php artisan queue:restart`.
6. Run the launch check and smoke tests.
7. Bring the site back online.

Record the release identifier, migration batch, backup location and rollback result for every deployment.

## 13. Ongoing operations

- Monitor application and web-server error logs.
- Test database and media restoration regularly; creating backups without testing restoration is insufficient.
- Keep PHP, Composer packages, npm packages and the operating system patched.
- Run dependency audits during every release.
- Review pending comments and failed jobs.
- Confirm disk space for media, logs and backups.
- Rotate database, SMTP and hosting credentials when staff access changes.
