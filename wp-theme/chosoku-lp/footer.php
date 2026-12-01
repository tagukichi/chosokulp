<?php
/**
 * Footer
 *
 * @package chosoku-lp
 */
$chosoku_login    = chosoku_url('chosoku_login_url', 'https://app.cho-haya.com/');
$chosoku_logo    = chosoku_logo_url(); // ヘッダーと同じロゴ
$chosoku_company  = chosoku_url('chosoku_company_url', '#');
$chosoku_tokusho  = chosoku_tokusho_url();
$chosoku_privacy  = chosoku_url('chosoku_privacy_url', 'https://usachim.com/privacy/');
$chosoku_column   = chosoku_column_nav_url();
?>
	<!-- ============================= FOOTER ============================= -->
	<footer data-section="footer" class="site-footer">
		<div class="container footer-inner">
			<div class="footer-brand">
				<a href="<?php echo esc_url(home_url('/')); ?>" class="footer-logo-chip" aria-label="調速（ちょーはや）不動産調査業務支援ソフト ホーム">
					<?php if ($chosoku_logo) : ?>
						<img src="<?php echo esc_url($chosoku_logo); ?>" alt="<?php bloginfo('name'); ?>" class="logo-img logo-img--yoko">
					<?php else : ?>
						<img src="<?php echo esc_url(get_theme_file_uri('assets/img/logo-chohaya.png')); ?>" alt="調速" class="logo-img logo-img--yoko" width="795" height="220">
					<?php endif; ?>
				</a>
				<p class="footer-tagline">不動産調査業務を支援する、<br>クラウド型ソフトウェア。</p>
			</div>

			<nav class="footer-nav" aria-label="フッターメニュー">
				<div class="footer-col">
					<h4>プロダクト</h4>
					<ul>
						<li><a href="<?php echo esc_url(chosoku_anchor('#solution')); ?>">特長</a></li>
						<li><a href="<?php echo esc_url(chosoku_anchor('#features')); ?>">機能</a></li>
						<li><a href="<?php echo esc_url(chosoku_anchor('#how')); ?>">使い方</a></li>
						<li><a href="<?php echo esc_url(chosoku_anchor('#integration')); ?>">案件管理表</a></li>
					</ul>
				</div>
				<div class="footer-col">
					<h4>サポート</h4>
					<ul>
						<li><a href="<?php echo esc_url(chosoku_anchor('#faq')); ?>">よくある質問</a></li>
						<?php if ($chosoku_column !== '') : ?><li><a href="<?php echo esc_url($chosoku_column); ?>">コラム</a></li><?php endif; ?>
						<li><a href="<?php echo esc_url(chosoku_anchor('#contact')); ?>">お問い合わせ</a></li>
						<li><a href="<?php echo esc_url($chosoku_login); ?>" target="_blank" rel="noopener">ログイン ↗</a></li>
					</ul>
				</div>
				<div class="footer-col">
					<h4>会社・規約</h4>
					<ul>
						<?php if ($chosoku_company !== '#') : // URL 未設定なら出さない ?>
							<li><a href="<?php echo esc_url($chosoku_company); ?>">運営会社</a></li>
						<?php endif; ?>
						<?php if ($chosoku_tokusho !== '#') : // 特商法のページが無ければ出さない ?>
							<li><a href="<?php echo esc_url($chosoku_tokusho); ?>">特定商取引法に基づく表記</a></li>
						<?php endif; ?>
						<li><a href="<?php echo esc_url($chosoku_privacy); ?>" target="_blank" rel="noopener">プライバシーポリシー</a></li>
					</ul>
				</div>
			</nav>
		</div>

		<div class="footer-bottom">
			<div class="container">
				<p class="footer-copy">&copy; 2026 調速（ちょーはや）. All rights reserved.</p>
				<p class="footer-disclaimer">※ 調速は、不動産調査業務を支援するソフトウェアです。不動産の調査代行・評価・鑑定は行いません。各種法令・地価・取引価格等の最終確認は、一次情報源および宅地建物取引士の判断によります。</p>
			</div>
		</div>
	</footer>

	<?php wp_footer(); ?>
</body>
</html>
