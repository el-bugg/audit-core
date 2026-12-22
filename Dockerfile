# Vendor Laravel di repo butuh PHP >= 8.4 (lihat vendor/composer/platform_check.php)
FROM php:8.4-apache

# Dependensi sistem: unzip (Composer) + Python untuk mesin deteksi
RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip python3 python3-pip libglib2.0-0 \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite (agar URL cantik/bersih berfungsi)
RUN a2enmod rewrite

# Setting folder public sebagai root (sesuai struktur Anda)
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Tentukan direktori kerja
WORKDIR /var/www/html

# Copy hanya isi folder coin-web ke dalam container
COPY coin-web/ .

# Install composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN composer install --no-dev --optimize-autoloader

# Siapkan database sqlite + tabel sesi/cache (file .sqlite tidak ikut git)
RUN touch database/database.sqlite && php artisan migrate --force

# Beri izin akses (penting untuk Laravel storage/cache/database sqlite)
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

# Mesin deteksi (Flask + OpenCV) di port 5001
COPY requirements.txt /tmp/requirements.txt
RUN pip3 install --no-cache-dir --break-system-packages -r /tmp/requirements.txt
COPY api/ /opt/engine/

# Buka port 80 (Standar web)
EXPOSE 80

# Jalankan mesin deteksi dan Apache bersamaan; buat .env + APP_KEY bila belum ada
CMD ["sh", "-c", "if [ ! -f /var/www/html/.env ]; then cp /var/www/html/.env.example /var/www/html/.env && (cd /var/www/html && php artisan key:generate --force); fi; cd /opt/engine && python3 app.py & exec apache2-foreground"]
