<?php

// Page code moved from admin/ClearTplCache.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Http\Request;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class ClearTplCacheController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN))) {
        		Language::load('admin/interface');

        		if (Request::isPost()) { // the token is checked by the front controller
        			//wipe cache
        			$baseGameDir = rtrim(ROOT_PATH, '/\\');
        			$cacheDir = $baseGameDir."/cache";

        			$cacheFiles = glob($cacheDir."/*");
        			$cacheFilesAdm = glob($cacheDir."/admin/*");
        			$cacheFilesInstall = glob($cacheDir."/install/*");
        			// Templates compiled to PHP (see Template::CACHE_DIR).
        			$cacheFilesCompiled = glob($baseGameDir . '/' . Template::CACHE_DIR . '/*');

        			$cacheFilesToDelete = array_merge($cacheFiles ?: [], $cacheFilesAdm ?: [], $cacheFilesInstall ?: [], $cacheFilesCompiled ?: []);

        			$i = 0;
        			foreach($cacheFilesToDelete as $file){ // iterate files
        			  if(is_file($file)) {
        				unlink($file); // delete file
        				$i++;
        			  }
        			}

        			StaffLog::record('cache', StaffLog::TARGET_UNIVERSE, 0, '', $i . ' files');
        			Page::adminMessage(sprintf($lang['adm_cache_done'], $i), $lang['adm_done'], 'lime');

        		}else{
        			$parse = $lang;
        			$PageTPL  = Template::get('admin/clearTplCache');
        			$Page = Template::renderString($PageTPL, $parse);

        			Page::display( $Page, $lang['adm_cache_title'], false, true);
        		}

        	} else {
        		Page::adminMessage($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
