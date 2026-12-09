# Production Deployment Guide (Linux + Nginx/Apache + PHP-FPM + MySQL 8+)

This platform is a **100% PHP Full-Stack Laravel application**. **Node.js, npm, and Vite are not required** on development, CI, or production servers.

---

## 1. Server Prerequisites

- **OS:** Ubuntu 24.04 LTS / 22.04 LTS (or equivalent Linux VPS)
- **Web Server:** Nginx or Apache 2.4+
- **PHP:** PHP 8.3 or 8.4 (`php8.3-fpm`, `php8.3-cli`) with extensions:
  - `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `mysql`, `openssl`, `pdo_mysql`, `xml`, `zip`
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (InnoDB, `utf8mb4`)
- **Composer:** 2.x
- **Process Manager:** Supervisor (for Laravel queues) + Cron (for scheduler)
- **SSL:** Certbot / Let's Encrypt

---

## 2. Application Setup

```bash
cd /var/www/toolforge
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Configure `.env` for production:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://yourdomain.com`
- `DB_CONNECTION=mysql` (or `mariadb`)
- `DB_HOST=127.0.0.1`
- `DB_DATABASE=toolforge`
- `DB_USERNAME=toolforge_app`
- `DB_PASSWORD=<strong-secret>`
- `SESSION_SECURE_COOKIE=true`

Run migrations, seed core records, and cache production config/routes/views:

```bash
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=SiteSettingSeeder --force
php artisan db:seed --class=ProviderPricingSeeder --force
php artisan db:seed --class=ToolRegistrySeeder --force
php artisan db:seed --class=BlogPostSeeder --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Set directory permissions (`www-data` owns writable `storage` and `bootstrap/cache`):

```bash
chown -R www-data:www-data storage bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads
```

---

## 3. Nginx Virtual Host + SSL Example

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/toolforge/public;
    index index.php;

    client_max_body_size 16M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable HTTPS with Certbot:
```bash
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com
```

---

## 4. Queue Worker (Supervisor) & Scheduler (Cron)

Create `/etc/supervisor/conf.d/toolforge-worker.conf`:
```ini
[program:toolforge-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/toolforge/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/toolforge/storage/logs/worker.log
```

Add Laravel scheduler cron (`crontab -u www-data -e`):
```cron
* * * * * cd /var/www/toolforge && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks in `routes/console.php`:
- `tools:reset-fair-use` — Daily at `00:05` (prunes expired `rate_limit_logs`)
- `tools:cleanup-temp` — Hourly (deletes temporary uploaded files >24h old)
