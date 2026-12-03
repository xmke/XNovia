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
        return Template::render('sale_thumbnail', ['element' => $element, 'merchant' => false, 'discount' => max(0, Sales::discount($element))]);
    }

    /** Picture of the merchant. */
    public static function merchant(): string
    {
        return Template::render('sale_thumbnail', ['merchant' => true, 'discount' => max(0, Sales::discount(Sales::MERCHANT))]);
    }
}
