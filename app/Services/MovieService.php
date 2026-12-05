<?php

namespace App\Services;

use App\Models\Movie;
use App\Support\MoviePrice;
use Illuminate\Support\Facades\Cache;

class MovieService
{
    protected $promotionsEnabled;

    public function __construct()
    {
        $this->promotionsEnabled = Cache::get('promotions_enabled', true);
    }

    /**
     * The one place that decides what a film costs.
     *
     * - A super promotion set by an admin wins. Setting it copies the price
     *   before the promotion to old_price, which is struck out.
     * - Otherwise, with promotions on, the price is calculatePromoPrice() of
     *   price_day and price_day is struck out.
     * - Otherwise the price is price_day.
     *
     * A struck-out price is only shown when it is higher than the price.
     */
    public function priceFor(Movie $movie): MoviePrice
    {
        if ($movie->super_promo_price !== null) {
            $price = (float) $movie->super_promo_price;
            $regular = $movie->old_price !== null ? (float) $movie->old_price : null;
        } elseif ($this->promotionsEnabled) {
            $regular = (float) $movie->price_day;
            $price = $this->calculatePromoPrice($regular);
        } else {
            $price = (float) $movie->price_day;
            $regular = null;
        }

        if ($regular !== null && $regular <= $price) {
            $regular = null;
        }

        return new MoviePrice(round($price, 2), $regular !== null ? round($regular, 2) : null);
    }

    /**
     * The promotional price for a regular price: fixed reductions by price
     * band, never below zero.
     */
    public function calculatePromoPrice($price): float
    {
        $price = (float) $price;

        if ($price > 15) {
            $promo = $price;
        } elseif ($price > 13) {
            $promo = $price - 2.43;
        } elseif ($price > 11) {
            $promo = $price - 3.79;
        } elseif ($price > 9) {
            $promo = $price - 2.67;
        } else {
            $promo = $price - 1.43;
        }

        return round(max($promo, 0), 2);
    }

    public function arePromotionsEnabled()
    {
        return $this->promotionsEnabled;
    }

    public function togglePromotions()
    {
        $this->promotionsEnabled = !$this->promotionsEnabled;
        Cache::put('promotions_enabled', $this->promotionsEnabled);
    }
}
