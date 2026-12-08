#!/bin/sh
set -eu

mkdir -p /run/mysqld /var/lib/mysql
chown -R mysql:mysql /run/mysqld /var/lib/mysql
mkdir -p /tmp/veloce-private
chown -R www-data:www-data /tmp/veloce-private

if [ ! -d /var/lib/mysql/mysql ]; then
  mariadb-install-db --datadir=/var/lib/mysql --user=mysql --skip-test-db --auth-root-authentication-method=normal >/dev/null
fi

# The Vercel demo container has ephemeral local storage. Initialize its sample DB
# once per container so the public preview works without a separately hosted DB.
mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --port=3306 --socket=/run/mysqld/mysqld.sock >/tmp/veloce-mariadb.log 2>&1 &

ready=0
attempt=0
while [ "$attempt" -lt 60 ]; do
  if mariadb-admin --protocol=tcp --host=127.0.0.1 --port=3306 --user=root ping >/dev/null 2>&1; then
    ready=1
    break
  fi
  attempt=$((attempt + 1))
  sleep 1
done

if [ "$ready" -ne 1 ]; then
  cat /tmp/veloce-mariadb.log >&2
  echo 'VELOCE demo database did not start.' >&2
  exit 1
fi

if ! mariadb --protocol=tcp --host=127.0.0.1 --port=3306 --user=root --database=car_rental --execute='SELECT 1 FROM app_sessions LIMIT 1' >/dev/null 2>&1; then
  mariadb --protocol=tcp --host=127.0.0.1 --port=3306 --user=root < /app/database/car_rental.sql
  mariadb --protocol=tcp --host=127.0.0.1 --port=3306 --user=root --database=car_rental < /app/database/platform_foundation.sql
fi

exec frankenphp run --config /etc/caddy/Caddyfile
