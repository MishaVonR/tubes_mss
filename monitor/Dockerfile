FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx supervisor curl curl-dev \
    && docker-php-ext-install curl \
    && mkdir -p /run/nginx /var/log/supervisor

COPY nginx.conf /etc/nginx/http.d/default.conf
COPY supervisord.conf /etc/supervisord.conf
COPY api.php /var/www/html/api.php
COPY index.php /var/www/html/index.php
COPY docker-entrypoint.sh /usr/local/bin/monitor-entrypoint

RUN chmod +x /usr/local/bin/monitor-entrypoint

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/monitor-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf", "-n"]
