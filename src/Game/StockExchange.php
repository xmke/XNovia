<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\Core\Database;

/**
 * Stock exchange of a universe (setting stock_enabled): each planet may hold a savings account
 * (table stock_accounts). Every 24 hours the close pays the rate of the day on the invested
 * amounts to the planet, draws the next rate and sends each player a statement.
 *
 * Amounts deposited since the last close are pending: they earn from the next close, so a
 * deposit made just before a close and withdrawn after it earns nothing.
 * Rates are basis points (1 = 0.01 %).
 */
final class StockExchange
{
    /** Highest account limit an administrator may choose: MAX_PLAYER_PLANETS. */
    public const int MAX_ACCOUNTS = 9;
    public const int PERIOD = 86400;
    public const int MIN_RATE = 1;
    public const int MAX_RATE = 499;
    /** Closes paid at most when nobody played the universe for several days. */
    public const int MAX_CATCH_UP = 7;
    public const array RESOURCES = ['metal', 'crystal', 'deuterium'];
    /** Type of the statement messages (resource reports). */
    public const int MESSAGE_TYPE = 4;
    public const string RATE = 'stock_rate';
    public const string CLOSED_AT = 'stock_closed_at';

    public static function isEnabled(): bool
    {
        global $game_config;
        return ($game_config['stock_enabled'] ?? '0') === '1';
    }

    public static function maxAccounts(): int
    {
        global $game_config;
        return max(1, min(self::MAX_ACCOUNTS, (int) ($game_config['stock_max_accounts'] ?? 1)));
    }

    /** Rate paid at the next close (0 before the first opening). */
    public static function rate(): int
    {
        global $game_config;
        $rate = (int) ($game_config[self::RATE] ?? 0);
        return $rate >= self::MIN_RATE && $rate <= self::MAX_RATE ? $rate : 0;
    }

    public static function nextCloseAt(): int
    {
        global $game_config;
        $closedAt = (int) ($game_config[self::CLOSED_AT] ?? 0);
        return $closedAt > 0 ? $closedAt + self::PERIOD : 0;
    }

    public static function drawRate(): int
    {
        return random_int(self::MIN_RATE, self::MAX_RATE);
    }

    /** Gain of $amount at $rate, rounded down (exact, no float). */
    public static function gain(int $amount, int $rate): int
    {
        return intdiv($amount, 10000) * $rate + intdiv(($amount % 10000) * $rate, 10000);
    }

    /** "2.37" for 237 basis points. */
    public static function formatRate(int $rate, string $decimalPoint = '.'): string
    {
        return number_format($rate / 100, 2, $decimalPoint, '');
    }

    /**
     * Part of a withdrawal taken from the pending amount (first) and from the invested amount,
     * or null when the account does not hold it.
     * @return array{int, int}|null
     */
    public static function split(int $amount, int $pending, int $invested): ?array
    {
        if ($amount < 0 || $amount > $pending + $invested) {
            return null;
        }
        $fromPending = min($amount, $pending);
        return [$fromPending, $amount - $fromPending];
    }

    /**
     * Accounts of a player with their planet, by planet id.
     * @return array<int, array<string, mixed>>
     */
    public static function accounts(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT s.metal, s.crystal, s.deuterium, s.metal_pending, s.crystal_pending, s.deuterium_pending, s.planet_id,
                 s.last_metal, s.last_crystal, s.last_deuterium, p.name, p.galaxy, p.system, p.planet
                 FROM {{table}}stock_accounts AS s
             JOIN {{table}}planets AS p ON p.universe_id = {{universe}} AND p.id = s.planet_id AND p.id_owner = s.owner_id AND p.destroyed = 0
             WHERE s.universe_id = {{universe}} AND s.owner_id = ? ORDER BY p.galaxy, p.system, p.planet',
            '', [$userId]
        );
        $accounts = [];
        foreach ($rows as $row) {
            $accounts[(int) $row['planet_id']] = $row;
        }
        return $accounts;
    }

    /** Whether the planet holds an account (it cannot be abandoned then). */
    public static function hasAccount(int $planetId): bool
    {
        return Database::fetchColumn('SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND planet_id = ?', 'stock_accounts', [$planetId]) !== null;
    }

    /**
     * Valid amounts of a form: resource => whole number >= 0, or null when one is invalid.
     * @return array<string, int>|null
     */
    public static function amounts(array $input): ?array
    {
        $amounts = [];
        foreach (self::RESOURCES as $resource) {
            $value = $input[$resource] ?? '';
            $value = is_string($value) ? str_replace([' ', '.', ','], '', trim($value)) : $value;
            if ($value === '' || $value === null) {
                $value = '0';
            }
            if (!is_string($value) || !preg_match('/^\d{1,15}$/D', $value)) {
                return null;
            }
            $amounts[$resource] = (int) $value;
        }
        return $amounts;
    }

    /**
     * Buy shares with resources of the planet (resources up to date). Returns '' or the code
     * of the refusal.
     * @param array<string, mixed> $user
     * @param array<string, mixed> $planet
     * @param array<string, int> $amounts
     */
    public static function deposit(array $user, array $planet, array $amounts): string
    {
        if (!self::isEnabled()) {
            return 'closed';
        }
        if (array_sum($amounts) <= 0) {
            return 'amount';
        }
        if ((int) $planet['planet_type'] !== 1 || (int) $planet['id_owner'] !== (int) $user['id'] || (int) $planet['destroyed'] !== 0) {
            return 'planet';
        }
        $userId = (int) $user['id'];
        $planetId = (int) $planet['id'];
        $max = self::maxAccounts();
        return Database::transaction(static function () use ($userId, $planetId, $amounts, $max): string {
            // One deposit of the player at a time: the account limit holds.
            Database::query('SELECT id FROM {{table}} WHERE universe_id = {{universe}} AND id = ? FOR UPDATE', 'users', [$userId]);
            $accounts = array_map('intval', Database::query(
                'SELECT planet_id FROM {{table}} WHERE universe_id = {{universe}} AND owner_id = ?', 'stock_accounts', [$userId]
            )->fetchAll(\PDO::FETCH_COLUMN));
            if (!in_array($planetId, $accounts, true) && count($accounts) >= $max) {
                return 'max';
            }
            $debited = Database::query(
                'UPDATE {{table}} SET metal = metal - ?, crystal = crystal - ?, deuterium = deuterium - ?
                 WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0 AND planet_type = 1
                   AND metal >= ? AND crystal >= ? AND deuterium >= ?',
                'planets', [
                    $amounts['metal'], $amounts['crystal'], $amounts['deuterium'], $planetId, $userId,
                    $amounts['metal'], $amounts['crystal'], $amounts['deuterium'],
                ]
            )->rowCount() === 1;
            if (!$debited) {
                return 'funds';
            }
            Database::query(
                'INSERT INTO {{table}} (universe_id, planet_id, owner_id, metal_pending, crystal_pending, deuterium_pending, opened_at)
                 VALUES ({{universe}}, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE metal_pending = metal_pending + VALUES(metal_pending),
                   crystal_pending = crystal_pending + VALUES(crystal_pending), deuterium_pending = deuterium_pending + VALUES(deuterium_pending)',
                'stock_accounts', [$planetId, $userId, $amounts['metal'], $amounts['crystal'], $amounts['deuterium'], time()]
            );
            return '';
        });
    }

    /**
     * Sell shares: the resources go back to the planet of the account, which is closed once
     * empty. $amounts null sells everything. Returns '' or the code of the refusal.
     * @param array<string, int>|null $amounts
     */
    public static function withdraw(int $userId, int $planetId, ?array $amounts): string
    {
        if ($amounts !== null && array_sum($amounts) <= 0) {
            return 'amount';
        }
        return Database::transaction(static function () use ($userId, $planetId, $amounts): string {
            $account = Database::fetch(
                'SELECT metal, crystal, deuterium, metal_pending, crystal_pending, deuterium_pending
                     FROM {{table}} WHERE universe_id = {{universe}} AND planet_id = ? AND owner_id = ? FOR UPDATE',
                'stock_accounts', [$planetId, $userId]
            );
            $owned = Database::fetchColumn(
                'SELECT 1 FROM {{table}} WHERE universe_id = {{universe}} AND id = ? AND id_owner = ? AND destroyed = 0',
                'planets', [$planetId, $userId]
            );
            if ($account === null || $owned === null) {
                return 'planet';
            }
            $fromPending = [];
            $fromInvested = [];
            foreach (self::RESOURCES as $resource) {
                $pending = (int) $account[$resource . '_pending'];
                $invested = (int) $account[$resource];
                $split = self::split($amounts[$resource] ?? $pending + $invested, $pending, $invested);
                if ($split === null) {
                    return 'balance';
                }
                [$fromPending[$resource], $fromInvested[$resource]] = $split;
            }
            Database::query(
                'UPDATE {{table}} SET metal_pending = metal_pending - ?, metal = metal - ?,
                   crystal_pending = crystal_pending - ?, crystal = crystal - ?,
                   deuterium_pending = deuterium_pending - ?, deuterium = deuterium - ?
                 WHERE universe_id = {{universe}} AND planet_id = ?',
                'stock_accounts', [
                    $fromPending['metal'], $fromInvested['metal'], $fromPending['crystal'], $fromInvested['crystal'],
                    $fromPending['deuterium'], $fromInvested['deuterium'], $planetId,
                ]
            );
            Database::query(
                'UPDATE {{table}} SET metal = metal + ?, crystal = crystal + ?, deuterium = deuterium + ?
                 WHERE universe_id = {{universe}} AND id = ? AND id_owner = ?',
                'planets', [
                    $fromPending['metal'] + $fromInvested['metal'], $fromPending['crystal'] + $fromInvested['crystal'],
                    $fromPending['deuterium'] + $fromInvested['deuterium'], $planetId, $userId,
                ]
            );
            Database::query(
                'DELETE FROM {{table}} WHERE universe_id = {{universe}} AND planet_id = ?
                   AND metal = 0 AND crystal = 0 AND deuterium = 0 AND metal_pending = 0 AND crystal_pending = 0 AND deuterium_pending = 0',
                'stock_accounts', [$planetId]
            );
            return '';
        });
    }

    /**
     * Run the closes that are due (called on every request and by install/stock-exchange.php:
     * no query between two closes). Returns the number of closes this call paid (-1 when it
     * opened the exchange, 0 when nothing was due or another request paid them).
     */
    public static function tick(int $now): int
    {
        global $game_config;
        if (!self::isEnabled()) {
            return 0;
        }
        $closedAt = (int) ($game_config[self::CLOSED_AT] ?? 0);
        if ($closedAt > $now - self::PERIOD) {
            return 0;
        }
        // First opening (or reopening): the first rate is drawn, the first close is in 24 hours.
        if ($closedAt <= 0) {
            if (self::claim(self::CLOSED_AT, (string) ($game_config[self::CLOSED_AT] ?? ''), (string) $now)) {
                $rate = self::drawRate();
                self::saveSetting(self::RATE, (string) $rate);
                $game_config[self::CLOSED_AT] = (string) $now;
                $game_config[self::RATE] = (string) $rate;
                return -1;
            }
            return 0;
        }
        $periods = intdiv($now - $closedAt, self::PERIOD);
        $newClosedAt = $closedAt + $periods * self::PERIOD;
        $paid = min($periods, self::MAX_CATCH_UP);
        $rate = Database::transaction(static function () use ($closedAt, $newClosedAt, $paid, $now): ?int {
            // Only the request whose update moves the close date pays.
            if (!self::claim(self::CLOSED_AT, (string) $closedAt, (string) $newClosedAt)) {
                return null;
            }
            $rate = self::rate() ?: self::drawRate();
            $statements = [];
            $rates = [];
            // Dividends of this payment only (several closes when some were missed).
            Database::query('UPDATE {{table}} SET last_metal = 0, last_crystal = 0, last_deuterium = 0 WHERE universe_id = {{universe}}', 'stock_accounts');
            for ($close = 0; $close < $paid; $close++) {
                self::payOut($rate, $statements);
                $rates[] = $rate;
                $rate = self::drawRate();
            }
            self::saveSetting(self::RATE, (string) $rate);
            // Accounts left on planets no longer owned (deleted players...) are closed.
            Database::query(
                'DELETE s FROM {{table}}stock_accounts AS s
                 LEFT JOIN {{table}}planets AS p ON p.universe_id = {{universe}} AND p.id = s.planet_id AND p.id_owner = s.owner_id AND p.destroyed = 0
                 WHERE s.universe_id = {{universe}} AND p.id IS NULL',
                ''
            );
            self::sendStatements($statements, $rates, $rate, $now);
            return $rate;
        });
        if ($rate === null) {
            return 0;
        }
        $game_config[self::CLOSED_AT] = (string) $newClosedAt;
        $game_config[self::RATE] = (string) $rate;
        return $paid;
    }

    /**
     * One close: pay $rate on the invested amounts, then the pending amounts become invested.
     * @param array<int, array<int, array<string, mixed>>> $statements owner => planet => gains, filled
     */
    private static function payOut(int $rate, array &$statements): void
    {
        $rows = Database::fetchAll(
            'SELECT s.planet_id, s.owner_id, s.metal, s.crystal, s.deuterium, p.name, p.galaxy, p.system, p.planet
             FROM {{table}}stock_accounts AS s
             JOIN {{table}}planets AS p ON p.universe_id = {{universe}} AND p.id = s.planet_id AND p.id_owner = s.owner_id AND p.destroyed = 0
             WHERE s.universe_id = {{universe}}',
            ''
        );
        foreach ($rows as $row) {
            $gains = [];
            foreach (self::RESOURCES as $resource) {
                $gains[$resource] = self::gain((int) $row[$resource], $rate);
            }
            $owner = (int) $row['owner_id'];
            $planet = (int) $row['planet_id'];
            $line = $statements[$owner][$planet] ?? [
                'name' => (string) $row['name'],
                'coordinates' => "{$row['galaxy']}:{$row['system']}:{$row['planet']}",
                'metal' => 0, 'crystal' => 0, 'deuterium' => 0,
            ];
            foreach (self::RESOURCES as $resource) {
                $line[$resource] += $gains[$resource];
            }
            $statements[$owner][$planet] = $line;
            if (array_sum($gains) === 0) {
                continue;
            }
            // The planet and its account (primary key universe_id, planet_id) in one statement.
            Database::query(
                'UPDATE {{table}}planets AS p
                 JOIN {{table}}stock_accounts AS s ON s.universe_id = p.universe_id AND s.planet_id = p.id
                 SET p.metal = p.metal + ?, p.crystal = p.crystal + ?, p.deuterium = p.deuterium + ?,
                     s.last_metal = s.last_metal + ?, s.last_crystal = s.last_crystal + ?, s.last_deuterium = s.last_deuterium + ?
                 WHERE p.universe_id = {{universe}} AND p.id = ?',
                '', [$gains['metal'], $gains['crystal'], $gains['deuterium'], $gains['metal'], $gains['crystal'], $gains['deuterium'], $planet]
            );
        }
        Database::query(
            'UPDATE {{table}} SET metal = metal + metal_pending, crystal = crystal + crystal_pending, deuterium = deuterium + deuterium_pending,
               metal_pending = 0, crystal_pending = 0, deuterium_pending = 0
             WHERE universe_id = {{universe}} AND (metal_pending > 0 OR crystal_pending > 0 OR deuterium_pending > 0)',
            'stock_accounts'
        );
    }

    /**
     * One message per player with the gains of every account, in the player's language.
     * @param array<int, array<int, array<string, mixed>>> $statements
     * @param list<int> $rates rates paid, oldest first
     */
    private static function sendStatements(array $statements, array $rates, int $nextRate, int $now): void
    {
        if ($statements === []) {
            return;
        }
        $languages = [];
        foreach (array_chunk(array_keys($statements), 500) as $owners) {
            $rows = Database::fetchAll(
                'SELECT id, lang FROM {{table}} WHERE universe_id = {{universe}} AND id IN (' . implode(',', array_fill(0, count($owners), '?')) . ')',
                'users', $owners
            );
            foreach ($rows as $row) {
                $languages[(int) $row['id']] = Language::resolve($row['lang']);
            }
        }
        $strings = [];
        foreach ($statements as $owner => $planets) {
            $code = $languages[$owner] ?? Language::DEFAULT_LANGUAGE;
            $lang = $strings[$code] ??= Language::strings($code, ['tech', 'stockexchange']);
            $point = $lang['stock_decimal_point'] ?? '.';
            $paid = implode(' / ', array_map(static fn (int $rate): string => self::formatRate($rate, $point) . ' %', $rates));
            $rows = [];
            $total = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0];
            foreach ($planets as $line) {
                $amounts = [];
                foreach (self::RESOURCES as $resource) {
                    $amounts[] = Format::number($line[$resource]);
                    $total[$resource] += $line[$resource];
                }
                $rows[] = ['name' => $line['name'], 'coordinates' => $line['coordinates'], 'amounts' => $amounts];
            }
            $text = \Xmke\Xnova\View\Template::render('stock_statement', [
                'intro' => Language::format($lang['stock_statement_intro'], ['rate' => $paid], $code),
                'outro' => Language::format($lang['stock_statement_outro'], ['rate' => self::formatRate($nextRate, $point) . ' %'], $code), 'planets' => $rows,
                'totals' => array_map(static fn (string $resource): string => Format::number($total[$resource]), self::RESOURCES),
            ] + array_intersect_key($lang, array_flip(['stock_planet', 'Metal', 'Crystal', 'Deuterium', 'stock_total'])));
            Mailbox::send($owner, 0, $now, self::MESSAGE_TYPE, $lang['stock_name'], $lang['stock_statement_subject'], $text);
        }
    }

    /**
     * Change the setting $name from $expected to $value; true when this call made the change
     * (a missing row counts as the empty value).
     */
    private static function claim(string $name, string $expected, string $value): bool
    {
        $claimed = Database::query(
            'UPDATE {{table}} SET config_value = ? WHERE universe_id = {{universe}} AND config_name = ? AND config_value = ?',
            'config', [$value, $name, $expected]
        )->rowCount() === 1;
        if ($claimed || $expected !== '') {
            return $claimed;
        }
        return Database::query(
            'INSERT IGNORE INTO {{table}} (universe_id, config_name, config_value) VALUES ({{universe}}, ?, ?)',
            'config', [$name, $value]
        )->rowCount() === 1;
    }

    private static function saveSetting(string $name, string $value): void
    {
        Database::query(
            'INSERT INTO {{table}} (universe_id, config_name, config_value) VALUES ({{universe}}, ?, ?)
             ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)',
            'config', [$name, $value]
        );
    }
}
