#!/usr/bin/env bash
# Builds a complete Laravel 13 project around the skyv2 source files.
# Run it once, inside this folder:   bash setup.sh
set -euo pipefail
cd "$(dirname "$0")"

need() { command -v "$1" >/dev/null 2>&1 || { echo "✗ '$1' is required but was not found."; exit 1; }; }
need php; need composer; need node; need npm

php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || { echo "✗ Laravel 13 needs PHP 8.3 or newer."; exit 1; }

if [ -f artisan ]; then
  echo "• Laravel skeleton already present, skipping download."
else
  echo "• Downloading the Laravel skeleton…"
  SKEL_DIR="$(mktemp -d)"
  composer create-project laravel/laravel "$SKEL_DIR/app" --no-scripts --prefer-dist --no-interaction
  # -n = never overwrite: files from skyv2 always win over the skeleton's
  cp -rn "$SKEL_DIR/app/." .
  rm -rf "$SKEL_DIR"
fi

[ -f .env ] || cp .env.example .env

echo "• Installing PHP packages…"
composer require inertiajs/inertia-laravel:^3.0 tightenco/ziggy:^2.0 spatie/browsershot:^5.0 --no-interaction

echo "• Installing JavaScript packages…"
npm install
npm install -D vue @vitejs/plugin-vue @tailwindcss/vite tailwindcss laravel-vite-plugin vite \
  @inertiajs/vue3@^3 primevue@4.5.4 @primevue/core@4.5.4 @primevue/icons@4.5.4 @primevue/auto-import-resolver@4.5 @primeuix/themes primeicons unplugin-vue-components chart.js \
  @tiptap/core@^2 @tiptap/pm@^2 @tiptap/vue-3@^2 @tiptap/starter-kit@^2 @tiptap/extension-underline@^2 \
  @tiptap/extension-link@^2 @tiptap/extension-text-align@^2 @tiptap/extension-text-style@^2 \
  @tiptap/extension-color@^2 @tiptap/extension-font-family@^2 @tiptap/extension-highlight@^2 \
  @tiptap/extension-table@^2 @tiptap/extension-table-row@^2 @tiptap/extension-table-header@^2 @tiptap/extension-table-cell@^2
npm install puppeteer
npx puppeteer browsers install chrome-headless-shell

echo "• Configuring…"
php artisan key:generate --force
# Invitation / reset links stay valid for 72 hours (default is 60 minutes)
sed -i.bak "s/'expire' => 60,/'expire' => 4320,/" config/auth.php && rm -f config/auth.php.bak
if ! grep -q "COMPANY_NAME" .env; then cat env.additions >> .env; fi
sed -i.bak 's/^APP_NAME=.*/APP_NAME=Sky/' .env && rm -f .env.bak
[ -f database/database.sqlite ] || { grep -q "DB_CONNECTION=sqlite" .env && touch database/database.sqlite || true; }

echo "• Creating the database…"
php artisan migrate --seed --force

echo "• Building assets…"
npm run build

cat <<MSG

✓ skyv2 is ready.
  Start it with:   composer run dev     (or: php artisan serve  +  npm run dev)
  Sign in with:    kokonacci@gmail.com / 12345678   (change the password after the first login)

  Next: edit .env (database, MAIL_*, COMPANY_*, BROWSERSHOT_*) — see README.md
MSG
