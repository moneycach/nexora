# Rotas críticas — PDV & Caixa (base para Smoke Tests)

Este arquivo lista as rotas mais sensíveis do PDV e do caixa que devem ser validadas em toda entrega (principalmente na Entrega 1).

## PDV (POS)
- `GET /pos` (tela principal do PDV)
- `GET /pos/create` (iniciar venda/PDV)
- `POST /pos` (criar/registrar venda via POS — depende do fluxo)
- `GET /pos/{id}` (detalhe/visualização do POS — depende do fluxo)
- `GET /pos/subscriptions` (se usado no seu cenário)

## Vendas (Sells)
- `GET /sells` (lista)
- `GET /sells/create` (nova venda)
- `POST /sells` (criar venda)
- `GET /sells/{id}` (visualizar venda)
- `GET /sells/{transaction_id}/print` (impressão) — name: `sell.printInvoice`
- `GET /sells/invoice-url/{id}` (link/URL da fatura)
- `GET /invoice/{token}` (fatura por token)

## Caixa (Cash Register)
- `GET /cash-register` (lista/visão geral)
- `GET /cash-register/create` (abrir caixa — se aplicável ao resource)
- `GET /cash-register/register-details` (detalhes do caixa)
- `GET /cash-register/close-register` (tela de fechamento)
- `POST /cash-register/close-register` (fechar caixa)
- `GET /cash-register/sangria-suprimento` (tela sangria/suprimento)
- `POST /cash-register/store-sangria-suprimento` (registrar sangria/suprimento)
- `DELETE /cash-register/destroy-sangria-suprimento/{id}` (remover lançamento)
- `GET /cash-register/print80/{id}` (impressão 80mm)

## Observabilidade (sempre)
- `GET /health` (verificação rápida do backend)

## Como usar em Smoke
1. Rodar o checklist `docs/ENTREGA_1_CHECKLIST_PDV.md`
2. Se der erro/500, capturar header `X-Request-Id` e buscar no `storage/logs/laravel.log`

