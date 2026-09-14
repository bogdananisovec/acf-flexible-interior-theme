<?php

declare(strict_types=1);

$wp_load = getenv('WP_LOAD_PATH') ?: dirname(__DIR__, 4) . '/wp-load.php';

if (!is_file($wp_load)) {
	fwrite(STDERR, "SKIP: wp-load.php is unavailable\n");
	exit(0);
}

require_once $wp_load;

$tests = 0;
$failures = 0;
$assert = static function ($condition, string $name) use (&$tests, &$failures): void {
	$tests++;
	if (!$condition) {
		$failures++;
		fwrite(STDERR, "FAIL: {$name}\n");
		return;
	}
	echo "PASS: {$name}\n";
};

$modal = array(
	'is_active' => 1,
	'modal_id' => 'contact-form-test',
	'title' => 'Получить консультацию',
	'phone_label' => 'Ваш телефон',
	'phone_placeholder' => '+7 (999) 999-99-99',
	'show_phone' => 1,
	'messenger_label' => 'Как с вами связаться?',
	'messengers' => array(
		array('label' => 'Telegram', 'value' => 'telegram', 'selected' => 1),
		array('label' => 'MAX', 'value' => 'max'),
	),
	'show_privacy' => 1,
	'privacy_text' => 'Согласие на обработку данных',
	'submit_text' => 'Отправить',
	'action_types' => array('call', 'telegram', 'max'),
);

ob_start();
design_interera_the_site_modal($modal);
$modal_html = (string) ob_get_clean();

$assert((bool) preg_match('/type="tel"[^>]+name="phone"/', $modal_html), 'site modal renders the required phone field');
$assert((bool) preg_match('/type="radio"[^>]+name="messenger"[^>]+value="telegram"/', $modal_html), 'site modal renders messenger selection');
$assert((bool) preg_match('/name="privacy"[^>]+required/', $modal_html), 'site modal renders required privacy consent');
$assert((bool) preg_match('/class="site-modal__submit button"[^>]+type="submit"/', $modal_html), 'site modal renders one ordinary submit button');
$assert(false === strpos($modal_html, 'messenger-submit--call') && false === strpos($modal_html, 'messenger-submit--telegram') && false === strpos($modal_html, 'messenger-submit--max'), 'site modal does not render direct contact action buttons');

$steps = array(
	array(
		'question' => 'Какой объект?',
		'options' => array(array('label' => 'Квартира', 'is_selected' => 1)),
		'button_text' => 'Далее',
	),
);
$section = array(
	'quiz_final_question' => 'Куда отправить результат?',
	'quiz_final_phone_placeholder' => '+7 (999) 999-99-99',
	'quiz_final_messengers' => array(
		array('label' => 'Telegram', 'is_selected' => 1),
		array('label' => 'MAX'),
	),
	'quiz_final_show_privacy' => 1,
	'quiz_final_privacy_text' => 'Согласие на обработку данных',
	'quiz_final_button_text' => 'Отправить',
	'quiz_final_action_types' => array('telegram', 'max'),
);

ob_start();
design_interera_home_the_quiz_steps($steps, $section);
$quiz_html = (string) ob_get_clean();

$assert((bool) preg_match('/type="tel"[^>]+name="phone"/', $quiz_html), 'quiz final step renders the required phone field');
$assert((bool) preg_match('/type="radio"[^>]+name="messenger"[^>]+value="telegram"/', $quiz_html), 'quiz final step renders messenger selection');
$assert((bool) preg_match('/name="privacy"[^>]+required/', $quiz_html), 'quiz final step renders required privacy consent');
$assert((bool) preg_match('/class="hero__quiz-submit site-modal__submit button"[^>]+type="submit"/', $quiz_html), 'quiz final step renders one ordinary submit button');
$assert(false === strpos($quiz_html, 'messenger-submit--telegram') && false === strpos($quiz_html, 'messenger-submit--max'), 'quiz final step does not render direct messenger action buttons');

$localized_messengers = array(
	array('label' => 'Звонок', 'is_selected' => 1),
	array('label' => 'Телеграм'),
	array('label' => 'Макс'),
	array('label' => 'Вотсап'),
);
ob_start();
design_interera_home_the_quiz_messengers($localized_messengers, 'messenger');
$localized_messengers_html = (string) ob_get_clean();

$assert((bool) preg_match('/name="messenger"[^>]+value="phone"/', $localized_messengers_html), 'quiz maps the Russian call label to the phone channel');
$assert((bool) preg_match('/name="messenger"[^>]+value="telegram"/', $localized_messengers_html), 'quiz maps the Russian Telegram label to the Telegram channel');
$assert((bool) preg_match('/name="messenger"[^>]+value="max"/', $localized_messengers_html), 'quiz maps the Russian MAX label to the MAX channel');
$assert((bool) preg_match('/name="messenger"[^>]+value="whatsapp"/', $localized_messengers_html), 'quiz maps the Russian WhatsApp label to the WhatsApp channel');

echo "\n{$tests} integration tests, {$failures} failures\n";
exit($failures ? 1 : 0);
