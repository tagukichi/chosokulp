<?php
/**
 * 調速 LP カスタマイザー設定
 * 「外観 > カスタマイズ > 調速LP設定」から、ロゴ・WHY画像・各種URL・CF7フォームを設定。
 *
 * @package chosoku-lp
 */

if (!defined('ABSPATH')) {
	exit;
}

function chosoku_customize_register($wp_customize) {

	$wp_customize->add_panel('chosoku_lp', array(
		'title'    => __('調速LP設定', 'chosoku-lp'),
		'priority' => 20,
	));

	/* ---------------- ロゴ / アイコン ---------------- */
	$wp_customize->add_section('chosoku_logo', array(
		'title'       => __('ロゴ・アイコン', 'chosoku-lp'),
		'description' => __('ヘッダーとフッターは同じロゴを表示します（「サイト基本情報 > ロゴ」でも変更できます）。ブラウザのタブに出るアイコンは「サイト基本情報 > サイトアイコン」で設定してください。', 'chosoku-lp'),
		'panel'       => 'chosoku_lp',
	));
	$wp_customize->add_setting('chosoku_logo_yoko', array('sanitize_callback' => 'esc_url_raw'));
	$wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'chosoku_logo_yoko', array(
		'label'       => __('ロゴ（ヘッダー・フッター共通）', 'chosoku-lp'),
		'description' => __('「サイト基本情報 > ロゴ」が未設定のときに使います。どちらも未設定なら同梱の横ロゴを表示します。', 'chosoku-lp'),
		'section'     => 'chosoku_logo',
	)));

	/* ---------------- WHY 画像 ---------------- */
	$wp_customize->add_section('chosoku_why', array(
		'title'       => __('「選ばれる理由」画像', 'chosoku-lp'),
		'description' => __('01〜06 の各項目に表示する画像。未設定の項目は、同梱のアニメーション（図解）を表示します。', 'chosoku-lp'),
		'panel'       => 'chosoku_lp',
	));
	for ($i = 1; $i <= 6; $i++) {
		$wp_customize->add_setting('chosoku_why_img_' . $i, array('sanitize_callback' => 'esc_url_raw'));
		$wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'chosoku_why_img_' . $i, array(
			/* translators: %d 項目番号 */
			'label'   => sprintf(__('WHY画像 %02d', 'chosoku-lp'), $i),
			'section' => 'chosoku_why',
		)));
	}

	/* ---------------- お問い合わせ（CF7） ---------------- */
	$wp_customize->add_section('chosoku_contact', array(
		'title'       => __('お問い合わせフォーム', 'chosoku-lp'),
		'description' => __('Contact Form 7 のショートコードを貼り付けると、その場所に CF7 フォームを表示します。空の場合はデザイン用のダミーフォームを表示します。', 'chosoku-lp'),
		'panel'       => 'chosoku_lp',
	));
	$wp_customize->add_setting('chosoku_cf7_shortcode', array('sanitize_callback' => 'wp_kses_post'));
	$wp_customize->add_control('chosoku_cf7_shortcode', array(
		'label'       => __('CF7 ショートコード', 'chosoku-lp'),
		'description' => __('例： [contact-form-7 id="123" title="お問い合わせ"]', 'chosoku-lp'),
		'section'     => 'chosoku_contact',
		'type'        => 'textarea',
	));

	/* ---------------- 外部リンク / URL ---------------- */
	$wp_customize->add_section('chosoku_links', array(
		'title' => __('リンク・URL', 'chosoku-lp'),
		'panel' => 'chosoku_lp',
	));
	$links = array(
		'chosoku_login_url'   => array(__('ログインURL（本体アプリ）', 'chosoku-lp'), 'https://app.cho-haya.com/'),
		'chosoku_privacy_url' => array(__('プライバシーポリシー URL', 'chosoku-lp'), 'https://usachim.com/privacy/'),
		'chosoku_tokusho_url' => array(__('特定商取引法に基づく表記 URL', 'chosoku-lp'), '#'),
		'chosoku_company_url' => array(__('運営会社 URL', 'chosoku-lp'), '#'),
	);
	foreach ($links as $id => $data) {
		$wp_customize->add_setting($id, array('default' => $data[1], 'sanitize_callback' => 'esc_url_raw'));
		$wp_customize->add_control($id, array(
			'label'   => $data[0],
			'section' => 'chosoku_links',
			'type'    => 'url',
		));
	}

	/* ---------------- SEO / OGP ---------------- */
	$wp_customize->add_section('chosoku_seo', array(
		'title' => __('SEO / OGP', 'chosoku-lp'),
		'panel' => 'chosoku_lp',
	));
	$wp_customize->add_setting('chosoku_seo_title', array('sanitize_callback' => 'sanitize_text_field'));
	$wp_customize->add_control('chosoku_seo_title', array(
		'label'       => __('タイトル（トップページ）', 'chosoku-lp'),
		'description' => __('検索結果に出るタイトルです。空欄なら既定（不動産調査ソフト 調速（ちょーはや）｜物件調査・役所調査の下調べを効率化）を使います。検索される言葉を前のほうに、30〜35文字程度に収めるのがおすすめです。SEOプラグインを有効にしている場合は、プラグイン側の設定が使われます。', 'chosoku-lp'),
		'section'     => 'chosoku_seo',
		'type'        => 'text',
	));
	$wp_customize->add_setting('chosoku_meta_description', array('sanitize_callback' => 'sanitize_text_field'));
	$wp_customize->add_control('chosoku_meta_description', array(
		'label'       => __('メタディスクリプション（トップページ）', 'chosoku-lp'),
		'description' => __('空欄なら既定の文を使います。SEOプラグインを有効にしている場合は、プラグイン側の設定が使われます。', 'chosoku-lp'),
		'section'     => 'chosoku_seo',
		'type'    => 'textarea',
	));
	$wp_customize->add_setting('chosoku_column_description', array('sanitize_callback' => 'sanitize_text_field'));
	$wp_customize->add_control('chosoku_column_description', array(
		'label'       => __('コラム一覧の説明文', 'chosoku-lp'),
		'description' => __('コラム一覧ページの説明文（検索結果に出る文）。空欄なら既定の文を使います。', 'chosoku-lp'),
		'section'     => 'chosoku_seo',
		'type'        => 'textarea',
	));
	$wp_customize->add_setting('chosoku_org_name', array('default' => '合同会社CHIMWORKS', 'sanitize_callback' => 'sanitize_text_field'));
	$wp_customize->add_control('chosoku_org_name', array(
		'label'       => __('運営会社名（検索エンジン向けの情報）', 'chosoku-lp'),
		'description' => __('検索エンジンやAI向けの構造化データに「提供元」として出す会社名です（画面には表示されません）。空欄にすると出力しません。URLは「リンク・URL > 運営会社 URL」を使います。', 'chosoku-lp'),
		'section'     => 'chosoku_seo',
		'type'        => 'text',
	));
	$wp_customize->add_setting('chosoku_og_image', array('sanitize_callback' => 'esc_url_raw'));
	$wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'chosoku_og_image', array(
		'label'       => __('OGP画像（SNSシェア用）', 'chosoku-lp'),
		'description' => __('未設定なら同梱の画像（1200×630）を使います。コラム記事はアイキャッチ画像が優先されます。', 'chosoku-lp'),
		'section'     => 'chosoku_seo',
	)));
}
add_action('customize_register', 'chosoku_customize_register');
