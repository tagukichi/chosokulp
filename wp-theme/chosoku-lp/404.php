<?php
/**
 * ページが見つからないとき
 *
 * @package chosoku-lp
 */
get_header();
$chosoku_column_url = chosoku_column_nav_url();
?>
<main class="column-main">
	<div class="container container--narrow">
		<div class="notfound">
			<p class="eyebrow">404 NOT FOUND</p>
			<h1 class="section-title">ページが見つかりませんでした</h1>
			<p class="section-lead">お探しのページは、移動または削除された可能性があります。</p>
			<div class="notfound-actions">
				<a href="<?php echo esc_url(home_url('/')); ?>" class="btn btn-primary btn-lg">トップページへ</a>
				<?php if ($chosoku_column_url !== '') : ?>
					<a href="<?php echo esc_url($chosoku_column_url); ?>" class="btn btn-outline btn-lg">コラム一覧へ</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
