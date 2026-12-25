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

    /**
     * A picture that an administrator uploaded. Laravel gives an upload a name
     * of forty random characters; the other files are the project's title
     * cards, which the drawn cover (App\Support\Cover) replaces on screen.
     */
    public function hasOwnPicture(): bool
    {
        return (bool) preg_match('#^img/[A-Za-z0-9]{40}\.\w+$#', (string) $this->img_path);
    }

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
