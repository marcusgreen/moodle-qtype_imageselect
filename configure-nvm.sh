#!/usr/bin/env bash
#
# Add the nvm loader to your shell startup file so `nvm` (and the node version
# it activates) is available in every new shell. nvm is a shell function
# sourced from $NVM_DIR/nvm.sh, not a binary on PATH, so this is how it gets
# "into the path".
#
# Idempotent: running it twice will not duplicate the block.
#
# Usage:  ./configure-nvm.sh        # configures ~/.bashrc by default
#         RC_FILE=~/.zshrc ./configure-nvm.sh
#
set -euo pipefail

NVM_DIR="${NVM_DIR:-$HOME/.nvm}"
RC_FILE="${RC_FILE:-$HOME/.bashrc}"
MARKER="# >>> nvm loader (managed) >>>"

if [[ ! -s "$NVM_DIR/nvm.sh" ]]; then
    echo "nvm not found at $NVM_DIR/nvm.sh" >&2
    echo "Install nvm first, then re-run this script." >&2
    exit 1
fi

if grep -qF "$MARKER" "$RC_FILE" 2>/dev/null; then
    echo "nvm loader already present in $RC_FILE - nothing to do."
    exit 0
fi

cat >> "$RC_FILE" <<EOF

$MARKER
export NVM_DIR="$NVM_DIR"
[ -s "\$NVM_DIR/nvm.sh" ] && \. "\$NVM_DIR/nvm.sh"
[ -s "\$NVM_DIR/bash_completion" ] && \. "\$NVM_DIR/bash_completion"
# <<< nvm loader (managed) <<<
EOF

echo "Added nvm loader to $RC_FILE."
echo "Activate it now with:  source $RC_FILE"
echo "Then check:            nvm --version && node -v"
