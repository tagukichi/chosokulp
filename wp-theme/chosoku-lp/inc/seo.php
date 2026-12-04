<?php
/**
 * SEO：description / OGP / canonical / 構造化データ（JSON-LD）
 *
 * SEOプラグイン（Yoast SEO / All in One SEO / Rank Math / SEO SIMPLE PACK / The SEO Framework）が
 * 有効なときは、タグの重複を避けるため description・OGP・canonical・記事の構造化データは出力しない。
 * LP固有の構造化データ（ソフトウェア・FAQ）はプラグインが出さないため、常に出力する。
 *
 * @package chosoku-lp
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * SEOプラグインが有効か
 */
function chosoku_seo_plugin_active() {
	return defined('WPSEO_VERSION')
		|| defined('AIOSEO_VERSION')
		|| defined('RANK_MATH_VERSION')
		|| defined('SSP_VERSION')
		|| defined('THE_SEO_FRAMEWORK_VERSION');
}

/**
 * LP（トップページ）のタイトル
 *
 * WordPress の既定では「サイト名 – キャッチフレーズ」になり、検索される言葉（不動産調査ソフト・物件調査など）が
 * 入らないため、トップページだけ専用のタイトルにする。
 */
function chosoku_lp_title() {
	$default = '不動産調査ソフト 調速（ちょーはや）｜物件調査・役所調査の下調べを効率化';
	$v       = trim((string) get_theme_mod('chosoku_seo_title', ''));
	return $v !== '' ? $v : $default;
}

/**
 * トップページの <title> を差し替える（SEOプラグインが有効なときはプラグインに任せる）
 *
 * @param string $title 既定のタイトル（空なら WordPress が組み立てる）
 * @return string
 */
function chosoku_document_title($title) {
	if (chosoku_seo_plugin_active() || !is_front_page()) {
		return $title;
	}
	return chosoku_lp_title();
}
add_filter('pre_get_document_title', 'chosoku_document_title', 20);

/**
 * LP（トップページ）の説明文
 */
function chosoku_lp_description() {
	$default = '「調速（ちょーはや）」は、中小不動産業者の不動産調査業務を支援するクラウド型ソフトウェアです。公的データの取得・整理から、AIによる価格の目安や提案文の下書き、価格の計算、プレゼンシートの作成、案件管理表への登録までを支援し、調査業務の生産性を高めます。';
	$v       = trim((string) get_theme_mod('chosoku_meta_description', ''));
	return $v !== '' ? $v : $default;
}

/**
 * コラム一覧の説明文
 */
function chosoku_column_description() {
	$default = '不動産調査の実務に役立つ情報をまとめたコラムです。役所調査の進め方、確認のポイント、資料づくりのコツなどを、調速（ちょーはや）がわかりやすく解説します。';
	$v       = trim((string) get_theme_mod('chosoku_column_description', ''));
	return $v !== '' ? $v : $default;
}

/**
 * 記事の抜粋（抜粋欄があればそれを、無ければ本文の先頭から）
 *
 * @param int $post_id 投稿ID
 * @param int $length  本文から作るときの文字数
 * @return string
 */
function chosoku_excerpt($post_id, $length = 110) {
	$post = get_post($post_id);
	if (!$post) {
		return '';
	}
	if (trim((string) $post->post_excerpt) !== '') {
		return trim(wp_strip_all_tags($post->post_excerpt));
	}
	$text = wp_strip_all_tags(strip_shortcodes($post->post_content));
	$text = trim(preg_replace('/\s+/u', ' ', $text));
	if (function_exists('mb_strlen') && mb_strlen($text) > $length) {
		$text = mb_substr($text, 0, $length) . '…';
	}
	return $text;
}

/**
 * 表示中のページの説明文
 */
function chosoku_page_description() {
	if (is_front_page()) {
		return chosoku_lp_description();
	}
	if (is_singular()) {
		$d = chosoku_excerpt(get_queried_object_id(), 110);
		return $d !== '' ? $d : chosoku_lp_description();
	}
	if (is_category() || is_tag()) {
		$d = trim(wp_strip_all_tags((string) term_description()));
		if ($d !== '') {
			return $d;
		}
	}
	return chosoku_column_description();
}

/**
 * 表示中のページの正規URL（判定できないときは空）
 */
function chosoku_canonical_url() {
	if (is_front_page()) {
		return home_url('/');
	}
	if (is_singular()) {
		return (string) get_permalink(get_queried_object_id());
	}
	$paged = max(1, (int) get_query_var('paged'));
	if (is_home()) {
		$pid = (int) get_option('page_for_posts');
		$url = $pid ? (string) get_permalink($pid) : home_url('/');
		return $paged > 1 ? (string) get_pagenum_link($paged) : $url;
	}
	if (is_category() || is_tag() || is_tax()) {
		$link = get_term_link(get_queried_object());
		if (is_wp_error($link)) {
			return '';
		}
		return $paged > 1 ? (string) get_pagenum_link($paged) : (string) $link;
	}
	return '';
}

/**
 * シェア用画像（記事のアイキャッチ → カスタマイザーのOGP画像 → 同梱画像）
 */
function chosoku_share_image() {
	if (is_singular() && has_post_thumbnail(get_queried_object_id())) {
		$u = get_the_post_thumbnail_url(get_queried_object_id(), 'full');
		if ($u) {
			return (string) $u;
		}
	}
	$mod = trim((string) get_theme_mod('chosoku_og_image', ''));
	return $mod !== '' ? $mod : get_theme_file_uri('assets/img/ogp.jpg');
}

/**
 * description / OGP / canonical（wp_head）
 */
function chosoku_head_meta() {
	if (chosoku_seo_plugin_active()) {
		return;
	}
	$desc  = chosoku_page_description();
	$title = wp_get_document_title();
	$url   = chosoku_canonical_url();

	echo "\n" . '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
	// 固定ページ・投稿の canonical は WordPress 本体が出力する。一覧ページはここで補う
	if ($url !== '' && !is_singular()) {
		echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
	}
	// 検索結果・404 は検索に載せない
	if (is_search() || is_404()) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}
	echo '<meta property="og:type" content="' . (is_singular('post') ? 'article' : 'website') . '">' . "\n";
	echo '<meta property="og:locale" content="ja_JP">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
	if ($url !== '') {
		echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
	}
	echo '<meta property="og:image" content="' . esc_url(chosoku_share_image()) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action('wp_head', 'chosoku_head_meta', 5);

/**
 * 運営会社（構造化データ用）。カスタマイザーで会社名を空欄にすると null（出力しない）
 */
function chosoku_org_schema() {
	$default = '合同会社CHIMWORKS';
	$name    = trim((string) get_theme_mod('chosoku_org_name', $default));
	if ($name === '') {
		return null;
	}
	$org = array('@type' => 'Organization', 'name' => $name);
	if ($name === $default) {
		$org['alternateName'] = '合同会社チムワークス'; // 読みでも同じ会社だと判断できるように
	}
	$url = trim((string) get_theme_mod('chosoku_company_url', ''));
	if ($url !== '' && $url !== '#') {
		$org['url'] = $url;
	}
	return $org;
}

/**
 * 構造化データ（JSON-LD）の出力
 */
function chosoku_jsonld() {
	$home  = home_url('/');
	$org   = chosoku_org_schema();
	$graph = array();

	if (is_front_page()) {
		if (!chosoku_seo_plugin_active()) {
			$graph[] = array(
				'@type'      => 'WebSite',
				'@id'        => $home . '#website',
				'url'        => $home,
				'name'       => get_bloginfo('name'),
				'inLanguage' => 'ja',
			);
		}
		$software = array(
			'@type'                  => 'SoftwareApplication',
			'@id'                    => $home . '#software',
			'name'                   => '調速（ちょーはや）',
			'alternateName'          => array('調速', 'ちょーはや', 'チョーハヤ'),
			'url'                    => $home,
			'description'            => chosoku_lp_description(),
			'applicationCategory'    => 'BusinessApplication',
			'applicationSubCategory' => '不動産調査業務を支援するクラウド型ソフトウェア',
			'operatingSystem'        => 'Web',
			'inLanguage'             => 'ja',
			'image'                  => chosoku_share_image(),
			'audience'               => array('@type' => 'BusinessAudience', 'audienceType' => '不動産会社・宅地建物取引業者'),
			'featureList'            => array(
				'住所の入力で公的データを取得し、17のセクションに整理して表示',
				'AI参考価格（売買・賃貸）：坪単価・家賃の目安を築年別に整理',
				'AI解体費（概算）：構造別の相場と延床面積から総額の目安を計算',
				'価格の計算表と最終判断：営業決定価格と判断理由を記録',
				'プレゼンシート：印刷（PDF）・PowerPoint・Excel で出力',
				'案件管理表（案件管理・顧客管理・ポートフォリオ）との連携',
			),
		);
		if ($org) {
			$software['publisher'] = $org;
		}
		$graph[] = $software;

		$faq = array();
		foreach (chosoku_faq_items() as $item) {
			if (trim((string) $item['q']) === '' || trim((string) $item['a']) === '') {
				continue;
			}
			$faq[] = array(
				'@type'          => 'Question',
				'name'           => $item['q'],
				'acceptedAnswer' => array('@type' => 'Answer', 'text' => $item['a']),
			);
		}
		if (!empty($faq)) {
			$graph[] = array('@type' => 'FAQPage', '@id' => $home . '#faq', 'mainEntity' => $faq);
		}
	} elseif (is_singular('post') && !chosoku_seo_plugin_active()) {
		$id      = get_queried_object_id();
		$url     = (string) get_permalink($id);
		$author  = $org ? $org : array('@type' => 'Organization', 'name' => get_bloginfo('name'), 'url' => $home);
		$graph[] = array(
			'@type'            => 'BlogPosting',
			'@id'              => $url . '#article',
			'headline'         => get_the_title($id),
			'description'      => chosoku_excerpt($id, 110),
			'datePublished'    => get_the_date('c', $id),
			'dateModified'     => get_the_modified_date('c', $id),
			'mainEntityOfPage' => $url,
			'image'            => chosoku_share_image(),
			'inLanguage'       => 'ja',
			'author'           => $author,
			'publisher'        => $author,
		);
		$crumbs     = array(array('ホーム', $home));
		$column_url = chosoku_column_url();
		if ($column_url !== '') {
			$crumbs[] = array('コラム', $column_url);
		}
		$crumbs[] = array(get_the_title($id), $url);
		$list     = array();
		foreach ($crumbs as $i => $c) {
			$list[] = array('@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]);
		}
		$graph[] = array('@type' => 'BreadcrumbList', 'itemListElement' => $list);
	}

	if (empty($graph)) {
		return;
	}
	$json = wp_json_encode(
		array('@context' => 'https://schema.org', '@graph' => $graph),
		JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
	);
	if ($json) {
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}
}
add_action('wp_head', 'chosoku_jsonld', 20);
