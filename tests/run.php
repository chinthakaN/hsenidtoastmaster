<?php
// Runs every tests/*_test.php. Exit code 1 on any failure.
require __DIR__ . '/lib.php';
foreach (glob(__DIR__ . '/*_test.php') as $f) {
    require $f;
}
echo "PASS {$GLOBALS['__pass']} / FAIL {$GLOBALS['__fail']}\n";
exit($GLOBALS['__fail'] > 0 ? 1 : 0);
