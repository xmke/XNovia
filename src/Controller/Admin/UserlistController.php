<?php

// Page code moved from admin/userlist.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller\Admin;

use Xmke\Xnova\Core\Database;
use PDO;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Html;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Admin\UserDeletion;
use Xmke\Xnova\Admin\AdminList;

final class UserlistController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $user, $lang, $MustacheEngine;

        if (in_array($user['authlevel'], array(LEVEL_ADMIN, LEVEL_OPERATOR))) {
        		Language::load('admin/interface');
                UserDeletion::handleRequest($user);
        		// Filter (name, email or IP address), sorting and pages.
        		$search = trim((string) ($_GET['q'] ?? ''));
        		$where  = 'u.universe_id = {{universe}}';
        		$params = [];
        		if ($search !== '') {
        			$where .= ' AND (u.username LIKE ? OR a.email LIKE ? OR u.user_lastip LIKE ?)';
        			$pattern = Database::containsPattern($search);
        			$params = [$pattern, $pattern, $pattern];
        		}
        		$list = new AdminList('admin/userlist', [
        			'id' => ['u.id'], 'username' => ['u.username'], 'email' => ['a.email', 'u.id'], 'user_lastip' => ['u.user_lastip', 'u.id'],
        			'register_time' => ['u.register_time', 'u.id'], 'onlinetime' => ['u.onlinetime', 'u.id'], 'banned' => ['u.banned', 'u.id'],
        		], 'id', 'asc', $search !== '' ? ['q' => $search] : []);
        		$from = "FROM {{table}}users AS u LEFT JOIN {{table}}accounts AS a ON a.id = u.account_id WHERE {$where}";
        		$list->setTotal((int) Database::fetchColumn("SELECT COUNT(*) {$from}", '', $params));

        		$PageTPL = Template::get('admin/userlist_body');
        		$RowsTPL = Template::get('admin/userlist_rows');

        		$query   = Database::query("SELECT u.`id`, u.`username`, a.`email`, u.`user_lastip`, u.`register_time`, u.`onlinetime`, u.`banned_until`, u.`banned`, u.authlevel {$from}" . $list->orderBy() . $list->limit(), '', $params);

        		$parse                 = $lang + $list->view() + ['search' => $search];
        		$parse['adm_ul_table'] = "";
        		$i                     = 0;
        		$PrevIP = "";
        		while ($u = $query->fetch(PDO::FETCH_ASSOC) ) {

        			$Bloc['adm_ul_data_id']     = $u['id'];
        			$Bloc['adm_ul_data_name']   = $u['username'];
        			// Players made by the random player generator have no account, hence no e-mail address.
        			$Bloc['adm_ul_data_mail']   = $u['email'] === null ? '<span class="adm-no">' . Html::escape($lang['adm_ul_no_account'] ?? '-') . '</span>' : Html::escape($u['email']);
        			// Same address as the previous row: flagged in red (sort by IP to group them).
        			$Bloc['adm_ul_data_adip']   = '<a' . ($PrevIP !== '' && $PrevIP === $u['user_lastip'] ? ' class="adm-bad"' : '') . ' href="index.php?page=admin/panel&amp;result=ip_search&amp;ip=' . urlencode((string) $u['user_lastip']) . '">' . Html::escape($u['user_lastip']) . '</a>';
        			$Bloc['adm_ul_data_regd']   = gmdate ( "d/m/Y G:i:s", $u['register_time'] );
        			$Bloc['adm_ul_data_lconn']  = gmdate ( "d/m/Y G:i:s", $u['onlinetime'] );
        			$Bloc['adm_ul_data_banna']  = ( $u['banned'] == 1 ) ? '<span class="adm-bad" title="' . gmdate('d/m/Y G:i:s', $u['banned_until']) . '">' . $lang['adm_ul_yes'] . '</span>' : '<span class="adm-no">' . $lang['adm_ul_no'] . '</span>';
        			$Bloc['adm_ul_data_detai']  = ""; // @todo Link to a detail page similar to the empire view
                    $Bloc['adm_ul_data_actio'] = (int) $u['authlevel'] < (int) $user['authlevel']
                        ? '<form action="index.php?page=admin/userlist" method="post">'
                            . '<input type="hidden" name="csrf_token" value="' . Csrf::token() . '">'
                            . '<button type="submit" class="adm-btn-danger" name="delete_user" value="' . (int) $u['id'] . '" data-adm-confirm="' . Html::escape($lang['sys_delete'] . ' ' . $u['username'] . ' ?') . '">' . $lang['sys_delete'] . '</button></form>'
                        : '';


        			$PrevIP                     = $u['user_lastip'];
        			$parse['adm_ul_table']     .= $MustacheEngine->render( $RowsTPL, $Bloc );
        			$i++;
        		}
        		$parse['adm_ul_count'] = $i;

        		$page = $MustacheEngine->render( $PageTPL, $parse );
        		Page::display( $page, $lang['adm_ul_title'], false, true);
        	} else {
        		Page::message($lang['sys_noalloaw'], $lang['sys_noaccess']);
        	}

        
    }
}
