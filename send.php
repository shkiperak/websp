<?php
header('Content-Type: text/html; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: https://gidrodel.ru/');
    exit;
}

if (!empty($_POST['website'])) {
    header('Location: https://gidrodel.ru/');
    exit;
}

function render_error_page($title_text, $hint_text = '') {
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Ошибка | ГидроДел</title><link rel="icon" type="image/png" sizes="120x120" href="favicon-120.png"><link rel="icon" href="favicon.ico" sizes="any"></head><body style="font-family:sans-serif;text-align:center;padding:60px 20px;background:#f5f5f5;"><div style="background:#fff;max-width:460px;margin:0 auto;padding:36px 24px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,0.08);"><h2 style="margin:0 0 12px;color:#222;">' . htmlspecialchars($title_text, ENT_QUOTES, 'UTF-8') . '</h2>';
    if ($hint_text !== '') {
        echo '<p style="margin:0 0 20px;color:#555;font-size:15px;">' . htmlspecialchars($hint_text, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '<a href="javascript:history.back()" style="display:inline-block;padding:12px 28px;background:#0073ad;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Вернуться назад</a></div></body></html>';
    exit;
}

function clean_field($key, $max_len) {
    $val = isset($_POST[$key]) ? trim(strip_tags((string)$_POST[$key])) : '';
    $val = str_replace(array("\r", "\n"), ' ', $val);
    if (function_exists('mb_substr')) {
        return mb_substr($val, 0, $max_len, 'UTF-8');
    }
    return substr($val, 0, $max_len);
}

$work_type = clean_field('work_type', 200);
$name      = clean_field('name', 100);
$phone     = clean_field('phone', 40);
$details   = clean_field('details', 1000);

$digits = preg_replace('/\D+/', '', $phone);
$digits_len = strlen($digits);
$is_ru_prefix = ($digits_len > 0 && ($digits[0] === '7' || $digits[0] === '8'));
if ($phone === '' || $digits_len < 10 || $digits_len > 15 || ($is_ru_prefix && $digits_len !== 11)) {
    render_error_page('Укажите полный номер телефона', 'Введите номер полностью, например: +7 (812) 924-60-44');
}

$consent = (isset($_POST['consent']) && (string)$_POST['consent'] === '1');
if (!$consent) {
    render_error_page('Необходимо согласие на обработку персональных данных', 'Поставьте галочку согласия под формой и отправьте заявку повторно.');
}

$config_path = __DIR__ . '/config.php';
if (!is_file($config_path)) {
    render_error_page('Ошибка конфигурации сервера', 'Пожалуйста, позвоните нам напрямую: +7 812 924-60-44');
}
$config = require $config_path;
$to = isset($config['mail_to']) ? (string)$config['mail_to'] : '';
$from_email = isset($config['mail_from']) ? (string)$config['mail_from'] : 'no-reply@gidrodel.ru';
$log_file = isset($config['log_file']) ? (string)$config['log_file'] : (__DIR__ . '/leads.log');
$captcha_secret = isset($config['captcha_secret']) ? (string)$config['captcha_secret'] : '';

if ($to === '' || $captcha_secret === '') {
    render_error_page('Ошибка конфигурации сервера', 'Пожалуйста, позвоните нам напрямую: +7 812 924-60-44');
}

$captcha_token  = isset($_POST['captcha_token']) ? trim((string)$_POST['captcha_token']) : '';
$captcha_choice = isset($_POST['captcha_choice']) ? trim((string)$_POST['captcha_choice']) : '';
if ($captcha_token === '' || $captcha_choice === '') {
    render_error_page('Подтвердите, что вы человек', 'Выберите нужную иконку под формой и отправьте заявку повторно.');
}

$parts = explode('.', $captcha_token, 2);
if (count($parts) !== 2) {
    render_error_page('Ошибка проверки', 'Вернитесь назад, обновите страницу и выберите иконку заново.');
}
$payload_b64 = $parts[0];
$sig = $parts[1];
$expected_sig = hash_hmac('sha256', $payload_b64, $captcha_secret);
if (!hash_equals($expected_sig, $sig)) {
    render_error_page('Ошибка проверки', 'Вернитесь назад, обновите страницу и выберите иконку заново.');
}

$payload_raw = base64_decode(strtr($payload_b64, '-_', '+/'), true);
$payload_parts = $payload_raw !== false ? explode('|', $payload_raw, 3) : [];
if (count($payload_parts) !== 3) {
    render_error_page('Ошибка проверки', 'Вернитесь назад, обновите страницу и выберите иконку заново.');
}
$issued_at = (int)$payload_parts[0];
$answer    = $payload_parts[1];
$nonce     = preg_replace('/[^a-f0-9]/', '', $payload_parts[2]);
$now       = time();

if ($issued_at <= 0 || ($now - $issued_at) > 7200) {
    render_error_page('Время проверки истекло', 'Вернитесь назад, обновите страницу, выберите иконку и отправьте заявку.');
}
if (($now - $issued_at) < 3) {
    render_error_page('Слишком быстрая отправка', 'Пожалуйста, выберите иконку под формой и отправьте заявку ещё раз.');
}
if (!hash_equals($answer, $captcha_choice)) {
    render_error_page('Выбрана неверная иконка', 'Вернитесь назад и выберите правильную иконку под формой.');
}

$nonce_file = sys_get_temp_dir() . '/gidrodel_cap_' . $nonce . '.txt';
if ($nonce === '' || is_file($nonce_file)) {
    render_error_page('Проверка уже использована', 'Вернитесь назад, обновите страницу и отправьте заявку повторно.');
}
@file_put_contents($nonce_file, (string)$now, LOCK_EX);

// Простая защита от частого спам-флуда (1 заявка раз в 30 секунд с одного IP)
$ip = isset($_SERVER['REMOTE_ADDR']) ? preg_replace('/[^0-9a-fA-F:\.]/', '', (string)$_SERVER['REMOTE_ADDR']) : 'unknown';
$lock_file = sys_get_temp_dir() . '/gidrodel_rate_' . md5($ip) . '.txt';
if (is_file($lock_file)) {
    $last = (int)@file_get_contents($lock_file);
    if ($last > 0 && ($now - $last) < 30) {
        render_error_page('Заявка уже отправлена', 'Подождите 30 секунд перед повторной отправкой или позвоните нам: +7 812 924-60-44');
    }
}
@file_put_contents($lock_file, (string)$now, LOCK_EX);

$subject_text = 'Новая заявка с сайта ГидроДел';
$subject = '=?UTF-8?B?' . base64_encode($subject_text) . '?=';

$message  = "Новая заявка с сайта gidrodel.ru\n";
$message .= "----------------------------------------\n";
$message .= "Телефон: " . $phone . "\n";
$message .= "Имя: " . ($name !== '' ? $name : 'Не указано') . "\n";
$message .= "Вид работ: " . ($work_type !== '' ? $work_type : 'Не указан') . "\n";
$message .= "Подробнее: " . ($details !== '' ? $details : 'Нет') . "\n";
$message .= "Согласие на обработку ПДн: да (152-ФЗ)\n";
$message .= "----------------------------------------\n";
$message .= "Дата: " . date('d.m.Y H:i') . "\n";

$headers  = "From: GidroDel <" . $from_email . ">\r\n";
$headers .= "Reply-To: " . $from_email . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit\r\n";

$sent = @mail($to, $subject, $message, $headers, '-f' . $from_email);

// Резервная запись заявки в закрытый файл-лог на сервере
$log_line = sprintf(
    "[%s] mail=%s | consent=yes | ip=%s | phone=%s | name=%s | work=%s | details=%s\n",
    date('Y-m-d H:i:s'),
    $sent ? 'OK' : 'FAIL',
    $ip,
    $phone,
    $name !== '' ? $name : '-',
    $work_type !== '' ? $work_type : '-',
    $details !== '' ? $details : '-'
);
@file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $sent ? 'Заявка отправлена | ГидроДел' : 'Ошибка отправки | ГидроДел'; ?></title>
    <link rel="icon" type="image/png" sizes="120x120" href="favicon-120.png"><link rel="icon" href="favicon.ico" sizes="any">
</head>
<body style="margin:0;font-family:Roboto,Arial,sans-serif;background:#f5f5f5;color:#222;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">
<!-- Yandex.Metrika counter -->
<script type="text/javascript">
   (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
   m[i].l=1*new Date();
   for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
   k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
   (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

   ym(87441278, "init", {
        clickmap:true,
        trackLinks:true,
        accurateTrackBounce:true,
        webvisor:true
   });
   <?php if ($sent): ?>ym(87441278, "reachGoal", "lead_sent");<?php endif; ?>
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/87441278" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->
    <div style="background:#fff;max-width:480px;width:100%;padding:40px 30px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,0.08);text-align:center;">
        <?php if ($sent): ?>
            <h1 style="margin:0 0 12px;font-size:26px;color:#0073ad;">Заявка отправлена!</h1>
            <p style="margin:0 0 28px;font-size:16px;line-height:1.5;color:#555;">Спасибо за обращение. Наш инженер свяжется с вами в ближайшее время.</p>
        <?php else: ?>
            <h1 style="margin:0 0 12px;font-size:24px;color:#cc2200;">Не удалось отправить заявку</h1>
            <p style="margin:0 0 28px;font-size:16px;line-height:1.5;color:#555;">Пожалуйста, позвоните нам напрямую: <a href="tel:+78129246044" style="color:#0073ad;font-weight:bold;">+7 812 924-60-44</a>.</p>
        <?php endif; ?>
        <a href="https://gidrodel.ru/" style="display:inline-block;padding:12px 28px;background:#0073ad;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;font-size:15px;">Вернуться на сайт</a>
    </div>
</body>
</html>
