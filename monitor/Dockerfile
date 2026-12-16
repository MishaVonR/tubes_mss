FROM nginx:alpine

RUN apk add --no-cache python3 supervisor \
    && mkdir -p /var/log/supervisor

COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY supervisord.conf /etc/supervisord.conf
COPY server.py /app/server.py
COPY index.html /usr/share/nginx/html/index.html

EXPOSE 80

CMD ["supervisord", "-c", "/etc/supervisord.conf", "-n"]
