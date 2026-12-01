FROM php:8.3-fpm

# 1. Cài đặt các thư viện hệ thống (bao gồm PostgreSQL và Node.js để build Tailwind/Vite)
RUN apt-get update && apt-get install -y \
    nginx \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    nodejs \
    npm \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql mbstring gd

# 2. Copy Composer từ Image chính thức
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# 3. Copy toàn bộ mã nguồn
COPY . .

# 4. Copy file cấu hình Nginx
COPY nginx.conf /etc/nginx/sites-available/default

# 5. Cài đặt các thư viện PHP via Composer
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --ignore-platform-reqs

# 6. Build file giao diện Frontend (Tailwind / Vite / Assets)
RUN npm install && npm run build

# 7. Phân quyền lưu trữ cho Laravel
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

# 8. Lệnh khởi chạy server chuẩn (xóa cache và bật PHP-FPM + Nginx)
CMD ["sh", "-c", "if [ -n \"${DATABASE_URL}\" ]; then export DB_CONNECTION=pgsql; fi; export DB_SSLMODE=${DB_SSLMODE:-require}; export SESSION_DRIVER=file; export CACHE_STORE=file; export QUEUE_CONNECTION=sync; if [ -z \"${APP_KEY}\" ]; then touch .env; php artisan key:generate --force --no-interaction; fi; APP_PORT=${PORT:-10000}; sed -i \"s/listen 80;/listen ${APP_PORT};/\" /etc/nginx/sites-available/default; php artisan config:clear; php-fpm -D; (migrated=0; for attempt in $(seq 1 12); do if php artisan migrate --force; then migrated=1; break; fi; echo \"Database connection attempt ${attempt}/12 failed; retrying in 5 seconds\"; sleep 5; done; if [ \"${migrated}\" = \"1\" ]; then if [ \"${RUN_DATABASE_SEEDER:-true}\" = \"true\" ]; then php artisan db:seed --force; fi; php artisan optimize:clear && php artisan optimize; else echo 'Laravel startup maintenance failed after database retries; inspect DATABASE_URL and PostgreSQL status'; fi) & exec nginx -g 'daemon off;'"]
