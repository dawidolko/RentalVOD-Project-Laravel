<?php

namespace App\Models;

use App\Services\MovieService;
use App\Support\MoviePrice;
use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    /* Only the modification date is kept: it feeds the sitemap's <lastmod>.
       The table has no created_at column. */
    const CREATED_AT = null;

    protected $table = 'movies';

    protected $casts = ['updated_at' => 'datetime'];

    protected $fillable = [
        'id', 'title', 'description', 'category_id', 'director', 'release_year', 'duration', 'rate', 'img_path', 'video_path', 'price_day', 'old_price', 'super_promo_price', 'last_promo_update', 'available'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function opinions()
    {
        return $this->hasMany(Opinion::class, 'movie_id');
    }

    public function loans()
    {
        return $this->belongsToMany(Loan::class, 'loan_movie', 'movie_id', 'loan_id');
    }

    public function recommendations()
    {
        return $this->hasMany(Recommendation::class, 'movie_id');
    }

    /**
     * Today's price for one day: what cards and the film page show and what
     * the cart charges. Worked out by MovieService::priceFor().
     */
    public function currentPrice(): MoviePrice
    {
        return app(MovieService::class)->priceFor($this);
    }
}
