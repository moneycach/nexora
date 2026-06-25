<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Business;
use App\Models\Product;
use App\Models\Unit;
use App\Models\BusinessLocation;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $business;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::disableForeignKeyConstraints();

        if (DB::connection() instanceof \Illuminate\Database\SQLiteConnection) {
            /** @var \Illuminate\Database\Connection $conn */
            $conn = DB::connection();
            $pdo = $conn->getPdo();
            $pdo->sqliteCreateFunction('IF', function ($condition, $true, $false) {
                return $condition ? $true : $false;
            });
            $pdo->sqliteCreateFunction('CONCAT', function (...$args) {
                return implode('', $args);
            });
        }

        // Create permissions
        Permission::create(['name' => 'product.view']);
        Permission::create(['name' => 'product.create']);

        // Create a business manually to satisfy constraints
        DB::table('business')->insert([
            'id' => 1,
            'name' => 'Test Business',
            'currency_id' => 1,
            'start_date' => now(),
            'time_zone' => 'America/Sao_Paulo',
            'tax_number_1' => '123456789',
            'tax_label_1' => 'CNPJ',
            'owner_id' => 1,
            'default_profit_percent' => 25,
            'fy_start_month' => 1,
            'accounting_method' => 'fifo',
            'is_active' => 1,
            'certificado' => '',
            'razao_social' => 'Test Business Ltda',
            'cnpj' => '12345678901234',
            'stop_selling_before' => 0,
            'weighing_scale_setting' => '[]',
        ]);

        $this->user = User::factory()->create([
            'business_id' => 1,
            'username' => 'admin_test',
            'user_type' => 'user'
        ]);
        config(['constants.administrator_usernames' => 'admin_test']);
        $this->user->givePermissionTo(['product.view', 'product.create']);

        DB::table('units')->insert([
            'id' => 1,
            'business_id' => 1,
            'actual_name' => 'Unit',
            'short_name' => 'pc',
            'allow_decimal' => 0,
            'created_by' => $this->user->id,
        ]);

        // Mock session for controllers
        session(['user.business_id' => 1]);
        session(['user.id' => $this->user->id]);
    }

    /** @test */
    public function it_can_list_products()
    {
        $this->actingAs($this->user);

        $response = $this->get('/products');

        $response->assertStatus(200);
        $response->assertViewIs('product.index');
    }

    /** @test */
    public function it_fails_to_access_products_if_unauthorized()
    {
        /** @var \App\Models\User $unauthorizedUser */
        $unauthorizedUser = User::factory()->create(['business_id' => 1]);
        
        // No permissions assigned to this user
        $response = $this->actingAs($unauthorizedUser)->get('/products');

        // Should be 403 because of middleware/abort in controller
        $response->assertStatus(403);
    }

    /** @test */
    public function it_can_store_a_product()
    {
        $this->actingAs($this->user);

        $productData = [
            'name' => 'New Test Product',
            'unit_id' => 1,
            'type' => 'single',
            'barcode_type' => 'C128',
            'sku' => 'SKU12345',
            'tax_type' => 'inclusive',
            'single_dsp' => 100, // Price including tax
            'profit_percent' => 25,
            'single_dpp' => 80, // Purchase price
        ];

        $response = $this->post('/products', $productData);

        $response->assertStatus(302); // Redirects after store
        $this->assertDatabaseHas('products', [
            'name' => 'New Test Product',
            'business_id' => 1,
            'sku' => 'SKU12345'
        ]);
    }
}
