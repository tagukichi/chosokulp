<?php
/**
 * コラムのサイドバー（他の記事・カテゴリー・調速の案内）
 * $args['posts'] … 「他の記事」に出す投稿
 *
 * @package chosoku-lp
 */
$chosoku_side_posts = isset($args['posts']) ? $args['posts'] : array();
$chosoku_cats       = get_categories(array(
	'hide_empty' => true,
	'exclude'    => array((int) get_option('default_category')),
));
$chosoku_list_url   = chosoku_column_url();
?>
<aside class="column-side" aria-label="サイドバー">
	<div class="column-side-inner">
		<?php if (!empty($chosoku_side_posts)) : ?>
			<section class="side-box">
				<h2 class="side-title">他の記事</h2>
				<ul class="side-posts">
					<?php foreach ($chosoku_side_posts as $chosoku_p) : ?>
						<li>
							<a href="<?php echo esc_url(get_permalink($chosoku_p->ID)); ?>">
								<span class="side-thumb">
									<?php
									if (has_post_thumbnail($chosoku_p->ID)) {
										echo get_the_post_thumbnail($chosoku_p->ID, 'medium', array('loading' => 'lazy', 'alt' => ''));
									}
									?>
								</span>
								<span class="side-post-body">
									<span class="side-post-title"><?php echo esc_html(get_the_title($chosoku_p->ID)); ?></span>
									<time datetime="<?php echo esc_attr(get_the_date('c', $chosoku_p->ID)); ?>"><?php echo esc_html(get_the_date('Y.m.d', $chosoku_p->ID)); ?></time>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ($chosoku_list_url !== '') : ?>
					<a class="side-more" href="<?php echo esc_url($chosoku_list_url); ?>">コラム一覧へ →</a>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if (!empty($chosoku_cats)) : ?>
			<section class="side-box">
				<h2 class="side-title">カテゴリー</h2>
				<ul class="side-cats">
					<?php foreach ($chosoku_cats as $chosoku_cat) : ?>
						<li><a href="<?php echo esc_url(get_category_link($chosoku_cat->term_id)); ?>"><span><?php echo esc_html($chosoku_cat->name); ?></span><span class="side-count"><?php echo (int) $chosoku_cat->count; ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<section class="side-box side-cta">
			<img class="side-cta-logo" src="<?php echo esc_url(get_theme_file_uri('assets/img/logo-chohaya.png')); ?>" alt="調速（ちょーはや）" width="795" height="220" loading="lazy">
			<p class="side-cta-text">不動産調査業務を支援するクラウド型ソフトウェア。住所の入力から、価格判断・提案資料・案件管理までをひとつの流れで。</p>
			<a href="<?php echo esc_url(home_url('/')); ?>" class="btn btn-primary btn-block">不動産調査ソフト「調速」を見る</a>
			<a href="<?php echo esc_url(home_url('/') . '#contact'); ?>" class="side-cta-link">お問い合わせ →</a>
		</section>
	</div>
</aside>
