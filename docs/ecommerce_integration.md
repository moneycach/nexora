# Documentação Técnica do Módulo de E-commerce

Este documento descreve a arquitetura, fluxo de autenticação e uso do módulo de E-commerce do Nexora, que inclui integrações com Mercado Livre, Shopee e Amazon.

## Visão Geral

O módulo permite que empresas gerenciem suas integrações de marketplace diretamente pelo painel do Nexora. As configurações são salvas por empresa (`business_id`) e permitem ativar/desativar cada plataforma individualmente.

### Arquitetura

O módulo segue o padrão **Strategy** através da interface `EcommerceProvider`. Isso permite que diferentes plataformas sejam implementadas de forma padronizada e intercambiável.

#### Interface: `App\Services\Ecommerce\EcommerceProvider`

Métodos obrigatórios:
- `authenticate()`: Realiza a autenticação com a API da plataforma.
- `getOrders($params)`: Busca pedidos da plataforma.
- `getOrderStatus($orderId)`: Consulta o status de um pedido específico.
- `updateOrderStatus($orderId, $status, $data)`: Atualiza o status do pedido na plataforma.

#### Serviços Implementados

1. **Mercado Livre** (`App\Services\Ecommerce\MercadoLivreService`)
   - **Autenticação**: OAuth 2.0 (Simulado).
   - **Credenciais**: Client ID, Client Secret.
   - **Fluxo**: O serviço troca as credenciais por um Access Token para realizar chamadas à API.

2. **Shopee** (`App\Services\Ecommerce\ShopeeService`)
   - **Autenticação**: Assinatura HMAC-SHA256 (Simulado).
   - **Credenciais**: Partner ID, Partner Key, Shop ID.
   - **Fluxo**: Cada requisição é assinada com a chave do parceiro.

3. **Amazon** (`App\Services\Ecommerce\AmazonService`)
   - **Autenticação**: Amazon SP-API (Selling Partner API) (Simulado).
   - **Credenciais**: Seller ID, Access Key, Secret Key, Region.
   - **Fluxo**: Utiliza credenciais AWS IAM para assinar requisições à SP-API.

## Banco de Dados

### Tabela `ecommerce_settings`

Armazena as configurações de cada empresa.

| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | PK | Identificador único |
| `business_id` | FK | Referência à empresa |
| `is_active` | Boolean | Se o módulo de e-commerce está ativo geral |
| `mercadolivre_enabled` | Boolean | Se integração ML está ativa |
| `mercadolivre_credentials` | JSON | Credenciais criptografadas/serializadas |
| `shopee_enabled` | Boolean | Se integração Shopee está ativa |
| `shopee_credentials` | JSON | Credenciais Shopee |
| `amazon_enabled` | Boolean | Se integração Amazon está ativa |
| `amazon_credentials` | JSON | Credenciais Amazon |

## Uso e Configuração

### Ativação pelo Superadmin

1. Acesse `/superadmin/packages/create` ou edite um pacote existente.
2. Na seção "Módulos do plano", marque a opção "Ecommerce".
3. Isso habilitará o módulo para todas as empresas que assinarem este plano.

### Configuração pela Empresa

1. Acesse `/business/setting`.
2. Role até a seção "Módulos".
3. Ative "Ecommerce".
4. Preencha as credenciais para as plataformas desejadas (Mercado Livre, Shopee, Amazon).
5. Salve as configurações.

## Exemplos de Uso (Código)

```php
use App\Services\Ecommerce\MercadoLivreService;
use App\Models\EcommerceSetting;

$settings = EcommerceSetting::where('business_id', $businessId)->first();
$service = new MercadoLivreService($settings->mercadolivre_credentials);

if ($service->authenticate()) {
    $orders = $service->getOrders();
    foreach ($orders as $order) {
        // Processar pedido
    }
}
```

## Testes

Os testes unitários estão localizados em `tests/Unit/EcommerceServiceTest.php` e cobrem:
- Instanciação dos serviços.
- Autenticação (mock).
- Busca de pedidos (mock).
- Verificação de status.

Para rodar os testes:
```bash
php artisan test tests/Unit/EcommerceServiceTest.php
```
