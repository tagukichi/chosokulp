<?php
/**
 * コラム（投稿）まわりの共通処理
 *
 * @package chosoku-lp
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * LP内のページ内リンク。トップページ以外では、トップページのURLを前に付ける。
 *
 * @param string $hash 例 '#contact'
 * @return string
 */
function chosoku_anchor($hash) {
	return is_front_page() ? $hash : home_url('/') . $hash;
}

/**
 * コラム一覧のURL（「設定 > 表示設定 > 投稿ページ」で指定した固定ページ）。未設定なら空
 */
function chosoku_column_url() {
	$pid = (int) get_option('page_for_posts');
	return $pid ? (string) get_permalink($pid) : '';
}

/**
 * 公開済みのコラムがあるか
 */
function chosoku_has_columns() {
	static $has = null;
	if (null === $has) {
		$count = wp_count_posts('post');
		$has   = $count && !empty($count->publish);
	}
	return $has;
}

/**
 * ナビに出すコラム一覧のURL（投稿ページが設定済みで、公開済みの記事があるときだけ）
 */
function chosoku_column_nav_url() {
	return chosoku_has_columns() ? chosoku_column_url() : '';
}

/**
 * 記事のカテゴリー（「未分類」は表示しない）。無ければ null
 *
 * @param int $post_id 投稿ID
 * @return WP_Term|null
 */
function chosoku_primary_category($post_id) {
	$cats = get_the_category($post_id);
	if (empty($cats)) {
		return null;
	}
	foreach ($cats as $cat) {
		if ((int) $cat->term_id !== (int) get_option('default_category')) {
			return $cat;
		}
	}
	return null;
}

/**
 * コラム本文：h2 見出しに id を付け、見出しが3つ以上あれば最初の見出しの前に目次を入れる
 */
function chosoku_column_toc($content) {
	if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
		return $content;
	}
	$items   = array();
	$i       = 0;
	$content = preg_replace_callback(
		'/<h2([^>]*)>(.*?)<\/h2>/is',
		function ($m) use (&$items, &$i) {
			$i++;
			$attrs = $m[1];
			if (preg_match('/\sid=(["\'])(.*?)\1/i', $attrs, $idm)) {
				$id = $idm[2];
			} else {
				$id     = 'sec-' . $i;
				$attrs .= ' id="' . $id . '"';
			}
			$items[] = array($id, trim(wp_strip_all_tags($m[2])));
			return '<h2' . $attrs . '>' . $m[2] . '</h2>';
		},
		$content
	);
	if (count($items) < 3) {
		return $content;
	}
	$toc = '<nav class="column-toc" aria-label="目次"><p class="column-toc-title">目次</p><ol>';
	foreach ($items as $item) {
		$toc .= '<li><a href="#' . esc_attr($item[0]) . '">' . esc_html($item[1]) . '</a></li>';
	}
	$toc .= '</ol></nav>';
	$pos  = stripos($content, '<h2');
	return substr($content, 0, $pos) . $toc . substr($content, $pos);
}
add_filter('the_content', 'chosoku_column_toc', 20);
