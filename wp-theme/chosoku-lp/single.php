<?php
/**
 * コラム記事（本文＋右サイドバー、下に関連記事）
 *
 * @package chosoku-lp
 */
get_header();
$chosoku_column_url = chosoku_column_url();
$chosoku_side_posts = chosoku_side_posts(get_queried_object_id(), 5);
$chosoku_related    = chosoku_related_posts(get_queried_object_id(), wp_list_pluck($chosoku_side_posts, 'ID'), 3);
?>
<main class="column-main">
	<div class="container column-wrap">
		<?php
		while (have_posts()) :
			the_post();
			$chosoku_cat = chosoku_primary_category(get_the_ID());
			?>
			<nav class="breadcrumb" aria-label="パンくずリスト">
				<a href="<?php echo esc_url(home_url('/')); ?>">ホーム</a>
				<?php if ($chosoku_column_url !== '') : ?>
					<span aria-hidden="true">›</span><a href="<?php echo esc_url($chosoku_column_url); ?>">コラム</a>
				<?php endif; ?>
				<span aria-hidden="true">›</span><span class="breadcrumb-current"><?php the_title(); ?></span>
			</nav>

			<div class="column-layout">
				<div class="column-primary">
					<article <?php post_class('column-article'); ?>>
						<header class="column-head">
							<p class="column-meta">
								<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('Y.m.d')); ?></time>
								<?php if (get_the_modified_date('Ymd') > get_the_date('Ymd')) : ?>
									<span class="column-updated">更新 <time datetime="<?php echo esc_attr(get_the_modified_date('c')); ?>"><?php echo esc_html(get_the_modified_date('Y.m.d')); ?></time></span>
								<?php endif; ?>
								<?php if ($chosoku_cat) : ?>
									<a class="column-cat" href="<?php echo esc_url(get_category_link($chosoku_cat->term_id)); ?>"><?php echo esc_html($chosoku_cat->name); ?></a>
								<?php endif; ?>
							</p>
							<h1 class="column-title"><?php the_title(); ?></h1>
						</header>

						<?php if (has_post_thumbnail()) : ?>
							<figure class="column-eyecatch"><?php the_post_thumbnail('large', array('alt' => '')); ?></figure>
						<?php endif; ?>

						<div class="column-body">
							<?php the_content(); ?>
						</div>
					</article>

					<?php get_template_part('template-parts/column-cta'); ?>

					<nav class="column-pager" aria-label="前後の記事">
						<div class="column-pager-prev"><?php previous_post_link('%link', '<span>← 前の記事</span>%title'); ?></div>
						<div class="column-pager-next"><?php next_post_link('%link', '<span>次の記事 →</span>%title'); ?></div>
					</nav>
				</div>

				<?php get_template_part('template-parts/column-sidebar', null, array('posts' => $chosoku_side_posts)); ?>
			</div>
		<?php endwhile; ?>
	</div>

	<?php if (!empty($chosoku_related)) : ?>
		<section class="column-related">
			<div class="container">
				<h2 class="column-related-title">あわせて読みたい</h2>
				<div class="column-grid">
					<?php
					foreach ($chosoku_related as $post) :
						setup_postdata($post);
						get_template_part('template-parts/column-card');
					endforeach;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
