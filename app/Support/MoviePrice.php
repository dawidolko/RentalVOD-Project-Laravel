<?php

namespace App\Support;

/**
 * The price of one film for one day, as every screen shows it.
 *
 * $price is what the cart charges and the order stores. $regular is the
 * struck-out price before the reduction, or null when there is no reduction.
 * Built only by MovieService::priceFor(), so film cards, the film page, the
 * cart and the order cannot disagree.
 */
final class MoviePrice
{
    public function __construct(
        public readonly float $price,
        public readonly ?float $regular = null,
    ) {
    }

    public function isPromo(): bool
    {
        return $this->regular !== null;
    }
}
