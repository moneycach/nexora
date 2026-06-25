# Documentação do Módulo de Delivery

## Visão Geral
O módulo de Delivery permite a integração da plataforma Nexora com serviços de entrega externos, especificamente **iFood** e **Zé Delivery**. O módulo foi projetado para ser flexível, permitindo ativação por empresa e controle de disponibilidade por planos de assinatura.

## Arquitetura

### Estrutura de Diretórios
- **Model**: `App\Models\DeliverySetting` - Armazena configurações e credenciais.
- **Interface**: `App\Services\Delivery\DeliveryProvider` - Define o contrato para integrações.
- **Services**:
  - `App\Services\Delivery\IfoodService` - Implementação para iFood.
  - `App\Services\Delivery\ZeDeliveryService` - Implementação para Zé Delivery.
- **Factory**: `App\Services\Delivery\DeliveryFactory` - Responsável por instanciar o serviço correto.

### Fluxo de Dados
1. **Configuração**: O usuário configura as credenciais em `/business/setting`.
2. **Armazenamento**: As credenciais são salvas na tabela `delivery_settings`.
3. **Execução**: O sistema utiliza a `DeliveryFactory` para criar uma instância do serviço (`IfoodService` ou `ZeDeliveryService`) passando as configurações.
4. **Comunicação**: O serviço se comunica com a API externa (autenticação, polling de pedidos, atualização de status).

## Configuração

### Painel Superadmin
O Superadmin deve habilitar o módulo "Delivery" nos planos desejados em `/superadmin/packages/create` ou `/superadmin/packages/{id}/edit`.

### Painel da Empresa
A empresa deve acessar `/business/setting` -> aba "Módulos".
1. Ativar o módulo "Delivery" (se disponível no plano).
2. Preencher as credenciais para iFood e/ou Zé Delivery.

## Autenticação

### iFood
Utiliza o fluxo OAuth 2.0 (Client Credentials).
- **Endpoint**: `https://merchant-api.ifood.com.br/authentication/v1.0/oauth/token`
- **Parâmetros**: `clientId`, `clientSecret`, `grantType=client_credentials`.
- **Retorno**: JWT Access Token usado nas requisições subsequentes.

### Zé Delivery
(Implementação baseada em padrão similar OAuth/Token)
- **Endpoint**: `https://api.ze.delivery/auth/token`
- **Parâmetros**: `client_id`, `client_secret`.

## Exemplos de Uso

### Instanciando um Serviço
```php
use App\Services\Delivery\DeliveryFactory;
use App\Models\DeliverySetting;

$settings = DeliverySetting::where('business_id', $businessId)->first();
$ifoodService = DeliveryFactory::make('ifood', $settings);
```

### Buscando Pedidos
```php
$orders = $ifoodService->getOrders();
foreach ($orders as $order) {
    // Processar pedido
}
```

### Atualizando Status
```php
$success = $ifoodService->updateOrderStatus($orderId, 'confirmed');
```

## Testes
Os testes unitários estão localizados em `tests/Unit/DeliveryServiceTest.php`.
Para rodar os testes:
```bash
vendor/bin/phpunit tests/Unit/DeliveryServiceTest.php
```
