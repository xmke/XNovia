<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Xmke\Xnova\Core\Config;
use Xmke\Xnova\Install\Migration\M0001Baseline;
use Xmke\Xnova\Install\Migration\M0002EnglishTableNames;
use Xmke\Xnova\Install\Migration\M0003ResourceFloor;
use Xmke\Xnova\Install\Migration\M0004Lobby;
use Xmke\Xnova\Install\Migration\M0005SaleDiscounts;
use Xmke\Xnova\Install\Migration\M0006StockExchange;
use Xmke\Xnova\Install\Migration\M0007AccountPlayersIndex;
use Xmke\Xnova\Install\Migration\M0008PopulationIndex;
use Xmke\Xnova\Install\Migration\M0009RankingIndexes;
use Xmke\Xnova\Install\Migration\M0010DueFleetIndexes;
use Xmke\Xnova\Install\Migration\M0011RankingTieIndexes;
use Xmke\Xnova\Install\Migration\M0012GeneratedPlayerAccounts;
use Xmke\Xnova\Install\Migration\Migration;
use Xmke\Xnova\Install\Migration\M0013StaffLog;
use Xmke\Xnova\Install\Migration\M0014Sanctions;
use Xmke\Xnova\Install\Migration\M0015MultiAccountTracking;
use Xmke\Xnova\Install\Migration\M0016AnomalyTracking;
use Xmke\Xnova\Install\Migration\M0017News;
use Xmke\Xnova\Install\Migration\M0018GameEvents;
use Xmke\Xnova\Install\Migration\M0019Tickets;
use Xmke\Xnova\Install\Migration\M0020FleetInsurance;
use Xmke\Xnova\Install\Migration\M0021FleetCommanders;
use Xmke\Xnova\Install\Migration\M0022MarketOffers;
use Xmke\Xnova\Install\Migration\M0023MarketConvoys;
use Xmke\Xnova\Install\Migration\M0024FleetInterceptions;
use Xmke\Xnova\Install\Migration\M0025SenderAndTagIndexes;
use Xmke\Xnova\Install\Migration\M0026SplitPlayersAndPlanets;
use Xmke\Xnova\Install\Migration\M0027BackgroundProduction;
use Xmke\Xnova\Install\Migration\M0028QueueIndexes;
use Xmke\Xnova\Install\Migration\M0029WideProduction;
use Xmke\Xnova\Install\Migration\M0030PlayerLookupIndexes;
use Xmke\Xnova\Install\Migration\M0031LiveResources;
use Xmke\Xnova\Install\Migration\M0032ProductionVersion;
use Xmke\Xnova\Install\Migration\M0033ShipyardDeadline;
use Xmke\Xnova\Install\Migration\M0034ProductionBoundary;
use Xmke\Xnova\Install\Migration\M0035ColonyShips;
use Xmke\Xnova\Version;

/**
 * Versioned database migrations.
 *
 * Applied migrations are listed in the "migrations" table. The id of the last one and the code
 * version are copied to the settings (schema_version, game_version), which the front controller
 * compares with the code at no extra cost to detect a database that needs updating.
 *
 * To change the schema: add a class in src/Install/Migration (next number), append it to
 * self::all(), update includes/databaseinfos.php only if the change is not done by the
 * migration itself, and increment VERSION.
 */
final class Migrator
{
    private const string LOCK_TIMEOUT = '120';

    public function __construct(
        private readonly PDO $connection,
        private readonly string $prefix,
    ) {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }
    }

    /**
     * Every migration, oldest first.
     *
     * @return list<Migration>
     */
    public static function all(): array
    {
        return [
            new M0001Baseline(),
            new M0002EnglishTableNames(),
            new M0003ResourceFloor(),
            new M0004Lobby(),
            new M0005SaleDiscounts(),
            new M0006StockExchange(),
            new M0007AccountPlayersIndex(),
            new M0008PopulationIndex(),
            new M0009RankingIndexes(),
            new M0010DueFleetIndexes(),
            new M0011RankingTieIndexes(),
            new M0012GeneratedPlayerAccounts(),
            new M0013StaffLog(),
            new M0014Sanctions(),
            new M0015MultiAccountTracking(),
            new M0016AnomalyTracking(),
            new M0017News(),
            new M0018GameEvents(),
            new M0019Tickets(),
            new M0020FleetInsurance(),
            new M0021FleetCommanders(),
            new M0022MarketOffers(),
            new M0023MarketConvoys(),
            new M0024FleetInterceptions(),
            new M0025SenderAndTagIndexes(),
            new M0026SplitPlayersAndPlanets(),
            new M0027BackgroundProduction(),
            new M0028QueueIndexes(),
            new M0029WideProduction(),
            new M0030PlayerLookupIndexes(),
            new M0031LiveResources(),
            new M0032ProductionVersion(),
            new M0033ShipyardDeadline(),
            new M0034ProductionBoundary(),
            new M0035ColonyShips(),
        ];
    }

    /** Id of the newest migration known to this code. */
    public static function latest(): string
    {
        $all = self::all();
        return end($all)->id();
    }

    /** True when the settings show a database older than the code (one array lookup). */
    public static function isPending(array $settings): bool
    {
        return ($settings['schema_version'] ?? '') !== self::latest();
    }

    /**
     * Applied migrations: id => time applied.
     *
     * @return array<string, int>
     */
    public function applied(): array
    {
        if (!$this->tableExists()) {
            return [];
        }
        return array_map('intval', $this->connection
            ->query("SELECT id, applied_at FROM `{$this->prefix}migrations` ORDER BY id")
            ->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** @return list<Migration> */
    public function pending(): array
    {
        $applied = $this->applied();
        return array_values(array_filter(self::all(), static fn (Migration $m): bool => !isset($applied[$m->id()])));
    }

    /**
     * Apply the pending migrations in order, one process at a time (database lock).
     *
     * @param callable(string): void|null $log receives one line per migration
     * @return list<string> ids applied by this call
     */
    public function migrate(?callable $log = null): array
    {
        $lock = $this->prefix . 'xnovia_migrations';
        $statement = $this->connection->prepare('SELECT GET_LOCK(?, ' . self::LOCK_TIMEOUT . ')');
        $statement->execute([$lock]);
        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('Another process is migrating the database.');
        }
        try {
            $this->connection->exec(
                "CREATE TABLE IF NOT EXISTS `{$this->prefix}migrations` (
                    `id` VARCHAR(64) NOT NULL,
                    `applied_at` INT UNSIGNED NOT NULL,
                    `game_version` VARCHAR(32) NOT NULL DEFAULT '',
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            $done = [];
            $record = $this->connection->prepare(
                "INSERT INTO `{$this->prefix}migrations` (id, applied_at, game_version) VALUES (?, ?, ?)"
            );
            foreach ($this->pending() as $migration) {
                if ($log !== null) {
                    $log("Migration {$migration->id()}: {$migration->description()}");
                }
                $migration->up($this->connection, $this->prefix);
                $record->execute([$migration->id(), time(), Version::current()]);
                $done[] = $migration->id();
            }
            $this->saveSetting('schema_version', self::latest());
            $this->saveSetting('game_version', Version::current());
            Config::forgetCache();
            return $done;
        } finally {
            $this->connection->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }

    private function tableExists(): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $statement->execute([$this->prefix . 'migrations']);
        return $statement->fetchColumn() !== false;
    }

    private function saveSetting(string $name, string $value): void
    {
        $table = "`{$this->prefix}config`";
        $exists = $this->connection->prepare("SELECT 1 FROM {$table} WHERE config_name = ?");
        $exists->execute([$name]);
        $this->connection
            ->prepare($exists->fetchColumn() !== false
                ? "UPDATE {$table} SET config_value = ? WHERE config_name = ?"
                : "INSERT INTO {$table} (config_value, config_name) VALUES (?, ?)")
            ->execute([$value, $name]);
    }
}
