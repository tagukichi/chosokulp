<?php
/**
 * 固定ページ（テンプレートを指定していないページ）
 *
 * @package chosoku-lp
 */
get_header();
?>
<main class="column-main">
	<div class="container container--narrow">
		<?php
		while (have_posts()) :
			the_post();
			?>
			<nav class="breadcrumb" aria-label="パンくずリスト">
				<a href="<?php echo esc_url(home_url('/')); ?>">ホーム</a>
				<span aria-hidden="true">›</span><span class="breadcrumb-current"><?php the_title(); ?></span>
			</nav>
			<article <?php post_class('column-article'); ?>>
				<header class="column-head">
					<h1 class="column-title"><?php the_title(); ?></h1>
				</header>
				<div class="column-body">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
