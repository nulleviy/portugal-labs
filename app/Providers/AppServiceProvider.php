<?php

namespace App\Providers;

use App\Models\City;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Passport::personalAccessTokensExpireIn(now()->addDays(30));

        Gate::define('create-city', fn (User $user) => true);

        Gate::define('manage-city', function (User $user, City $city) {
            return $user->is_admin || $user->id === $city->getOriginal('user_id');
        });

        Gate::define('moderate-cities', function (User $user) {
            return $user->is_admin;
        });

        Gate::define('manage-comment', function (User $user, Comment $comment) {
            return $user->is_admin || $user->id === $comment->user_id;
        });

        Event::listen('friendship.added', function (int $userId, int $friendId) {
            DB::table('friendships')->insertOrIgnore([
                'user_id' => $friendId,
                'friend_id' => $userId,
            ]);
        });
    }
}
