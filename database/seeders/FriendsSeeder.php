<?php

namespace Database\Seeders;

use App\Enums\FriendshipStatus;
use App\Enums\RecommendationStatus;
use App\Models\Friendship;
use App\Models\Movie;
use App\Models\Recommendation;
use Illuminate\Database\Seeder;

/**
 * Friends of the sample customers and the films they recommend to each other, so the profile and the section
 * "Polecane przez widzów" have something to show. Anna has two friends and one invitation to answer.
 */
class FriendsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([[2, 6], [5, 2], [3, 7], [6, 8], [9, 10], [11, 12]] as [$user, $friend]) {
            Friendship::create(['user_id' => $user, 'friend_id' => $friend, 'status' => FriendshipStatus::Accepted]);
        }
        Friendship::create(['user_id' => 8, 'friend_id' => 2, 'status' => FriendshipStatus::Pending]);

        $films = Movie::whereNotNull('media')->pluck('id', 'media');
        $recommendations = [
            [6, 2, 'sunrise'], [5, 2, 'night-of-the-living-dead'], [7, 3, 'the-stranger'], [3, 7, 'detour'],
            [8, 6, 'sherlock-jr'], [6, 8, 'charade'], [10, 9, 'charade'], [9, 10, 'the-mark-of-zorro'],
            [11, 12, 'safety-last'], [12, 11, 'sherlock-jr'], [2, 5, 'the-general'], [2, 6, 'the-general'],
        ];
        foreach ($recommendations as [$from, $to, $slug]) {
            Recommendation::create([
                'user_id' => $from, 'friend_id' => $to, 'movie_id' => $films[$slug], 'status' => RecommendationStatus::Recommended,
            ]);
        }
    }
}
