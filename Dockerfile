FROM dunglas/frankenphp:1-php8.4-alpine

RUN apk add --no-cache ca-certificates mariadb mariadb-client nodejs npm && install-php-extensions pdo_mysql mbstring
WORKDIR /app
COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app
RUN cd /app && npm ci --omit=dev --no-audit --no-fund
COPY docker/entrypoint.sh /usr/local/bin/veloce-entrypoint
RUN chmod +x /usr/local/bin/veloce-entrypoint \
    && mkdir -p /run/mysqld /var/lib/mysql \
    && chown -R mysql:mysql /run/mysqld /var/lib/mysql \
    && mariadb-install-db --datadir=/var/lib/mysql --user=mysql --skip-test-db --auth-root-authentication-method=normal >/dev/null
RUN set -eu; \
    mariadbd --user=mysql --datadir=/var/lib/mysql --socket=/run/mysqld/mysqld.sock --pid-file=/run/mysqld/mysqld.pid --skip-networking >/tmp/veloce-build-mariadb.log 2>&1 & db_pid=$!; \
    ready=0; attempt=0; \
    while [ "$attempt" -lt 60 ]; do \
      if mariadb-admin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root ping >/dev/null 2>&1; then ready=1; break; fi; \
      attempt=$((attempt + 1)); sleep 1; \
    done; \
    if [ "$ready" -ne 1 ]; then cat /tmp/veloce-build-mariadb.log >&2; exit 1; fi; \
    mariadb --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root < /app/database/car_rental.sql; \
    mariadb --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root --database=car_rental < /app/database/platform_foundation.sql; \
    mariadb --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root --database=car_rental < /app/database/phase3_admin.sql; \
    mariadb-admin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root shutdown; \
    wait "$db_pid"; chown -R mysql:mysql /var/lib/mysql

ENV PORT=80 DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=car_rental DB_USER=root DB_PASS= PRIVATE_UPLOAD_DIR=/tmp/veloce-private
ENTRYPOINT ["/usr/local/bin/veloce-entrypoint"]
