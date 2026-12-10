<?php

/**
 * Runs `composer validate --strict` for every plugin: php kit/tools/validate-composer.php (from the repository root).
 */
$root = dirname(__DIR__, 2);
$failed = 0;
foreach (glob($root . '/plugins/*/composer.json') ?: [] as $file) {
    $dir = dirname($file);
    passthru('composer validate --strict --no-check-publish --working-dir=' . escapeshellarg($dir) . ' 2>&1', $code);
    if ($code !== 0) {
        $failed++;
    }
}
exit($failed > 0 ? 1 : 0);
