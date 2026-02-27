# 🚀 Deployment Guide — Affiliate Revenue Tracking & Attribution Website

## Tech Stack Production
- **Backend:** Laravel 11 (PHP 8.2+)
- **Frontend:** React + Vite (Node.js 20+)
- **Database:** MySQL 8.0+
- **Web Server:** Nginx + PHP-FPM
- **Queue:** Laravel Queue (database driver)
- **Scheduler:** Cron → `php artisan schedule:run`

---

## Prerequisites (VPS/Server)

```bash
# Install PHP 8.2 dengan extensions yang dibutuhkan
sudo apt update
sudo apt install php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-xml \
    php8.2-curl php8.2-bcmath php8.2-zip php8.2-intl

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js 20+
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo bash -
sudo apt install nodejs

# Install Nginx & MySQL
sudo apt install nginx mysql-server
```

---

## Step 1: Setup MySQL Database

```sql
-- Login ke MySQL
mysql -u root -p

-- Buat database dan user
CREATE DATABASE affiliate_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'affiliate_user'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON affiliate_tracker.* TO 'affiliate_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## Step 2: Upload & Setup Backend (Laravel)

```bash
# Klon/upload kode ke server
cd /var/www/
git clone <repo_url> affiliate-tracker
cd affiliate-tracker

# Install dependencies
composer install --no-dev --optimize-autoloader

# Setup environment
cp .env.production.example .env
nano .env  # ← Edit nilai yang diperlukan (lihat bagian "ENV Variables")

# Generate app key
php artisan key:generate

# Run migrations + seed
php artisan migrate --force
php artisan db:seed --force

# Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Fix permissions
sudo chown -R www-data:www-data /var/www/affiliate-tracker
sudo chmod -R 755 /var/www/affiliate-tracker/storage
sudo chmod -R 755 /var/www/affiliate-tracker/bootstrap/cache
```

---

## Step 3: Build Frontend (React + Vite)

```bash
cd /var/www/affiliate-tracker/frontend

# Install dependencies & build
npm install
npm run build

# Output akan ada di: frontend/dist/
```

---

## Step 4: Nginx Configuration

Buat file: `/etc/nginx/sites-available/affiliate-tracker`

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;

    # ── Frontend (React SPA) ──────────────────────────────────────────────
    root /var/www/affiliate-tracker/frontend/dist;
    index index.html;

    # React Router — semua request ke index.html
    location / {
        try_files $uri $uri/ /index.html;
    }

    # ── Backend API (Laravel) ─────────────────────────────────────────────
    location /api/ {
        proxy_pass http://127.0.0.1:9000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    # Postback endpoint (public, no auth)
    location /postback {
        proxy_pass http://127.0.0.1:9000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }

    # Laravel health check
    location /up {
        proxy_pass http://127.0.0.1:9000;
    }
}
```

```bash
# Aktifkan site
sudo ln -s /etc/nginx/sites-available/affiliate-tracker /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

> **HTTPS:** Gunakan Certbot untuk SSL gratis:
> ```bash
> sudo apt install certbot python3-certbot-nginx
> sudo certbot --nginx -d yourdomain.com
> ```

---

## Step 5: Jalankan PHP-FPM untuk Laravel

Buat systemd service untuk PHP built-in server (alternatif PHP-FPM):

```bash
# Buat service file
sudo nano /etc/systemd/system/affiliate-laravel.service
```

Isi:
```ini
[Unit]
Description=Laravel Affiliate Tracker API
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/affiliate-tracker
ExecStart=/usr/bin/php -S 127.0.0.1:9000 -t public public/index.php
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable affiliate-laravel
sudo systemctl start affiliate-laravel
sudo systemctl status affiliate-laravel
```

---

## Step 6: Queue Worker (Revenue Distribution)

```bash
sudo nano /etc/systemd/system/affiliate-worker.service
```

Isi:
```ini
[Unit]
Description=Laravel Queue Worker — Affiliate Tracker
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/affiliate-tracker
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable affiliate-worker
sudo systemctl start affiliate-worker
```

---

## Step 7: Scheduler (Weekly Reports & Exchange Rates)

```bash
# Tambahkan cron job untuk Laravel scheduler
sudo crontab -e -u www-data
```

Tambahkan:
```cron
* * * * * cd /var/www/affiliate-tracker && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler ini akan menjalankan:
- **Setiap Senin 08:00:** `reports:generate-weekly`
- **Setiap hari 02:00:** `exchange-rates:update`

---

## Step 8: Konfigurasi CORS untuk Domain Production

Edit `config/cors.php`:
```php
'allowed_origins' => ['https://yourdomain.com'],
'supports_credentials' => false,
```

Dan update `.env`:
```
APP_URL=https://yourdomain.com
SANCTUM_STATEFUL_DOMAINS=yourdomain.com
FRONTEND_URL=https://yourdomain.com
```

---

## ENV Variables Checklist

| Variable | Keterangan | Wajib |
|---|---|---|
| `APP_KEY` | Generate dengan `php artisan key:generate` | ✅ |
| `APP_URL` | Domain production: `https://yourdomain.com` | ✅ |
| `DB_HOST` | Biasanya `127.0.0.1` | ✅ |
| `DB_DATABASE` | `affiliate_tracker` | ✅ |
| `DB_USERNAME` | User MySQL yang dibuat | ✅ |
| `DB_PASSWORD` | Password MySQL yang kuat | ✅ |
| `POSTBACK_SECRET` | Secret token, min 32 karakter random | ✅ |
| `EXCHANGE_RATE_API_KEY` | API key dari openexchangerates.org | ✅ |
| `QUEUE_CONNECTION` | `database` (default) | ✅ |
| `MAIL_*` | Konfigurasi email jika fitur notifikasi diaktifkan | Opsional |

---

## Verifikasi Post-Deploy

```bash
# Health check
curl https://yourdomain.com/up

# Test postback endpoint
curl "https://yourdomain.com/postback?code=alpha_track_1&revenue=100&currency=EUR&secret=YOUR_SECRET"

# Test API
curl -X POST https://yourdomain.com/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

---

## Troubleshooting

| Masalah | Solusi |
|---|---|
| `storage/logs` permission denied | `sudo chmod -R 777 storage bootstrap/cache` |
| 419 CSRF Error | Pastikan `statefulApi()` tidak ada di `bootstrap/app.php` untuk token-based auth |
| Queue tidak berjalan | `sudo systemctl status affiliate-worker` dan cek log |
| Exchange rate gagal update | Cek `EXCHANGE_RATE_API_KEY` valid dan ada kuota |
| Port 9000 fail to listen | Ubah ke port lain dan update Nginx config |
