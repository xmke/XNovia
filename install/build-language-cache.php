<?php

declare(strict_types=1);

/**
 * Compiles every language catalog (language/<code>/*.json) to PHP in cache/language/, served by
 * OPcache (see Common\LanguageCache). The Docker entrypoint runs it at every start, after emptying
 * the folder; on other servers, run it after an update (requests otherwise compile the catalogs
 * they need).
 *
 *   php install/build-language-cache.php     exit code 0 built, 1 failed
 */

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Common\LanguageCache;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $deleted = LanguageCache::clear();
    $written = Language::buildCache();
} catch (\Throwable $e) {
    fwrite(STDERR, '[xnovia] Language catalogs not compiled: ' . $e->getMessage() . "\n");
    exit(1);
}
echo "[xnovia] Language catalogs compiled: {$written} files in " . LanguageCache::DIR . "/ ({$deleted} old files removed).\n";
