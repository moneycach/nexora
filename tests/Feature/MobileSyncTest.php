<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Business;
use App\Models\Product;
use App\Models\BusinessLocation;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileSyncTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $business;
    protected $location;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::disableForeignKeyConstraints();

        // Use DB directly to avoid model constraints/events/logic during setup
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
        $this->business = Business::find(1);

        $this->user = User::factory()->create([
            'business_id' => 1
        ]);

        DB::table('business_locations')->insert([
            'id' => 1,
            'business_id' => 1,
            'name' => 'Test Location',
            'location_id' => 'LOC1',
            'landmark' => 'Test',
            'city' => 'Test City',
            'zip_code' => '12345',
            'state' => 'Test State',
            'country' => 'Brazil',
            'mobile' => '123456789',
            'alternate_number' => '123456789',
            'email' => 'test@test.com',
            'certificado' => '',
            'invoice_scheme_id' => 1,
            'invoice_layout_id' => 1,
        ]);
        $this->location = BusinessLocation::find(1);

        Sanctum::actingAs($this->user);
    }

    /** @test */
    public function it_can_pull_data_for_sync()
    {
        DB::table('products')->insert([
            'name' => 'Test Product',
            'business_id' => 1,
            'unit_id' => 1,
            'sku' => 'TESTSKU',
            'type' => 'single',
            'tax_type' => 'inclusive',
            'barcode_type' => 'C128',
            'created_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/mobile/sync/pull', [
            'last_synced_at' => null
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'timestamp',
                'data' => [
                    'products',
                ]
            ]);
        
        $this->assertNotEmpty($response->json('data.products'));
    }

    /** @test */
    public function it_can_push_with_watermelon_format()
    {
        // Mock the utils to avoid deep DB integration failures in this unit test
        $this->mock(\App\Utils\TransactionUtil::class, function ($mock) {
            $mock->shouldReceive('createSellTransaction')->andReturn((object)['id' => 1, 'final_total' => 100]);
            $mock->shouldReceive('createOrUpdateSellLines')->andReturn(true);
            $mock->shouldReceive('updatePaymentStatus')->andReturn(true);
        });

        $payload = [
            'changes' => [
                'transactions' => [
                    'created' => [
                        [
                            'location_id' => 1,
                            'final_total' => 100,
                            'products' => [
                                [
                                    'product_id' => 1,
                                    'variation_id' => 1,
                                    'quantity' => 1,
                                    'unit_price' => 100
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $response = $this->postJson('/api/mobile/sync/push', $payload);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        $this->assertNotEmpty($response->json('results'));
    }
}
