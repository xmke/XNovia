<?php

// Page code moved from records.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;
use Xmke\Xnova\Game\Planet\PlanetUnits;

final class RecordsController implements \Xmke\Xnova\Http\Controller
{
    /** Rendered records of one universe in one language (the page holds player names and translated text). */
    public static function cacheFile(int $universe, string $language): string
    {
        return ROOT_PATH . 'cache/records-' . $universe . '-' . $language . '.json';
    }

    public function handle(): void
    {
        global $lang, $resource;

        $cacheFile = self::cacheFile(\Xmke\Xnova\Core\Universe::id(), Language::current());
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
            $parse['building']  = Template::renderString($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_specb'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_level'];
            $parse['buildspe']  = Template::renderString($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_techn'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_level'];
            $parse['research']  = Template::renderString($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_fleet'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_quantity'];
            $parse['fleet']     = Template::renderString($headerTpl, $bloc);

            $bloc['section']    = $lang['rec_defes'];
            $bloc['player']     = $lang['rec_playe'];
            $bloc['level']      = $lang['rec_quantity'];
            $parse['defenses']  = Template::renderString($headerTpl, $bloc);

            foreach($lang['tech'] as $element => $elementName)
            {
                if(!empty($elementName) && !empty($resource[$element]))
                {
                    $data = array();
                    if($element >= 0 && $element <  100 || $element >= 200 && $element < 600)
                    {

                        // Buildings are in planets, ships in planets_ships, defenses in planets_defense.
                        $column = $resource[$element];
                        $units = match (true) {
                            in_array($column, PlanetUnits::SHIPS, true) => PlanetUnits::SHIPS_TABLE,
                            in_array($column, PlanetUnits::DEFENSES, true) => PlanetUnits::DEFENSE_TABLE,
                            default => null,
                        };
                        $join = $units === null ? '' : " JOIN {{table}}{$units} AS x ON x.planet_id = p.id";
                        $join2 = $units === null ? '' : " JOIN {{table}}{$units} AS x2 ON x2.planet_id = p2.id";
                        $alias = $units === null ? 'p' : 'x';
                        $record = Database::fetch(sprintf(
                            'SELECT IF(COUNT(DISTINCT u.username)<=10,GROUP_CONCAT(DISTINCT u.username ORDER BY u.username DESC SEPARATOR ", "),"Plus de 10 joueurs ont ce record") AS players, %2$s.%1$s AS level ' .
                            'FROM {{table}}users AS u ' .
                            'JOIN {{table}}planets AS p ON (u.id=p.id_owner)' . $join . ' ' .
                            'WHERE u.universe_id = {{universe}} AND p.universe_id = {{universe}} AND %2$s.%1$s=(SELECT MAX(%3$s.%1$s) FROM {{table}}planets AS p2' . $join2 . ' WHERE p2.universe_id = {{universe}}) AND %2$s.%1$s>0 ' .
                            'GROUP BY %2$s.%1$s ORDER BY players ASC', $column, $alias, $units === null ? 'p2' : 'x2'), '');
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
                        $parse['building'] .= Template::renderString($tableRows, $data);
                    }
                    else if($element >= 40 && $element < 100 && $element != 44)
                    {
                        $parse['buildspe'] .= Template::renderString($tableRows, $data);
                    }
                    else if($element >= 100 && $element < 200)
                    {
                        $parse['research'] .= Template::renderString($tableRows, $data);
                    }
                    else if($element >= 200 && $element < 400)
                    {
                        $data['count'] = number_format(intval($data['count']), 0, ',', '.');
                        $parse['fleet'] .= Template::renderString($tableRows, $data);
                    }
                    else if($element >= 400 && $element < 600 && $element!=407 && $element!=408)
                    {
                        $data['count'] = number_format(intval($data['count']), 0, ',', '.');
                        $parse['defenses'] .= Template::renderString($tableRows, $data);
                    }
                }
            }

            if (is_writable(dirname($cacheFile)) && (!is_file($cacheFile) || is_writable($cacheFile))) {
                file_put_contents($cacheFile, \Xmke\Xnova\Common\JsonArray::encode($parse), LOCK_EX);
            }
        }

            $recordTpl = Template::get('records_body');
            $page = Template::renderString($recordTpl, $parse);

            Page::display($page, $lang['rec_title']);
        
    }
}
