# Image PHP 8.5-fpm pour le développement (Symfony 7.4, AssetMapper : pas de Node.js).
FROM php:8.5-fpm

# UID/GID de l'utilisateur hôte (WSL : 1000 en général) afin que les fichiers
# créés dans le conteneur appartiennent à l'utilisateur hôte.
ARG USER_ID=1000
ARG GROUP_ID=1000

# Outils système minimaux (Composer/Symfony ont besoin de git et unzip).
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

# Extensions PHP via install-php-extensions (gère les dépendances système).
# gd (jpeg, webp, avif, freetype) sert à LiipImagineBundle ; imagick n'est pas
# installé car son support PHP 8.5 n'est pas garanti.
COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl pdo_mysql gd opcache zip

# Composer intégré.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Symfony CLI (facultatif, utile pour les outils locaux).
RUN curl -1sLf "https://dl.cloudsmith.io/public/symfony/stable/setup.deb.sh" | bash \
    && apt-get install -y --no-install-recommends symfony-cli \
    && rm -rf /var/lib/apt/lists/*

# Configuration PHP de dev.
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Aligne www-data sur l'UID/GID de l'hôte et fait tourner FPM sans root.
RUN groupmod -o -g ${GROUP_ID} www-data \
    && usermod -o -u ${USER_ID} -g ${GROUP_ID} www-data \
    && sed -i "/^user = /d;/^group = /d" /usr/local/etc/php-fpm.d/www.conf \
    && mkdir -p /tmp/composer /var/www/html \
    && chown -R www-data:www-data /tmp/composer /var/www/html

ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html
USER www-data
EXPOSE 9000
