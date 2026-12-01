<?php

declare(strict_types=1);

namespace Xmke\Xnova\Install;

use PDO;

/**
 * Database server product and version (MySQL or MariaDB), and whether the game supports it.
 *
 * MariaDB 10.6 is the oldest release with everything the schema and queries use
 * (window functions, RENAME COLUMN, utf8mb4_unicode_ci) that is still maintained.
 */
final readonly class DatabaseServer
{
    /** Oldest supported version per product. */
    public const array MINIMUM = ['MySQL' => '8.0', 'MariaDB' => '10.6'];

    public function __construct(
        public string $product,
        public string $version,
    ) {
    }

    public static function detect(PDO $connection): self
    {
        return self::fromVersionString((string) $connection->query('SELECT VERSION()')->fetchColumn());
    }

    /**
     * @param string $version VERSION() result, for example "8.0.43" or "11.4.14-MariaDB-ubu2404"
     */
    public static function fromVersionString(string $version): self
    {
        // Some MariaDB builds report a "5.5.5-" compatibility prefix.
        $version = preg_replace('/^5\.5\.5-/', '', $version) ?? $version;
        $product = stripos($version, 'mariadb') !== false ? 'MariaDB' : 'MySQL';
        preg_match('/^\d+(?:\.\d+){0,2}/', $version, $matches);

        return new self($product, $matches[0] ?? '0');
    }

    public function isSupported(): bool
    {
        return version_compare($this->version, self::MINIMUM[$this->product], '>=');
    }

    public function label(): string
    {
        return $this->product . ' ' . $this->version;
    }

    /** "MySQL 8.0, MariaDB 10.6" */
    public static function requirements(): string
    {
        return implode(', ', array_map(
            static fn (string $product, string $version): string => "{$product} {$version}",
            array_keys(self::MINIMUM),
            self::MINIMUM,
        ));
    }
}
