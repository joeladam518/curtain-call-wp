#!/usr/bin/env bash

set -Eeo pipefail

SCRIPTS_DIR="$(cd "$(dirname "$0")" > /dev/null 2>&1 && pwd -P)"
REPO_DIR="$(dirname "$SCRIPTS_DIR")"

cd "$REPO_DIR" || exit 1

# Use the Node version pinned in .nvmrc when nvm is available locally
if [ -f "${REPO_DIR}/.nvmrc" ]; then
    NVM_DIR="${NVM_DIR:-${HOME}/.nvm}"
    if [ -s "${NVM_DIR}/nvm.sh" ]; then
        # shellcheck source=/dev/null
        source "${NVM_DIR}/nvm.sh" --no-use
        nvm use
    elif [ -s "/opt/homebrew/opt/nvm/nvm.sh" ]; then
        # shellcheck source=/dev/null
        source "/opt/homebrew/opt/nvm/nvm.sh" --no-use
        nvm use
    fi
fi

# Install dependencies
composer install
npm install

# Build assets
npm run dev
