<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Business;
use App\Models\PaymentPlan;
use App\Models\Currency;
use App\Models\City;
use Modules\Superadmin\Entities\Package;
use Mockery;
use Illuminate\Support\Facades\Config;

class PaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock environment variable for MercadoPago
        putenv("MERCADOPAGO_ACCESS_TOKEN=TEST_ACCESS_TOKEN");
        
        // Mock MercadoPago Config
        $mockConfig = Mockery::mock('alias:MercadoPago\MercadoPagoConfig');
        $mockConfig->shouldReceive('setAccessToken')
            ->with('TEST_ACCESS_TOKEN')
            ->andReturnNull();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function createDependencies()
    {
        // Create Currency
        Currency::forceCreate([
            'id' => 1,
            'country' => 'Brazil',
            'currency' => 'Real',
            'code' => 'BRL',
            'symbol' => 'R$',
            'thousand_separator' => '.',
            'decimal_separator' => ','
        ]);

        // Create City
        $city = City::create([
            'nome' => 'Test City',
            'uf' => 'SP',
            'codigo' => '1234567'
        ]);

        // Create User
        $user = User::factory()->create();

        // Create Business
        $business = Business::create([
            'name' => 'Test Business',
            'start_date' => '2023-01-01',
            'default_profit_percent' => 10,
            'owner_id' => $user->id,
            'time_zone' => 'America/Sao_Paulo',
            'fy_start_month' => 1,
            'accounting_method' => 'fifo',
            'default_sales_discount' => 0,
            'sell_price_tax' => 'includes',
            'currency_id' => 1,
            'stop_selling_before' => 0,
            'weighing_scale_setting' => [],
            'created_by' => $user->id,
            'cidade_id' => $city->id,
            'cep' => '12345678',
            'rua' => 'Rua Teste',
            'numero' => '123',
            'bairro' => 'Bairro Teste',
            'tax_number_1' => '12345678901',
            'tax_label_1' => 'CNPJ',
            'certificado' => '',
            'senha_certificado' => '1234'
        ]);

        $user->business_id = $business->id;
        $user->save();

        // Create Package
        $package = Package::create([
            'name' => 'Test Package',
            'description' => 'Test Description',
            'location_count' => 1,
            'user_count' => 1,
            'product_count' => 1,
            'invoice_count' => 1,
            'interval' => 'days',
            'interval_count' => 30,
            'trial_days' => 0,
            'price' => 100.00,
            'created_by' => $user->id,
            'sort_order' => 1,
            'is_active' => 1,
            'is_visible' => 1,
            'is_private' => 0,
            'enabled_modules' => '[]',
            'custom_permissions' => []
        ]);

        return [$user, $business, $package];
    }

    public function test_payment_pix_success()
    {
        $this->withoutExceptionHandling();
        [$user, $business, $package] = $this->createDependencies();

        // Mock PaymentClient
        $mockPaymentClient = Mockery::mock('overload:MercadoPago\Client\Payment\PaymentClient');
        
        $mockPayment = new \stdClass();
        $mockPayment->id = 123456789;
        $mockPayment->status = 'pending';
        $mockPayment->point_of_interaction = new \stdClass();
        $mockPayment->point_of_interaction->transaction_data = new \stdClass();
        $mockPayment->point_of_interaction->transaction_data->qr_code_base64 = 'base64code';
        $mockPayment->point_of_interaction->transaction_data->qr_code = 'qrcode123';

        $mockPaymentClient->shouldReceive('create')
            ->once()
            ->andReturn($mockPayment);

        $response = $this->actingAs($user)
            ->withSession(['user.business_id' => $business->id])
            ->post('/paymentPix', [
                'plano_id' => $package->id,
                'docNumber' => '12345678901',
                'payerEmail' => 'test@test.com',
                'payerFirstName' => 'Test',
                'payerLastName' => 'User',
                'docType' => 'CPF'
            ]);

        $response->assertRedirect('/payment/finish/123456789');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('payment_plans', [
            'transacao_id' => '123456789',
            'forma_pagamento' => 'pix',
            'package_id' => $package->id
        ]);
    }

    public function test_payment_boleto_success()
    {
        $this->withoutExceptionHandling();
        [$user, $business, $package] = $this->createDependencies();

        // Mock PaymentClient
        $mockPaymentClient = Mockery::mock('overload:MercadoPago\Client\Payment\PaymentClient');
        
        $mockPayment = new \stdClass();
        $mockPayment->id = 987654321;
        $mockPayment->status = 'pending';
        $mockPayment->transaction_details = new \stdClass();
        $mockPayment->transaction_details->external_resource_url = 'http://boleto.url';

        $mockPaymentClient->shouldReceive('create')
            ->once()
            ->andReturn($mockPayment);

        $response = $this->actingAs($user)
            ->withSession(['user.business_id' => $business->id])
            ->post('/paymentBoleto', [
                'plano_id' => $package->id,
                'docNumber' => '12345678901',
                'payerEmail' => 'test@test.com',
                'payerFirstName' => 'Test',
                'payerLastName' => 'User',
                'docType' => 'CPF'
            ]);

        $response->assertRedirect('/payment/finish/987654321');
        
        $this->assertDatabaseHas('payment_plans', [
            'transacao_id' => '987654321',
            'forma_pagamento' => 'boleto',
            'link_boleto' => 'http://boleto.url'
        ]);
    }

    public function test_payment_cartao_success()
    {
        $this->withoutExceptionHandling();
        [$user, $business, $package] = $this->createDependencies();

        // Mock PaymentClient
        $mockPaymentClient = Mockery::mock('overload:MercadoPago\Client\Payment\PaymentClient');
        
        $mockPayment = new \stdClass();
        $mockPayment->id = 1122334455;
        $mockPayment->status = 'approved';

        $mockPaymentClient->shouldReceive('create')
            ->once()
            ->andReturn($mockPayment);

        $response = $this->actingAs($user)
            ->withSession(['user.business_id' => $business->id])
            ->post('/paymentCartao', [
                'plano_id' => $package->id,
                'docNumber' => '12345678901',
                'payerEmail' => 'test@test.com',
                'cardholderName' => 'Test User',
                'token' => 'card_token_123',
                'paymentMethodId' => 'master',
                'installments' => 1,
                'docType' => 'CPF',
                'cardNumber' => '**** 1234'
            ]);

        $response->assertRedirect('/payment/finish/1122334455');
        
        $this->assertDatabaseHas('payment_plans', [
            'transacao_id' => '1122334455',
            'forma_pagamento' => 'cartao',
            'numero_cartao' => '**** 1234'
        ]);
    }
}
