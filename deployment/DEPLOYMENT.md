# Framely Production Deployment Guide (Ubuntu 24.04 LTS)

> **Never use XAMPP in production.** Use dedicated Linux packages: **Nginx + PHP 8.3-FPM + MySQL 8.0 + Supervisor + Let's Encrypt**.

---

## 1. Nginx Directive Reference (`deployment/nginx/framely-production.conf`)

| Directive | Purpose |
| :--- | :--- |
| `listen 80; return 301 https://$host$request_uri;` | Forces all plain HTTP requests to HTTPS (`301`) while keeping `/.well-known/acme-challenge/` open for Let's Encrypt renewals. |
| `listen 443 ssl http2;` | Serves the site over TLS with HTTP/2 multiplexing. |
| `root /var/www/framely/public;` | Points Nginx strictly to Laravel's `public/` directory so `.env`, `app/`, `storage/`, and `vendor/` are never inside the web root. |
| `index index.php;` | Sets `index.php` as the directory front controller. |
| `server_tokens off;` | Hides the Nginx version from HTTP headers and error pages. |
| `client_max_body_size 40M;` | Allows image carousel and short video uploads up to `40 MB` (aligned with PHP `upload_max_filesize` / `post_max_size`). |
| `ssl_protocols TLSv1.2 TLSv1.3;` | Disables legacy TLS 1.0/1.1 protocols. |
| `add_header Strict-Transport-Security ...` | Instructs browsers to enforce HTTPS for 1 year (`HSTS`), alongside `X-Frame-Options`, `X-Content-Type-Options`, and `Referrer-Policy`. |
| `gzip on; gzip_types ...;` | Compresses HTML, CSS, JS, JSON, and SVG payloads over the wire. |
| `location / { try_files $uri $uri/ /index.php?$query_string; }` | Serves existing static files directly and routes all application paths through Laravel's front controller. |
| `location ^~ /build/ { expires 1y; add_header Cache-Control "public, immutable"; }` | Aggressively caches content-hashed Vite assets in browsers/CDNs. |
| `location ^~ /storage/ { ... location ~ \.php$ { return 404; } }` | Caches uploaded media for 30 days and explicitly blocks any PHP execution under `/storage/`. |
| `location ~ ^/index\.php(/\|$)` | Passes **only** `/index.php` to PHP-FPM via `unix:/run/php/php8.3-fpm.sock` (`SCRIPT_FILENAME $realpath_root$fastcgi_script_name`, `fastcgi_hide_header X-Powered-By`). |
| `location ~ \.php$ { return 404; }` | Blocks execution of any other `.php` path. |
| `location ~ /\.(?!well-known).* { deny all; }` | Denies access to `.env`, `.git`, `.htaccess`, and all hidden dotfiles except ACME challenges. |
| `location ~* /(composer\.(json\|lock)\|package(-lock)?\.json\|phpunit\.xml)$ { deny all; }` | Prevents accidental exposure of project manifest/test configs. |

---

## 2. Ubuntu 24.04 Server Setup

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server supervisor certbot python3-certbot-nginx \
    git unzip curl acl ufw fail2ban \
    php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
    php8.3-bcmath php8.3-curl php8.3-zip php8.3-gd php8.3-intl
```

Install Composer & Node.js 20+ LTS, then configure PHP limits in `/etc/php/8.3/fpm/php.ini`:
```ini
upload_max_filesize = 40M
post_max_size = 40M
memory_limit = 512M
expose_php = Off
```
Restart PHP-FPM: `sudo systemctl restart php8.3-fpm`.

---

## 3. MySQL 8.0 Database & Scoped User

```bash
sudo mysql_secure_installation
sudo mysql
```
```sql
CREATE DATABASE social_media CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'framely_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP
  ON social_media.* TO 'framely_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

---

## 4. Clone, Build & Configure Laravel

```bash
sudo mkdir -p /var/www/framely
sudo chown -R $USER:www-data /var/www/framely
git clone https://github.com/YOUR_ORG/framely.git /var/www/framely
cd /var/www/framely

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci && npm run build

cp .env.production.example .env
php artisan key:generate
# Edit .env with your domain, DB_USERNAME/DB_PASSWORD, and SMTP credentials
```

Set strict permissions and initialize storage & database:
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
sudo chmod 640 .env && sudo chgrp www-data .env

php artisan storage:link
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 5. SSL (Let's Encrypt) & Nginx Activation

1. Copy `deployment/nginx/framely-production.conf` to `/etc/nginx/sites-available/framely` and replace `example.com` with your domain.
2. Temporarily comment out the `443` server block (or issue cert via standalone/webroot), run:
   ```bash
   sudo ln -s /etc/nginx/sites-available/framely /etc/nginx/sites-enabled/framely
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo certbot --nginx -d example.com -d www.example.com
   sudo nginx -t && sudo systemctl reload nginx
   ```
3. Configure UFW Firewall:
   ```bash
   sudo ufw allow OpenSSH
   sudo ufw allow 'Nginx Full'
   sudo ufw enable
   ```

---

## 6. Isolated Adminer Access (Never Public)

1. Place `adminer.php` in `/var/www/adminer/adminer.php` (never inside `/var/www/framely/public`).
2. Create HTTP Basic Auth credentials: `sudo apt install -y apache2-utils && sudo htpasswd -c /etc/nginx/.adminer_htpasswd dbadmin`.
3. Enable `deployment/nginx/adminer-restricted.conf` in `/etc/nginx/sites-enabled/adminer-local`.
4. Connect from your workstation exclusively via SSH tunnel:
   ```bash
   ssh -N -L 8443:127.0.0.1:8443 deploy@your-server-ip
   ```

---

## 7. Queue Worker, Scheduler & Automated Backups

```bash
sudo cp deployment/supervisor/framely-worker.conf /etc/supervisor/conf.d/
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start framely-worker:*
```

Add Laravel Scheduler (`* * * * *`) under `www-data` crontab (`sudo crontab -u www-data -e`):
```cron
* * * * * cd /var/www/framely && php artisan schedule:run >> /dev/null 2>&1
```

Add daily MySQL backups (`02:30 AM`) under root crontab (`sudo crontab -e`) using `/root/.my.cnf` (`chmod 600`):
```cron
30 2 * * * /var/www/framely/deployment/scripts/backup-db.sh >> /var/log/framely-backup.log 2>&1
```

---

## 8. Monitoring & Live Verification Checklist

- **Service health:** `sudo systemctl status nginx php8.3-fpm mysql supervisor`
- **Queue health:** `sudo supervisorctl status` and `tail -f /var/www/framely/storage/logs/worker.log`
- **Logs:** `tail -f /var/log/nginx/framely-error.log /var/www/framely/storage/logs/laravel-*.log`
- **Disk & memory:** `df -h`, `free -m`, `htop`
- **Live URL verification (required before marking production live):**
  - `curl -I https://example.com/up` → `200 OK`
  - `curl -I http://example.com/` → `301 Moved Permanently` to `https://`
  - `curl -I https://example.com/.env` → `403` / `404`
  - Test registration, email verification, avatar/post upload, and `php artisan queue:work` thumbnails in a real browser against the live domain.
