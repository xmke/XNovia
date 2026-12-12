<?php

declare(strict_types=1);

/**
 * Compiles beforehand what requests would otherwise compile on first use: every template
 * (cache/templates/, see View\Template) and every language catalog (cache/language/, see
 * Common\LanguageCache), all served by OPcache. Old compiled files and the values kept by
 * Common\CompiledFile are removed first. The Docker entrypoint runs it at every start; on other
 * servers, run it after an update.
 *
 *   php install/build-cache.php     exit code 0 built, 1 failed
 */

use Xmke\Xnova\Common\CompiledFile;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\LanguageCache;
use Xmke\Xnova\Http\Kernel;
use Xmke\Xnova\View\Template;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/error-reporting.php';
require dirname(__DIR__) . '/vendor/autoload.php';
Kernel::defineConstants();

$status = 0;
try {
    $deleted = LanguageCache::clear() + CompiledFile::clear();
    $written = Language::buildCache();
    echo "[xnovia] Language catalogs compiled: {$written} files in " . LanguageCache::DIR . "/ ({$deleted} old files removed).\n";
} catch (\Throwable $e) {
    fwrite(STDERR, '[xnovia] Language catalogs not compiled: ' . $e->getMessage() . "\n");
    $status = 1;
}
try {
    $deleted = 0;
    foreach (glob(ROOT_PATH . Template::CACHE_DIR . '/*') ?: [] as $file) {
        if (is_file($file) && @unlink($file)) {
            $deleted++;
        }
    }
    $count = Template::buildCache();
    echo "[xnovia] Templates compiled: {$count} in " . Template::CACHE_DIR . "/ ({$deleted} old files removed).\n";
} catch (\Throwable $e) {
    fwrite(STDERR, '[xnovia] Templates not compiled: ' . $e->getMessage() . "\n");
    $status = 1;
}
exit($status);
