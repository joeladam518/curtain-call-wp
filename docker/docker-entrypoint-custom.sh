#!/bin/bash
set -e

# Run the original WordPress entrypoint
docker-entrypoint.sh "$@" &
PID=$!

# Run idempotent local WordPress bootstrap once wp-config.php and MariaDB are ready
/usr/local/bin/wp-setup.sh &

wait $PID
