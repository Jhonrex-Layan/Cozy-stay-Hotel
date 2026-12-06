#!/bin/sh
set -e
# Railway tells the app which port to listen on
PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
php /opt/install.php || echo "WARNING: installer failed - check the MySQL variables"
exec apache2-foreground
