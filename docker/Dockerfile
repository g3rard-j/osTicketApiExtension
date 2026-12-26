FROM php:8.4.18-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev libicu-dev libjpeg62-turbo-dev libpng-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd intl mysqli opcache zip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite

COPY docker/osticket.conf /etc/apache2/conf-enabled/osticket.conf
COPY docker/entrypoint.sh docker/install.php /usr/local/lib/osticket/

WORKDIR /var/www/html
COPY . .
RUN rm -r docker compose.yaml \
    && mkdir -p /var/lib/osticket \
    && ln -s /var/lib/osticket/ost-config.php include/ost-config.php \
    && printf '%s\n' 'opcache.revalidate_freq=0' > "$PHP_INI_DIR/conf.d/osticket-development.ini"

ENTRYPOINT ["/usr/local/lib/osticket/entrypoint.sh"]
CMD ["apache2-foreground"]
