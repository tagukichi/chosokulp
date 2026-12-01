<?php
/**
 * Template Name: 特定商取引法に基づく表記
 *
 * 各項目は、このテンプレートを選んだ固定ページの編集画面（ACF「特定商取引法に基づく表記」）で入力する。
 * 事業者情報が未入力の項目は（　）の仮の文言を、その他の項目は既定の文言を表示する。
 *
 * @package chosoku-lp
 */
get_header();

$chosoku_pid = get_queried_object_id();
$chosoku_val = function ($name) use ($chosoku_pid) {
	return function_exists('get_field') ? trim((string) get_field($name, $chosoku_pid)) : '';
};
$chosoku_rows    = chosoku_tokusho_rows();
$chosoku_missing = false;
?>
	<main>
		<article class="legal">
			<a href="<?php echo esc_url(home_url('/')); ?>" class="legal-back">← トップへ戻る</a>
			<h1>特定商取引法に基づく表記</h1>
			<dl class="legal-table">
				<?php
				foreach ($chosoku_rows as $chosoku_row) :
					$chosoku_v = $chosoku_val($chosoku_row['name']);
					if ($chosoku_v === '' && $chosoku_row['name'] === 'tokusho_url') {
						$chosoku_v = home_url('/');
					}
					if ($chosoku_v === '') {
						$chosoku_v = $chosoku_row['default'];
					}
					if ($chosoku_v === '' && $chosoku_row['placeholder'] === '') {
						continue; // 任意の項目は、未入力なら行ごと出さない
					}
					?>
					<div>
						<dt><?php echo esc_html($chosoku_row['label']); ?></dt>
						<dd>
							<?php
							if ($chosoku_v === '') {
								$chosoku_missing = true;
								echo '<span class="legal-ph">' . esc_html($chosoku_row['placeholder']) . '</span>';
							} elseif ($chosoku_row['name'] === 'tokusho_url') {
								echo '<a href="' . esc_url($chosoku_v) . '">' . esc_html($chosoku_v) . '</a>';
							} else {
								echo nl2br(esc_html($chosoku_v));
							}
							?>
						</dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<?php if ($chosoku_missing && current_user_can('edit_pages')) : ?>
				<p class="legal-note">※ この注記は、ログイン中の管理者にだけ表示されています。（　）の項目が未入力です。この固定ページの編集画面の「特定商取引法に基づく表記」欄で入力してください。</p>
			<?php endif; ?>
		</article>
	</main>
<?php
get_footer();
