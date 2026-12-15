<?php

declare(strict_types=1);

namespace Xmke\Xnova\Game\Planet;

/** One statement clock for projections, affordability checks and balance changes. */
final class LiveResources
{
    public const array TYPES = ['metal', 'crystal', 'deuterium'];
    public const string NOW = 'UNIX_TIMESTAMP(NOW(6))';

    public static function until(string $alias = ''): string
    {
        return 'LEAST(' . self::NOW . ", COALESCE(NULLIF({$alias}rate_until, 0), " . self::NOW . '))';
    }

    public static function amount(string $type, string $alias = '', bool $bounded = true): string
    {
        $stock = $alias . $type;
        $at = $alias . 'produced_at';
        $now = $bounded ? self::until($alias) : self::NOW;
        return "IF({$alias}planet_type = 1 AND {$alias}destroyed = 0 AND $at > 0 AND $at < $now"
            . " AND $stock < {$stock}_max, LEAST({$stock}_max, GREATEST(0, $stock + ($now - $at) * {$stock}_rate)), $stock)";
    }

    /** @return list<string> SQL assignments before changing any production input. */
    public static function checkpoint(): array
    {
        $set = array_map(static fn (string $type): string => "$type = " . self::amount($type), self::TYPES);
        $set[] = 'produced_at = GREATEST(produced_at, ' . self::until() . ')';
        return $set;
    }

    /**
     * Only game SQL templates pass through here. Planet joins use alias p.
     * Keep the original table for housekeeping, rate calculations and checkpoints.
     */
    public static function statement(string $sql, string $table): string
    {
        if ($table !== 'planets' && ($table !== '' || !str_contains($sql, '{{table}}planets'))) {
            return $sql;
        }
        $target = $table === 'planets' ? '{{table}}' : '{{table}}planets';
        $pattern = preg_quote($target, '~') . '(?!\w)';
        if (preg_match('~^\s*SELECT\b~i', $sql) && preg_match('~\b(metal|crystal|deuterium)\b|(?:SELECT\s+|\.)\*~i', $sql)) {
            return preg_replace("~$pattern~", $target . '_live', $sql);
        }
        if (!preg_match("~^\s*UPDATE\s+$pattern~i", $sql)) {
            return $sql;
        }
        // Scope assignments to the SET clause. Preserve the LHS and project only
        // operands, including guards. Never touch cargo, debris or stock accounts.
        if (!preg_match('~^(.*?\bSET\s+)(.+?)(\s+WHERE\b.*)$~is', $sql, $parts)) {
            return $sql;
        }
        [, $head, $set, $where] = $parts;
        if (preg_match('~\bproduced_at\x60?\s*=~i', $set)) {
            return $sql;
        }
        $alias = preg_match("~^\\s*UPDATE\\s+$pattern\\s+(?:AS\\s+)?(?!SET\\b|JOIN\\b|LEFT\\b|INNER\\b)(\\w+)\\s~i", $head, $match)
            ? $match[1] . '.' : '';
        $qualifier = preg_quote($alias, '~');
        $assigned = [];
        foreach (self::TYPES as $type) {
            $column = "(?<![.`\\w])(?:$qualifier)?(?:`$type`|$type)(?!\\w)";
            if (!preg_match("~$column\\s*=~i", $set)) {
                continue;
            }
            $assigned[$type] = true;
            $value = self::amount($type, $alias);
            $set = preg_replace("~$column(?!\\s*=)~i", $value, $set);
            $where = preg_replace("~$column~i", $value, $where);
        }
        if (!$assigned) {
            return $sql;
        }
        // The three stocks share one timestamp. Even a fuel-only debit must
        // settle metal and crystal before advancing the checkpoint.
        foreach (array_diff(self::TYPES, array_keys($assigned)) as $type) {
            $set .= ", $alias$type = " . self::amount($type, $alias);
        }
        return $head . $set . ", {$alias}produced_at = GREATEST({$alias}produced_at, " . self::until($alias) . ')' . $where;
    }
}
