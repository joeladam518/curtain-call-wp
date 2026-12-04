#!/usr/bin/env bash

set -Eeo pipefail

SCRIPTS_DIR="$(cd "$(dirname "$0")" > /dev/null 2>&1 && pwd -P)"
REPO_DIR="$(dirname "$SCRIPTS_DIR")"

"${REPO_DIR}/vendor/bin/mago" --workspace "$REPO_DIR" --config "${REPO_DIR}/mago.toml" "$@"
