#!/bin/bash
# Syncs WordPress.org plugin blueprint data from wp-public-data-analyzer
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(dirname "$SCRIPT_DIR")"
SOURCE_FILE="${1:-${SOURCE_FILE:-$ROOT_DIR/../wp-public-data-analyzer/plugins-with-blueprints.json}}"
TARGET_FILE="$ROOT_DIR/plugins-data/wporg-official.json"

if [ ! -f "$SOURCE_FILE" ]; then
    echo "Error: Source file not found: $SOURCE_FILE"
    echo "Run 'composer update-data && composer analyze:plugins-with-blueprints' in wp-public-data-analyzer first."
    exit 1
fi

count=$(node -e 'const data = JSON.parse(require("node:fs").readFileSync(process.argv[1], "utf8"));
    if (!data || Array.isArray(data) || typeof data !== "object" || !Object.keys(data).length) {
        throw new Error("Expected a non-empty plugin index");
    }
    console.log(Object.keys(data).length)' -- "$SOURCE_FILE")
cp "$SOURCE_FILE" "$TARGET_FILE"
echo "Synced $count plugins to $TARGET_FILE"

# Rebuild JSON files to add screenshot URLs
cd "$ROOT_DIR"
npm run build-plugins
