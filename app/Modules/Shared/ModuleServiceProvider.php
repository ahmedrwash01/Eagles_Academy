<?php

declare(strict_types=1);

namespace App\Modules\Shared;

use App\Modules\Access\Services\AccessService;
use App\Modules\Shared\Console\AppHealthCommand;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use App\Modules\Shared\Http\ViewComposers\SidebarComposer;
use App\Modules\Shared\Services\SidebarBuilder;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SidebarBuilder::class, function (Application $app): SidebarBuilder {
            /** @var iterable<NavBadgeProvider> $providers */
            $providers = $app->tagged(NavBadgeProvider::class);

            return new SidebarBuilder(
                $app->make(AccessService::class),
                $providers,
            );
        });

        foreach ($this->discoverModules() as $module => $path) {
            $providerClass = "App\\Modules\\{$module}\\{$module}ServiceProvider";

            if ($module !== 'Shared' && class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }
    }

    public function boot(): void
    {
        $this->registerBladeNamespaces();

        foreach ($this->discoverModules() as $module => $path) {
            $this->bootModule($module, $path);
        }

        View::composer('shared::layouts.app', SidebarComposer::class);

        if ($this->app->runningInConsole()) {
            $this->commands([AppHealthCommand::class]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function discoverModules(): array
    {
        $modulesRoot = app_path('Modules');
        if (! is_dir($modulesRoot)) {
            return [];
        }

        $directories = glob($modulesRoot.'/*', GLOB_ONLYDIR) ?: [];
        $modules = [];

        foreach ($directories as $dir) {
            $modules[basename($dir)] = $dir;
        }

        return $modules;
    }

    private function bootModule(string $module, string $path): void
    {
        $namespace = Str::kebab($module);

        if (is_dir($path.'/Database/Migrations')) {
            $this->loadMigrationsFrom($path.'/Database/Migrations');
        }

        if (is_dir($path.'/Resources/views')) {
            $this->loadViewsFrom($path.'/Resources/views', $namespace);
        }

        if ($module !== 'Shared' && is_dir($path.'/Resources/views/components')) {
            Blade::anonymousComponentPath($path.'/Resources/views/components', $namespace);
        }

        if (is_dir($path.'/Resources/views/components')) {
            Blade::anonymousComponentPath($path.'/Resources/views/components', $namespace);
        }

        if (is_dir($path.'/Resources/lang')) {
            $this->loadTranslationsFrom($path.'/Resources/lang', $namespace);
        }

        if (is_file($path.'/Routes/web.php')) {
            Route::middleware('web')->group($path.'/Routes/web.php');
        }
    }

    private function registerBladeNamespaces(): void
    {
        $componentsRoot = app_path('Modules/Shared/Resources/views/components');

        Blade::anonymousComponentPath($componentsRoot.'/ui', 'ui');
        Blade::anonymousComponentPath($componentsRoot.'/layout', 'layout');
    }
}
