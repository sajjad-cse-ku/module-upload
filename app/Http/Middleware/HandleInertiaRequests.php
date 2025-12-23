<?php

namespace App\Http\Middleware;

use App\Services\ModuleInstaller;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'moduleMenuItems' => $this->getModuleMenuItems(),
        ];
    }

    /**
     * Get menu items from all enabled modules
     */
    private function getModuleMenuItems(): array
    {
        try {
            $installer = app(ModuleInstaller::class);
            $modules = $installer->getAllModules();
            $menuItems = [];

            foreach ($modules as $module) {
                if ($module['enabled'] && $module['menu']) {
                    $menuItems[] = $module['menu'];
                }
            }

            // Sort by order if specified
            usort($menuItems, function ($a, $b) {
                return ($a['order'] ?? 999) <=> ($b['order'] ?? 999);
            });

            return $menuItems;
        } catch (\Exception $e) {
            return [];
        }
    }
}
