#!/usr/bin/env bash
set -euo pipefail

# AWS EC2 (Ubuntu 24.04 LTS) Provisioning Script for SL IT Solutions Backend
sudo apt-get update -y
sudo apt-get install -y nginx supervisor certbot python3-certbot-nginx unzip git curl \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-xml php8.3-mbstring php8.3-zip php8.3-gd php8.3-curl

# Install Composer globally
if ! command -v composer >/dev/null 2>&1; then
  curl -sS https://getcomposer.org/installer | php
  sudo mv composer.phar /usr/local/bin/composer
fi

APP_DIR="/var/www/sl-docgen/backend"
cd "$APP_DIR"

composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

sudo chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

# Install PHP OPcache production tuning
sudo cp ../deploy/php-opcache.ini /etc/php/8.3/fpm/conf.d/99-sl-opcache.ini
sudo systemctl restart php8.3-fpm

# Install Nginx and Supervisor configs
sudo cp ../deploy/nginx-laravel.conf /etc/nginx/sites-available/sl-docgen-api
sudo ln -sf /etc/nginx/sites-available/sl-docgen-api /etc/nginx/sites-enabled/sl-docgen-api
sudo nginx -t && sudo systemctl reload nginx

sudo cp ../deploy/supervisor-laravel-worker.conf /etc/supervisor/conf.d/sl-docgen-worker.conf
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start sl-docgen-worker:*

# Register Laravel Scheduler Cron
(crontab -l 2>/dev/null; echo "* * * * * cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1") | sort -u | crontab -

echo "EC2 Laravel backend deployment complete."
