# Local test board: pristine phpBB at a pinned version on PHP 8.3, plus the German language pack.
# phpBB is downloaded and verified; nothing in it is edited.
FROM php:8.3-apache

ARG PHPBB_VERSION=3.3.19
ARG PHPBB_SHA256=1530e5cabf7ecc9ecfaed3fa13da79f9e8a514623beafababc8800b5ce966de9
# https://github.com/phpbb-de/phpbb-translation, branch 3.3.x
ARG LANG_DE_COMMIT=ad7426ff4cd33966752cc32c93df1580b602bc8c

RUN apt-get update  && apt-get install -y --no-install-recommends unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libicu-dev  && docker-php-ext-configure gd --with-jpeg --with-freetype  && docker-php-ext-install -j"$(nproc)" gd mysqli zip intl opcache  && rm -rf /var/lib/apt/lists/*  && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

RUN curl -fsSL -o /tmp/phpbb.zip "https://download.phpbb.com/pub/release/${PHPBB_VERSION%.*}/${PHPBB_VERSION}/phpBB-${PHPBB_VERSION}.zip"  && echo "${PHPBB_SHA256}  /tmp/phpbb.zip" | sha256sum -c -  && unzip -q /tmp/phpbb.zip -d /tmp  && rm -rf /var/www/html && mv /tmp/phpBB3 /var/www/html  && rm /tmp/phpbb.zip  && curl -fsSL -o /tmp/de.zip "https://github.com/phpbb-de/phpbb-translation/archive/${LANG_DE_COMMIT}.zip"  && unzip -q /tmp/de.zip -d /tmp  && cp -r "/tmp/phpbb-translation-${LANG_DE_COMMIT}/language/de" /var/www/html/language/de  && cp -r "/tmp/phpbb-translation-${LANG_DE_COMMIT}/styles/prosilver/theme/de" /var/www/html/styles/prosilver/theme/de  && rm -rf /tmp/de.zip /tmp/phpbb-translation-*  && chown -R www-data:www-data /var/www/html

COPY entrypoint.sh /usr/local/bin/board-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/board-entrypoint && chmod +x /usr/local/bin/board-entrypoint

ENTRYPOINT ["board-entrypoint"]
CMD ["apache2-foreground"]
