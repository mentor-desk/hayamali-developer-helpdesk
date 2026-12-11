<?php

namespace App\Providers;

use App\Contracts\AssigneeLookup;
use App\Contracts\TicketAssigner;
use App\Contracts\TicketNotifier;
use App\Services\Assignment\PriorityTicketAssigner;
use App\Services\Notifications\SlackTicketNotifier;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TicketAssigner::class, PriorityTicketAssigner::class);
        $this->app->bind(TicketNotifier::class, SlackTicketNotifier::class);
        $this->app->bind(AssigneeLookup::class, EloquentAssigneeLookup::class);
        $this->app->when(SlackTicketNotifier::class)
            ->needs('$webhookUrl')
            ->give(static fn (Application $app): string => (string) $app['config']->get('services.slack.ticket_webhook_url', ''));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
