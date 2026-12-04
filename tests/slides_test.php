<?php
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/slides.php';

$base = ['heading' => '', 'body' => '', 'button_label' => '', 'button_url' => '', 'show_from' => '', 'show_until' => ''];
t('slide_errors_ok_empty', fn() => eq(slide_errors($base), []));
t('slide_errors_heading_long', fn() => eq(count(slide_errors(['heading' => str_repeat('a', 121)] + $base)), 1));
t('slide_errors_body_long', fn() => eq(count(slide_errors(['body' => str_repeat('a', 301)] + $base)), 1));
t('slide_errors_bad_url', fn() => ok(in_array('Links must start with http:// or https://.', slide_errors(['button_label' => 'Go', 'button_url' => 'javascript:alert(1)'] + $base), true)));
t('slide_errors_label_without_url', fn() => ok(in_array('Give the button both a label and a link, or neither.', slide_errors(['button_label' => 'Go'] + $base), true)));
t('slide_errors_dates_reversed', fn() => ok(in_array('The end date must be on or after the start date.', slide_errors(['show_from' => '2026-12-10', 'show_until' => '2026-12-01'] + $base), true)));
t('slide_errors_bad_date', fn() => ok(in_array('Enter dates as YYYY-MM-DD.', slide_errors(['show_from' => '2026-02-31'] + $base), true)));

$s = fn($a, $f = null, $u = null) => ['is_active' => $a, 'show_from' => $f, 'show_until' => $u];
t('showing_no_dates', fn() => eq(slide_is_showing($s(1), '2026-12-04'), true));
t('showing_until_today_inclusive', fn() => eq(slide_is_showing($s(1, null, '2026-12-04'), '2026-12-04'), true));
t('showing_inactive', fn() => eq(slide_is_showing($s(0), '2026-12-04'), false));
t('status_values', function () use ($s) {
    eq(slide_status($s(1, '2026-12-05'), '2026-12-04'), 'scheduled');
    eq(slide_status($s(1, null, '2026-12-03'), '2026-12-04'), 'expired');
    eq(slide_status($s(0, null, '2026-12-03'), '2026-12-04'), 'hidden');
    eq(slide_status($s('1'), '2026-12-04'), 'showing');
});
t('slide_errors_invalid_utf8', fn() => ok(in_array('The text contains characters that could not be read. Please retype it.', slide_errors(['heading' => "Contest \x96 12 Dec"] + $base), true)));
t('upload_error_message_server_limit', function () {
    ok(str_contains(upload_error_message(UPLOAD_ERR_INI_SIZE, 5 * 1048576), 'server'), 'INI_SIZE mentions the server limit');
    eq(upload_error_message(UPLOAD_ERR_FORM_SIZE, 5 * 1048576), 'Images must be 5 MB or smaller.');
    ok(str_contains(upload_error_message(UPLOAD_ERR_PARTIAL, 5 * 1048576), 'try again'));
});
t('slide_errors_url_too_long', fn() => ok(in_array('The button link can be at most 255 characters.', slide_errors(['button_label' => 'Go', 'button_url' => 'https://example.com/' . str_repeat('a', 240)] + $base), true)));
t('slide_src_upload_and_builtin', function () {
    ok(str_ends_with(slide_src(['image' => 'abc.jpg']), '/uploads/abc.jpg'), 'uploaded slide uses uploads/');
    eq(slide_src(['src' => '/assets/img/slides/x.svg', 'image' => null]), '/assets/img/slides/x.svg');
});
t('default_slides_shape', function () {
    $d = default_slides(['meeting_schedule' => '1st and 3rd Thursday']);
    eq(count($d), 3);
    foreach ($d as $i => $s) {
        ok(str_contains($s['src'], '/assets/img/slides/default-' . ($i + 1) . '.svg'), "slide $i src");
        ok(is_file(APP_ROOT . '/assets/img/slides/default-' . ($i + 1) . '.svg'), "slide $i file exists");
        eq(($s['button_label'] ?? '') === '', ($s['button_url'] ?? '') === '', "slide $i button pair");
    }
    eq($d[0]['heading'], '', 'first default slide shows the club name');
    ok(str_contains($d[2]['body'], '1st and 3rd Thursday'), 'guest slide mentions the schedule');
});
