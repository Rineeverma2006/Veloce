#!/bin/sh
set -eu

mkdir -p /run/mysqld /var/lib/mysql
chown -R mysql:mysql /run/mysqld /var/lib/mysql
mkdir -p /tmp/veloce-private
chown -R www-data:www-data /tmp/veloce-private

# The seed database is baked into the Vercel image; startup only launches it.
mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --port=3306 --socket=/run/mysqld/mysqld.sock >/tmp/veloce-mariadb.log 2>&1 &

ready=0
attempt=0
while [ "$attempt" -lt 20 ]; do
  if mariadb-admin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root ping >/dev/null 2>&1; then
    ready=1
    break
  fi
  attempt=$((attempt + 1))
  sleep 0.25
done

if [ "$ready" -ne 1 ]; then
  cat /tmp/veloce-mariadb.log >&2
  echo 'VELOCE demo database did not start.' >&2
  exit 1
fi

exec frankenphp run --config /etc/caddy/Caddyfile
