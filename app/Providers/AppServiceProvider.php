<?php

namespace App\Providers;

use App\Events\OrderCreated;
use App\Mcp\McpOAuthAccessToken;
use App\Mcp\McpOAuthResource;
use App\Models\McpConnection;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\McpAccess;
use App\Services\SchemaCompatibility;
use App\Services\WhatsappNotificationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SchemaCompatibility::class);
        $this->app->scoped(BranchContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! is_array(config('database_schema.features.outlet_provisioning'))) {
            config(['database_schema' => require config_path('database_schema.php')]);
        }
        if (! is_array(config('access.crew_roles'))) {
            config(['access' => require config_path('access.php')]);
        }
        if (! is_array(config('admin_pages'))) {
            config(['admin_pages' => require config_path('admin_pages.php')]);
        }

        Auth::viaRequest('oqari-mcp-request', fn (Request $request): ?User => $request->attributes->get(McpConnection::class)?->user);
        Passport::useAccessTokenEntity(McpOAuthAccessToken::class);
        Passport::encryptTokensUsing(McpOAuthResource::grantKey(...));
        Passport::tokensCan(['mcp:use' => 'Baca data OQARI melalui MCP']);
        Passport::authorizationView(function (array $data) {
            abort_unless(app(McpAccess::class)->role($data['user']), 403);

            return response()->view('Admin.Integrations.mcp-authorize', $data)
                ->header('Cache-Control', 'private, no-store')
                ->header('X-Frame-Options', 'DENY');
        });
        Passport::tokensExpireIn(now()->addMinutes(15));
        Passport::refreshTokensExpireIn(now()->addDays(14));

        URL::formatPathUsing(function (string $path, ?Route $route): string {
            if ($route === null || str_starts_with($path, '/admin/branches') || in_array($path, ['/admin/login', '/admin/register'], true) || $route->named('admin.owner.*', 'admin.integrations.mcp*') ||
                (! str_starts_with($path, '/admin/') && ! str_starts_with($path, '/shift/'))) {
                return $path;
            }

            return app(BranchContext::class)->prefix().$path;
        });

        View::composer('components.cafe-sidebar', function (BladeView $view): void {
            $member = Auth::user();
            $branches = app(BranchContext::class);
            $outlet = $member?->role === 'owner' && $member->shop?->branches_enabled ? $branches->branch() : null;

            $view->with('ownerOutletBranches', $outlet
                ? $branches->accessible($member)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'slug'])
                : collect());
        });

        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->isAccountActive()) {
                return false;
            }
            if (in_array($ability, ['access-pos', 'manage-payments'], true) && $user->role !== 'outlet'
                && ($user->role === 'superadmin' || $user->shop?->outlet_login_enabled)) {
                return false;
            }

            return $user->role === 'superadmin' ? true : null;
        });
        foreach (array_keys(config('access.permissions')) as $permission) {
            Gate::define($permission, fn (User $user): bool => in_array($permission, $user->effectivePermissions(), true));
        }

        Gate::define('access-warehouse', function (User $user): bool {
            if (! $user->isAccountActive() || ! $user->shop_id || $user->role === 'superadmin') {
                return false;
            }
            if ($user->role === 'owner') {
                return true;
            }
            if (! $user->can('dispatch-stock')) {
                return false;
            }
            if ($user->branchMemberships()->exists()) {
                return is_array($user->permissions) && in_array('dispatch-stock', $user->permissions, true);
            }

            return true;
        });
        Gate::define('manage-branch-tables', fn (User $user): bool => $user->can('manage-settings') || in_array('manage-branch-tables', $user->effectivePermissions(), true));
        Gate::define('manage-inventory-master', fn (User $user): bool => $user->can('manage-inventory') &&
            (app(BranchContext::class)->roleFor($user) === null || $user->role === 'owner'));
        Gate::define('manage-vouchers', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-own-profile', fn (User $user): bool => $user->role !== 'outlet');
        Gate::define('view-vouchers', fn (User $user): bool => $user->role === 'owner'
            || $user->can('access-pos')
            || $user->can('view-orders')
            || $user->can('manage-settings')
            || $user->can('view-reports'));
        Gate::define('view-dashboard', fn (User $user): bool => count(array_intersect(array_merge(config('access.dashboard'), ['view-orders']), $user->effectivePermissions())) > 0);

        Event::listen(OrderCreated::class, function (OrderCreated $event): void {
            rescue(fn () => app(WhatsappNotificationService::class)->sendOrderReceipt($event->order));
        });
    }
}
