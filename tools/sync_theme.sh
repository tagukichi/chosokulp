#!/bin/bash
# 確認用の静的版（v2/）の内容を、WordPress テーマ（wp-theme/chosoku-lp/）に反映する。
#   1. LP本体（template-parts/lp.php と「選ばれる理由」のSVG）を v2/index.html から生成
#   2. style.css（テーマのヘッダー14行 + v2/style.css）
#   3. JS と画面画像をコピー
#   4. 確認用の特商法ページ（v2/tokusho.html）とコラムページ（v2/column/）をテーマの出力から書き出す
# 使い方: bash tools/sync_theme.sh   （リポジトリのルートで実行）
set -euo pipefail
cd "$(dirname "$0")/.."
T=wp-theme/chosoku-lp

python3 -I tools/build_lp_php.py "$(pwd)"

head -14 "$T/style.css" > /tmp/chosoku-theme-header.$$
cat /tmp/chosoku-theme-header.$$ v2/style.css > "$T/style.css"
rm -f /tmp/chosoku-theme-header.$$

cp v2/script.js "$T/assets/js/lp.js"
mkdir -p "$T/assets/img/screens"
cp v2/assets/screens/*.jpg "$T/assets/img/screens/"
cp v2/assets/logo-chohaya.png "$T/assets/img/logo-chohaya.png"

# コラムの原稿とアイキャッチ画像（テーマに同梱して、管理画面から下書きとして取り込めるようにする）
rm -rf "$T/bundled-columns" "$T/assets/img/columns" v2/assets/columns
mkdir -p "$T/bundled-columns" "$T/assets/img/columns" v2/assets/columns
cp columns/[0-9]*.html "$T/bundled-columns/"
cp columns/images/*.jpg "$T/assets/img/columns/"
cp columns/images/*.jpg v2/assets/columns/

# 確認用の特商法ページ（未入力の状態）
php tools/render_theme.php tokusho v2/tokusho.html --static=

# 確認用のコラムページ
rm -rf v2/column
php tools/render_theme.php home v2/column/index.html --static=../
for f in columns/*.html; do
  slug=$(grep -m1 '^slug:' "$f" | sed 's/^slug:[[:space:]]*//')
  php tools/render_theme.php "single:$slug" "v2/column/$slug.html" --static=../
done

for f in $(find "$T" -name '*.php'); do php -l "$f" > /dev/null; done
echo "sync done"
