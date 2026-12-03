<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Auth\Middleware\Authorize;
use Orchestra\Testbench\Attributes\DefineEnvironment;

class LoginAsRoutesTest extends TestCase
{
    #[DefineEnvironment('useDataRouteMiddlewareOnly')]
    public function test_login_as_is_not_registered_with_only_the_data_route_middleware(): void
    {
        $this->assertFalse($this->app['router']->has('loginas'));
        $this->assertFalse($this->app['router']->has('stoploginas'));
    }

    #[DefineEnvironment('useLoginAsMiddleware')]
    public function test_login_as_uses_the_configured_middleware(): void
    {
        $this->assertSame(['web', 'auth', 'can:impersonate'], $this->middlewareOf('loginas'));
    }

    #[DefineEnvironment('useLoginAsMiddleware')]
    public function test_stopping_only_needs_a_login(): void
    {
        $this->assertSame(['web', 'auth'], $this->middlewareOf('stoploginas'));
    }

    #[DefineEnvironment('registerIsAdminAlias')]
    public function test_login_as_falls_back_to_a_known_admin_alias(): void
    {
        $this->assertSame(['web', 'auth', 'isAdmin'], $this->middlewareOf('loginas'));
        $this->assertSame(['web', 'auth'], $this->middlewareOf('stoploginas'));
    }

    #[DefineEnvironment('useLoginAsMiddleware')]
    #[DefineEnvironment('runInProduction')]
    public function test_login_as_is_off_in_production_by_default(): void
    {
        $this->assertFalse($this->app['router']->has('loginas'));
        $this->assertFalse($this->app['router']->has('stoploginas'));
    }

    #[DefineEnvironment('useLoginAsMiddleware')]
    #[DefineEnvironment('runInProduction')]
    #[DefineEnvironment('allowLoginAsInProduction')]
    public function test_login_as_can_be_enabled_in_production(): void
    {
        $this->assertSame(['web', 'auth', 'can:impersonate'], $this->middlewareOf('loginas'));
        $this->assertSame(['web', 'auth'], $this->middlewareOf('stoploginas'));
    }

    protected function useDataRouteMiddlewareOnly($app): void
    {
        $app['config']->set('blue-admin.route_middleware', ['web', 'auth', 'can:read-admin-data']);
    }

    protected function useLoginAsMiddleware($app): void
    {
        $this->useDataRouteMiddlewareOnly($app);

        $app['config']->set('blue-admin.login_as_route_middleware', ['can:impersonate']);
    }

    protected function registerIsAdminAlias($app): void
    {
        $app['router']->aliasMiddleware('isAdmin', Authorize::class);
    }

    protected function runInProduction($app): void
    {
        $app->detectEnvironment(fn () => 'production');
    }

    protected function allowLoginAsInProduction($app): void
    {
        $app['config']->set('blue-admin.login_as_enabled_in_production', true);
    }

    /** @return array<int, string> */
    private function middlewareOf(string $routeName): array
    {
        return $this->app['router']->getRoutes()->getByName($routeName)->gatherMiddleware();
    }
}
