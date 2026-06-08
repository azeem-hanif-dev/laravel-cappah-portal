<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Services\MenuService;
use App\Services\AuthService;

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
        // Share menu items and user info with the sidebar layout
        View::composer('components.layouts.app', function ($view) {
            $menuService = new MenuService();
            $view->with('sidebarMenuItems', $menuService->getMenuItems());
            $view->with('sidebarUserInfo', $menuService->getUserInfo());
        });

        // Share current user with all views
        View::composer('*', function ($view) {
            if (AuthService::check()) {
                $view->with('currentUser', AuthService::user());
            }
        });
    }
}
