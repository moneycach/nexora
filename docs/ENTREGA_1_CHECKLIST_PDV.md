# Entrega 1 — Checklist de Regressão (PDV)

Objetivo: garantir que correções de erro 500/logging não quebraram o fluxo de venda.

## Pré-condições
- Usuário com permissão de venda/PDV
- Caixa: cenário com caixa fechado e caixa aberto
- Produtos: pelo menos 1 produto simples com estoque
- Cliente: pelo menos 1 cliente cadastrado

## Smoke (essencial)
- Login
- Abrir tela do PDV (`/pos`)
- Buscar produto e adicionar ao carrinho
- Alterar quantidade
- Aplicar desconto (se existir)
- Finalizar venda (dinheiro)
- Imprimir/visualizar comprovante/invoice (se aplicável)

## Caixa (core)
- Abrir caixa
- Registrar sangria/suprimento (se aplicável)
- Fechar caixa
- Ver detalhes do caixa (`/cash-register/register-details`)

## Pagamentos (mínimo)
- Venda com pagamento único (dinheiro)
- Venda com pagamento múltiplo (se o fluxo estiver habilitado)

## Pós-venda (mínimo)
- Reimpressão/visualização de venda (`/sells/{id}` e `/sells/{transaction_id}/print`)

## Observabilidade (depois do teste)
- Para qualquer erro: capturar `X-Request-Id` na resposta e buscar no `storage/logs/laravel.log`
- Validar `GET /health` retorna `{"status":"ok"}`

