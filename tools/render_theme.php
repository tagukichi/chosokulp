<?php
/**
 * WordPress を使わずに、テーマの出力を HTML に書き出す確認用スクリプト。
 * WordPress の関数は、このファイル内の簡易的な代用品（スタブ）で置き換えている。
 *
 * 使い方:
 *   php tools/render_theme.php <context> <out.html> [オプション...]
 *     context   front | home | single:<slug> | page | tokusho | 404
 *     --static=<prefix>   確認用の静的版（v2/）向けのパスで書き出す。prefix は v2/ から見た相対パス（例: ../）
 *     --acf               ACF に一部入力がある状態を再現する
 *     --demo              コラム一覧にダミーの記事を足す（カードの並びの確認用）
 *     --no-columns        公開済みのコラムが無い状態を再現する
 *
 * コラムの記事は columns/*.html（先頭のコメントにタイトルなどを書く）から読み込む。
 */

$ROOT  = dirname(__DIR__);
$THEME = $ROOT . '/wp-theme/chosoku-lp';
$argv_ = $argv;
array_shift($argv_);
$CONTEXT = array_shift($argv_);
$OUT     = array_shift($argv_);
$OPT     = array('static' => null, 'acf' => false, 'demo' => false, 'no-columns' => false);
foreach ($argv_ as $a) {
	if (strpos($a, '--static=') === 0) {
		$OPT['static'] = substr($a, 9);
	} elseif (isset($OPT[ltrim($a, '-')])) {
		$OPT[ltrim($a, '-')] = true;
	}
}
if (!$CONTEXT || !$OUT) {
	fwrite(STDERR, "usage: php tools/render_theme.php <context> <out.html> [--static=../] [--acf] [--demo] [--no-columns]\n");
	exit(1);
}
define('ABSPATH', '/');
$STATIC = $OPT['static'];
$SITE   = 'https://usachim.com/cho-haya/';

/* ---------------- 記事データ ---------------- */
class Stub_Post {
	public $ID, $post_title, $post_name, $post_content, $post_excerpt, $post_date, $post_modified, $category, $post_type = 'post';
}
$POSTS = array();
$CATS  = array();
if (!$OPT['no-columns']) {
	$files = glob($ROOT . '/columns/*.html');
	sort($files);
	foreach ($files as $i => $file) {
		$raw = file_get_contents($file);
		if (!preg_match('/^<!--(.*?)-->\s*/s', $raw, $m)) {
			continue;
		}
		$meta = array();
		foreach (preg_split('/\R/u', trim($m[1])) as $line) {
			if (strpos($line, ':') !== false) {
				list($k, $v)    = explode(':', $line, 2);
				$meta[trim($k)] = trim($v);
			}
		}
		$p                = new Stub_Post();
		$p->ID            = 100 + $i;
		$p->post_title    = $meta['title'];
		$p->post_name     = $meta['slug'];
		$p->post_excerpt  = isset($meta['description']) ? $meta['description'] : '';
		$p->post_date     = (isset($meta['date']) ? $meta['date'] : '2026-12-01') . ' 09:00:00';
		$p->post_modified = $p->post_date;
		$p->category      = isset($meta['category']) ? $meta['category'] : '';
		$p->post_content  = substr($raw, strlen($m[0]));
		$POSTS[]          = $p;
	}
	// カテゴリーに ID を振る
	$CATS = array();
	foreach ($POSTS as $p) {
		if ($p->category !== '' && !isset($CATS[$p->category])) { $CATS[$p->category] = 10 + count($CATS); }
	}
	// WordPress と同じく、新しい記事から順に並べる
	usort($POSTS, function ($a, $b) { return strcmp($b->post_date, $a->post_date); });
	if ($OPT['demo']) {
		$demo = array('市街化調整区域で建築できるか確認する手順', '用途地域の調べ方と、建てられる建物の違い', '解体費用の相場と、見積もりで確認したいポイント', '周辺取引事例の調べ方と、価格の根拠のまとめ方');
		foreach ($demo as $i => $t) {
			$p                = new Stub_Post();
			$p->ID            = 200 + $i;
			$p->post_title    = $t;
			$p->post_name     = 'demo-' . $i;
			$p->post_excerpt  = 'ダミーの記事です。カードの並びを確認するための表示で、実際の記事ではありません。';
			$p->post_date     = '2026-11-' . (20 - $i) . ' 09:00:00';
			$p->post_modified = $p->post_date;
			$p->category      = '物件調査の基本';
			$p->post_content  = '<p>ダミー</p>';
			$POSTS[]          = $p;
		}
	}
}

/* ---------------- 表示中のページ ---------------- */
$Q = array('type' => $CONTEXT, 'post' => null, 'loop' => array(), 'i' => -1, 'in_loop' => false);
if (strpos($CONTEXT, 'single:') === 0) {
	$slug = substr($CONTEXT, 7);
	foreach ($POSTS as $p) {
		if ($p->post_name === $slug) {
			$Q['post'] = $p;
		}
	}
	if (!$Q['post']) {
		fwrite(STDERR, "post not found: $slug\n");
		exit(1);
	}
	$Q['type'] = 'single';
	$Q['loop'] = array($Q['post']);
} elseif ($CONTEXT === 'home') {
	$Q['loop'] = $POSTS;
} elseif ($CONTEXT === 'tokusho') {
	$p               = new Stub_Post();
	$p->ID           = 60;
	$p->post_title   = '特定商取引法に基づく表記';
	$p->post_name    = 'tokusho';
	$p->post_type    = 'page';
	$p->post_content = '';
	$p->post_date    = $p->post_modified = '2026-12-01 09:00:00';
	$p->post_excerpt = '';
	$Q['type']       = 'tokusho';
	$Q['post']       = $p;
	$Q['loop']       = array($p);
} elseif ($CONTEXT === 'page') {
	$p               = new Stub_Post();
	$p->ID           = 50;
	$p->post_title   = '運営会社';
	$p->post_name    = 'company';
	$p->post_type    = 'page';
	$p->post_content = '<p>固定ページの本文の例です。</p><h2>見出し</h2><p>テンプレートを指定していない固定ページは、この形で表示されます。</p>';
	$p->post_date    = $p->post_modified = '2026-12-01 09:00:00';
	$p->post_excerpt = '';
	$Q['post']       = $p;
	$Q['loop']       = array($p);
}
$post = null;

/* ---------------- フック ---------------- */
$HOOKS = array();
function add_action($tag, $fn, $prio = 10, $n = 1) { global $HOOKS; $HOOKS[$tag][$prio][] = $fn; }
function add_filter($tag, $fn, $prio = 10, $n = 1) { add_action($tag, $fn, $prio, $n); }
function do_action($tag) { global $HOOKS; if (empty($HOOKS[$tag])) { return; } ksort($HOOKS[$tag]); foreach ($HOOKS[$tag] as $fns) { foreach ($fns as $fn) { call_user_func($fn); } } }
function apply_filters($tag, $value) { global $HOOKS; if (empty($HOOKS[$tag])) { return $value; } ksort($HOOKS[$tag]); foreach ($HOOKS[$tag] as $fns) { foreach ($fns as $fn) { $value = call_user_func($fn, $value); } } return $value; }
function add_theme_support() {}
function load_theme_textdomain() {}
function __($s) { return $s; }

/* ---------------- パス・URL ---------------- */
function get_theme_file_path($p = '') { global $THEME; return $THEME . '/' . $p; }
function get_template_directory() { global $THEME; return $THEME; }
function get_theme_file_uri($p = '') {
	global $THEME, $STATIC;
	if ($STATIC === null) { return 'file://' . $THEME . '/' . $p; }
	if ($p === 'assets/js/lp.js') { return $STATIC . 'script.js'; }
	return $STATIC . preg_replace('#^assets/img/#', 'assets/', $p);
}
function get_stylesheet_uri() { global $THEME, $STATIC; return $STATIC === null ? 'file://' . $THEME . '/style.css' : $STATIC . 'style.css'; }
function home_url($path = '/') { global $STATIC, $SITE; return $STATIC === null ? $SITE : $STATIC . 'index.html'; }
function stub_post_url($p) {
	global $STATIC, $SITE;
	if ($p->post_type === 'page') { return ($STATIC === null ? $SITE : $STATIC) . $p->post_name . '/'; }
	return $STATIC === null ? $SITE . $p->post_name . '/' : $STATIC . 'column/' . $p->post_name . '.html';
}
function stub_column_url() { global $STATIC, $SITE; return $STATIC === null ? $SITE . 'column/' : $STATIC . 'column/index.html'; }

/* ---------------- 設定値 ---------------- */
function get_theme_mod($k, $d = false) { global $STATIC; if ($STATIC !== null && $k === 'chosoku_tokusho_url') { return $STATIC . 'tokusho.html'; } return $d; }
function get_option($k, $d = false) { $v = array('page_on_front' => 10, 'page_for_posts' => 20, 'default_category' => 1); return isset($v[$k]) ? $v[$k] : $d; }
function get_bloginfo($k = 'name') { return $k === 'charset' ? 'UTF-8' : '調速（ちょーはや）'; }
function bloginfo($k) { echo get_bloginfo($k); }

/* ---------------- エスケープ・文字列 ---------------- */
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function esc_url($s) { return str_replace(array('"', '<', '>'), array('%22', '%3C', '%3E'), (string) $s); }
function wp_strip_all_tags($s) { return trim(strip_tags(preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $s))); }
function strip_shortcodes($s) { return $s; }
function wp_json_encode($d, $f = 0) { return json_encode($d, $f); }
function is_wp_error($v) { return false; }
function do_shortcode($s) { return $s; }
function wp_oembed_get($u) { return false; }

/* ---------------- 条件分岐 ---------------- */
function is_front_page() { global $Q; return $Q['type'] === 'front'; }
function is_home() { global $Q; return $Q['type'] === 'home'; }
function is_single() { global $Q; return $Q['type'] === 'single'; }
function is_page() { global $Q; return in_array($Q['type'], array('page', 'front', 'tokusho'), true); }
function is_singular($t = '') { global $Q; if ($t === 'post') { return $Q['type'] === 'single'; } return in_array($Q['type'], array('single', 'page', 'front', 'tokusho'), true); }
function current_user_can($cap) { return getenv('LOGGED_IN') === '1'; }
function is_category() { return false; }
function is_tag() { return false; }
function is_tax() { return false; }
function is_search() { return false; }
function is_archive() { return false; }
function is_404() { global $Q; return $Q['type'] === '404'; }
function in_the_loop() { global $Q; return $Q['in_loop']; }
function is_main_query() { return true; }
function get_query_var($k) { return 0; }
function get_pagenum_link($n) { return stub_column_url(); }
function term_description() { return ''; }
function get_search_query() { return ''; }

/* ---------------- 投稿 ---------------- */
function get_queried_object_id() { global $Q; if ($Q['post']) { return $Q['post']->ID; } return $Q['type'] === 'front' ? 10 : 0; }
function get_queried_object() { global $Q; return $Q['post']; }
function get_post($id = null) { global $POSTS, $Q, $post; if ($id === null) { return $post; } foreach (array_merge($POSTS, $Q['post'] ? array($Q['post']) : array()) as $p) { if ($p->ID === (int) $id) { return $p; } } return null; }
function get_posts($args = array()) {
	global $POSTS, $CATS;
	if (isset($args['meta_key'])) { return array(); } // 特商法ページの検索など
	$out = array();
	foreach ($POSTS as $p) {
		if (!empty($args['post__not_in']) && in_array($p->ID, array_map('intval', $args['post__not_in']), true)) { continue; }
		if (!empty($args['name']) && $p->post_name !== $args['name']) { continue; }
		if (!empty($args['category__in']) && !in_array(isset($CATS[$p->category]) ? $CATS[$p->category] : 0, $args['category__in'], true)) { continue; }
		$out[] = $p;
	}
	return array_slice($out, 0, isset($args['numberposts']) ? $args['numberposts'] : 5);
}
function wp_count_posts($t = 'post') { global $POSTS; $o = new stdClass(); $o->publish = count($POSTS); return $o; }
function have_posts() { global $Q; if ($Q['i'] + 1 < count($Q['loop'])) { return true; } $Q['in_loop'] = false; return false; }
function the_post() { global $Q, $post; $Q['i']++; $Q['in_loop'] = true; $post = $Q['loop'][$Q['i']]; }
function setup_postdata($p) { global $post; $post = $p; }
function wp_reset_postdata() { global $post, $Q; $post = $Q['post']; }
function get_the_ID() { global $post; return $post ? $post->ID : 0; }
function get_the_title($id = null) { global $post; $p = $id ? get_post($id) : $post; return $p ? $p->post_title : ''; }
function the_title() { echo esc_html(get_the_title()); }
function get_permalink($id = null) {
	global $post;
	if ((int) $id === 20) { return stub_column_url(); }
	$p = $id ? get_post($id) : $post;
	return $p ? stub_post_url($p) : home_url('/');
}
function the_permalink() { echo esc_url(get_permalink()); }
function stub_date($field, $fmt, $id) { global $post; $p = $id ? get_post($id) : $post; $t = strtotime($p->$field . ' +09:00'); return $fmt === 'c' ? date('Y-m-d\TH:i:s', $t + 9 * 3600) . '+09:00' : date($fmt, $t + 9 * 3600); }
function get_the_date($fmt = 'Y.m.d', $id = null) { return stub_date('post_date', $fmt, $id); }
function get_the_modified_date($fmt = 'Y.m.d', $id = null) { return stub_date('post_modified', $fmt, $id); }
function post_class($c = '') { echo 'class="' . esc_attr(trim($c . ' post type-post')) . '"'; }
function the_content() { global $post; echo apply_filters('the_content', $post->post_content); }
function stub_thumb_url($id = null) {
	global $post, $ROOT, $STATIC;
	$p = $id ? get_post($id) : $post;
	if (!$p || $p->post_type !== 'post' || !file_exists($ROOT . '/columns/images/' . $p->post_name . '.jpg')) { return ''; }
	return $STATIC === null ? 'file://' . $ROOT . '/columns/images/' . $p->post_name . '.jpg' : $STATIC . 'assets/columns/' . $p->post_name . '.jpg';
}
function has_post_thumbnail($id = null) { return stub_thumb_url($id) !== ''; }
function get_the_post_thumbnail_url($id = null, $size = '') { return stub_thumb_url($id); }
function get_the_post_thumbnail($id = null, $size = '', $attr = array()) {
	$url = stub_thumb_url($id);
	if ($url === '') { return ''; }
	$a = '';
	foreach ((array) $attr as $k => $v) { $a .= ' ' . $k . '="' . esc_attr($v) . '"'; }
	if (strpos($a, ' alt=') === false) { $a .= ' alt=""'; }
	return '<img src="' . esc_url($url) . '" width="1200" height="675"' . $a . '>';
}
function the_post_thumbnail($size = '', $attr = array()) { echo get_the_post_thumbnail(null, $size, $attr); }
function wp_list_pluck($list, $field) { $o = array(); foreach ($list as $x) { $o[] = is_object($x) ? $x->$field : $x[$field]; } return $o; }
function get_categories($args = array()) {
	global $POSTS, $CATS;
	$out = array();
	foreach ($CATS as $name => $id) {
		$c = new stdClass(); $c->term_id = $id; $c->name = $name; $c->count = 0;
		foreach ($POSTS as $p) { if ($p->category === $name) { $c->count++; } }
		$out[] = $c;
	}
	return $out;
}
function get_the_category($id = null) { global $CATS; $p = $id ? get_post($id) : $GLOBALS['post']; if (!$p || $p->category === '') { return array(); } $c = new stdClass(); $c->term_id = $CATS[$p->category]; $c->name = $p->category; return array($c); }
function get_category_link($id) { return stub_column_url(); }
function get_term_link($t) { return stub_column_url(); }
function single_term_title($prefix = '', $display = true) { return ''; }
function get_the_archive_title() { return 'アーカイブ'; }
function stub_adjacent($dir) { global $POSTS, $post; foreach ($POSTS as $i => $p) { if ($p->ID === $post->ID) { $j = $i + $dir; return isset($POSTS[$j]) ? $POSTS[$j] : null; } } return null; }
function previous_post_link($format, $link) { $p = stub_adjacent(1); if ($p) { echo '<a href="' . esc_url(stub_post_url($p)) . '" rel="prev">' . str_replace('%title', esc_html($p->post_title), $link) . '</a>'; } }
function next_post_link($format, $link) { $p = stub_adjacent(-1); if ($p) { echo '<a href="' . esc_url(stub_post_url($p)) . '" rel="next">' . str_replace('%title', esc_html($p->post_title), $link) . '</a>'; } }
function the_posts_pagination($args = array()) {}
function wp_get_attachment_image_url($id) { return ''; }

/* ---------------- テンプレート ---------------- */
function get_template_part($slug, $name = null, $args = array()) { global $THEME, $post; include $THEME . '/' . $slug . '.php'; }
function get_header() { global $THEME, $post; include $THEME . '/header.php'; }
function get_footer() { global $THEME, $post; include $THEME . '/footer.php'; }
function language_attributes() { echo 'lang="ja"'; }
function body_class() { global $Q; echo 'class="' . esc_attr($Q['type'] === 'front' ? 'home' : $Q['type']) . '"'; }
function wp_body_open() {}
function wp_get_document_title() { global $Q; $t = apply_filters('pre_get_document_title', ''); if ($t !== '') { return $t; } if ($Q['type'] === 'front') { return 'ちょーはや – 不動産調査をスマートに。'; } if ($Q['post']) { return $Q['post']->post_title . ' | 調速（ちょーはや）'; } return ($Q['type'] === '404' ? 'ページが見つかりません' : 'コラム') . ' | 調速（ちょーはや）'; }
function wp_head() {
	global $STATIC, $Q;
	echo '<title>' . esc_html(wp_get_document_title()) . '</title>' . "\n";
	if ($STATIC !== null) {
		echo '<!-- 確認用の静的版（テーマの出力を書き出したもの）。検索に載せない -->' . "\n" . '<meta name="robots" content="noindex, follow">' . "\n";
		// 本文をコピーして WordPress に貼り付けるとき、自動で入る目次が一緒にコピーされないようにする
		echo '<style>.column-toc { -webkit-user-select: none; user-select: none; }</style>' . "\n";
	} elseif (is_singular()) {
		echo '<link rel="canonical" href="' . esc_url(get_permalink(get_queried_object_id())) . '">' . "\n"; // WordPress 本体が出す分
	}
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n" . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+JP:wght@400;500;700;900&display=swap" rel="stylesheet">' . "\n";
	echo '<link rel="stylesheet" href="' . esc_url(get_stylesheet_uri()) . '">' . "\n";
	if ($STATIC === null) { do_action('wp_head'); } // 静的版には description / OGP / 構造化データを出さない
}
function wp_footer() { echo '<script src="' . esc_url(get_theme_file_uri('assets/js/lp.js')) . '"></script>' . "\n"; }

if ($OPT['acf']) {
	function get_field($name, $pid = null) {
		$v = array(
			'solution_1_title'        => "入力したタイトル\n2行目",
			'solution_1_li_2'         => '入力したチェック',
			'solution_4_image'        => 'https://example.com/uploaded.png',
			'kanri_2_title'           => '入力したカード名',
			'faq_1_q'                 => '入力した質問',
			'faq_1_a'                 => "入力した回答\n2行目 </script><b>",
			'faq_8_q'                 => '8問目の質問',
			'faq_8_a'                 => '8問目の回答',
			'integration_media_image' => 'https://example.com/media.png',
			'intro_video_url'         => getenv('VIDEO_URL') !== false ? getenv('VIDEO_URL') : 'https://www.youtube.com/watch?v=AbCdEfGhIjK&t=10s',
			'intro_video_length'      => '約2分',
			'tokusho_seller'          => '合同会社CHIMWORKS',
			'tokusho_tel'             => '請求があった場合には、遅滞なく開示いたします。',
			'tokusho_env'             => '最新版の Google Chrome / Microsoft Edge / Safari',
		);
		return isset($v[$name]) ? $v[$name] : '';
	}
}

/* ---------------- 描画 ---------------- */
// テーマのファイルは、WordPress と同じくグローバルスコープで読み込む
require $THEME . '/functions.php';
// コラム一覧のURL・固定ページのURLは、スタブ側の値を返す
$templates = array('front' => 'front-page.php', 'home' => 'index.php', 'single' => 'single.php', 'page' => 'page.php', '404' => '404.php', 'tokusho' => 'template-tokusho.php');
ob_start();
include $THEME . '/' . $templates[$Q['type']];
$html = ob_get_clean();
if (!is_dir(dirname($OUT))) {
	mkdir(dirname($OUT), 0777, true);
}
file_put_contents($OUT, $html);
echo "rendered {$CONTEXT} -> {$OUT}\n";
