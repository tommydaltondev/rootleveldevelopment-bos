#!/usr/bin/env bash
# Deploy the latest origin/main to this server checkout.
# Run on the server from anywhere:  bash ~/public_html/rootleveldevelopment-bos/scripts/deploy.sh
#
# Safe by design:
#   - refuses to run if tracked files were edited on the server (e.g. by an SFTP upload),
#     so nothing on the server is silently overwritten;
#   - only fast-forwards; it never rewrites history or deletes untracked files
#     (.env, vendor/, storage/ and other ignored files are never touched);
#   - puts the site in maintenance mode while it works and always brings it back up.
# Roll back:  git log --oneline -5   then   git reset --hard <previous-commit>
#             then   bash scripts/deploy.sh --no-pull
#             (the next normal deploy fast-forwards back to the latest origin/main)

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

NO_PULL=0
[[ "${1:-}" == "--no-pull" ]] && NO_PULL=1

if [[ $NO_PULL -eq 0 ]]; then
    if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
        echo "ABORTED: tracked files were changed on the server:" >&2
        git status --short --untracked-files=no >&2
        echo "Commit those changes locally and push, or discard them here with: git checkout -- <file>" >&2
        exit 1
    fi

    echo "==> Fetching from GitHub"
    git fetch origin
    BEFORE="$(git rev-parse --short HEAD)"
    AFTER="$(git rev-parse --short origin/main)"
    if [[ "$BEFORE" == "$AFTER" ]]; then
        echo "Already at $AFTER; re-running the install and cache steps."
    else
        echo "==> Updating $BEFORE -> $AFTER"
        git log --oneline "$BEFORE..origin/main"
    fi
fi

echo "==> Maintenance mode on"
php artisan down --retry=15 || true
trap 'echo "==> Maintenance mode off"; php artisan up' EXIT

if [[ $NO_PULL -eq 0 ]]; then
    git merge --ff-only origin/main
fi

echo "==> Installing PHP dependencies"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Running database migrations"
php artisan migrate --force

echo "==> Rebuilding caches"
php artisan optimize:clear
php artisan optimize

echo "==> Deployed $(git rev-parse --short HEAD) ($(git log -1 --format=%s))"
