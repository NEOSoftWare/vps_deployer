FROM php:8.2.22-fpm-alpine

# Системные пакеты (включая node/npm/composer-runtime — нужны для dev-установки внутри контейнера)
RUN apk add --no-cache \
    bash \
    git \
    curl \
    unzip \
    openssh \
    icu-dev \
    oniguruma-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    zip \
    supervisor \
    postgresql-dev \
    nginx \
    nodejs \
    npm

# PHP extensions
RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && docker-php-ext-install \
        pdo \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        intl \
        opcache \
        zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Конфиги nginx / php / supervisord
COPY .docker/supervisord.conf /etc/supervisor/supervisord.conf
COPY .docker/nginx-default.conf /etc/nginx/http.d/default.conf
COPY .docker/php-opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY .docker/php-uploads.ini /usr/local/etc/php/conf.d/99-uploads.ini
COPY .docker/entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /app

# SSH-ключ для доступа к deployer-хосту
COPY .docker/id_ed25519 /home/www-data/.ssh/id_rsa
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /home/www-data/.ssh \
    && chown -R www-data:www-data /home/www-data/.ssh \
    && chmod 600 /home/www-data/.ssh/id_rsa

EXPOSE 80 5173

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
