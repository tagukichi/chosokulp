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

/**
 * 公開済みの記事のURLをスラッグから探す。見つからなければ空
 *
 * @param string $slug 投稿のスラッグ
 * @return string
 */
function chosoku_column_url_by_slug($slug) {
	static $cache = array();
	if (!isset($cache[$slug])) {
		$found          = get_posts(array('name' => $slug, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1));
		$cache[$slug] = !empty($found) ? (string) get_permalink($found[0]->ID) : '';
	}
	return $cache[$slug];
}

/**
 * 本文中の記事どうしのリンク（href="#column-スラッグ"）を、その記事のURLに置き換える。
 * リンク先がまだ公開されていなければ、リンクを外して文字だけ残す。
 */
function chosoku_column_links($content) {
	if (strpos($content, '#column-') === false) {
		return $content;
	}
	return preg_replace_callback(
		'/<a\s[^>]*href="#column-([a-z0-9-]+)"[^>]*>(.*?)<\/a>/is',
		function ($m) {
			$url = chosoku_column_url_by_slug($m[1]);
			return $url !== '' ? '<a href="' . esc_url($url) . '">' . $m[2] . '</a>' : $m[2];
		},
		$content
	);
}
add_filter('the_content', 'chosoku_column_links', 9);

/**
 * 記事の下に出す関連記事。同じカテゴリーの記事を優先し、足りない分はサイドバーに出ていない記事で補う。
 *
 * @param int   $post_id 表示中の記事
 * @param array $exclude 除外する記事（サイドバーに出している記事など）
 * @param int   $num     件数
 * @return WP_Post[]
 */
function chosoku_related_posts($post_id, $exclude = array(), $num = 3) {
	$out = array();
	$cat = chosoku_primary_category($post_id);
	if ($cat) {
		$out = get_posts(array(
			'numberposts'  => $num,
			'post_status'  => 'publish',
			'category__in' => array((int) $cat->term_id),
			'post__not_in' => array((int) $post_id),
		));
	}
	if (count($out) < $num) {
		$skip = array_merge(array((int) $post_id), array_map('intval', $exclude), wp_list_pluck($out, 'ID'));
		$more = get_posts(array(
			'numberposts'  => $num - count($out),
			'post_status'  => 'publish',
			'post__not_in' => $skip,
		));
		$out  = array_merge($out, $more);
	}
	return $out;
}

/**
 * サイドバーの「他の記事」（新しい順。表示中の記事は除く）
 *
 * @param int $post_id 表示中の記事（一覧なら 0）
 * @param int $num     件数
 * @return WP_Post[]
 */
function chosoku_side_posts($post_id = 0, $num = 5) {
	return get_posts(array(
		'numberposts'  => $num,
		'post_status'  => 'publish',
		'post__not_in' => $post_id ? array((int) $post_id) : array(),
	));
}
