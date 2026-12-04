# -*- coding: utf-8 -*-
"""v2/index.html の静的ブロックを流用して、WPテーマの template-parts/lp.php を生成する。
ACFで編集できる箇所（特長・選ばれる理由・案件管理表・FAQ）はPHPで組み立てる。
使い方: python3 -I tools/build_lp_php.py <リポジトリのルート>（通常は tools/sync_theme.sh から実行）
"""
import io, re, sys

REPO = sys.argv[1].rstrip('/') + '/'
html = io.open(REPO + 'v2/index.html', encoding='utf-8').read()
old_php = io.open(REPO + 'wp-theme/chosoku-lp/template-parts/lp.php', encoding='utf-8').read()


def to_tabs(block):
    """v2 の2スペースインデント（main直下=4スペース）を、テーマのタブ（main直下=1タブ）に変換。"""
    out = []
    for line in block.split('\n'):
        m = re.match(r'^( *)(.*)$', line)
        n = len(m.group(1))
        tabs = max(0, n // 2 - 1)
        out.append('\t' * tabs + m.group(2) if m.group(2) else '')
    return '\n'.join(out)


def section(name):
    """data-section="name" の <section> を、直前のコメント行ごと切り出す。"""
    i = html.index('<section data-section="%s"' % name)
    c = html.rfind('<!-- =', 0, i)
    start = html.rfind('\n', 0, c) + 1
    nxt = html.find('<!-- =', i)
    if nxt == -1:
        nxt = len(html)
    end = html.rfind('</section>', i, nxt) + len('</section>')  # 中に入れ子の <section> があっても外側で閉じる
    return to_tabs(html[start:end])


def between(start_marker, end_marker, include_end=True):
    i = html.index(start_marker)
    start = html.rfind('\n', 0, i) + 1
    j = html.index(end_marker, i)
    end = j + (len(end_marker) if include_end else 0)
    return to_tabs(html[start:end])


PLAY_SVG = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M10 8.6v6.8l5.4-3.4z" fill="currentColor" stroke="none"/></svg>'
hero = section('hero')
# 紹介動画：FVのボタンと使い方セクションの埋め込みは、ACFで動画を設定したときだけ出す
hero = re.sub(r'(\t*)<!-- fvvideo:start -->.*?<!-- fvvideo:end -->', lambda m: (
    m.group(1) + "<?php if ($chosoku_video && $chosoku_video['fv']) : ?>\n"
    + m.group(1) + "\t<a href=\"#how-video\" class=\"btn btn-outline btn-lg btn-video\">" + PLAY_SVG + "紹介動画を見る<?php echo $chosoku_video['length'] !== '' ? '（' . esc_html($chosoku_video['length']) . '）' : ''; ?></a>\n"
    + m.group(1) + "<?php endif; ?>"), hero, flags=re.S)
problem = section('problem')
features = section('features')
how = section('how')
how = re.sub(r'(\t*)<!-- video:start -->.*?<!-- video:end -->', lambda m: (
    m.group(1) + "<?php if ($chosoku_video) : ?>\n"
    + m.group(1) + "\t<div class=\"how-video reveal\" id=\"how-video\">\n"
    + m.group(1) + "\t\t<p class=\"how-video-title\">" + PLAY_SVG + "<?php echo esc_html($chosoku_video['title']); ?></p>\n"
    + m.group(1) + "\t\t<div class=\"how-video-frame\"><?php echo $chosoku_video['html']; // 埋め込みHTML（chosoku_intro_video() でエスケープ済み） ?></div>\n"
    + m.group(1) + "\t</div>\n"
    + m.group(1) + "<?php endif; ?>"), how, flags=re.S)
ai_mock = between('<div class="mock-card aim" data-ai-demo', '<div class="aim-status">')
# aim-status 行と閉じタグまで含める
ai_mock_end = html.index('</div>', html.index('<div class="aim-status">'))
ai_mock_end = html.index('</div>', ai_mock_end + 6) + 6
ai_mock = to_tabs(html[html.rfind('\n', 0, html.index('<div class="mock-card aim" data-ai-demo')) + 1:ai_mock_end])
# AIモックは特長02の .sol-visual 内（タブ4つ）に置くので、先頭のインデントを揃える
ai_lines = ai_mock.split('\n')
base = len(ai_lines[0]) - len(ai_lines[0].lstrip('\t'))
ai_mock = '\n'.join(('\t' * (5 + (len(l) - len(l.lstrip('\t')) - base)) + l.lstrip('\t')) if l.strip() else '' for l in ai_lines)

contact = old_php[old_php.index('\t<!-- ============================= お問い合わせ'):]
# 前回の生成で後ろに付けた新着コラム欄は取り除く（何度実行しても同じ結果になるように）
if '\t<!-- ============================= 新着コラム' in contact:
    contact = contact[:contact.index('\t<!-- ============================= 新着コラム')].rstrip() + '\n</main>\n'

d0 = html.index('<!-- 連携図')
d_start = html.rfind('\n', 0, d0) + 1
d_end = html.rfind('\n', 0, html.index('<div class="kanri-cards">', d0))
diagram = to_tabs(html[d_start:d_end].rstrip())


CHECK = '<svg class="ico" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>'

head = '''<?php
/**
 * LP 本体（1ページ完結のセクション群）
 *
 * @package chosoku-lp
 */
$chosoku_login   = chosoku_url('chosoku_login_url', 'https://app.cho-haya.com/');
$chosoku_privacy = chosoku_url('chosoku_privacy_url', 'https://usachim.com/privacy/');
$chosoku_cf7     = trim((string) get_theme_mod('chosoku_cf7_shortcode', ''));
$chosoku_cap     = '※ 画面はイメージです。数値・住所はダミーです。';
$chosoku_video   = chosoku_intro_video(); // 紹介動画（未設定なら null）
?>
<main>

'''

solution = '''	<!-- ============================= ソリューション ============================= -->
	<section data-section="solution" class="solution section" id="solution">
		<div class="container">
			<div class="section-head reveal">
				<p class="eyebrow"><?php echo chosoku_text('solution_eyebrow', '調速 が、その悩みを1画面に。'); ?></p>
				<h2 class="section-title"><?php echo chosoku_text('solution_title', '<span class="nobr">調査 → 価格判断 →</span> <span class="nobr">資料化を、</span><span class="nobr">ひとつの流れで支援。</span>'); ?></h2>
				<p class="section-lead"><?php echo chosoku_text('solution_lead', 'バラバラだった物件調査の作業を1画面に集約。住所の入力から価格の判断、お客様に渡す資料づくりまで、業務の流れをソフトウェアが一気通貫で支援します。'); ?></p>
			</div>

			<!-- 01 -->
			<div class="sol-row">
				<div class="sol-text reveal reveal--left">
					<span class="sol-num">01</span>
					<h3 class="sol-title"><?php echo chosoku_text('solution_1_title', '<span class="nobr">公的データの取得・整理を、</span><span class="nobr">住所1つで</span>'); ?></h3>
					<p class="sol-desc"><?php echo chosoku_text('solution_1_desc', '地図・用途地域・建蔽率/容積率・ハザード・学区・地価・周辺取引事例・周辺施設まで。調査に必要な公的データを自動で取得し、17のセクションに整理して1つの画面に表示します。'); ?></p>
					<ul class="sol-list">
						<?php foreach (chosoku_list('solution_1_li_', array('周辺取引事例は500m・1km・2kmから、事例のある一番近い範囲を自動で選択', 'スーパー・学校・駅まで、距離と徒歩分数つき', '右側の調査メニューで、見たい項目へすぐ移動')) as $li) : ?>
							<li>CHECK<?php echo esc_html($li); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="sol-visual reveal reveal--right">
					<figure class="shot">
						<?php echo chosoku_screen_img('solution_1_image', 'assets/img/screens/sol-01.jpg', 1040, 498, '周辺取引事例（表示範囲と取引事例一覧）'); ?>
						<figcaption class="shot-cap"><?php echo esc_html($chosoku_cap); ?></figcaption>
					</figure>
				</div>
			</div>

			<!-- 02 -->
			<div class="sol-row sol-row--reverse">
				<div class="sol-text reveal reveal--left">
					<span class="sol-num">02</span>
					<h3 class="sol-title"><?php echo chosoku_text('solution_2_title', '<span class="nobr">価格の目安と提案文づくりを、</span><span class="nobr">AIが支援</span>'); ?></h3>
					<p class="sol-desc"><?php echo chosoku_text('solution_2_desc', '周辺の取引事例・公示地価やWeb上の募集賃料をもとに、坪単価・家賃の目安を築年別の表で整理。解体して売る場合の解体費の概算や、お客様向け提案文の下書きも作成します。いずれも営業担当の判断を支える社内向けの参考情報です。'); ?></p>
					<ul class="sol-list">
						<?php foreach (chosoku_list('solution_2_li_', array('AI参考価格（売買・賃貸）：築年別の目安を表で', 'AI解体費（概算）：坪単価に含まれない費用も明示', 'AIが作成した部分は枠で囲んで表示')) as $li) : ?>
							<li>CHECK<?php echo esc_html($li); ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="sol-note"><?php echo chosoku_text('solution_2_note', '※ AIの目安は参考値です。不動産の評価・鑑定を行う機能ではありません。最終的な価格判断は宅地建物取引士の確認のもとで行ってください。'); ?></p>
				</div>
				<div class="sol-visual reveal reveal--right">
AI_MOCK
				</div>
			</div>

			<!-- 03 -->
			<div class="sol-row">
				<div class="sol-text reveal reveal--left">
					<span class="sol-num">03</span>
					<h3 class="sol-title"><?php echo chosoku_text('solution_3_title', '<span class="nobr">価格を決めて、</span><span class="nobr">そのまま提案資料に</span>'); ?></h3>
					<p class="sol-desc"><?php echo chosoku_text('solution_3_desc', '価格の計算表で「自分の考える坪単価」「AIの目安」「解体更地の場合」の3通りを並べて計算。ボタンひとつで営業決定価格に入れ、判断理由とあわせて保存できます。決めた内容はプレゼンシートと案件管理表に反映されます。'); ?></p>
					<ul class="sol-list">
						<?php foreach (chosoku_list('solution_3_li_', array('プレゼンシートは太字・下線・大きさ・色を編集（物件概要の表はマスごと）', '印刷（PDF）・PowerPoint・Excelで出力', 'お客様向けのシートにはAIの参考価格を載せない設計')) as $li) : ?>
							<li>CHECK<?php echo esc_html($li); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="sol-visual reveal reveal--right">
					<figure class="shot shot--layered">
						<?php echo chosoku_screen_img('solution_3_image', 'assets/img/screens/sol-03.jpg', 1040, 858, '価格の計算表と最終判断（営業決定価格・判断理由）'); ?>
						<?php echo chosoku_screen_img('solution_3_image_sub', 'assets/img/screens/sol-03b.jpg', 560, 593, 'プレゼンシートの書式編集ツール（太字・下線・大きさ・色）', 'shot-overlay'); ?>
						<figcaption class="shot-cap"><?php echo esc_html($chosoku_cap); ?></figcaption>
					</figure>
				</div>
			</div>

			<!-- 04 -->
			<div class="sol-row sol-row--reverse">
				<div class="sol-text reveal reveal--left">
					<span class="sol-num">04</span>
					<h3 class="sol-title"><?php echo chosoku_text('solution_4_title', '<span class="nobr">建築に制限がある土地に、</span><span class="nobr">調査の最初で気づける</span>'); ?></h3>
					<p class="sol-desc"><?php echo chosoku_text('solution_4_desc', '市街化調整区域、またはその境界付近と判定された物件は、赤い枠で「要確認」と表示。確認の手順と国土交通省の地図を開くボタンを用意し、都市計画課への確認漏れを防ぎます。'); ?></p>
					<ul class="sol-list">
						<?php foreach (chosoku_list('solution_4_li_', array('確認の手順を①②③で案内', '出典は一次情報源へのリンク付き', 'AIは補助、最終判断は宅地建物取引士')) as $li) : ?>
							<li>CHECK<?php echo esc_html($li); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="sol-visual reveal reveal--right">
					<figure class="shot shot--narrow">
						<?php echo chosoku_screen_img('solution_4_image', 'assets/img/screens/sol-04.jpg', 1010, 1395, '市街化調整区域の境界付近を知らせる赤い枠と確認の手順'); ?>
						<figcaption class="shot-cap">※ 画面はイメージです。住所はダミーです。</figcaption>
					</figure>
				</div>
			</div>
		</div>
	</section>'''.replace('CHECK', CHECK).replace('AI_MOCK', ai_mock)

why = '''	<!-- ============================= 選ばれる理由 ============================= -->
	<section data-section="why" class="why section section--alt" id="why">
		<div class="container">
			<div class="section-head reveal">
				<p class="eyebrow"><?php echo chosoku_text('why_eyebrow', 'WHY 調速'); ?></p>
				<h2 class="section-title"><?php echo chosoku_text('why_title', '<span class="nobr">調速が、</span><span class="nobr">現場に選ばれる理由</span>'); ?></h2>
				<p class="section-lead"><?php echo chosoku_text('why_lead', 'スピードだけでなく、不動産業務の“正確さ”と“安心”を支える設計にこだわりました。'); ?></p>
			</div>

			<?php
			$why_texts = array(
				1 => array('出典が見える、根拠のある情報', '法令・地価・取引事例・ハザードは国土交通省などの公的データ、家賃や解体費の目安はWeb上の相場をもとに表示。出典や一次情報源へのリンクを添えています。'),
				2 => array('宅建士の判断を支える設計', 'AIは目安や確認すべき観点を示す補助役。最終的な判断は宅地建物取引士が行う前提で設計しています。'),
				3 => array('業務フローの起点集約', '自治体の窓口ページ、路線価図、ポータルサイトの検索を1画面に集約。同じ物件情報を何度も入力し直す手間をなくします。'),
				4 => array('印刷・PowerPoint・Excel出力が標準装備', '編集したレイアウトのままA4で出力。提案書にも社内の回付資料にも、そのまま使えます。'),
				5 => array('案件管理表とひとつながり', '調べた物件・営業決定価格・判断理由が、そのまま案件管理表に反映。同じ情報を二度入力する必要がありません。'),
				6 => array('全国対応', '用途地域・ハザード・地価・取引事例などのデータ表示は全国に対応。一部の自治体は窓口リンク集付きです。'),
			);
			?>
			<ol class="why-list">
				<?php foreach ($why_texts as $n => $wt) : ?>
					<li class="why-item reveal">
						<?php chosoku_why_figure($n); ?>
						<div class="why-text">
							<span class="why-num"><?php echo esc_html(sprintf('%02d', $n)); ?></span>
							<h3><?php echo chosoku_text('why_' . $n . '_title', 4 === $n ? '<span class="nobr">印刷・PowerPoint・Excel出力が</span><span class="nobr">標準装備</span>' : esc_html($wt[0])); ?></h3>
							<p><?php echo chosoku_text('why_' . $n . '_desc', esc_html($wt[1])); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>'''

integration = '''	<!-- ============================= 案件管理表 ============================= -->
	<?php
	// 案件管理表セクション：ACF優先、未入力は既定値
	$intg_pid = (int) get_option('page_on_front');
	$intg_pid = $intg_pid ? $intg_pid : null;
	$intg_gf  = function_exists('get_field');

	// 任意のメディア（動画URL(埋め込み) > 動画URL(mp4等) > 動画ファイル > 画像）。未設定なら表示しない
	$intg_video_url = $intg_gf ? trim((string) get_field('integration_video_url', $intg_pid)) : '';
	$intg_video     = $intg_gf ? trim((string) get_field('integration_media_video', $intg_pid)) : '';
	$intg_image     = $intg_gf ? trim((string) get_field('integration_media_image', $intg_pid)) : '';
	$intg_embed = '';
	if ($intg_video_url !== '' && function_exists('wp_oembed_get')) {
		$intg_embed = wp_oembed_get($intg_video_url);
		if (!$intg_embed) { $intg_embed = ''; }
	}
	$intg_url_file = ($intg_video_url !== '' && preg_match('/\\.(mp4|webm|ogg|mov)(\\?.*)?$/i', $intg_video_url));

	$kanri_cards = array(
		1 => array(
			'mod'   => 'case',
			'title' => '案件管理',
			'desc'  => '案件ごとに、顧客情報・調査データ・工程表・利回りシミュレーションを1ページで。',
			'li'    => array('案件一覧は優先度・進行状況・担当者で絞り込み', '工程表と全体工程でスケジュールを管理', '全社共有管理・チェックシートで販売準備の遅れがひと目で'),
			'img'   => array('assets/img/screens/kanri-case.jpg', 640, 391, '案件管理の画面'),
		),
		2 => array(
			'mod'   => 'customer',
			'title' => '顧客管理',
			'desc'  => 'お客様を1か所で管理。温度感・進捗・次回アクションがひと目でわかります。',
			'li'    => array('商談記録を6ステップで残せる', '次回アクションの期限切れはアラートでお知らせ', 'スマホは電話ボタンからそのまま発信'),
			'img'   => array('assets/img/screens/kanri-customer.jpg', 640, 386, '顧客管理の画面'),
		),
		3 => array(
			'mod'   => 'portfolio',
			'title' => 'ポートフォリオ',
			'desc'  => '保有物件・レントロール・借入・毎月の収支をまとめて管理。',
			'li'    => array('空室30日超はアラートでお知らせ', 'もしも試算（金利・空室・家賃の変化）', '売却試算と全体まとめ（LTV・DSCR・稼働率など）'),
			'img'   => array('assets/img/screens/kanri-portfolio.jpg', 640, 388, 'ポートフォリオの画面'),
		),
	);
	?>
	<section data-section="integration" class="integration section" id="integration">
		<div class="container">
			<div class="section-head reveal">
				<p class="eyebrow">CASE MANAGEMENT</p>
				<h2 class="section-title"><?php echo chosoku_text('integration_title', '<span class="nobr">案件・顧客・保有物件を、</span><span class="nobr">ひとつの画面で。</span>'); ?></h2>
				<p class="section-lead"><?php echo chosoku_text('integration_lead', '案件管理表は、案件管理・顧客管理・ポートフォリオの3つの機能を備えた、不動産会社向けの業務アプリです。調速で調べた物件は、案件詳細の「調査データ」にそのまま入ります。'); ?></p>
			</div>

DIAGRAM

			<?php if ($intg_embed !== '' || $intg_url_file || $intg_video !== '' || $intg_image !== '') : ?>
				<div class="kanri-media reveal">
					<?php if ($intg_embed !== '') : ?>
						<div class="integration-media integration-embed"><?php echo $intg_embed; // WPコアのoEmbed（YouTube/Vimeo等） ?></div>
					<?php elseif ($intg_url_file) : ?>
						<div class="integration-media"><video src="<?php echo esc_url($intg_video_url); ?>" autoplay muted loop playsinline preload="auto"></video></div>
					<?php elseif ($intg_video !== '') : ?>
						<div class="integration-media"><video src="<?php echo esc_url($intg_video); ?>" autoplay muted loop playsinline preload="auto"></video></div>
					<?php else : ?>
						<div class="integration-media integration-media--light"><img src="<?php echo esc_url($intg_image); ?>" alt="" loading="lazy"></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="kanri-cards">
				<?php foreach ($kanri_cards as $n => $kc) : ?>
					<article class="kanri-card kanri-card--<?php echo esc_attr($kc['mod']); ?> reveal">
						<?php echo chosoku_screen_img('kanri_' . $n . '_image', $kc['img'][0], $kc['img'][1], $kc['img'][2], $kc['img'][3], 'kanri-card-img'); ?>
						<div class="kanri-card-body">
							<h3 class="kanri-card-title"><?php echo chosoku_text('kanri_' . $n . '_title', esc_html($kc['title'])); ?></h3>
							<p class="kanri-card-desc"><?php echo chosoku_text('kanri_' . $n . '_desc', esc_html($kc['desc'])); ?></p>
							<ul class="feature-card-points">
								<?php foreach (chosoku_list('kanri_' . $n . '_li_', $kc['li']) as $li) : ?>
									<li><?php echo esc_html($li); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
			<p class="kanri-note reveal"><?php echo chosoku_text('kanri_note', 'アラート・やることメモ・社内連絡も共通で使え、すべての機能がスマホに対応しています。'); ?></p>
			<p class="shot-cap shot-cap--center">※ 画面はイメージです。会社名・人名・物件名・金額は架空のものです。</p>
		</div>
	</section>'''.replace('DIAGRAM', diagram)

faq = '''	<!-- ============================= FAQ ============================= -->
	<section data-section="faq" class="faq section section--alt" id="faq">
		<div class="container container--narrow">
			<div class="section-head reveal">
				<p class="eyebrow">FAQ</p>
				<h2 class="section-title">よくあるご質問</h2>
			</div>

			<?php $faq_items = chosoku_faq_items(); // ACF優先・未入力は既定（構造化データと共通） ?>
			<div class="faq-list reveal">
				<?php foreach ($faq_items as $faq) : ?>
					<details class="faq-item">
						<summary><?php echo esc_html($faq['q']); ?></summary>
						<div class="faq-body"><p><?php echo nl2br(esc_html($faq['a'])); ?></p></div>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>'''

import os, re as _re
why_dir = REPO + 'wp-theme/chosoku-lp/template-parts/why/'
os.makedirs(why_dir, exist_ok=True)
svgs = _re.findall(r'<figure class="why-figure why-figure--svg">\s*(<svg.*?</svg>)\s*</figure>', html, _re.S)
assert len(svgs) == 6, len(svgs)
for i, sv in enumerate(svgs, 1):
    body = '\n'.join(l.strip() and ('\t' * 6 + l.strip()) or '' for l in sv.split('\n'))
    io.open(why_dir + 'why-%02d.php' % i, 'w', encoding='utf-8').write(
        '<?php\n/**\n * 「選ばれる理由」%02d の SVG アニメーション（v2/index.html から生成）\n *\n * @package chosoku-lp\n */\n?>\n' % i + body + '\n')

columns = '''	<!-- ============================= 新着コラム（公開済みの投稿があるときだけ表示。お問い合わせの下＝フッターの上） ============================= -->
	<?php
	// 「投稿ページ」が設定済みで、公開済みの記事があるときだけ表示する（初期の Hello world! などが出ないように）
	$chosoku_column_url = chosoku_column_nav_url();
	$chosoku_recent     = $chosoku_column_url !== '' ? get_posts(array('numberposts' => 3, 'post_status' => 'publish')) : array();
	if (!empty($chosoku_recent)) :
		?>
		<section data-section="columns" class="lp-columns section" id="columns">
			<div class="container">
				<div class="section-head reveal">
					<p class="eyebrow">COLUMN</p>
					<h2 class="section-title">不動産調査のお役立ちコラム</h2>
				</div>
				<div class="column-grid">
					<?php
					foreach ($chosoku_recent as $post) :
						setup_postdata($post);
						get_template_part('template-parts/column-card');
					endforeach;
					wp_reset_postdata();
					?>
				</div>
				<p class="lp-columns-more reveal"><a href="<?php echo esc_url($chosoku_column_url); ?>" class="btn btn-outline">コラム一覧を見る</a></p>
			</div>
		</section>
	<?php endif; ?>'''

# 新着コラム欄は、お問い合わせの下（フッターのすぐ上）に置く
assert contact.rstrip().endswith('</main>'), 'contact block must end with </main>'
contact_body = contact.rstrip()[:-len('</main>')].rstrip()
out = head + '\n\n'.join([hero, problem, solution, features, how, why, integration, faq]) + '\n\n' + contact_body + '\n\n' + columns + '\n</main>\n'
io.open(REPO + 'wp-theme/chosoku-lp/template-parts/lp.php', 'w', encoding='utf-8').write(out)
print('written', len(out.split('\n')), 'lines')
