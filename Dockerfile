FROM php:8.3-apache

RUN apt-get update -y && apt-get upgrade -y

# SQLite support (pdo_sqlite) is built into the php image; no extension needed.

RUN a2enmod headers remoteip

COPY ./site-config.conf /etc/apache2/sites-available/000-default.conf

COPY ./assets.conf /etc/apache2/conf-enabled/assets.conf

COPY ./apache-proxy.conf /etc/apache2/conf-enabled/apache-proxy.conf

COPY ./php-site.ini /usr/local/etc/php/conf.d/site.ini

# Schema and the script that creates the SQLite database on first start.
# Kept outside the web root so neither can be fetched from the site.
COPY ./init/ /usr/local/share/site/init/
COPY ./init-db.php /usr/local/share/site/init-db.php

COPY ./site-entrypoint.sh /usr/local/bin/site-entrypoint.sh

ENTRYPOINT ["site-entrypoint.sh"]
CMD ["apache2-foreground"]

COPY ./src/ /var/www/html/
