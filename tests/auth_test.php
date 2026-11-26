<?php
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';

t('test_url_in_subfolder', function () {
    $_SERVER['SCRIPT_NAME'] = '/toastmasters/index.php';
    eq(url('login'), '/toastmasters/index.php?page=login');
    eq(url('home'), '/toastmasters/');
    eq(url('meeting', ['id' => 5]), '/toastmasters/index.php?page=meeting&id=5');
});

t('test_url_at_root', function () {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    eq(url('login'), '/index.php?page=login');
    eq(url(), '/');
    $_SERVER['SCRIPT_NAME'] = '\\index.php';
    eq(url(), '/', 'windows dirname backslash');
});

t('test_escape', function () {
    eq(e('<b>"x" & \'y\'</b>'), '&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/b&gt;');
    eq(e(null), '');
});

t('test_registration_errors', function () {
    eq(registration_errors('Ann Perera', 'ann@example.com', 'longpassword', 'longpassword'), []);
    eq(count(registration_errors('A', 'bad', 'short', 'other')), 4);
});

t('test_holder_key', function () {
    eq(holder_key(7, null), 'u:7');
    eq(holder_key(null, '  Ann Perera '), 'g:ann perera');
});

t('test_is_http_url', function () {
    ok(is_http_url('https://meet.google.com/abc'));
    ok(is_http_url('http://example.com'));
    ok(!is_http_url('javascript:alert(document.cookie)'));
    ok(!is_http_url(' JavaScript:alert(1)'));
    ok(!is_http_url('data:text/html,x'));
    ok(!is_http_url(''));
});
