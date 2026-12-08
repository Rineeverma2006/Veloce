#!/bin/sh
set -eu

mkdir -p /run/mysqld /var/lib/mysql
chown -R mysql:mysql /run/mysqld /var/lib/mysql
mariadb-install-db --datadir=/var/lib/mysql --user=mysql --skip-test-db --auth-root-authentication-method=normal >/dev/null

mariadbd --user=mysql --datadir=/var/lib/mysql --socket=/run/mysqld/mysqld.sock --pid-file=/run/mysqld/mysqld.pid --skip-networking >/tmp/veloce-build-mariadb.log 2>&1 &
db_pid=$!

ready=0
attempt=0
while [ "$attempt" -lt 60 ]; do
  if mariadb-admin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root ping >/dev/null 2>&1; then
    ready=1
    break
  fi
  attempt=$((attempt + 1))
  sleep 1
done

if [ "$ready" -ne 1 ]; then
  cat /tmp/veloce-build-mariadb.log >&2
  echo 'Could not start build-time MariaDB to seed the Vercel demo image.' >&2
  exit 1
fi

mariadb --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root < /app/database/car_rental.sql
mariadb --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root --database=car_rental < /app/database/platform_foundation.sql
mariadb-admin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root shutdown
wait "$db_pid"
chown -R mysql:mysql /var/lib/mysql
