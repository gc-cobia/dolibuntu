#!/bin/bash
# Analyse le JavaScript (js/) et le CSS (css/, fichiers .css de theme/) du module avec Biome et la configuration
# dev/checks/biome.jsonc. Les theme/**/*.css.php sont du PHP : Biome ne les analyse pas (voir dev/checks/phpstan.sh).
#
# Usage (depuis n'importe quel dossier) :
#   dev/checks/biome.sh                       analyse js/, css/ et les .css de theme/ (ceux qui existent) ;
#                                             échoue au moindre avertissement ou erreur
#   dev/checks/biome.sh --write               applique en plus les corrections sûres proposées par Biome (relire le diff)
#   dev/checks/biome.sh <options> <fichiers>  toute autre option est transmise à « biome lint » ; des fichiers
#                                             donnés (relatifs à la racine du dépôt) remplacent les cibles par défaut ;
#                                             les options à valeur s'écrivent --option=valeur (ex. --reporter=github)
#
# Prérequis : dev/setup/fetch-tools.sh.
set -euo pipefail

# Ce script et sa configuration sont dans dev/checks/ ; Biome est dans dev/tools/
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
ROOT_DIR="$(cd "$SCRIPT_DIR/../.." && pwd -P)"
BIOME="$ROOT_DIR/dev/tools/biome"

case "${1:-}" in
    -h|--help) sed -n '2,13p' "${BASH_SOURCE[0]}"; exit 0 ;;
esac

if [ ! -x "$BIOME" ]; then
    echo "❌ Erreur : $BIOME introuvable. Lancez d'abord dev/setup/fetch-tools.sh."
    exit 1
fi

# Les options commencent par « - » ; le reste désigne les fichiers ou dossiers à analyser
OPTIONS=()
TARGETS=()
for arg in "$@"; do
    case "$arg" in
        -*) OPTIONS+=("$arg") ;;
        *)  TARGETS+=("$arg") ;;
    esac
done
cd "$ROOT_DIR"
if [ "${#TARGETS[@]}" -eq 0 ]; then
    # Cibles par défaut, seulement celles qui existent : js/, css/ et les fichiers .css (pas .css.php) de theme/
    for dir in js css; do
        if [ -d "$dir" ]; then
            TARGETS+=("$dir")
        fi
    done
    if [ -d theme ]; then
        while IFS= read -r -d '' file; do
            TARGETS+=("$file")
        done < <(find theme -type f -name '*.css' -print0 | sort -z)
    fi
    if [ "${#TARGETS[@]}" -eq 0 ]; then
        echo "ℹ️  Rien à analyser pour l'instant : ni js/, ni css/, ni fichier .css dans theme/."
        exit 0
    fi
fi

# Le code ne compte aucun avertissement : tout nouvel avertissement fait échouer l'analyse
exec "$BIOME" lint --config-path="$SCRIPT_DIR/biome.jsonc" --max-diagnostics=none --error-on-warnings \
    "${OPTIONS[@]}" "${TARGETS[@]}"
