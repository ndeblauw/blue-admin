<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class UserLoginAsControllerTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('blue-admin.login_as_route_middleware', ['is_admin']);
        $app['router']->aliasMiddleware('is_admin', IsAdmin::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });

        Route::get('admin/users', fn () => 'Users')->name('admin.users.index');
    }

    public function test_an_admin_can_impersonate_a_route_bound_user_and_stop_as_a_non_admin(): void
    {
        $admin = $this->createUser('admin@example.com', true);
        $user = $this->createUser('user@example.com');

        $response = $this->actingAs($admin)
            ->from('/admin/users')
            ->get(route('loginas', ['user' => $user]));

        $response->assertRedirect('/admin/users')
            ->assertSessionHas('loginas', $admin->getKey());
        $this->assertAuthenticatedAs($user);

        $response = $this->get(route('stoploginas'));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionMissing('loginas');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_non_admin_cannot_impersonate_another_user(): void
    {
        $user = $this->createUser('user@example.com');
        $target = $this->createUser('target@example.com');

        $response = $this->actingAs($user)->get(route('loginas', ['user' => $target]));

        $response->assertForbidden()
            ->assertSessionMissing('loginas');
        $this->assertAuthenticatedAs($user);
    }

    private function createUser(string $email, bool $isAdmin = false): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'is_admin' => $isAdmin,
        ]);
    }
}

class User extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];

    protected $casts = [
        'is_admin' => 'boolean',
    ];
}

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->is_admin, 403);

        return $next($request);
    }
}

class_alias(User::class, 'App\Models\User');
