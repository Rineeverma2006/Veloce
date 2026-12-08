FROM dunglas/frankenphp:1-php8.4-alpine

RUN apk add --no-cache ca-certificates mariadb mariadb-client && install-php-extensions pdo_mysql
WORKDIR /app
COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app
COPY docker/entrypoint.sh /usr/local/bin/veloce-entrypoint
COPY docker/build-demo-db.sh /usr/local/bin/veloce-build-demo-db
RUN chmod +x /usr/local/bin/veloce-entrypoint /usr/local/bin/veloce-build-demo-db \
    && /usr/local/bin/veloce-build-demo-db

ENV PORT=80 DB_HOST=127.0.0.1 DB_PORT=3306 DB_SOCKET=/run/mysqld/mysqld.sock DB_NAME=car_rental DB_USER=root DB_PASS= PRIVATE_UPLOAD_DIR=/tmp/veloce-private
ENTRYPOINT ["/usr/local/bin/veloce-entrypoint"]

