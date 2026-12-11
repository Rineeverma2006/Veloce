#!/bin/sh
set -eu

mkdir -p /run/mysqld /var/lib/mysql
chown -R mysql:mysql /run/mysqld /var/lib/mysql
mkdir -p /tmp/veloce-private
chown -R www-data:www-data /tmp/veloce-private

# If DB_HOST names a remote MySQL-compatible service, use it directly. This is
# required for durable data on Vercel, where local function files are temporary.
db_host="${TIDB_HOST:-${DB_HOST:-127.0.0.1}}"
if [ -z "${DB_SOCKET:-}" ] && [ "$db_host" != "127.0.0.1" ] && [ "$db_host" != "localhost" ] && [ "$db_host" != "::1" ]; then
  echo 'VELOCE database mode: external MySQL.' >&2
  if [ -n "${SMTP_HOST:-}" ]; then node /app/services/mailer/worker.js >/tmp/veloce-mailer.log 2>&1 & fi
  exec frankenphp run --config /etc/caddy/Caddyfile
fi

# The seed database is baked into the Vercel image; startup only launches it.
echo 'VELOCE database mode: starting bundled demo MariaDB.' >&2
export DB_SOCKET="${DB_SOCKET:-/run/mysqld/mysqld.sock}"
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

if [ -n "${SMTP_HOST:-}" ]; then node /app/services/mailer/worker.js >/tmp/veloce-mailer.log 2>&1 & fi
exec frankenphp run --config /etc/caddy/Caddyfile
