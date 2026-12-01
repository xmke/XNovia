<?php

// Page code moved from records.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class RecordsController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $lang, $MustacheEngine, $resource;

        $cacheFile = ROOT_PATH . 'cache/' . 'records.json';
        $timeDelay = 21600; // 21600s = 6h
        Language::load('records');

        $parse = [];
        if (is_file($cacheFile) && is_readable($cacheFile) && time() - filemtime($cacheFile) <= $timeDelay) {
            $parse = \Xmke\Xnova\Common\JsonArray::decode((string) file_get_contents($cacheFile));
        }
        if ($parse === [])
        {

            $headerTpl = Template::get('records_section_header');
            $tableRows = Template::get('records_section_rows');
            $parse['rec_title'] = $lang['rec_title'];

            $bloc['section']    = $lang['rec_build'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_level'];
            $parse['building']  = $MustacheEngine->render($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_specb'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_level'];
            $parse['buildspe']  = $MustacheEngine->render($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_techn'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_level'];
            $parse['research']  = $MustacheEngine->render($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_fleet'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_quantity'];
            $parse['fleet']     = $MustacheEngine->render($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_defes'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_quantity'];
            $parse['defenses']  = $MustacheEngine->render($headerTpl, $bloc);

            foreach($lang['tech'] as $element => $elementName)
            {
                if(!empty($elementName) && !empty($resource[$element]))
                {
                    $data = array();
                    if($element >= 0 && $element <  100 || $element >= 200 && $element < 600)
                    {

                        $record = Database::fetch(sprintf(
                            'SELECT IF(COUNT(DISTINCT u.username)<=10,GROUP_CONCAT(DISTINCT u.username ORDER BY u.username DESC SEPARATOR ", "),"Plus de 10 joueurs ont ce record") AS players, p.%1$s AS level ' .
                            'FROM {{table}}users AS u ' .
                            'LEFT JOIN {{table}}planets AS p ON (u.id=p.id_owner) ' .
                            'LEFT JOIN {{table}}users_tech AS t ON (u.id=t.uid) ' .
                            'WHERE u.universe_id = {{universe}} AND p.universe_id = {{universe}} AND p.%1$s=(SELECT MAX(p2.%1$s) FROM {{table}}planets AS p2 WHERE p2.universe_id = {{universe}}) AND p.%1$s>0 ' .
                            'GROUP BY p.%1$s ORDER BY players ASC', $resource[$element]), '');
                    }
                    else if($element >= 100 && $element < 200)
                    {

                            $techRecordQry = <<<SQL
                        SELECT 
                            IF(COUNT(DISTINCT u.username) <= 10,
                                GROUP_CONCAT(DISTINCT u.username
                                    ORDER BY u.username DESC
                                    SEPARATOR ', '),
                                'Plus de 10 joueurs ont ce record') AS players,
                                t.%1\$s AS level
                        FROM
                            {{table}}users AS u
                        LEFT JOIN
                            {{table}}users_tech AS t ON (u.id = t.uid)
                        WHERE
                            u.universe_id = {{universe}} AND t.%1\$s = (SELECT 
                                    MAX(t2.%1\$s)
                                FROM
                                {{table}}users_tech AS t2 WHERE t2.universe_id = {{universe}})
                                AND t.%1\$s > 0
                        GROUP BY t.%1\$s
                        ORDER BY players ASC
SQL;

                        $record = Database::fetch(sprintf($techRecordQry, $resource[$element]), '');

                    }
                    else
                    {
                        continue;
                    }

                    $data['element'] = $elementName;
                    $data['winner'] = !empty($record['players']) ? $record['players'] : '-';
                    $data['count'] = isset($record['level']) ? intval($record['level']) : 0;

                    if($element >= 0 && $element < 40 || $element == 44)
                    {
                        $parse['building'] .= $MustacheEngine->render($tableRows, $data);
                    }
                    else if($element >= 40 && $element < 100 && $element != 44)
                    {
                        $parse['buildspe'] .= $MustacheEngine->render($tableRows, $data);
                    }
                    else if($element >= 100 && $element < 200)
                    {
                        $parse['research'] .= $MustacheEngine->render($tableRows, $data);
                    }
                    else if($element >= 200 && $element < 400)
                    {
                        $data['count'] = number_format(intval($data['count']), 0, ',', '.');
                        $parse['fleet'] .= $MustacheEngine->render($tableRows, $data);
                    }
                    else if($element >= 400 && $element < 600 && $element!=407 && $element!=408)
                    {
                        $data['count'] = number_format(intval($data['count']), 0, ',', '.');
                        $parse['defenses'] .= $MustacheEngine->render($tableRows, $data);
                    }
                }
            }

            if (is_writable(dirname($cacheFile)) && (!is_file($cacheFile) || is_writable($cacheFile))) {
                file_put_contents($cacheFile, \Xmke\Xnova\Common\JsonArray::encode($parse), LOCK_EX);
            }
        }

            $recordTpl = Template::get('records_body');
            $page = $MustacheEngine->render($recordTpl, $parse);

            Page::display($page, $lang['rec_title']);
        
    }
}
