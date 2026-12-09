#!/bin/bash
# Lance PHPStan sur le module avec le PHP local de dev/php/ et la configuration dev/checks/phpstan.neon.
#
# Usage (depuis n'importe quel dossier) :
#   dev/checks/phpstan.sh                      analyse tout le PHP du module (hors dev/, docs/, .agents/, .claude/)
#   dev/checks/phpstan.sh --generate-baseline  crée dev/checks/phpstan-baseline.neon (à inclure dans phpstan.neon)
#   dev/checks/phpstan.sh <options PHPStan>    toute autre option est transmise à « phpstan analyse »
#
# Prérequis : dev/setup/fetch-php.sh, dev/setup/fetch-tools.sh et python3 dev/setup/sync-refs.py --only dolibarr.
set -euo pipefail

# Ce script et sa configuration sont dans dev/checks/ ; PHP, PHPStan et les références sont dans dev/
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
DEV_DIR="$(cd "$SCRIPT_DIR/.." && pwd -P)"
ROOT_DIR="$(cd "$DEV_DIR/.." && pwd -P)"
PHP="$DEV_DIR/php/php"
PHPSTAN="$DEV_DIR/tools/phpstan.phar"

case "${1:-}" in
    -h|--help) sed -n '2,9p' "${BASH_SOURCE[0]}"; exit 0 ;;
esac

# 1. Prérequis
if [ ! -x "$PHP" ]; then
    echo "❌ Erreur : $PHP introuvable. Lancez d'abord dev/setup/fetch-php.sh."
    exit 1
fi
if [ ! -f "$PHPSTAN" ]; then
    echo "❌ Erreur : $PHPSTAN introuvable. Lancez d'abord dev/setup/fetch-tools.sh."
    exit 1
fi
if [ ! -d "$DEV_DIR/dolibarr/htdocs" ]; then
    echo "❌ Erreur : dev/dolibarr/htdocs introuvable. Lancez d'abord python3 dev/setup/sync-refs.py --only dolibarr."
    exit 1
fi

# Rien à analyser tant que le module n'a aucun fichier PHP (mêmes dossiers exclus que dans phpstan.neon)
if [ -z "$(find "$ROOT_DIR" \( -path "$ROOT_DIR/dev" -o -path "$ROOT_DIR/docs" -o -path "$ROOT_DIR/.agents" \
        -o -path "$ROOT_DIR/.claude" -o -path "$ROOT_DIR/.git" \) -prune -o -type f -name '*.php' -print -quit)" ]; then
    echo "ℹ️  Aucun fichier PHP à analyser dans le module pour l'instant (dev/, docs/, .agents/ et .claude/ exclus)."
    exit 0
fi

# 2. Analyse. La mémoire par défaut du PHP statique (128M) ne suffit pas pour lire les sources de Dolibarr.
ARGS=()
for arg in "$@"; do
    if [ "$arg" = "--generate-baseline" ]; then
        ARGS+=("--generate-baseline=$SCRIPT_DIR/phpstan-baseline.neon")
    else
        ARGS+=("$arg")
    fi
done
exec "$PHP" "$PHPSTAN" analyse -c "$SCRIPT_DIR/phpstan.neon" --memory-limit=1G "${ARGS[@]}"
