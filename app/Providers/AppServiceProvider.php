<?php

namespace App\Providers;

use App\Models\ApplicationSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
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
        date_default_timezone_set('Asia/Dhaka');
        app()->setLocale('bn');
        Model::unguard();
        // ApplicationSetting::latest()->first();
        View::composer('*', function ($view) {
            $view->with(
                'app_setting',
                 ApplicationSetting::latest()->first()
            );
        });
    }
}
