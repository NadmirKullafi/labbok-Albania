<?php
/**
 * Minimal assertion harness. This project has no composer/phpunit, so tests are
 * plain PHP scripts run directly:  php tests/season_test.php
 * Exit code is 0 when everything passes, 1 otherwise.
 */
declare(strict_types=1);

$GLOBALS['__tests'] = ['pass' => 0, 'fail' => 0];

function t_ok(bool $cond, string $label): void
{
    if ($cond) {
        $GLOBALS['__tests']['pass']++;
        echo "  ok   $label\n";
        return;
    }
    $GLOBALS['__tests']['fail']++;
    echo "  FAIL $label\n";
}

function t_eq($expected, $actual, string $label): void
{
    if ($expected === $actual) {
        $GLOBALS['__tests']['pass']++;
        echo "  ok   $label\n";
        return;
    }
    $GLOBALS['__tests']['fail']++;
    echo "  FAIL $label\n";
    echo '       expected: ' . var_export($expected, true) . "\n";
    echo '       actual:   ' . var_export($actual, true) . "\n";
}

function t_done(): void
{
    $r = $GLOBALS['__tests'];
    echo "\n{$r['pass']} passed, {$r['fail']} failed\n";
    exit($r['fail'] > 0 ? 1 : 0);
}
