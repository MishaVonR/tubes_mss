FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx supervisor \
    && docker-php-ext-install mysqli \
    && mkdir -p /run/nginx /var/log/supervisor

COPY nginx.conf /etc/nginx/http.d/default.conf
COPY supervisord.conf /etc/supervisord.conf
COPY index.php /var/www/html/index.php

EXPOSE 80

CMD ["supervisord", "-c", "/etc/supervisord.conf", "-n"]
