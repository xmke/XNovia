<?php

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Security\ContentSecurityPolicy;
use Xmke\Xnova\View\Page;

/** phpinfo() of the server, administrators only. */
final class VariablesController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        Page::requireLevel(LEVEL_ADMIN, true);
        // phpinfo() writes its own <style> block: give it the nonce of the Content-Security-Policy.
        ob_start();
        phpinfo();
        echo str_replace('<style type="text/css">', '<style nonce="' . ContentSecurityPolicy::nonce() . '">', (string) ob_get_clean());
        exit;
    }
}
