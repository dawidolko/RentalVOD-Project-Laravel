<?php

namespace App\Models;

use App\Services\MovieService;
use App\Support\FilmMedia;
use App\Support\MoviePrice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    /* Only the modification date is kept: it feeds the sitemap's <lastmod>.
       The table has no created_at column. */
    const CREATED_AT = null;

    /** How long an evening a film takes: key of the filter => [from, to] in minutes. */
    public const LENGTHS = ['short' => [0, 60], 'medium' => [61, 90], 'long' => [91, 500]];

    protected $table = 'movies';

    protected $casts = ['updated_at' => 'datetime'];

    protected $fillable = [
        'id', 'title', 'description', 'category_id', 'director', 'release_year', 'duration', 'rate', 'img_path', 'video_path', 'price_day', 'old_price', 'super_promo_price', 'last_promo_update', 'available',
        'original_title', 'country', 'starring',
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

    /** The pictures and the recording of a film from the sample catalogue, or null. */
    public function media(): ?FilmMedia
    {
        return FilmMedia::find($this->attributes['media'] ?? null);
    }

    /**
     * Address of the wide picture: what an administrator uploaded, otherwise the still of the sample catalogue. Null
     * for a film without a picture; the drawn cover stands in for it.
     */
    public function pictureUrl(bool $small = false): ?string
    {
        return $this->hasOwnPicture() ? asset('storage/'.$this->img_path) : $this->media()?->still($small);
    }

    public function posterUrl(bool $small = false): ?string
    {
        return $this->hasOwnPicture() ? asset('storage/'.$this->img_path) : $this->media()?->poster($small);
    }

    /** The picture for a shared link; the older films still have their title cards for that. */
    public function shareImage(): ?string
    {
        return $this->pictureUrl() ?? ($this->img_path ? asset('storage/'.$this->img_path) : null);
    }

    public function isAvailable(): bool
    {
        return $this->available === 'dostępny';
    }

    /** Films of one length from LENGTHS; an unknown key changes nothing. */
    public function scopeOfLength(Builder $query, ?string $length): void
    {
        if (is_string($length) && isset(self::LENGTHS[$length])) {
            $query->whereBetween('duration', self::LENGTHS[$length]);
        }
    }

    /** Films of ten years, asked for by the first of them (1920); anything else changes nothing. */
    public function scopeOfDecade(Builder $query, ?string $decade): void
    {
        if (is_string($decade) && preg_match('/^\d{3}0$/', $decade)) {
            $query->whereBetween('release_year', [(int) $decade, (int) $decade + 9]);
        }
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
