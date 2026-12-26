<?php
// Заявка с сайта ppkdala.kz на рабочую почту
const TO = 'office@ppkdala.kz';
const KINDS = ['Строительство', 'Проектирование', 'Проект и строительство', 'Резервуар или металлоконструкции', 'Инженерные изыскания'];
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
function done(int $code, bool $ok, string $msg): void {
    http_response_code($code);
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Заявка</title><link rel="stylesheet" href="/site.css"><section class="band"><h1>' . htmlspecialchars($msg) . '</h1><p><a href="/">Вернуться на сайт</a></p></section></html>';
    }
    exit;
}
function field(string $k): string {
    $v = $_POST[$k] ?? '';
    if (!is_string($v) || !preg_match('//u', $v)) return '';
    return trim(str_replace("\r", '', $v));
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Location: /', true, 302); exit; }
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !preg_match('~^https?://(www\.)?ppkdala\.kz$~', $origin)) done(403, false, 'Заявка не принята');
if (field('company_site') !== '') done(200, true, 'Заявка отправлена'); // поле-ловушка для роботов
$name = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', field('name'));
$tel = field('tel');
$what = field('what');
$txt = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', field('text'));
if (!preg_match('/^.{2,80}$/u', $name)) done(422, false, 'Укажите имя');
if (!preg_match('/^[0-9+() .\-]{6,30}$/', $tel) || strlen(preg_replace('/\D/', '', $tel)) < 10) done(422, false, 'Проверьте номер телефона');
if (!in_array($what, KINDS, true)) $what = KINDS[0];
if (preg_match('/^.{3001}/us', $txt)) done(422, false, 'Описание слишком длинное');
// не больше 5 заявок с одного адреса и 60 всего за 10 минут
$dir = sys_get_temp_dir();
foreach ([md5('ppkdala' . ($_SERVER['REMOTE_ADDR'] ?? '')) => 5, 'all' => 60] as $k => $max) {
    $f = "$dir/ppkdala_form_$k";
    $h = @fopen($f, 'c+');
    if (!$h) continue;
    flock($h, LOCK_EX);
    $t = array_filter(array_map('intval', explode(',', (string) stream_get_contents($h))), fn($x) => $x > time() - 600);
    if (count($t) >= $max) { fclose($h); done(429, false, 'Слишком много заявок подряд'); }
    $t[] = time();
    ftruncate($h, 0); rewind($h); fwrite($h, implode(',', $t)); fclose($h);
}
date_default_timezone_set('Asia/Almaty');
$body = "Новая заявка с сайта ppkdala.kz\n\nИмя - $name\nТелефон - $tel\nЧто нужно - $what\n\nОб объекте\n" . ($txt !== '' ? $txt : 'Не указано') . "\n\nОтправлено " . date('d.m.Y H:i') . ", время Алматы\n";
$b64 = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
$head = implode("\r\n", ['From: ' . $b64('Сайт ППК Дала') . ' <' . TO . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64']);
$ok = @mail(TO, $b64('Заявка с сайта'), chunk_split(base64_encode($body)), $head, '-f' . TO);
if (!$ok) done(500, false, 'Письмо не отправилось');
done(200, true, 'Заявка отправлена');
