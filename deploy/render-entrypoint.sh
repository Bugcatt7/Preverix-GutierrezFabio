#!/bin/sh
set -eu

PORT="${PORT:-10000}"
DB_NAME="${PREVERIX_DB_NAME:-preverix}"
DB_USER="${PREVERIX_DB_USER:-preverix_app}"
DB_PASSWORD="$(od -An -N32 -tx1 /dev/urandom | tr -d ' \n')"

service mariadb start
i=0
until mariadb-admin ping --silent >/dev/null 2>&1; do
    i=$((i+1)); [ "$i" -lt 30 ] || { echo 'MariaDB no inició' >&2; exit 1; }
    sleep 1
done

mariadb -uroot -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ! mariadb -uroot "$DB_NAME" -Nse "SHOW TABLES LIKE 'REPORTE_AUTOMATIZADO'" | grep -q REPORTE_AUTOMATIZADO; then
    mariadb -uroot < /var/www/html/database/schema.sql
    mariadb -uroot < /var/www/html/database/seed.sql
    mariadb -uroot < /var/www/html/database/day4-fixtures.sql
    mariadb -uroot < /var/www/html/database/fresh-deploy-day6.sql
fi

mariadb -uroot <<SQL
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT SELECT ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT INSERT ON \`${DB_NAME}\`.FUENTE TO '${DB_USER}'@'localhost';
GRANT INSERT, UPDATE ON \`${DB_NAME}\`.AFIRMACION TO '${DB_USER}'@'localhost';
GRANT INSERT ON \`${DB_NAME}\`.DESCARTE_EXTRACCION TO '${DB_USER}'@'localhost';
GRANT INSERT ON \`${DB_NAME}\`.EXTRACCION_PROCESADA TO '${DB_USER}'@'localhost';
GRANT INSERT ON \`${DB_NAME}\`.VINCULO TO '${DB_USER}'@'localhost';
GRANT INSERT, UPDATE ON \`${DB_NAME}\`.EXPEDIENTE TO '${DB_USER}'@'localhost';
GRANT INSERT, UPDATE ON \`${DB_NAME}\`.ACCION TO '${DB_USER}'@'localhost';
GRANT INSERT ON \`${DB_NAME}\`.ALIAS_ORGANIZACION TO '${DB_USER}'@'localhost';
GRANT INSERT ON \`${DB_NAME}\`.REPORTE_AUTOMATIZADO TO '${DB_USER}'@'localhost';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
GRANT SELECT ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT ON \`${DB_NAME}\`.FUENTE TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT, UPDATE ON \`${DB_NAME}\`.AFIRMACION TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT ON \`${DB_NAME}\`.DESCARTE_EXTRACCION TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT ON \`${DB_NAME}\`.EXTRACCION_PROCESADA TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT ON \`${DB_NAME}\`.VINCULO TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT, UPDATE ON \`${DB_NAME}\`.EXPEDIENTE TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT, UPDATE ON \`${DB_NAME}\`.ACCION TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT ON \`${DB_NAME}\`.ALIAS_ORGANIZACION TO '${DB_USER}'@'127.0.0.1';
GRANT INSERT ON \`${DB_NAME}\`.REPORTE_AUTOMATIZADO TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

export PREVERIX_DB_HOST="${PREVERIX_DB_HOST:-127.0.0.1}"
export PREVERIX_DB_PORT="${PREVERIX_DB_PORT:-3306}"
export PREVERIX_DB_NAME="$DB_NAME"
export PREVERIX_DB_USER="$DB_USER"
export PREVERIX_DB_PASSWORD="$DB_PASSWORD"

sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:([0-9]+)>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
