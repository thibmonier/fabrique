#!/bin/sh
# Fails when PHPStan errors are tolerated through a baseline, ignoreErrors or an inline ignore.
set -eu

cd "$(dirname "$0")/../.."
status=0

if find . -path ./vendor -prune -o -path ./var -prune -o -name 'phpstan-baseline*' -print | grep -q .; then
    status=1
fi
if grep -nE 'ignoreErrors|baseline|reportUnmatchedIgnoredErrors' phpstan*.neon >/dev/null 2>&1; then
    status=1
fi
if grep -rnE '@phpstan-ignore' src tests >/dev/null 2>&1; then
    status=1
fi

if [ "$status" -ne 0 ]; then
    echo "Échec : une liste d'erreurs tolérées a été détectée (baseline, ignoreErrors ou @phpstan-ignore)." >&2
    echo "Le code est neuf et n'admet aucune liste d'erreurs tolérées (docs/05-architecture.md) : corrigez l'erreur." >&2
fi
exit "$status"
