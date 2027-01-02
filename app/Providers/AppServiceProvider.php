<?php

namespace App\Providers;

use App\Models\RollupCategory;
use App\Observers\RollupCategoryObserver;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Pagination\Paginator;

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
        RollupCategory::observe(RollupCategoryObserver::class);
        
        Paginator::useBootstrap();
        require_once app_path('Support/helpers.php');

        DB::listen(function ($query) {
            logger()->info('SQL', [
                'sql' => $query->sql,
                'bindings' => $query->bindings,
                'time' => $query->time,
            ]);
        });

        VerifyEmail::toMailUsing(function ($notifiable, $url) {
            return (new MailMessage)
                ->subject('Schtutz - Confirm Your Email Address')
                ->greeting("Hello {$notifiable->name},")
                ->line('Welcome to Schtutz!')
                ->line('Please confirm your email address by clicking the button below.')
                ->action('Confirm Email Address', $url)
                ->line('If you did not create an account, no further action is required.')
                ->salutation('Regards, Schtutz');
        });
        
        Event::listen(Verified::class, function (Verified $event) {
            if (request()->routeIs('verification.verify')) {
                session()->flash(
                    'success',
                    'Your email address has been confirmed successfully.'
                );
            }
        });
        
        Event::listen(
            Login::class,
            MarkPasskeySyncAfterLogin::class
        );
        
    }

    protected $policies = [
        \App\Models\Category::class => \App\Policies\CategoryPolicy::class,
    ];
}
