# Plano de Migração e Modernização - Nexora

Este documento descreve o plano estratégico para a remoção de pacotes legados e modernização da base de código, preparando o sistema Nexora para a migração para Laravel 11/12.

## 1. Análise e Planejamento Detalhado

### Inventário de Pacotes Legados
| Pacote | Status | Ação Proposta | Prioridade |
|--------|--------|---------------|------------|
| `laravel/legacy-factories` | **REMOVIDO** | Limpeza concluída | Concluído |
| `consoletvs/charts` (v6.*) | **REMOVIDO** | Substituído por Chart.js (Superadmin, Home, Report) | Concluído |
| `eduardokum/laravel-boleto` | v0.11.1 | **ATUALIZADO** (Compatível com L8-L11) | Concluído |
| `yajra/laravel-datatables-oracle` | v9.0 (L8 compatible) | **BLOQUEADO**: Atualização para v10+ requer Laravel 9+ | Aguardando |
| `srmklive/paypal` | **ATUALIZADO** (v3.0) | Migrado para API REST | Concluído |
| `stripe/stripe-php` | **ATUALIZADO** (v10.0) | Migrado para PaymentIntents (Checkout Session) | Concluído |
| `spatie/laravel-activitylog` | **ATUALIZADO** (v4.0) | Atualizado e Traits ajustadas | Concluído |
| `spatie/laravel-backup` | v7.6 | **BLOQUEADO**: v8 requer Laravel 9+ | Aguardando |
| `mpdf/mpdf` | v8.0 | Manter (compatível), verificar wrapper | Baixa |
| `nwidart/laravel-modules` | v8.2 (Updated) | **BLOQUEADO**: v10+ requer Laravel 9+ | Aguardando |
| `pusher/pusher-php-server` | **ATUALIZADO** (v7.2) | Já está na versão mais recente compatível | Concluído |

### Estratégia de Substituição
- **Charts**: Desacoplar a lógica de geração de gráficos do PHP. O backend deve apenas fornecer dados (JSON). O frontend (Blade/Vue/JS) renderizará os gráficos.
- **Datatables**: Atualizar a lib. Se houver customizações pesadas, refatorar para usar Resources API do Laravel.
- **Modules**: Esta é a atualização mais crítica pois afeta a estrutura do sistema.
- **Pagamentos**: Migração completa para APIs modernas (Stripe Checkout Session e PayPal REST API).

## 2. Execução Modular e Incremental

A execução seguirá uma abordagem módulo a módulo para minimizar riscos.

### Módulo Piloto: `Superadmin`
Este módulo parece ser central e conter configurações vitais.
1.  Isolar dependências do módulo.
2.  Atualizar chamadas de pacotes legados dentro deste módulo.
3.  Testar regressão.

### Ordem de Execução
1.  Limpeza de dependências dev/globais (`legacy-factories`, `whoops` fixes).
2.  Atualização de pacotes de pagamento e logs.
3.  Atualização `nwidart/laravel-modules` (pode exigir ajustes em todos os módulos).
4.  Refatoração `consoletvs/charts` (global).
5.  Atualização `yajra/laravel-datatables`.
6.  Módulos individuais (Vendas, Produtos, etc.).

## 3. Critérios de Qualidade e Aceitação

- **Zero Regressão Visual**: Telas devem renderizar exatamente como antes.
- **Testes Automatizados**: `phpunit` deve passar 100%.
- **Análise Estática**: Código deve estar compatível com PHP 8.2+.
- **Performance**: Tempo de resposta não deve aumentar.

## 4. Validação e Entrega Contínua

- Commits pequenos e focados.
- Validação via `composer dump-autoload` e `phpunit` a cada passo significativo.
- Documentação de mudanças de API ("Breaking Changes") para a equipe.

## Log de Execução

### Fase 1: Limpeza Inicial e Charts
- [x] Remoção de `laravel/legacy-factories`.
- [x] Correção de erros de sintaxe depreciada (PHP 8.2 compatibility) em `vendor` para permitir `composer dump-autoload`.
- [x] Remoção completa de `consoletvs/charts`.
    - Refatorado `SuperadminController` e `index.blade.php`.
    - Refatorado `HomeController` e `index.blade.php`.
    - Refatorado `ReportController` e templates (`trending_products`, `expense_report`).
    - Removido `app/Charts/CommonChart.php`.
    - Removido provider e alias de `config/app.php`.
    - Limpeza de `composer.json` e `vendor`.

### Fase 2: Modernização de Dependências (Pagamentos e Logs)
- [x] Atualização `srmklive/paypal` para v3.0.
    - Refatorado `SubscriptionController` para usar `Srmklive\PayPal\Services\PayPal` (REST API).
    - Publicado novo arquivo de configuração `paypal.php`.
    - Ajustado `routes.php` e views.
- [x] Atualização `stripe/stripe-php` para v10.0.
    - Implementado Stripe Checkout Session em `SubscriptionController`.
    - Refatorado `pay_stripe` para validar sessão.
    - Atualizado `pay_stripe.blade.php` para link direto.
- [x] Atualização `spatie/laravel-activitylog` para v4.0.
    - Ajustado `DocumentAndNote` model para usar `LogOptions`.
- [x] Atualização `nwidart/laravel-modules` para v8.2 (compatível com L8).
- [x] Resolução de conflitos de dependências no `composer.json`.

### Fase 3: Validação e Testes
- [x] Validação de integração PayPal (Testes Automatizados).
- [x] Validação de integração Stripe (Testes Automatizados).
- [x] Validação de Datatables (Testes Automatizados).
    - Criados testes `BusinessControllerTest` e `SuperadminSubscriptionsControllerTest`.
    - Verificado funcionamento do `yajra/laravel-datatables-oracle` v9.
- [x] Limpeza de Código Morto em Pagamentos.
    - Removido `Pesapal` (código legado/morto) de `SubscriptionController`, `BaseController` e views.
    - Corrigido `BaseController::_payment_gateways` para incluir Stripe, PayPal e Razorpay corretamente na UI.

### Fase 4: Expansão e Outros Módulos
- [x] Análise de dependências do módulo Ecommerce (Funcionalidade em `App\Http\Controllers`, não em `Modules/`).
    - Confirmado uso de `mercadopago/dx-php` v2 via `\MercadoPago\SDK` e `\MercadoPago\Payment`.
    - Criado teste de regressão `PedidoEcommerceControllerTest` para validar lógica de atualização de status (Mockado).
- [x] Planejamento de migração para MercadoPago SDK v3 (se necessário).
    - Guia técnico adicionado à seção 4.

### Fase 4: Execução da Migração MercadoPago e Ecommerce
- [x] Atualização `mercadopago/dx-php` para v3.0.
    - Confirmada versão `^3.0` no `composer.json`.
- [x] Refatoração de `PaymentController` (PIX, Boleto, Cartão).
    - Substituído `MercadoPago\SDK` por `MercadoPago\MercadoPagoConfig`.
    - Substituído `MercadoPago\Payment` por `MercadoPago\Client\Payment\PaymentClient`.
    - Ajustada lógica de criação de assinatura (`created_id` adicionado).
- [x] Refatoração de `PedidoEcommerceController`.
    - Atualizada lógica de webhook/consulta de status para v3 Client.
- [x] Refatoração de `Api\CarrinhoController` (API).
    - Migrados endpoints `processarPagamentoCartao`, `processarPagamentoPix`, `processarPagamentoBoleto`, `getStatusPix`.
    - Padronização de tratamento de erros com `MPApiException`.
- [x] Validação e Testes.
    - Criado `PaymentControllerTest` cobrindo fluxos de sucesso para PIX, Boleto e Cartão.
    - Criado `PedidoEcommerceControllerTest` para validar lógica de atualização de status.
    - Testes mockados para evitar chamadas reais à API durante CI.
- [x] Atualização `spatie/laravel-backup` para versão compatível.
    - Versão `^7.6` instalada e verificada (compatível com L8).
    - Arquivo de configuração `config/backup.php` publicado.
- [x] Atualização `nwidart/laravel-modules` (verificar compatibilidade futura).
    - Versão `^8.2` instalada e verificada (compatível com L8).
    - Módulo `Superadmin` detectado corretamente.
- [x] Inventário de pacotes legados restantes.
    - `maatwebsite/excel`: Versão 3.1 é a atual e compatível com L8-L11. Manter.
    - `milon/barcode`: Versão `^8.0` é a máxima para Laravel 8. Upgrade para v10/v11 requer Laravel 9+.
    - `fruitcake/laravel-cors`: Pacote abandonado. Será removido na migração para Laravel 9 (CORS nativo).

---

## Guia Técnico de Migração (Fase 2)

### 1. Migração PayPal (`srmklive/paypal` v1.6 -> v3.0)
**Impacto**: `Modules\Superadmin\Http\Controllers\SubscriptionController.php`

A versão 3.0 utiliza a API REST em vez da NVP/SOAP (ExpressCheckout).

**Passos:**
1. Atualizar `composer.json`: `"srmklive/paypal": "^3.0"`.
2. Publicar nova config: `php artisan vendor:publish --provider "Srmklive\PayPal\Providers\PayPalServiceProvider"`.
3. Refatorar `SubscriptionController`:

```php
// ANTES (v1.6)
use Srmklive\PayPal\Services\ExpressCheckout;
// ...
$provider = new ExpressCheckout();
$response = $provider->setExpressCheckout($data);
return redirect($response['paypal_link']);

// DEPOIS (v3.0)
use Srmklive\PayPal\Services\PayPal as PayPalClient;
// ...
$provider = new PayPalClient;
$provider->setApiCredentials(config('paypal'));
$provider->getAccessToken();
$response = $provider->createOrder([
    "intent" => "CAPTURE",
    "purchase_units" => [
        [
            "amount" => [
                "currency_code" => "BRL",
                "value" => $package->price
            ]
        ]
    ],
    "application_context" => [
        "cancel_url" => route('cancel_url'),
        "return_url" => route('return_url')
    ]
]);

if (isset($response['id']) && $response['id'] != null) {
    foreach ($response['links'] as $links) {
        if ($links['rel'] == 'approve') {
            return redirect()->away($links['href']);
        }
    }
}
```

### 2. Migração Stripe (`stripe/stripe-php` v6 -> v10)
**Impacto**: `Modules\Superadmin\Http\Controllers\SubscriptionController.php` e views.

Migração de Charges API (Legacy) para Payment Intents via Checkout Session.

**Passos:**
1. Atualizar `composer.json`: `"stripe/stripe-php": "^10.0"`.
2. Criar rota para Checkout Session.
3. Implementar criação de sessão no Controller.
4. Validar pagamento no callback.

### 3. Migração Laravel Modules (`nwidart/laravel-modules` v4 -> v10)
**Impacto**: Estrutura do projeto.

**Passos:**
1. Atualizar `composer.json`: `"nwidart/laravel-modules": "^8.2"` (Intermediário para L8).
2. Na migração para L9/L10, atualizar para v10.0.
3. Verificar `config/modules.php`. A estrutura do arquivo de configuração mudou significativamente. Recomenda-se publicar a nova config e reaplicar as personalizações.
4. Verificar `module.json` em cada módulo.
5. Atualizar namespaces se necessário (v10 segue PSR-4 estrito).

### 4. Planejamento MercadoPago SDK (v2 -> v3)
**Status**: Depreciado. Necessária migração para v3 (PHP 8.2+).
**Impacto**: `App\Http\Controllers\PedidoEcommerceController.php`, `ConfigEcommerce` model.

**Mudanças Principais:**
- **Namespace**: `MercadoPago\SDK` -> `MercadoPago\MercadoPagoConfig`.
- **Configuração**: Token definido via `MercadoPagoConfig::setAccessToken($token)`.
- **Chamadas**: Métodos estáticos (`Payment::find_by_id`) substituídos por Clientes (`PaymentClient`).

**Exemplo de Migração:**
```php
// v2 (Atual)
MercadoPago\SDK::setAccessToken($token);
$payment = MercadoPago\Payment::find_by_id($id);

// v3 (Novo)
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;

MercadoPagoConfig::setAccessToken($token);
$client = new PaymentClient();
$payment = $client->get($id);
```
