# tools

静的版（`v2/`）と WordPress テーマ（`wp-theme/chosoku-lp/`）をそろえるためのスクリプトです。

| ファイル | 役割 |
|---|---|
| `sync_theme.sh` | `v2/` の内容をテーマに反映する（下の2つをまとめて実行）。`bash tools/sync_theme.sh` |
| `build_lp_php.py` | `v2/index.html` から、テーマの `template-parts/lp.php` と「選ばれる理由」のSVGを生成する |
| `render_theme.php` | WordPress を使わずにテーマの出力を HTML に書き出す（確認用）。`v2/column/` もこれで作る |
| `htmlcheck.py` | HTML のタグの閉じ忘れを調べる。`python3 -I tools/htmlcheck.py v2/index.html` |

## 作業の流れ

1. `v2/index.html`・`v2/style.css`・`v2/script.js` を直す
2. `bash tools/sync_theme.sh` でテーマと確認用のコラムページに反映する
3. テーマを ZIP にする：`cd wp-theme && zip -r ../dist/chosoku-lp.zip chosoku-lp`

`template-parts/lp.php`、`template-parts/why/*.php`、テーマの `style.css`（15行目以降）、`v2/column/` は生成物です。
直接は編集せず、元になるファイル（`v2/` や `tools/build_lp_php.py`、`columns/*.html`）を直してください。
