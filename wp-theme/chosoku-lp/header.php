<?php
/**
 * Header
 *
 * @package chosoku-lp
 */
$chosoku_login = chosoku_url('chosoku_login_url', 'https://app.cho-haya.com/');

// ヘッダーロゴ: WP標準ロゴ（サイト基本情報 > ロゴ）→ 調速LP設定 > ロゴ → 同梱 の順で採用
$chosoku_logo = chosoku_logo_url();
$chosoku_column = chosoku_column_nav_url(); // コラム一覧（投稿ページ設定済み＋公開記事ありのときだけ）
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

	<!-- スクロール進捗バー -->
	<div class="scroll-progress" aria-hidden="true"></div>

	<!-- ============================= HEADER ============================= -->
	<header data-section="header" class="site-header" id="top">
		<nav class="nav container">
			<a href="<?php echo esc_url(home_url('/')); ?>" class="nav-logo" aria-label="調速（ちょーはや）不動産調査業務支援ソフト ホーム">
				<?php if ($chosoku_logo) : ?>
					<img src="<?php echo esc_url($chosoku_logo); ?>" alt="<?php bloginfo('name'); ?>" class="logo-img logo-img--yoko">
				<?php else : ?>
					<img src="<?php echo esc_url(get_theme_file_uri('assets/img/logo-chohaya.png')); ?>" alt="調速" class="logo-img logo-img--yoko" width="795" height="220">
				<?php endif; ?>
			</a>

			<ul class="nav-links">
				<li><a href="<?php echo esc_url(chosoku_anchor('#problem')); ?>">課題</a></li>
				<li><a href="<?php echo esc_url(chosoku_anchor('#solution')); ?>">特長</a></li>
				<li><a href="<?php echo esc_url(chosoku_anchor('#features')); ?>">機能</a></li>
				<li><a href="<?php echo esc_url(chosoku_anchor('#how')); ?>">使い方</a></li>
				<li><a href="<?php echo esc_url(chosoku_anchor('#integration')); ?>">案件管理表</a></li>
				<li><a href="<?php echo esc_url(chosoku_anchor('#faq')); ?>">FAQ</a></li>
				<?php if ($chosoku_column !== '') : ?><li><a href="<?php echo esc_url($chosoku_column); ?>">コラム</a></li><?php endif; ?>
			</ul>

			<div class="nav-actions">
				<a href="<?php echo esc_url($chosoku_login); ?>" class="nav-login" target="_blank" rel="noopener">ログイン</a>
				<a href="<?php echo esc_url(chosoku_anchor('#contact')); ?>" class="btn btn-primary btn-sm">お問い合わせ</a>
			</div>

			<button class="hamburger" type="button" aria-label="メニュー" aria-expanded="false" aria-controls="mobileMenu">
				<span class="hamburger-line"></span>
				<span class="hamburger-line"></span>
				<span class="hamburger-line"></span>
			</button>

			<div class="mobile-menu" id="mobileMenu">
				<a href="<?php echo esc_url(home_url('/')); ?>" class="mobile-menu-logo" aria-label="調速（ちょーはや）不動産調査業務支援ソフト ホーム">
					<?php if ($chosoku_logo) : ?>
						<img src="<?php echo esc_url($chosoku_logo); ?>" alt="<?php bloginfo('name'); ?>" class="logo-img">
					<?php else : ?>
						<img src="<?php echo esc_url(get_theme_file_uri('assets/img/logo-chohaya.png')); ?>" alt="調速" class="logo-img" width="795" height="220">
					<?php endif; ?>
				</a>
				<ul>
					<li><a href="<?php echo esc_url(chosoku_anchor('#problem')); ?>">課題</a></li>
					<li><a href="<?php echo esc_url(chosoku_anchor('#solution')); ?>">特長</a></li>
					<li><a href="<?php echo esc_url(chosoku_anchor('#features')); ?>">機能</a></li>
					<li><a href="<?php echo esc_url(chosoku_anchor('#how')); ?>">使い方</a></li>
					<li><a href="<?php echo esc_url(chosoku_anchor('#integration')); ?>">案件管理表</a></li>
					<li><a href="<?php echo esc_url(chosoku_anchor('#faq')); ?>">FAQ</a></li>
				<?php if ($chosoku_column !== '') : ?><li><a href="<?php echo esc_url($chosoku_column); ?>">コラム</a></li><?php endif; ?>
					<li><a href="<?php echo esc_url(chosoku_anchor('#contact')); ?>">お問い合わせ</a></li>
				</ul>
				<div class="mobile-menu-actions">
					<a href="<?php echo esc_url($chosoku_login); ?>" class="btn btn-ghost" target="_blank" rel="noopener">ログイン</a>
					<a href="<?php echo esc_url(chosoku_anchor('#contact')); ?>" class="btn btn-primary">お問い合わせ</a>
				</div>
			</div>
		</nav>
	</header>
