<?php
/**
 * テーマに同梱したコラムの原稿を、投稿の「下書き」として取り込む。
 *
 * - 原稿：bundled-columns/*.html（先頭のコメントにタイトル・スラッグ・カテゴリー・抜粋を書く）
 * - アイキャッチ：assets/img/columns/<スラッグ>.jpg（メディアライブラリに登録して設定する）
 * - 管理画面（ダッシュボード・投稿一覧・テーマ）に案内を出し、ボタンを押したときだけ取り込む。
 *   取り込むのは下書きなので、公開はされない。同じスラッグの投稿がすでにあれば取り込まない。
 *
 * @package chosoku-lp
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * 同梱の原稿を読み込む
 *
 * @return array[] slug => array(title, slug, category, category_slug, description, content, image)
 */
function chosoku_bundled_columns() {
	$out   = array();
	$files = glob(get_theme_file_path('bundled-columns/*.html'));
	if (!$files) {
		return $out;
	}
	sort($files);
	foreach ($files as $file) {
		$raw = (string) file_get_contents($file);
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
		if (empty($meta['title']) || empty($meta['slug'])) {
			continue;
		}
		$slug         = sanitize_title($meta['slug']);
		$image        = get_theme_file_path('assets/img/columns/' . $slug . '.jpg');
		$out[ $slug ] = array(
			'title'         => $meta['title'],
			'slug'          => $slug,
			'category'      => isset($meta['category']) ? $meta['category'] : '',
			'category_slug' => isset($meta['category_slug']) ? sanitize_title($meta['category_slug']) : '',
			'description'   => isset($meta['description']) ? $meta['description'] : '',
			'content'       => trim(substr($raw, strlen($m[0]))),
			'image'         => file_exists($image) ? $image : '',
		);
	}
	return $out;
}

/**
 * まだ投稿になっていない同梱の原稿（同じスラッグの投稿が、下書き・ゴミ箱も含めて無いもの）
 *
 * @return array[]
 */
function chosoku_bundled_columns_pending() {
	$pending = array();
	foreach (chosoku_bundled_columns() as $slug => $col) {
		$exists = get_posts(array(
			'name'        => $slug,
			'post_type'   => 'post',
			'post_status' => array('publish', 'future', 'draft', 'pending', 'private', 'trash'),
			'numberposts' => 1,
			'fields'      => 'ids',
		));
		if (empty($exists)) {
			$pending[ $slug ] = $col;
		}
	}
	return $pending;
}

/**
 * 「今後は表示しない」を押した時点で未追加だった原稿のスラッグ
 *
 * v1.7 までは 1（真偽値）で保存していたため、その場合は当時の同梱分（01〜07）を対象とみなす。
 *
 * @return string[]
 */
function chosoku_columns_dismissed_slugs() {
	$v = get_option('chosoku_columns_notice_dismissed');
	if (is_array($v)) {
		return array_map('strval', $v);
	}
	if (!$v) {
		return array();
	}
	return array(
		'yakusho-chosa-checklist',
		'shigaika-chosei-kuiki-kenchiku',
		'yoto-chiiki-shirabekata',
		'torihiki-jirei-shirabekata',
		'setback-2kou-douro',
		'kaitai-hiyou-mitsumori',
		'bukken-teian-shiryo',
	);
}

/**
 * 管理画面の案内
 */
function chosoku_bundled_columns_notice() {
	if (!current_user_can('edit_posts')) {
		return;
	}
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	if (!$screen || !in_array($screen->id, array('dashboard', 'edit-post', 'themes'), true)) {
		return;
	}
	if (isset($_GET['chosoku_imported'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$n = (int) $_GET['chosoku_imported']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>';
		echo esc_html(sprintf('コラムを %d 本、下書きとして追加しました。内容を確認して、公開するときは各投稿の「公開」を押してください。', $n));
		echo '</p></div>';
		return;
	}
	$pending = chosoku_bundled_columns_pending();
	if (empty($pending)) {
		return;
	}
	// 「今後は表示しない」を押したあとでも、テーマの更新で新しい原稿が増えたら、もう一度案内する
	if (!array_diff(array_keys($pending), chosoku_columns_dismissed_slugs())) {
		return;
	}
	$titles = array();
	foreach ($pending as $col) {
		$titles[] = '<li>' . esc_html($col['title']) . '</li>';
	}
	?>
	<div class="notice notice-info">
		<p><strong>調速LPテーマに、コラムの原稿が <?php echo (int) count($pending); ?> 本同梱されています。</strong>アイキャッチ画像つきの「下書き」として追加できます（公開はされません）。</p>
		<ul style="list-style: disc; margin-left: 1.5em;"><?php echo implode('', $titles); // 上でエスケープ済み ?></ul>
		<div style="margin: 0.5em 0 1em;">
			<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display: inline;">
				<input type="hidden" name="action" value="chosoku_import_columns">
				<?php wp_nonce_field('chosoku_import_columns'); ?>
				<button type="submit" class="button button-primary">下書きとして追加する</button>
			</form>
			<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display: inline; margin-left: 8px;">
				<input type="hidden" name="action" value="chosoku_dismiss_columns">
				<?php wp_nonce_field('chosoku_dismiss_columns'); ?>
				<button type="submit" class="button-link">今後は表示しない</button>
			</form>
		</div>
	</div>
	<?php
}
add_action('admin_notices', 'chosoku_bundled_columns_notice');

/**
 * カテゴリーを用意する（無ければ作る）
 *
 * @return int カテゴリーID（作れなければ 0）
 */
function chosoku_bundled_column_category($name, $slug) {
	if ($name === '') {
		return 0;
	}
	$term = $slug !== '' ? get_term_by('slug', $slug, 'category') : false;
	if (!$term) {
		$term = get_term_by('name', $name, 'category');
	}
	if ($term) {
		return (int) $term->term_id;
	}
	$new = wp_insert_term($name, 'category', $slug !== '' ? array('slug' => $slug) : array());
	return is_wp_error($new) ? 0 : (int) $new['term_id'];
}

/**
 * アイキャッチ画像をメディアライブラリに登録して設定する
 */
function chosoku_bundled_column_thumbnail($post_id, $col) {
	if ($col['image'] === '') {
		return;
	}
	$upload = wp_upload_bits(basename($col['image']), null, (string) file_get_contents($col['image']));
	if (!empty($upload['error'])) {
		return;
	}
	$type   = wp_check_filetype($upload['file']);
	$att_id = wp_insert_attachment(array(
		'post_mime_type' => $type['type'] ? $type['type'] : 'image/jpeg',
		'post_title'     => $col['title'],
		'post_status'    => 'inherit',
	), $upload['file'], $post_id);
	if (is_wp_error($att_id) || !$att_id) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata($att_id, wp_generate_attachment_metadata($att_id, $upload['file']));
	update_post_meta($att_id, '_wp_attachment_image_alt', $col['title']);
	set_post_thumbnail($post_id, $att_id);
}

/**
 * 「下書きとして追加する」
 */
function chosoku_import_columns() {
	if (!current_user_can('edit_posts')) {
		wp_die('権限がありません。');
	}
	check_admin_referer('chosoku_import_columns');
	$count = 0;
	foreach (chosoku_bundled_columns_pending() as $col) {
		$cat     = chosoku_bundled_column_category($col['category'], $col['category_slug']);
		$post_id = wp_insert_post(array(
			'post_type'     => 'post',
			'post_status'   => 'draft',
			'post_title'    => $col['title'],
			'post_name'     => $col['slug'],
			'post_content'  => $col['content'],
			'post_excerpt'  => $col['description'],
			'post_category' => $cat ? array($cat) : array(),
			'post_author'   => get_current_user_id(),
		), true);
		if (is_wp_error($post_id) || !$post_id) {
			continue;
		}
		update_post_meta($post_id, '_chosoku_bundled_column', $col['slug']);
		chosoku_bundled_column_thumbnail($post_id, $col);
		$count++;
	}
	wp_safe_redirect(admin_url('edit.php?post_status=draft&post_type=post&chosoku_imported=' . $count));
	exit;
}
add_action('admin_post_chosoku_import_columns', 'chosoku_import_columns');

/**
 * 「今後は表示しない」
 */
function chosoku_dismiss_columns() {
	if (!current_user_can('edit_posts')) {
		wp_die('権限がありません。');
	}
	check_admin_referer('chosoku_dismiss_columns');
	update_option('chosoku_columns_notice_dismissed', array_keys(chosoku_bundled_columns_pending()), false);
	wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url());
	exit;
}
add_action('admin_post_chosoku_dismiss_columns', 'chosoku_dismiss_columns');
