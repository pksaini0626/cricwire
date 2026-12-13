<?php

namespace App\Providers;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalUserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Suppress redundant preload tags for stylesheets (e.g. app.css) to avoid browser preload warnings
        // and redundant fetches when Livewire SPA wire:navigate evaluates or re-evaluates the <head>.
        Vite::usePreloadTagAttributes(function (string $src, string $url, array|null $chunk, array|null $manifest) {
            if (preg_match('/\.(css|less|sass|scss|styl|stylus|pcss|postcss)(\?[^\.]*)?$/', $url)) {
                return false;
            }

            return [];
        });

        Gate::define('create-local-team', fn (User $user) => $user->hasRole(LocalUserRole::ROLE_CREATOR));

        Gate::define('edit-local-team', fn (User $user, LocalTeam $team) =>
            $user->hasRole(LocalUserRole::ROLE_CREATOR) && (int) $team->created_by === (int) $user->id
        );

        Gate::define('create-local-tournament', fn (User $user) => $user->hasRole(LocalUserRole::ROLE_ORGANIZER));

        Gate::define('assign-local-scorers', fn (User $user, LocalMatch $match) =>
            $user->hasRole(LocalUserRole::ROLE_ORGANIZER) && (int) $match->organizer_id === (int) $user->id
        );

        Gate::define('edit-local-scorecard', fn (User $user, LocalMatch $match) =>
            $user->hasRole(LocalUserRole::ROLE_ORGANIZER)
            && (int) $match->organizer_id === (int) $user->id
            && $match->canOrganizerEditScorecard()
        );

        Gate::define('score-local-match', fn (User $user, LocalMatch $match) =>
            $user->hasRole(LocalUserRole::ROLE_SCORER)
            && $match->scorers()->where('user_id', $user->id)->exists()
        );
    }
}

