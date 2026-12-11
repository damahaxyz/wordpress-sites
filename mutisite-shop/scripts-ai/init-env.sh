#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
mkdir -p runtime/packages
if [[ -e .env ]]; then
  echo '.env already exists; kept existing configuration.'
  exit 0
fi
python3 - <<'PY'
import os
import secrets
from pathlib import Path
text = Path('.env.example').read_text()
for name in ('DATABASE', 'ROOT', 'ADMIN'):
    text = text.replace(f'CHANGE_ME_{name}_PASSWORD', secrets.token_hex(32))
with open('.env', 'x', opener=lambda path, flags: os.open(path, flags, 0o600)) as f:
    f.write(text)
PY
echo 'Created .env (0600) with three independent random passwords.'
echo 'Set NETWORK_URL and WP_ADMIN_EMAIL before running scripts-ai/setup.sh.'
