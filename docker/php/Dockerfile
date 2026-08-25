FROM php:8.4-fpm-alpine

# Install Composer in the PHP image so dependency management works inside the container.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Useful PHP extension installer image, copy binary into your container
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# Install dependencies
RUN apk add --no-cache \
        acl \
        bash \
        fcgi \
        file \
        gettext \
        git \
        libstdc++ \
        libx11 \
        libxrender \
        libxext \
        libssl3 \
        ca-certificates \
        fontconfig \
        freetype \
        ttf-dejavu \
        wget \
        tar \
        gmp \
        libjpeg-turbo \
        libpng \
        zlib \
        nano \
        sudo \
        curl \
        shadow

# Install PHP extensions
RUN set -eux; \
    install-php-extensions \
        intl \
        zip \
        apcu \
        opcache \
        pdo pdo_mysql \
        sqlite3 \
        dom \
        mbstring \
        gd \
        gmp \
        bcmath \
        exif \
        sockets \
        pcntl \
        xml \
        xmlwriter \
        simplexml

# Copy custom php.ini
COPY ./docker/php/php.ini /usr/local/etc/php/php.ini

# Copy wkhtmltopdf binaries from the wkhtmltopdf image
COPY --from=surnet/alpine-wkhtmltopdf:3.20.3-0.12.6-full /bin/wkhtmltopdf /usr/local/bin/wkhtmltopdf

# Set www-data UID/GID to match host user
ARG USER_ID=1000
ARG GROUP_ID=1000
RUN usermod -u ${USER_ID} www-data && \
    groupmod -g ${GROUP_ID} www-data

# Copy entrypoint script
COPY ./docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Set working directory
WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]