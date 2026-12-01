<?php
/**
 * コラムのカード（一覧・LPの新着・関連記事で共通）
 * $args['tag'] … タイトルの見出しタグ（既定 h3）
 *
 * @package chosoku-lp
 */
$chosoku_tag = (isset($args['tag']) && in_array($args['tag'], array('h2', 'h3'), true)) ? $args['tag'] : 'h3';
$chosoku_cat = chosoku_primary_category(get_the_ID());
?>
<article class="column-card reveal">
	<a class="column-card-link" href="<?php the_permalink(); ?>">
		<div class="column-card-thumb">
			<?php if (has_post_thumbnail()) : ?>
				<?php the_post_thumbnail('medium_large', array('loading' => 'lazy', 'alt' => '')); ?>
			<?php else : ?>
				<span class="column-card-noimg" aria-hidden="true">COLUMN</span>
			<?php endif; ?>
		</div>
		<div class="column-card-body">
			<p class="column-card-meta">
				<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('Y.m.d')); ?></time>
				<?php if ($chosoku_cat) : ?><span class="column-cat"><?php echo esc_html($chosoku_cat->name); ?></span><?php endif; ?>
			</p>
			<<?php echo $chosoku_tag; ?> class="column-card-title"><?php the_title(); ?></<?php echo $chosoku_tag; ?>>
			<p class="column-card-excerpt"><?php echo esc_html(chosoku_excerpt(get_the_ID(), 64)); ?></p>
		</div>
	</a>
</article>
