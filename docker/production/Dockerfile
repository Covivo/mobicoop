# Production image of an instance: the website, the API and their uploaded files, on port 8080.
# The build context is the instance repository, with mobicoop-platform cloned in it:
#   docker build -f mobicoop-platform/docker/production/Dockerfile .
# No secret goes into the image: see README.md for the files to mount.

FROM docker.io/library/composer:2 AS composer

FROM docker.io/library/php:8.3-apache-bookworm AS php
RUN set -eux; \
  apt-get update -qq; \
  apt-get install -y -qq --no-install-recommends \
    git unzip libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype-dev libicu-dev \
    libxml2-dev libxslt1-dev libzip-dev libbz2-dev \
    libxrender1 libxext6 libfontconfig1 fonts-liberation; \
  docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype; \
  docker-php-ext-install -j"$(nproc)" bcmath bz2 exif gd intl pcntl pdo_mysql soap sockets xsl zip; \
  rm -rf /var/lib/apt/lists/*

FROM php AS vendor
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1
WORKDIR /app
COPY . .
RUN set -eux; \
  rm -rf src/MobicoopBundle; \
  ln -s ../mobicoop-platform/client/src/MobicoopBundle src/MobicoopBundle; \
  composer install --no-dev --no-plugins --no-scripts --no-progress --no-interaction --optimize-autoloader; \
  composer install --no-dev --no-plugins --no-scripts --no-progress --no-interaction --optimize-autoloader -d mobicoop-platform/api

FROM docker.io/library/node:11-stretch AS assets
WORKDIR /app
COPY --from=vendor /app .
RUN set -eux; \
  for file in config/geocomplete/palette.json config/params/phoneCodes.json; do \
    [ -f "$file" ] || cp "$file.dist" "$file"; \
  done; \
  (cd mobicoop-platform/client && npm ci --ignore-scripts --no-audit); \
  npm ci --ignore-scripts --no-audit; \
  npm rebuild fibers; \
  npm run compile; \
  test -s public/build/entrypoints.json

FROM php
ADD https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6.1-3/wkhtmltox_0.12.6.1-3.bookworm_amd64.deb /tmp/wkhtmltox.deb
RUN set -eux; \
  apt-get update -qq; \
  apt-get install -y -qq --no-install-recommends /tmp/wkhtmltox.deb; \
  apt-get purge -y -qq git; \
  rm -rf /tmp/wkhtmltox.deb /var/lib/apt/lists/*; \
  a2enmod rewrite headers remoteip; \
  a2dissite 000-default; \
  a2disconf serve-cgi-bin other-vhosts-access-log; \
  a2dismod -f status autoindex; \
  rm /etc/apache2/mods-enabled/alias.conf; \
  mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY mobicoop-platform/docker/production/php.ini /usr/local/etc/php/conf.d/instance.ini
COPY mobicoop-platform/docker/production/apache.conf /etc/apache2/sites-enabled/instance.conf
COPY mobicoop-platform/docker/production/ports.conf /etc/apache2/ports.conf
COPY mobicoop-platform/docker/production/entrypoint.sh /usr/local/bin/entrypoint
COPY mobicoop-platform/docker/production/request-dispatcher /usr/local/bin/request-dispatcher
WORKDIR /app
COPY --from=vendor /app .
COPY --from=assets /app/public/build public/build
RUN set -eux; \
  cp mobicoop-platform/docker/production/monolog.yaml config/packages/prod/monolog.yaml; \
  cp mobicoop-platform/docker/production/monolog.yaml mobicoop-platform/api/config/packages/prod/monolog.yaml; \
  mobicoop-platform/docker/production/prepare.sh; \
  chmod 755 /usr/local/bin/entrypoint /usr/local/bin/request-dispatcher
ENV APP_ENV=prod APP_DEBUG=0 XDG_CACHE_HOME=/tmp/cache
USER www-data
EXPOSE 8080
ENTRYPOINT ["entrypoint"]
CMD ["web"]
