#!/usr/bin/env bash

set -Eeo pipefail

# Variables
SCRIPTS_DIR="$(cd "$(dirname "$0")" > /dev/null 2>&1 && pwd -P)"
REPO_DIR="$(dirname "$SCRIPTS_DIR")"

# Start logic
cd "$REPO_DIR" || exit 1

# source the env file for docker compose
source "./.env"

# install dependencies
composer install
npm install

# refresh the autoload files
bash "${SCRIPTS_DIR}/clearcache.sh"

# build assets
npm run dev

# ensure mount directories exist
mkdir -p .wordpress

# build and start containers (docker entrypoint automatically runs wp-setup.sh on first boot)
docker compose up -d --build

# wait for WordPress auto-setup to finish
echo "Waiting for WordPress auto-setup..."
for _ in $(seq 1 90); do
    if docker compose exec -T wpsite.test wp --allow-root --path=/var/www/html core is-installed > /dev/null 2>&1; then
        break
    fi
    sleep 1
done

WP_HOST="${APP_SERVICE:-wpsite.test}"
WP_PORT="${APP_PORT:-80}"
if [ "$WP_PORT" = "80" ]; then
    SITE_URL="http://${WP_HOST}"
else
    SITE_URL="http://${WP_HOST}:${WP_PORT}"
fi

echo ""
echo "Ready! ${SITE_URL}"
echo "Admin: ${SITE_URL}/wp-admin (user: admin / pass: password)"
