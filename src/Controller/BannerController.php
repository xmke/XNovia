<?php

// Page code moved from scripts/createbanner.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\View\BannerImage;

final class BannerController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        define('FONT_FILE', ROOT_PATH . 'scripts/resources/fonts/visitor/visitor.ttf');
        define('BACKGROUND_FILE', ROOT_PATH . 'scripts/resources/backgrounds/default.png');
        define('TIMEZONE', 'Europe/Paris');

        date_default_timezone_set(TIMEZONE);



        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
        } else {
            header('HTTP/1.1 412 Precondition Failed');
            die();
        }

        $textColor = array(
            BannerImage::COLOR_RED   => 0xEF,
            BannerImage::COLOR_GREEN => 0xEF,
            BannerImage::COLOR_BLUE  => 0xEF
            );

        $sql = <<<EOF
SELECT
  users.username AS username,
  stats.build_points AS build_points,
  stats.fleet_points AS fleet_points,
  stats.tech_points AS tech_points,
  stats.total_points AS total_points
FROM {{table}}users AS users
LEFT JOIN {{table}}statpoints AS stats ON stats.id_owner=users.id AND stats.universe_id = {{universe}} AND stats.stat_type = 1
WHERE users.universe_id = {{universe}} AND users.id=?
EOF;
        // Banners of older links (no universe) belong to the first universe.
        $universe = \Xmke\Xnova\Lobby\Universes::find(max(1, (int) ($_GET['universe'] ?? 1)));
        if ($universe === null) {
            http_response_code(404);
            exit;
        }
        \Xmke\Xnova\Core\Universe::set((int) $universe['id']);

        $data = Database::fetch($sql, '', [$id]);
        if ($data === null) {
            http_response_code(404);
            exit;
        }
        if (!function_exists('imageftbbox') || !function_exists('imagettftext') || !is_readable(FONT_FILE)) {
            if (!is_readable(BACKGROUND_FILE)) {
                http_response_code(503);
                exit;
            }
            header('Content-Type: image/png');
            readfile(BACKGROUND_FILE);
            exit;
        }
        $data['game_name'] = 'XNova:Legacies';
        $data['date'] = date('d M Y');



        $image = new BannerImage();
        $image
            ->setBackground(BACKGROUND_FILE)
            ->addText($data['game_name'], 24, FONT_FILE, 5, 37, 0, $textColor)
            ->addText($data['username'], 24, FONT_FILE, 250, 37, 0, $textColor)

            ->addText('Buildings:',
                14, FONT_FILE, 5, 50, 0, $textColor)
            ->addText(self::number_format_custom($data['build_points']), 14, FONT_FILE, 100, 50, 0, $textColor)
            ->addText('Fleets:', 14, FONT_FILE, 5, 70, 0, $textColor)
            ->addText(self::number_format_custom($data['fleet_points']), 14, FONT_FILE, 100, 70, 0, $textColor)

            ->addText('Technologies:', 14, FONT_FILE, 205, 50, 0, $textColor)
            ->addText(self::number_format_custom($data['tech_points']), 14, FONT_FILE, 320, 50, 0, $textColor)
            ->addText('Total:', 14, FONT_FILE, 205, 70, 0, $textColor)
            ->addText(self::number_format_custom($data['total_points']), 14, FONT_FILE, 320, 70, 0, $textColor)
        ;
        header("Content-type: image/png");

        echo $image->render();
        
    }

    private static function number_format_custom($number)
    {
        return number_format($number ?? 0, 0, ',', '.');
    }
}
