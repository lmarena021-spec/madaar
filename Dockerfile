# مَدار · Madar Study OS — Docker image for Render (Web Service)
# PHP 8.3 + Apache (mod_php) — سازگار با .htaccess فعلی پروژه
FROM php:8.3-apache

# --- وابستگی‌های سیستمی برای اکستنشن‌ها ---
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libcurl4-openssl-dev \
    unzip \
  && rm -rf /var/lib/apt/lists/*

# --- اکستنشن‌های PHP موردنیاز اپ ---
# pdo_mysql (دیتابیس) · mbstring · curl (پیامک/پوش) · gd · zip (به‌روزرسان)
# intl · exif · bcmath · opcache (سرعت)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j"$(nproc)" \
    pdo_mysql mysqli mbstring curl gd zip intl exif bcmath opcache

# --- تنظیمات PHP ---
COPY docker/php.ini /usr/local/etc/php/conf.d/madar.ini

# --- آپاچی: .htaccess فعال + ماژول‌های لازم ---
# (AllowOverride None → All تا .htaccess ریشه و uploads/.htaccess اجرا شوند)
RUN a2enmod rewrite headers deflate expires \
  && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
  && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/sites-available/000-default.conf || true

# --- کد اپ ---
WORKDIR /var/www/html
COPY . /var/www/html

# --- مجوزها: uploads باید توسط www-data قابل نوشتن باشد ---
RUN mkdir -p /var/www/html/uploads/exams /var/www/html/uploads/messages \
  && chown -R www-data:www-data /var/www/html/uploads \
  && chmod 775 /var/www/html/uploads \
  && chmod +x /var/www/html/docker/entrypoint.sh

COPY docker/entrypoint.sh /usr/local/bin/madar-entrypoint.sh
RUN chmod +x /usr/local/bin/madar-entrypoint.sh

# Render پورت را از طریق $PORT می‌دهد؛ entrypoint آپاچی را روی آن تنظیم می‌کند.
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/madar-entrypoint.sh"]
