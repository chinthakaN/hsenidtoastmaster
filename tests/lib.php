<?php
// Minimal test helpers: t() registers and runs a test, eq() asserts equality.
$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function t(string $name, callable $fn): void
{
    try {
        $fn();
        $GLOBALS['__pass']++;
    } catch (Throwable $e) {
        $GLOBALS['__fail']++;
        echo "FAIL $name: " . $e->getMessage() . "\n";
    }
}

function eq(mixed $actual, mixed $expected, string $msg = ''): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(($msg ? "$msg — " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function ok(bool $cond, string $msg = ''): void
{
    if (!$cond) {
        throw new RuntimeException($msg ?: 'assertion failed');
    }
}
