#!/usr/bin/env bash
#
# Arranca el servidor de desarrollo de Granja Porcina (Laravel + SPA Vue).
# Si PHP no tiene la extensión pdo_sqlite disponible, intenta cargar una
# copia local desde .php-ext (útil en entornos de desarrollo sin root).
#
set -euo pipefail

cd "$(dirname "$0")/.."
PROJECT_DIR="$(pwd)"

PHP_BIN="${PHP_BIN:-php}"
HOST="${HOST:-127.0.0.1}"
PORT="${PORT:-8000}"

if ! "$PHP_BIN" -m | grep -qi '^pdo_sqlite$'; then
    EXT_DIR="$PROJECT_DIR/.php-ext"
    if [ -f "$EXT_DIR/pdo_sqlite.so" ]; then
        CONF_DIR="$EXT_DIR/conf.d"
        mkdir -p "$CONF_DIR"
        : > "$CONF_DIR/99-granja-sqlite.ini"
        printf 'extension=%s/pdo_sqlite.so\n' "$EXT_DIR" >> "$CONF_DIR/99-granja-sqlite.ini"
        if [ -f "$EXT_DIR/sqlite3.so" ]; then
            printf 'extension=%s/sqlite3.so\n' "$EXT_DIR" >> "$CONF_DIR/99-granja-sqlite.ini"
        fi
        DEFAULT_SCAN_DIR="$(php -i | awk -F'=> ' '/Scan this dir for additional .ini files/{print $2}')"
        export PHP_INI_SCAN_DIR="${DEFAULT_SCAN_DIR}:${CONF_DIR}"
        echo "» Extensión pdo_sqlite cargada desde $EXT_DIR"
    else
        echo "✗ PHP no tiene pdo_sqlite. Instálela con: sudo apt install php8.4-sqlite3"
        exit 1
    fi
fi

echo "» Preparando base de datos..."
"$PHP_BIN" artisan migrate --force

echo "» Servidor disponible en http://${HOST}:${PORT}"
exec "$PHP_BIN" artisan serve --host="$HOST" --port="$PORT"
