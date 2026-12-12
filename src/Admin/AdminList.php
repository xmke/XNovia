<?php

declare(strict_types=1);

namespace Xmke\Xnova\Admin;

use Xmke\Xnova\Common\Language;
use Xmke\Xnova\View\Template;

/**
 * Sorting and pagination of an administration list, read from the address:
 * sort=<column>&dir=asc|desc&p=<page>&per=<rows per page> (type=<column> is still accepted).
 *
 * The columns are whitelisted: each key maps to the SQL expressions it orders by.
 */
final class AdminList
{
    public const PER_PAGE = [10, 50, 100, 150];

    public readonly string $sort;
    public readonly string $dir;
    public readonly int $perPage;
    private int $total = 0;
    private int $page = 1;

    /**
     * @param string                       $route   page of the list, e.g. "admin/userlist"
     * @param array<string, list<string>>  $columns sort key => SQL expressions (trusted, never from the request)
     * @param array<string, string>        $query   other parameters kept in the links
     */
    public function __construct(
        private readonly string $route,
        private readonly array $columns,
        string $default,
        string $defaultDir = 'asc',
        private readonly array $query = [],
    ) {
        $requested = $_GET['sort'] ?? $_GET['type'] ?? '';
        $this->sort = is_string($requested) && isset($columns[$requested]) ? $requested : $default;
        $dir = $_GET['dir'] ?? ($this->sort === $default ? $defaultDir : 'asc');
        $this->dir = $dir === 'desc' ? 'desc' : 'asc';
        $per = filter_var($_GET['per'] ?? null, FILTER_VALIDATE_INT);
        $this->perPage = in_array($per, self::PER_PAGE, true) ? $per : 50;
    }

    /** Number of rows of the whole list: fixes the page (the last one when p is too high). */
    public function setTotal(int $total): void
    {
        $this->total = max(0, $total);
        $requested = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $this->page = min($requested === false ? 1 : $requested, $this->pages());
    }

    public function orderBy(): string
    {
        $direction = strtoupper($this->dir);
        return ' ORDER BY ' . implode(', ', array_map(static fn (string $column): string => "{$column} {$direction}", $this->columns[$this->sort]));
    }

    public function limit(): string
    {
        return ' LIMIT ' . (($this->page - 1) * $this->perPage) . ', ' . $this->perPage;
    }

    private function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    /** @param array<string, string|int> $changes */
    private function url(array $changes): string
    {
        $parameters = ['sort' => $this->sort, 'dir' => $this->dir, 'per' => $this->perPage, 'p' => $this->page];
        return 'index.php?' . str_replace('%2F', '/', http_build_query(['page' => $this->route] + $this->query + $changes + $parameters));
    }

    /**
     * Template data: sort.<column>.url / .active / .arrow for the column headers, and "pager"
     * (HTML of the page links and the rows-per-page choice).
     *
     * @return array<string, mixed>
     */
    public function view(): array
    {
        global $lang;

        Language::load('leftmenu');

        $sort = [];
        foreach (array_keys($this->columns) as $key) {
            $active = $key === $this->sort;
            $sort[$key] = [
                // A second click on the sorted column reverses the order.
                'url' => $this->url(['sort' => $key, 'dir' => $active && $this->dir === 'asc' ? 'desc' : 'asc', 'p' => 1]),
                'active' => $active,
                'arrow' => $active ? ($this->dir === 'asc' ? '▲' : '▼') : '',
            ];
        }

        $pages = $this->pages();
        $links = [];
        $previous = 0;
        foreach (range(1, $pages) as $number) {
            // First, last and the two pages around the current one; gaps become "…".
            if ($number !== 1 && $number !== $pages && abs($number - $this->page) > 2) {
                continue;
            }
            if ($previous !== 0 && $number - $previous > 1) {
                $links[] = ['gap' => true];
            }
            $links[] = ['number' => $number, 'url' => $this->url(['p' => $number]), 'current' => $number === $this->page];
            $previous = $number;
        }
        $first = $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;

        $pager = Template::render('admin/pager', [
            'links' => $links,
            'has_pages' => $pages > 1,
            'prev_url' => $this->page > 1 ? $this->url(['p' => $this->page - 1]) : null,
            'next_url' => $this->page < $pages ? $this->url(['p' => $this->page + 1]) : null,
            'range' => Language::format($lang['adm_pg_range'] ?? '{first}-{last} / {total}', [
                'first' => (int) $first,
                'last' => (int) (min($this->total, $this->page * $this->perPage)),
                'total' => (int) $this->total,
            ]),
            'per_page' => array_map(fn (int $count): array => ['count' => $count, 'url' => $this->url(['per' => $count, 'p' => 1]), 'current' => $count === $this->perPage], self::PER_PAGE),
        ] + $lang);

        return ['sort' => $sort, 'pager' => $pager, 'list_total' => $this->total];
    }
}
