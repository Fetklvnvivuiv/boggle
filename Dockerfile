FROM php:8.3-apache

# Sans réglage de langue, les accents renvoyés par Java deviennent des « ? » (annexe 2 des consignes)
ENV LANG=C.UTF-8

# Bibliothèque pour PostgreSQL, et unzip pour que Composer décompresse PHPMailer
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev unzip \
    && rm -rf /var/lib/apt/lists/*
RUN docker-php-ext-install pdo_pgsql

# PHP en mode production : aucune erreur affichée à l'écran, et la version de PHP n'est pas annoncée
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "expose_php = Off" > "$PHP_INI_DIR/conf.d/securite.ini"

# Apache ne sert QUE le dossier public/ : src/, config/ et vendor/ sont inaccessibles
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# « zz- » : Apache lit ses fichiers par ordre alphabétique, celui-ci passe après le security.conf de Debian
RUN printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/zz-securite.conf \
    && a2enconf zz-securite

# PHPMailer : installé par Composer pendant la construction de l'image (vendor/ n'est pas dans Git)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader

# Le code de l'application
COPY . .