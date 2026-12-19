<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;
use App\Models\Permission;
use App\Models\Role;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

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
        app(PermissionRegistrar::class)
            ->setPermissionClass(Permission::class)
            ->setRoleClass(Role::class);

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,fn () => new HtmlString(
                '<style>
                    .fi-ta-row.ligne-rupture    { background-color: color-mix(in srgb, var(--danger-500) 14%, transparent); }
                    .fi-ta-row.ligne-sous-seuil { background-color: color-mix(in srgb, var(--warning-500) 14%, transparent); }
                </style>'
            ),
        );
    }
}