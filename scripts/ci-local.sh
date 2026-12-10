#!/usr/bin/env bash
# CI locale (plan §0.6) : Pint, Larastan, extraction du statique (--check), PHPUnit, audits, build Vite.
# Usage : bash scripts/ci-local.sh [--fast]   (--fast saute audits et build)
# Les étapes sont séquentielles : ne jamais lancer deux PHPUnit en même temps (base besyp_laravel_test partagée).
set -u
cd "$(dirname "$0")/.."
FAST=0; [ "${1:-}" = "--fast" ] && FAST=1
FAILED=()

step() { # nom, commande...
  local name="$1"; shift
  echo; echo "=== $name ==="
  if "$@"; then echo "--- OK : $name"; else echo "--- ECHEC : $name"; FAILED+=("$name"); fi
}

step "Pint (style, sans correction)"        vendor/bin/pint --test
step "Larastan"                             vendor/bin/phpstan analyse --memory-limit=1G --no-progress
step "Extraction du statique (--check)"     php artisan besyp:extract-static --check
# Le build précède PHPUnit : les tests de budget (phase 9) lisent public/build/manifest.json
[ "$FAST" = "0" ] && step "Build Vite"      npm run build
step "PHPUnit"                              php artisan test --compact
if [ "$FAST" = "0" ]; then
  step "composer audit"                     composer audit --no-interaction
  step "npm audit (production)"             npm audit --omit=dev
fi

echo
if [ ${#FAILED[@]} -eq 0 ]; then echo "CI locale : tout est vert."; exit 0; fi
echo "CI locale : ${#FAILED[@]} étape(s) en échec : ${FAILED[*]}"; exit 1
