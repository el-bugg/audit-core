# Image siap-pakai untuk Hugging Face Spaces (Docker, port 7860, user UID 1000)
FROM php:8.4-cli

# Dependensi sistem: unzip (Composer) + Python untuk mesin deteksi
RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip python3 python3-pip libglib2.0-0 libgomp1 \
    && rm -rf /var/lib/apt/lists/*

# Spaces berjalan sebagai user UID 1000
RUN useradd -m -u 1000 user
ENV HOME=/home/user

WORKDIR /var/www/html

# Mesin deteksi (Flask + OpenCV + onnxruntime) di /opt/engine
COPY requirements.txt /tmp/requirements.txt
RUN pip3 install --no-cache-dir --break-system-packages -r /tmp/requirements.txt
COPY api/ /opt/engine/

# Aplikasi Laravel
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
COPY coin-web/ .
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && touch database/database.sqlite \
    && php artisan migrate --force

RUN chown -R user:user /var/www/html /opt/engine

USER user

ENV ENGINE_HOST=0.0.0.0 \
    ENGINE_PORT=5001 \
    PHP_CLI_SERVER_WORKERS=4

EXPOSE 7860

CMD ["sh", "-c", "if [ ! -f /var/www/html/.env ]; then cp /var/www/html/.env.example /var/www/html/.env && php artisan key:generate --force; fi; (cd /opt/engine && python3 app.py) & cd /var/www/html && exec php artisan serve --host=0.0.0.0 --port=${PORT:-7860}"]
