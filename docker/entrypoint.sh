#!/usr/bin/env bash
#
# Punto de entrada del contenedor: prepara SQLite, aplica migraciones y
# arranca el servidor embebido de Laravel.
#
set -euo pipefail

cd /var/www/html

DB_FILE="${DB_DATABASE:-/var/lib/granja/database.sqlite}"
mkdir -p "$(dirname "$DB_FILE")"

if [ ! -s "$DB_FILE" ]; then
    echo "» Base de datos nueva en $DB_FILE. Migrando y cargando datos de ejemplo..."
    touch "$DB_FILE"
    php artisan migrate --seed --force
else
    echo "» Base de datos existente en $DB_FILE. Aplicando migraciones pendientes..."
    php artisan migrate --force
fi

echo "» Iniciando Granja Porcina en http://0.0.0.0:8000"
exec php artisan serve --host=0.0.0.0 --port=8000
