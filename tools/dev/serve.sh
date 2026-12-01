#!/usr/bin/env bash
# Development server with the admin router.
# Usage: tools/dev/serve.sh [port]
set -euo pipefail
PORT="${1:-8000}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
echo "Serving $ROOT/public on http://0.0.0.0:$PORT  (admin: /admin)"
exec php -S "0.0.0.0:$PORT" -t "$ROOT/public" "$ROOT/tools/dev/router.php"
