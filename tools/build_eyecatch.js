// コラムのアイキャッチ画像を書き出す。
// 使い方: NODE_PATH=<playwright-core のある node_modules> node tools/build_eyecatch.js
//   columns/images/eyecatch.html の .card[data-slug] を 1200×675 で撮影し、columns/images/<slug>.jpg を作る（JPEG 変換は ImageMagick）
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright-core');
(async () => {
  const dir = path.resolve(__dirname, '../columns/images');
  const browser = await chromium.launch({ executablePath: process.env.CHROME || '/opt/pw-browsers/chromium', args: ['--no-sandbox'] });
  const page = await (await browser.newContext({ viewport: { width: 1240, height: 800 }, deviceScaleFactor: 1 })).newPage();
  await page.goto('file://' + path.join(dir, 'eyecatch.html'), { waitUntil: 'networkidle' });
  await page.evaluate(() => document.fonts.ready);
  const cards = page.locator('.card[data-slug]');
  for (let i = 0; i < await cards.count(); i++) {
    const slug = await cards.nth(i).getAttribute('data-slug');
    const png = path.join(dir, slug + '.png');
    await cards.nth(i).screenshot({ path: png });
    execFileSync('convert', [png, '-strip', '-interlace', 'Plane', '-quality', '86', path.join(dir, slug + '.jpg')]);
    require('fs').unlinkSync(png);
    console.log('wrote', slug + '.jpg');
  }
  await browser.close();
})();
