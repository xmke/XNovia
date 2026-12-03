<?php

declare(strict_types=1);

namespace Xmke\Xnova\View;

use Xmke\Xnova\Game\Sales;

/**
 * Picture of an element as on the construction pages, with the yellow "-X %" ribbon while it is
 * on sale (Game\Sales; styles in css/layout.css).
 */
final class SaleRibbon
{
    /** Linked 120 x 120 picture of a building, research, ship or defense. */
    public static function thumbnail(int $element): string
    {
        $link = '<a href="index.php?page=infos&amp;gid=' . $element . '">'
            . '<img border="0" src="' . DEFAULT_SKINPATH . 'gebaeude/' . $element . '.gif" align="top" width="120" height="120" alt=""></a>';
        return self::wrap($link, Sales::discount($element));
    }

    /** Picture of the merchant. */
    public static function merchant(): string
    {
        $image = '<img src="' . DEFAULT_SKINPATH . 'gebaeude/merchant.svg" width="120" height="120" alt="">';
        return self::wrap($image, Sales::discount(Sales::MERCHANT));
    }

    private static function wrap(string $picture, int $discount): string
    {
        if ($discount <= 0) {
            return '<span class="xn-sale-thumb">' . $picture . '</span>';
        }
        return '<span class="xn-sale-thumb is-on">' . $picture
            . '<span class="xn-sale-ribbon">-' . $discount . ' %</span></span>';
    }
}
