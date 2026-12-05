#!/usr/bin/env bash

set -Eeo pipefail

# Variables
SCRIPTS_DIR="$(cd "$(dirname "$0")" > /dev/null 2>&1 && pwd -P)"
REPO_DIR="$(dirname "$SCRIPTS_DIR")"
VERSION="${VERSION:-"${1:-""}"}"
# Folder inside the ZIP must stay "CurtainCallWP" so live sites update in place.
ZIP_DIR_NAME="CurtainCallWP"
ZIP_FILE_BASE="curtaincall"
ZIP_DIR="${REPO_DIR}/${ZIP_DIR_NAME}"

if [ -n "$VERSION" ]; then
    ZIP_FILE_NAME="${ZIP_FILE_BASE}-${VERSION}.zip"
else
    ZIP_FILE_NAME="${ZIP_FILE_BASE}.zip"
fi

# Start Logic
cd "$REPO_DIR" || exit 1

mkdir -p "$ZIP_DIR"

echo ""
echo "# Install dependencies"
composer run build
npm install

echo ""
echo "# Refresh the autoload files"
composer dumpautoload --no-dev --optimize

echo ""
echo "# Build production assets"
npm run build

# Copy the plugin to the directory to be zipped
echo ""
echo "# Create Plugin zip file"
rsync -arh --delete-delay \
    --exclude="/${ZIP_DIR_NAME}/" \
    --exclude-from "${SCRIPTS_DIR}/exclude-from.txt" \
    "${REPO_DIR}/" "${ZIP_DIR}"

# Set the file and directory permissions
find "$ZIP_DIR" -type d -exec chmod 755 {} \;
find "$ZIP_DIR" -type f -exec chmod 644 {} \;

# Zip up the directory
zip -r "./${ZIP_FILE_NAME}" "./${ZIP_DIR_NAME}"
rm -rf "$ZIP_DIR"

echo ""
echo "# Done!"
echo ""
