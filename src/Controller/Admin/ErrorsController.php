<?php

// Page code moved from admin/errors.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Admin\StaffLog;
use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\View\Template;

final class ErrorsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        Language::load('admin/interface');
        $parse = $lang;
        $parse['errors'] = [];

        	if (in_array($user['authlevel'], array(LEVEL_ADMIN))) {

                $parse['csrf_token'] = Csrf::token();
                if (isset($_GET['delete']) || isset($_GET['deleteall'])) {
                    http_response_code(405);
                    header('Allow: POST');
                    exit;
                }
                if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                    Csrf::requirePost();
                    $delete = filter_var($_POST['delete'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($delete !== false) {
                        Database::query('DELETE FROM {{table}} WHERE error_id = ?', 'errors', [$delete]);
                    } elseif (($_POST['deleteall'] ?? '') === 'yes') {
                        Database::query('TRUNCATE TABLE {{table}}', 'errors');
                    }
                    StaffLog::record('errors_purge', StaffLog::TARGET_UNIVERSE, 0, '', $delete !== false ? '#' . $delete : 'all');
                    header('Location: index.php?page=admin/errors', true, 303);
                    exit;
                }

        		// Display the error records.
        		$query = Database::query("SELECT error_id, error_type, error_time, error_text FROM {{table}} ORDER BY error_time DESC", 'errors');
        		$i = 0;
        		while ($u = $query->fetch(PDO::FETCH_BOTH)) {
        			$i++;
        			$parse['errors'][] = [
        				'id' => (int) $u['error_id'],
        				'type' => $u['error_type'] ?? '',
        				'date' => date('d/m/Y H:i:s', (int) $u['error_time']),
        				'text' => \Xmke\Xnova\View\Html::lines((string) ($u['error_text'] ?? '')),
        			];
        		}
        		$parse['errors_count'] = $i;

        		Page::display($MustacheEngine->render(Template::get('admin/errors_body'), $parse), "Errors", false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
