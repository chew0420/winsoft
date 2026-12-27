<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\tbl_website_setting;
use App\Http\Middleware\CheckEmployeeAccount;
use App\Models\tbl_order;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(
            'orders.pending-refund-count',
            function () {

                return tbl_order::pendingRefundReview()
                    ->count();

            }
        );

        $this->app->scoped('website.settings', function() {
            return tbl_website_setting::find(1) ?? new tbl_website_setting([
                'website_name' => tbl_website_setting::DEFAULT_NAME,
                'website_logo' => tbl_website_setting::DEFAULT_LOGO,
                'favicon' => null,
                'active_theme' => tbl_website_setting::DEFAULT_THEME
            ]);
        });
    }

    public function boot(): void
    {
        View::share('versionedAsset', static function (
            string $path
        ): string {

            $url = asset($path);

            $file = public_path($path);

            if (!is_file($file) || !is_readable($file)) {
                return $url;
            }

            $hash = hash_file('sha256', $file);

            if ($hash === false) {
                return $url;
            }

            return $url . '?v=' . substr($hash, 0, 16);
        });

        View::composer('*', function($view) {
            $settings = app('website.settings');

            $view->with('websiteSettings', $settings);
            $view->with('activeTheme', $settings->theme_key);

            $view->with('oldScalar', static function(
                $key,
                $default = ''
            ) {

                $value = old($key, $default);

                return (
                    is_scalar($value) ||
                    $value === null
                ) ? $value : $default;

            });
        });

        View::composer(
            [
                'superadmin.navBar',
                'superadmin.homePage.homePageContent'
            ],
            function ($view) {

                $view->with(
                    'pendingRefundOrderCount',
                    app('orders.pending-refund-count')
                );

            }
        );

        $this->app['router']->pushMiddlewareToGroup('web', CheckEmployeeAccount::class);
    }
}