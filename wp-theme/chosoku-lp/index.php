<?php
/**
 * コラム一覧（投稿ページ・カテゴリー・タグ・検索結果など、一覧表示の共通テンプレート）
 * トップページ（LP）は front-page.php が表示する。
 *
 * @package chosoku-lp
 */
get_header();

$chosoku_title = 'コラム';
$chosoku_lead  = chosoku_column_description();
if (is_category() || is_tag()) {
	$chosoku_title = single_term_title('', false);
	$chosoku_desc  = trim(wp_strip_all_tags((string) term_description()));
	$chosoku_lead  = $chosoku_desc !== '' ? $chosoku_desc : '「' . $chosoku_title . '」のコラム一覧です。';
} elseif (is_search()) {
	$chosoku_title = '「' . get_search_query() . '」の検索結果';
	$chosoku_lead  = '';
} elseif (is_archive()) {
	$chosoku_title = wp_strip_all_tags(get_the_archive_title());
	$chosoku_lead  = '';
}
$chosoku_column_url = chosoku_column_url();
?>
<main class="column-main">
	<div class="container">
		<nav class="breadcrumb" aria-label="パンくずリスト">
			<a href="<?php echo esc_url(home_url('/')); ?>">ホーム</a>
			<?php if (!is_home() && $chosoku_column_url !== '') : ?>
				<span aria-hidden="true">›</span><a href="<?php echo esc_url($chosoku_column_url); ?>">コラム</a>
			<?php endif; ?>
			<span aria-hidden="true">›</span><span class="breadcrumb-current"><?php echo esc_html($chosoku_title); ?></span>
		</nav>

		<header class="column-list-head">
			<p class="eyebrow">COLUMN</p>
			<h1 class="section-title"><?php echo esc_html($chosoku_title); ?></h1>
			<?php if ($chosoku_lead !== '') : ?>
				<p class="section-lead"><?php echo esc_html($chosoku_lead); ?></p>
			<?php endif; ?>
		</header>

		<?php if (have_posts()) : ?>
			<div class="column-grid">
				<?php
				while (have_posts()) :
					the_post();
					get_template_part('template-parts/column-card', null, array('tag' => 'h2'));
				endwhile;
				?>
			</div>
			<?php
			the_posts_pagination(array(
				'mid_size'           => 1,
				'prev_text'          => '←',
				'next_text'          => '→',
				'screen_reader_text' => 'ページ送り',
			));
			?>
		<?php else : ?>
			<p class="column-empty">まだ記事がありません。</p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
