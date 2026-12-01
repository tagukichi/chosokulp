# 調速（ちょーはや）LP

不動産調査業務を支援するクラウド型ソフトウェア「調速（ちょーはや）」のランディングページ。

- **公開中のLP**：https://usachim.com/cho-haya/ （WordPress・テーマ `wp-theme/chosoku-lp/`）
- **確認用の静的版**：`v2/`（GitHub Pages で表示確認するためのもの。検索には載せない設定）

## 構成

```
index.html        公開中のLPへの転送ページ（旧版の置き場所）
v2/               確認用の静的版（index.html / style.css / script.js / assets/）
wp-theme/chosoku-lp/   WordPress テーマ（クラシックテーマ）。詳細は同フォルダの README.md
columns/          コラムの原稿と運用メモ
```

## 作業の流れ

1. デザイン・文言は `v2/` を先に直す
2. テーマの `template-parts/lp.php` と `style.css` は `v2/` から生成する（手で二重に直さない）
3. テーマを ZIP にして WordPress にアップロード

## ドキュメント

- `SPEC.md`：初版の確定仕様（履歴）
- `CLASS42_WORDING.md`：商標（42類）に合わせた文言整理の記録
- `LP_UPDATE_2026-11.md`：2026年11月アップデートの反映記録
