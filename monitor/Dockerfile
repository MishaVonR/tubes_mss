FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx supervisor curl curl-dev \
    && docker-php-ext-install curl \
    && mkdir -p /run/nginx /var/log/supervisor

COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY supervisord.conf /etc/supervisord.conf
COPY api.php /var/www/html/api.php
COPY index.html /var/www/html/index.html

EXPOSE 80

CMD ["supervisord", "-c", "/etc/supervisord.conf", "-n"]
