<?php

// Page code moved from merchant.php: values come from requests and the database as strings,
// so the file keeps PHP's coercive typing mode.

namespace Xmke\Xnova\Controller;

use Xmke\Xnova\Core\Database;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Security\Csrf;
use Xmke\Xnova\View\Template;
use Xmke\Xnova\View\Page;

final class MerchantController implements \Xmke\Xnova\Http\Controller
{
    public function handle(): void
    {
        global $planetrow, $lang;

        $Page = self::ModuleMerchant ( $planetrow );
        	Page::display($Page, $lang['mod_merchant']);
        
    }

    private static function ModuleMerchant(array $CurrentPlanet): string
    {
        global $lang, $MustacheEngine, $game_config, $user;

        Language::load('merchant');
        if ((int) $game_config['enable_marchand'] !== 1) {
            http_response_code(403);
            exit;
        }
        $parse = $lang + ['csrf_token' => Csrf::token()];
        if (isset($_POST['ress'])) {
            Csrf::requirePost();
            $payment = $_POST['ress'];
            $rates = ['metal' => ['crystal_amount' => 2, 'deut' => 4],
                'crystal_amount' => ['metal' => 0.5, 'deut' => 2],
                'deuterium' => ['metal' => 0.25, 'crystal_amount' => 0.5]];
            if (!is_string($payment) || !isset($rates[$payment])) {
                http_response_code(400);
                exit;
            }
            $columns = ['metal' => 'metal', 'crystal_amount' => 'crystal', 'deut' => 'deuterium'];
            $assignments = [];
            $counts = [];
            $cost = 0;
            foreach ($rates[$payment] as $field => $rate) {
                $value = $_POST[$field] ?? '';
                $count = $value === '' ? 0 : filter_var($value, FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0, 'max_range' => intdiv(PHP_INT_MAX, 8)]]);
                if ($count === false) {
                    http_response_code(400);
                    exit;
                }
                $column = $columns[$field];
                $assignments[] = "`{$column}` = `{$column}` + ?";
                $counts[] = $count;
                $cost += $count * $rate;
            }
            // Sale of the universe on the merchant: the payment is discounted.
            $cost = \Xmke\Xnova\Game\Sales::apply((float) $cost, \Xmke\Xnova\Game\Sales::discount(\Xmke\Xnova\Game\Sales::MERCHANT));
            if ($cost <= 0) {
                http_response_code(400);
                exit;
            }
            $debit = ['metal' => 'metal', 'crystal_amount' => 'crystal', 'deuterium' => 'deuterium'][$payment];
            $assignments[] = "`{$debit}` = `{$debit}` - ?";
            $trade = Database::query(
                'UPDATE {{table}} SET ' . implode(', ', $assignments)
                . " WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 AND `{$debit}` >= ?",
                'planets', [...$counts, $cost, $CurrentPlanet['id'], $user['id'], $cost]
            );
            $success = $trade->rowCount() === 1;
            $parse['title'] = $lang[$success ? 'mod_ma_done_title' : 'mod_ma_error'];
            $parse['mes'] = $success ? $lang['mod_ma_done'] : $lang['mod_ma_not_enough'];
            $PageTPL = Template::get('message_body');
    	} else {
    		if (!isset($_POST['action'])) {
    			$PageTPL = Template::get('merchant_main');
    		} else {
    			$parse['mod_ma_res']   = "1";
    			switch ($_POST['choix'] ?? '') {
    				case 'metal':
    					$PageTPL = Template::get('merchant_metal');
    					$parse['mod_ma_res_a'] = "2";
    					$parse['mod_ma_res_b'] = "4";
    					break;
    				case 'crystal_amount':
    					$PageTPL = Template::get('merchant_crystal');
    					$parse['mod_ma_res_a'] = "0.5";
    					$parse['mod_ma_res_b'] = "2";
    					break;
    				case 'deut':
    					$PageTPL = Template::get('merchant_deuterium');
    					$parse['mod_ma_res_a'] = "0.25";
    					$parse['mod_ma_res_b'] = "0.5";
    					break;
                    default:
                        http_response_code(400);
                        exit;
    			}
    			// Rates shown and used by the page script include the sale.
    			$discount = \Xmke\Xnova\Game\Sales::discount(\Xmke\Xnova\Game\Sales::MERCHANT);
    			if ($discount > 0) {
    				foreach (['mod_ma_res', 'mod_ma_res_a', 'mod_ma_res_b'] as $rateKey) {
    					$parse[$rateKey] = (string) round((float) $parse[$rateKey] * (100 - $discount) / 100, 4);
    				}
    				$parse['mod_ma_exchange_rate'] .= ' ' . sprintf($lang['sale_badge'], $discount);
    			}
    		}
    	}

    	$Page    = $MustacheEngine->render ( $PageTPL, $parse );
    	return  $Page;
    }
}
