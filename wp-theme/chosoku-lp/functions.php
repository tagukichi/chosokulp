<?php
/**
 * 調速 LP（ちょーはや）theme functions
 *
 * @package chosoku-lp
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!defined('CHOSOKU_VER')) {
	define('CHOSOKU_VER', '1.8.0');
}

/**
 * テーマの基本サポート
 */
function chosoku_setup() {
	load_theme_textdomain('chosoku-lp', get_template_directory() . '/languages');
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('automatic-feed-links');
	add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets'));
	add_theme_support('custom-logo', array(
		'height'      => 120,
		'width'       => 360,
		'flex-height' => true,
		'flex-width'  => true,
	));
}
add_action('after_setup_theme', 'chosoku_setup');

/**
 * CSS / JS / フォントの読み込み
 */
function chosoku_assets() {
	// Google Fonts（Noto Sans JP + Inter）
	wp_enqueue_style(
		'chosoku-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+JP:wght@400;500;700;900&display=swap',
		array(),
		null
	);

	// メインスタイル（style.css に LP 全スタイルを内包）
	wp_enqueue_style('chosoku-style', get_stylesheet_uri(), array('chosoku-fonts'), CHOSOKU_VER);

	// LP スクリプト（メニュー / リビール / タイプライター 等）
	wp_enqueue_script('chosoku-lp', get_theme_file_uri('assets/js/lp.js'), array(), CHOSOKU_VER, true);
}
add_action('wp_enqueue_scripts', 'chosoku_assets');

/**
 * フォント用 preconnect
 */
function chosoku_resource_hints($hints, $relation) {
	if ('preconnect' === $relation) {
		$hints[] = array('href' => 'https://fonts.gstatic.com', 'crossorigin');
	}
	return $hints;
}
add_filter('wp_resource_hints', 'chosoku_resource_hints', 10, 2);

require get_theme_file_path('inc/customizer.php');
require get_theme_file_path('inc/acf-fields.php');
require get_theme_file_path('inc/column.php');
require get_theme_file_path('inc/column-import.php');
require get_theme_file_path('inc/seo.php');

/**
 * 外部リンク取得ヘルパー（カスタマイザー値 → 既定値）
 */
function chosoku_url($mod, $default = '#') {
	$v = get_theme_mod($mod, $default);
	return $v ? $v : $default;
}

/**
 * 「選ばれる理由」の図（figure 要素ごと）を出力
 * カスタマイザーで画像が設定されていればそれを、無ければ同梱の SVG アニメーションを表示。
 *
 * @param int $n 1〜6
 */
function chosoku_why_figure($n) {
	$mod = get_theme_mod('chosoku_why_img_' . $n);
	if ($mod) {
		printf(
			'<figure class="why-figure why-figure--screen"><img class="why-img" src="%s" alt="" loading="lazy"></figure>',
			esc_url($mod)
		);
		return;
	}
	echo '<figure class="why-figure why-figure--svg">';
	get_template_part('template-parts/why/why-' . sprintf('%02d', $n));
	echo '</figure>';
}

/**
 * アプリ画面画像の <img> を返す。ACF の画像欄に入力があればそれを、無ければ同梱画像を使う。
 *
 * @param string $field       ACF フィールド名（空なら常に同梱画像）
 * @param string $default_rel 同梱画像のテーマ内パス
 * @param int    $w           同梱画像の幅
 * @param int    $h           同梱画像の高さ
 * @param string $alt         代替テキスト
 * @param string $class       class 属性
 * @return string
 */
function chosoku_screen_img($field, $default_rel, $w, $h, $alt, $class = '') {
	$url = '';
	if ($field !== '' && function_exists('get_field')) {
		$pid = get_option('page_on_front');
		$v   = get_field($field, $pid ? $pid : null);
		if (is_array($v) && !empty($v['url'])) {
			$url = $v['url'];
		} elseif (is_numeric($v) && $v) {
			$url = (string) wp_get_attachment_image_url((int) $v, 'full');
		} elseif (is_string($v)) {
			$url = trim($v);
		}
	}
	$cls = $class !== '' ? ' class="' . esc_attr($class) . '"' : '';
	if ($url !== '') {
		return sprintf('<img%s src="%s" alt="%s" loading="lazy">', $cls, esc_url($url), esc_attr($alt));
	}
	return sprintf(
		'<img%s src="%s" alt="%s" width="%d" height="%d" loading="lazy">',
		$cls,
		esc_url(get_theme_file_uri($default_rel)),
		esc_attr($alt),
		$w,
		$h
	);
}

/**
 * 紹介動画の埋め込み情報を返す（ACF「紹介動画」タブ）。未設定なら null。
 * YouTube / Vimeo の URL は埋め込みプレーヤー、MP4 等は <video> で表示する。
 *
 * @return array|null array('html' => 埋め込みHTML, 'title' => 見出し, 'length' => 長さ表示, 'fv' => FVにボタンを出すか)
 */
function chosoku_intro_video() {
	if (!function_exists('get_field')) {
		return null;
	}
	$pid  = get_option('page_on_front');
	$pid  = $pid ? $pid : null;
	$url  = trim((string) get_field('intro_video_url', $pid));
	$file = trim((string) get_field('intro_video_file', $pid));
	$html = '';

	if ($url !== '' && preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
		$html = sprintf(
			'<iframe src="%s" title="調速 紹介動画" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>',
			esc_url('https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0')
		);
	} elseif ($url !== '' && preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
		$html = sprintf(
			'<iframe src="%s" title="調速 紹介動画" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>',
			esc_url('https://player.vimeo.com/video/' . $m[1])
		);
	} else {
		$src = '';
		if ($url !== '' && preg_match('/\.(mp4|webm|mov|m4v)(\?.*)?$/i', $url)) {
			$src = $url;
		} elseif ($file !== '') {
			$src = $file;
		}
		if ($src !== '') {
			$poster = trim((string) get_field('intro_video_poster', $pid));
			$html   = sprintf(
				'<video src="%s"%s controls playsinline preload="metadata"></video>',
				esc_url($src),
				$poster !== '' ? ' poster="' . esc_url($poster) . '"' : ''
			);
		} elseif ($url !== '' && function_exists('wp_oembed_get')) {
			$oembed = wp_oembed_get($url);
			if ($oembed) {
				$html = $oembed;
			}
		}
	}
	if ($html === '') {
		return null;
	}

	$title  = trim((string) get_field('intro_video_title', $pid));
	$length = trim((string) get_field('intro_video_length', $pid));
	$fv     = get_field('intro_video_fv_button', $pid);
	return array(
		'html'   => $html,
		'title'  => $title !== '' ? $title : '動画でわかる調速',
		'length' => $length,
		'fv'     => (null === $fv || '' === $fv) ? true : (bool) $fv, // 未保存なら表示
	);
}

/**
 * FAQ の入力欄の数
 */
if (!defined('CHOSOKU_FAQ_MAX')) {
	define('CHOSOKU_FAQ_MAX', 8);
}

/**
 * 既定の FAQ（ACF 未入力時の表示と、ACF 入力欄のプレースホルダーで共用）
 *
 * @return array
 */
function chosoku_faq_defaults() {
	return array(
		array('q' => 'どんな情報を調べられますか？', 'a' => '住所を入力すると、用途地域・ハザード・地価・周辺の取引事例などの公的データを取得し、17のセクションに整理して1つの画面に表示します。市街化調整区域やその境界付近と判定された物件は「要確認」と表示し、確認の手順を案内します。'),
		array('q' => 'どの自治体に対応していますか？', 'a' => '用途地域・ハザード・地価・取引事例などのデータ表示は全国対応です。一部の自治体は窓口リンク集付きでご利用いただけ、対応は順次拡充しています。'),
		array('q' => 'AIが出す価格をお客様に見せてもよいですか？', 'a' => 'AI参考価格・AI解体費は営業担当向けの参考情報で、お客様向けのプレゼンシートには載りません。不動産の評価・鑑定を行う機能ではないため、最終的な価格は宅地建物取引士の確認のもとで決めてください。'),
		array('q' => '解体費はどのくらい正確ですか？', 'a' => 'Web上の相場情報からの概算です。建物の状態・立地・付帯工事で大きく変わるため、必ず解体業者の見積もりで確認してください。'),
		array('q' => 'AIが宅建士の代わりになるのですか？', 'a' => 'いいえ。調速は、お客様ご自身が行う不動産調査業務を支援するクラウド型ソフトウェアであり、調査の代行や不動産の評価・鑑定は行いません。AIは「窓口で確認すべき観点」を提示する補助で、最終的な判断・確認は宅地建物取引士が行う建付けとしています。'),
		array('q' => '個人情報やデータは安全ですか？', 'a' => '物件住所はサーバー側で処理し、認証・通信は暗号化により保護しています。詳細はお問い合わせください。'),
		array('q' => 'スマートフォンでも使えますか？', 'a' => 'はい。調査結果の閲覧と、案件管理表のすべての機能がスマホに対応しています。プレゼンシートの編集はPCで行ってください。'),
	);
}

/**
 * 表示する FAQ（ACF に入力があればそれを優先。質問が空の項目は除く。無ければ既定）
 * LP の表示と構造化データで共通に使う。
 *
 * @return array
 */
function chosoku_faq_items() {
	$items = array();
	if (function_exists('get_field')) {
		$pid = (int) get_option('page_on_front');
		$pid = $pid ? $pid : null;
		for ($i = 1; $i <= CHOSOKU_FAQ_MAX; $i++) {
			$q = trim((string) get_field('faq_' . $i . '_q', $pid));
			$a = trim((string) get_field('faq_' . $i . '_a', $pid));
			if ($q !== '') {
				$items[] = array('q' => $q, 'a' => $a);
			}
		}
	}
	return !empty($items) ? $items : chosoku_faq_defaults();
}

/**
 * ヘッダー・フッター共通のロゴ画像URLを返す。
 * 優先順：サイト基本情報 > ロゴ → 調速LP設定 > ロゴ → ''（空なら同梱の横ロゴを使う）
 *
 * @return string
 */
function chosoku_logo_url() {
	$url = '';
	$id  = get_theme_mod('custom_logo');
	if ($id) {
		$url = (string) wp_get_attachment_image_url($id, 'full');
	}
	if (!$url) {
		$url = (string) get_theme_mod('chosoku_logo_yoko');
	}
	return $url;
}

/**
 * 特定商取引法に基づく表記のリンク先URLを返す。
 * 優先順：カスタマイザー指定 →「特定商取引法に基づく表記」テンプレートを使う固定ページ → '#'
 */
function chosoku_tokusho_url() {
	$v = get_theme_mod('chosoku_tokusho_url', '#');
	if ($v && $v !== '#') {
		return $v;
	}
	$pages = get_posts(array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'numberposts' => 1,
		'fields'      => 'ids',
		'meta_key'    => '_wp_page_template',
		'meta_value'  => 'template-tokusho.php',
	));
	if (!empty($pages)) {
		return get_permalink($pages[0]);
	}
	return '#';
}

/**
 * 「特定商取引法に基づく表記」の項目（テンプレートの表示と ACF の入力欄で共通）
 * placeholder … 未入力のとき（　）で出す仮の文言。空なら、未入力時は行ごと出さない
 * default     … 未入力のとき使う既定の文言
 *
 * @return array
 */
function chosoku_tokusho_rows() {
	return array(
		array('name' => 'tokusho_seller', 'label' => '販売事業者', 'placeholder' => '（販売事業者名を記載）', 'default' => ''),
		array('name' => 'tokusho_manager', 'label' => '運営統括責任者', 'placeholder' => '（代表者名を記載）', 'default' => ''),
		array('name' => 'tokusho_address', 'label' => '所在地', 'placeholder' => '（住所を記載）', 'default' => ''),
		array('name' => 'tokusho_tel', 'label' => '電話番号', 'placeholder' => '（電話番号を記載）', 'default' => ''),
		array('name' => 'tokusho_email', 'label' => 'メールアドレス', 'placeholder' => '（連絡先メールアドレスを記載）', 'default' => ''),
		array('name' => 'tokusho_url', 'label' => 'ホームページURL', 'placeholder' => '', 'default' => ''),
		array('name' => 'tokusho_service', 'label' => '販売するサービス', 'placeholder' => '', 'default' => '不動産調査業務を支援するクラウド型ソフトウェア「調速（ちょーはや）」の利用提供（SaaS）。'),
		array('name' => 'tokusho_price', 'label' => '販売価格', 'placeholder' => '', 'default' => '各プランの利用料金は、お見積り・お申込み時にご案内します（別途消費税）。'),
		array('name' => 'tokusho_extra', 'label' => '商品代金以外の必要料金', 'placeholder' => '', 'default' => '初期申込金（お申込み時にご案内）。振込手数料等はお客様のご負担となります。'),
		array('name' => 'tokusho_payment', 'label' => 'お支払い方法', 'placeholder' => '', 'default' => '銀行振込 ほか、お申込み時にご案内する方法。'),
		array('name' => 'tokusho_payment_time', 'label' => 'お支払い時期', 'placeholder' => '', 'default' => '利用開始日までに、利用開始日からの1年分をお支払いいただきます。'),
		array('name' => 'tokusho_delivery', 'label' => 'サービスの提供時期', 'placeholder' => '', 'default' => 'お申込み・入金の確認後、当社所定の手続きを経てアカウントを発行し、ご利用いただけます。'),
		array('name' => 'tokusho_cancel', 'label' => '返品・キャンセルについて', 'placeholder' => '', 'default' => 'サービスの性質上、提供開始後の返金・返品はお受けできません。解約・更新については利用規約の定め（最低利用期間、更新拒絶の手続き等）に従います。'),
		array('name' => 'tokusho_env', 'label' => '動作環境', 'placeholder' => '', 'default' => ''),
	);
}

/**
 * ACFテキスト取得。入力があればエスケープ＋改行反映した値、無ければ既定HTMLをそのまま返す。
 *
 * @param string $name         ACFフィールド名
 * @param string $default_html 未入力時に出力する既定のHTML（テーマ内の信頼できる文字列）
 * @return string 出力用HTML
 */
function chosoku_text($name, $default_html = '') {
	if (function_exists('get_field')) {
		$pid = get_option('page_on_front');
		$pid = $pid ? $pid : null;
		$v = trim((string) get_field($name, $pid));
		if ($v !== '') {
			return nl2br(esc_html($v));
		}
	}
	return $default_html;
}

/**
 * ACFの連番テキスト（$prefix.1〜$count）を配列で取得。
 * 入力があるものだけを返し、1つも無ければ既定配列を返す。
 *
 * @param string $prefix   例 'solution_1_li_'
 * @param array  $defaults 未入力時の既定配列
 * @param int    $count    項目数
 * @return array
 */
function chosoku_list($prefix, $defaults, $count = 3) {
	if (function_exists('get_field')) {
		$pid = get_option('page_on_front');
		$pid = $pid ? $pid : null;
		$items = array();
		for ($i = 1; $i <= $count; $i++) {
			$v = trim((string) get_field($prefix . $i, $pid));
			if ($v !== '') {
				$items[] = $v;
			}
		}
		if (!empty($items)) {
			return $items;
		}
	}
	return $defaults;
}
