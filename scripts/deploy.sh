#!/usr/bin/env bash
#
# 共用サーバーへデプロイする。サーバーに Composer と Node.js がないため、手元の Docker でビルドして送る。
# コミット済みの内容（HEAD）だけを送る。
#
#   ./scripts/deploy.sh               ビルドして送り、マイグレーションまで行う
#   ./scripts/deploy.sh --build-only  ビルドだけを確認する（サーバーには接続しない）
#
# 接続先は .env.deploy に書く（Git には入れない）
#   DEPLOY_SSH=ユーザー名@ホスト名
#   DEPLOY_KEY=~/.ssh/秘密鍵
set -euo pipefail

cd "$(dirname "$0")/.."

APP_DIR=apps/shift-attendance # ホームからの相対パス。ブラウザからは見えない場所
URL_PATH=/shift-attendance # 1つのドメインに複数のアプリを置けるよう、サブフォルダで公開する
WEB_DIR=www$URL_PATH # このアプリ専用。余分なファイルは消す
PHP=/usr/local/php/8.3/bin/php
IMAGE=sail-8.4/app

BUILD=$(mktemp -d)
trap 'rm -rf "$BUILD"' EXIT
mkdir "$BUILD/app" "$BUILD/www"

echo "==> ビルド: $(git log -1 --format='%h %s')"
git archive HEAD | tar -x -C "$BUILD/app"
# 依存パッケージは並列に取得し、2回目からは Docker のボリュームに残したキャッシュを使う
docker run --rm --entrypoint bash -v "$BUILD/app:/var/www/html" -v shift-deploy-cache:/cache \
    -e COMPOSER_CACHE_DIR=/cache/composer -e npm_config_cache=/cache/npm -e URL_PATH="$URL_PATH" -w /var/www/html "$IMAGE" -euc '
    export COMPOSER_ALLOW_SUPERUSER=1
    # 画面側のURLは、ビルドのときの APP_URL と ASSET_URL のパスで決まる
    sed "s#^APP_URL=.*#APP_URL=http://localhost$URL_PATH#" .env.example > .env
    echo "ASSET_URL=$URL_PATH" >> .env
    composer install --no-dev --no-interaction --prefer-dist --no-progress &
    composer_pid=$!
    npm ci --no-audit --no-fund --prefer-offline
    wait "$composer_pid"
    php artisan key:generate
    npm run build
    rm -rf .env node_modules
'
test -f "$BUILD/app/public/build/manifest.json"

# 公開フォルダには public の中身だけを置き、index.php から本体を読み込む
cp -R "$BUILD/app/public/." "$BUILD/www/"
sed "s#__DIR__.'/../#__DIR__.'/../../$APP_DIR/#" "$BUILD/app/public/index.php" > "$BUILD/www/index.php"
test "$(grep -c "'/../../$APP_DIR/" "$BUILD/www/index.php")" -eq 3

if [ "${1:-}" = '--build-only' ]; then
    du -sh "$BUILD/app" "$BUILD/www"
    cat "$BUILD/www/index.php"
    echo '==> ビルドできました（サーバーには送っていません）'
    exit 0
fi

# shellcheck source=/dev/null
source .env.deploy
SSH="ssh -i ${DEPLOY_KEY/#\~/$HOME} -o IdentitiesOnly=yes -o BatchMode=yes"

echo '==> 転送'
$SSH "$DEPLOY_SSH" 'sh -s' <<REMOTE
set -eu
mkdir -p ~/$APP_DIR ~/$WEB_DIR && cd ~/$APP_DIR
mkdir -p storage/logs storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views
if [ -f .env ] && [ -f artisan ]; then $PHP artisan down --retry=60; fi
REMOTE
rsync -az --delete -e "$SSH" \
    --exclude=/.env --exclude=/storage --exclude=/tests --exclude=/docs --exclude=/.github \
    "$BUILD/app/" "$DEPLOY_SSH:$APP_DIR/"

if ! $SSH "$DEPLOY_SSH" "test -f $APP_DIR/.env"; then
    echo "==> サーバーに ~/$APP_DIR/.env がありません。.env.production.example を元に作ってから、もう一度実行してください"
    exit 1
fi

echo '==> 公開'
rsync -az --delete -e "$SSH" "$BUILD/www/" "$DEPLOY_SSH:$WEB_DIR/"
# 途中で失敗したときは、メンテナンス画面のまま止まる
$SSH "$DEPLOY_SSH" 'sh -s' <<REMOTE
set -eu
cd ~/$APP_DIR
$PHP artisan migrate --force
# ルートをキャッシュすると、サブフォルダのトップが405エラーになる
$PHP artisan route:clear
$PHP artisan optimize --except=routes
$PHP artisan up
REMOTE
echo '==> 完了'
