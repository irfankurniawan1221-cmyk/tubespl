<?php
/**
 * Test runner.
 *
 *   php tests/run.php                 # semua test
 *   php tests/run.php Unit            # hanya folder tests/Unit
 *   php tests/run.php --report=tests/report.md   # sekaligus menulis laporan Markdown
 *
 * MAMP (macOS): /Applications/MAMP/bin/php/php8.2.0/bin/php tests/run.php
 * Integration & Feature test membutuhkan MySQL aktif (memakai database calorie_management_test).
 */

declare(strict_types=1);

$config = require __DIR__ . '/../init.php';

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Tests\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 6)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use Tests\TestEnvironment;

$args = array_slice($argv, 1);
$reportPath = null;
$suites = [];
foreach ($args as $arg) {
    if (str_starts_with($arg, '--report=')) {
        $reportPath = substr($arg, 9);
    } else {
        $suites[] = $arg;
    }
}
$suites = $suites ?: ['Unit', 'Integration', 'Feature'];

$color = static fn (string $code, string $text) => (stream_isatty(STDOUT) ? "\033[{$code}m{$text}\033[0m" : $text);

TestEnvironment::boot($config);
$needsDb = array_intersect($suites, ['Integration', 'Feature']) !== [];
if ($needsDb) {
    try {
        TestEnvironment::createDatabase();
    } catch (Throwable $e) {
        fwrite(STDERR, "Tidak dapat menyiapkan database pengujian: {$e->getMessage()}\n");
        fwrite(STDERR, "Pastikan MySQL aktif dan config/config.php benar, atau jalankan: php tests/run.php Unit\n");
        exit(2);
    }
}

$results = [];
$started = microtime(true);
$totalAssertions = 0;

foreach ($suites as $suite) {
    $files = glob(__DIR__ . '/' . $suite . '/*Test.php') ?: [];
    sort($files);
    echo "\n" . $color('1', "== $suite ==") . "\n";

    foreach ($files as $file) {
        require_once $file;
        $class = 'Tests\\' . $suite . '\\' . basename($file, '.php');
        $reflection = new ReflectionClass($class);
        echo $color('36', $reflection->getShortName()) . "\n";

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (!str_starts_with($method->getName(), 'test')) {
                continue;
            }
            $doc = (string) $method->getDocComment();
            preg_match('/@testcase\s+(\S+)\s+(.+?)\s*(?:\*\/|$)/m', $doc, $m);
            $code = $m[1] ?? '-';
            $title = trim($m[2] ?? $method->getName());

            $test = new $class();
            $status = 'PASS';
            $error = '';
            $t0 = microtime(true);
            try {
                $test->setUp();
                $method->invoke($test);
            } catch (Throwable $e) {
                $status = 'FAIL';
                $error = ($e instanceof Tests\AssertionFailed ? '' : get_class($e) . ': ') . $e->getMessage()
                    . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
            } finally {
                try {
                    $test->tearDown();
                } catch (Throwable) {
                }
            }
            $ms = (microtime(true) - $t0) * 1000;
            $totalAssertions += $test->assertions;
            $results[] = compact('suite', 'code', 'title', 'status', 'error', 'ms') + ['class' => $reflection->getShortName(), 'assertions' => $test->assertions];

            $mark = $status === 'PASS' ? $color('32', '✔') : $color('31', '✘');
            printf("  %s %-7s %s %s\n", $mark, $code, $title, $color('90', sprintf('(%.0f ms)', $ms)));
            if ($error !== '') {
                echo '      ' . $color('31', $error) . "\n";
            }
        }
    }
}

if ($needsDb) {
    TestEnvironment::dropDatabase();
}

$failed = array_filter($results, static fn ($r) => $r['status'] === 'FAIL');
$elapsed = microtime(true) - $started;
echo "\n" . str_repeat('-', 60) . "\n";
printf(
    "%s  %d test, %d assertion, %d gagal (%.2f detik)\n",
    $failed ? $color('41;97', ' GAGAL ') : $color('42;97', ' LULUS '),
    count($results),
    $totalAssertions,
    count($failed),
    $elapsed
);

if ($reportPath !== null) {
    $lines = [
        '# Laporan Pengujian Otomatis',
        '',
        sprintf('Dijalankan: %s · PHP %s · %d test · %d assertion · %d gagal', date('Y-m-d H:i'), PHP_VERSION, count($results), $totalAssertions, count($failed)),
        '',
        '| Kode | Suite | Skenario | Hasil |',
        '| --- | --- | --- | --- |',
    ];
    foreach ($results as $r) {
        $lines[] = sprintf('| %s | %s | %s | %s |', $r['code'], $r['suite'], str_replace('|', '\|', $r['title']), $r['status'] === 'PASS' ? 'Lulus' : 'Gagal: ' . str_replace('|', '\|', $r['error']));
    }
    file_put_contents($reportPath, implode("\n", $lines) . "\n");
    echo "Laporan ditulis ke $reportPath\n";
}

exit($failed ? 1 : 0);
