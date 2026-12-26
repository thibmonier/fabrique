#!/bin/sh
# Fails when the OpenAPI contract generated from the code differs from the committed one
# (docs/openapi.yaml), and shows the difference. Run it from the project image, like the other
# CI steps: it needs `php bin/console`.
set -eu

cd "$(dirname "$0")/../.."
reference=docs/openapi.yaml
generated=$(mktemp)
trap 'rm -f "$generated"' EXIT

php bin/console api:openapi:export --yaml --output="$generated" --quiet

if [ ! -f "$reference" ]; then
    echo "Échec : le contrat de référence $reference n'existe pas." >&2
elif diff -u --label "$reference (commité)" --label "contrat généré par le code" "$reference" "$generated"; then
    echo "Le contrat OpenAPI correspond au code ($reference)."
    exit 0
else
    echo >&2
    echo "Échec : le contrat OpenAPI généré par le code diverge de $reference (diff ci-dessus)." >&2
fi
echo "Si le changement de l'API est voulu, régénérez le contrat puis commitez-le :" >&2
echo "  docker compose exec app php bin/console api:openapi:export --yaml --output=docs/openapi.yaml" >&2
echo "Sinon, corrigez le code : le contrat décrit ce que l'API doit faire." >&2
exit 1
