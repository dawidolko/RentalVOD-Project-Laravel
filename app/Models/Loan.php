<?php

namespace App\Models;

use App\Enums\StatusLoan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    public $timestamps = false;
    protected $table = 'loans';

    protected $fillable = [
        'id',
        'start',
        'end',
        'price',
        'status',
        'user_id',
    ];

    /** Rentals that run today: the customer may watch the film. */
    public function scopeCurrent(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('status', '!=', StatusLoan::ZWROCONE)->where('start', '<=', $today)->where('end', '>=', $today);
    }

    public function isCurrent(): bool
    {
        $today = now()->toDateString();

        return $this->status !== StatusLoan::ZWROCONE
            && substr((string) $this->start, 0, 10) <= $today && substr((string) $this->end, 0, 10) >= $today;
    }

    public function movies()
    {
        return $this->belongsToMany(Movie::class, 'loan_movie', 'loan_id', 'movie_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
