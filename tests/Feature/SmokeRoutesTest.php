<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmokeRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Smoke tests should not depend on RBAC seeding.
        // If a route still fails, we want it to be for a "real" runtime reason,
        // not because the permissions tables aren't provisioned in CI.
        Gate::before(static fn () => true);

        $this->ensureMinimalSchemaForViewComposers();
    }

    private function ensureMinimalSchemaForViewComposers(): void
    {
        // Some global view composers query the `business` table unconditionally
        // when a user is authenticated. For a lightweight smoke suite (SQLite in-memory),
        // we provision the smallest schema needed to avoid hard failures.
        if (!Schema::hasTable('business')) {
            Schema::create('business', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('casas_decimais_valor')->nullable();
            });
        }

        if (!DB::table('business')->where('id', 1)->exists()) {
            DB::table('business')->insert([
                'id' => 1,
                'casas_decimais_valor' => 2,
            ]);
        }

        if (!Schema::hasTable('system')) {
            Schema::create('system', function (Blueprint $table) {
                $table->increments('id');
                $table->string('key')->unique();
                $table->text('value')->nullable();
            });
        }

        // Default values used by some partials; safe no-op defaults.
        foreach (['additional_js', 'additional_css'] as $key) {
            if (!DB::table('system')->where('key', $key)->exists()) {
                DB::table('system')->insert([
                    'key' => $key,
                    'value' => '',
                ]);
            }
        }

        // Spatie Permission package may query its tables during boot.
        // For smoke tests we only need the tables to exist (no seeding).
        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('guard_name');
                $table->unsignedInteger('business_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (Blueprint $table) {
                $table->unsignedInteger('permission_id');
                $table->string('model_type');
                $table->unsignedInteger('model_id');
                $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
            });
        }

        if (!Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedInteger('role_id');
                $table->string('model_type');
                $table->unsignedInteger('model_id');
                $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
            });
        }

        if (!Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedInteger('permission_id');
                $table->unsignedInteger('role_id');
            });
        }
    }

    /**
     * @test
     */
    public function health_endpoint_responds_ok(): void
    {
        $this->get('/health')->assertOk();
    }

    /**
     * @test
     * @dataProvider protectedRoutesProvider
     */
    public function protected_routes_redirect_when_guest(string $uri): void
    {
        $this->get($uri)->assertStatus(302);
    }

    /**
     * @test
     */
    public function authenticated_smoke_endpoint_is_accessible(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->make([
            'id' => 1,
            'business_id' => 1,
            'language' => 'pt',
            'user_type' => 'user',
            // Bypass CheckPayment by matching administrator usernames.
            'username' => 'Braga',
        ]);

        // Ensure CheckPayment uses the admin username list we control.
        config(['constants.administrator_usernames' => $user->username]);

        $requestId = (string) Str::uuid();
        $response = $this
            // AdminSidebarMenu bypasses heavy menu-building for AJAX requests.
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->withHeader('X-Request-Id', $requestId)
            ->actingAs($user)
            // Pre-seed session to skip SetSessionData DB lookups.
            ->withSession([
                'user' => [
                    'id' => $user->id,
                    'business_id' => $user->business_id,
                    'language' => $user->language,
                ],
                'business' => [
                    'enabled_modules' => [],
                    'time_zone' => 'America/Sao_Paulo',
                ],
                'currency' => [
                    'id' => 1,
                    'code' => 'BRL',
                    'symbol' => 'R$',
                    'thousand_separator' => '.',
                    'decimal_separator' => ',',
                ],
            ])
            ->get('/__smoke/auth');

        $response
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertHeader('X-Request-Id', $requestId);
    }

    public static function protectedRoutesProvider(): array
    {
        return [
            'home' => ['/home'],

            // PDV / POS
            'pos_index' => ['/pos'],
            'pos_create' => ['/pos/create'],

            // Caixa
            'cash_register_details' => ['/cash-register/register-details'],
            'cash_register_close' => ['/cash-register/close-register'],
            'cash_register_sangria_suprimento' => ['/cash-register/sangria-suprimento'],
        ];
    }
}

