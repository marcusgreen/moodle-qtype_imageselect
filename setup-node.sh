#!/usr/bin/env bash
#
# One-time setup: install the Node version Moodle's grunt build needs and make
# it the default, so you can run `npx grunt amd ...` directly without the
# build-amd.sh PATH wrapper.
#
# Usage:  ./setup-node.sh
#
set -euo pipefail

# Node version satisfying Moodle's Gruntfile engine range (>=22.11 <23).
NODE_VERSION="22"

# Load nvm (it is a shell function, not on PATH).
export NVM_DIR="${NVM_DIR:-$HOME/.nvm}"
if [[ ! -s "$NVM_DIR/nvm.sh" ]]; then
    echo "nvm not found at $NVM_DIR." >&2
    echo "Install it first: https://github.com/nvm-sh/nvm#installing-and-updating" >&2
    exit 1
fi
# shellcheck disable=SC1091
. "$NVM_DIR/nvm.sh"

echo "Installing Node $NODE_VERSION (latest patch)..."
nvm install "$NODE_VERSION"

echo "Setting Node $NODE_VERSION as the default..."
nvm alias default "$NODE_VERSION"
nvm use default

echo
echo "Done. Active node: $(node -v)"
echo "New shells will use this version. You can now run the build directly:"
echo "    cd /var/www/mdl52 && npx grunt amd --root=public/question/type/imageselect"
