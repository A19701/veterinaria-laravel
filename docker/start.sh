#!/bin/sh
# Arranque en Render: ajusta el puerto, prepara Laravel, actualiza la base y prende Apache
set -e

PUERTO="${PORT:-80}"
sed -i "s/Listen 80$/Listen ${PUERTO}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PUERTO}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan view:cache

# crea las tablas que falten y carga los horarios de los doctores
php artisan migrate --force
php artisan db:seed --class=DoctoresSeeder --force

exec apache2-foreground
