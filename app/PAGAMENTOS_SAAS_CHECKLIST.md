# Pagamentos SaaS - Status e Próximos Passos

## Contexto

Este documento resume o que foi implementado para integração de pagamentos em modelo SaaS multi-restaurante e o que ainda falta para ativar pagamentos reais.

- Plataforma: DeliveryOS (Laravel)
- Modelo: cada restaurante conecta sua própria conta (OAuth)
- Regra definida: restaurante **não escolhe ambiente** (sandbox/prod). Isso fica centralizado na plataforma.

---

## O que já foi implementado

### 1) UI no Admin do Restaurante

Na seção `Configurações > Pagamentos`, foram adicionados:

- Bloco de integração **Mercado Pago** (status + botões Conectar/Desconectar)
- Bloco de integração **Stripe** (status + botões Conectar/Desconectar)
- Mensagem de que o ambiente é definido pela plataforma

Arquivo:

- `resources/views/admin-restaurante.blade.php`

### 2) Backend OAuth multi-gateway

Foi criado serviço para:

- gerar URL de autorização OAuth por provider
- validar `state` no callback
- trocar `code` por tokens
- persistir conexão por restaurante
- desconectar conta
- retornar status de integração para o painel

Arquivo:

- `app/Services/PaymentConnectionService.php`

### 3) Endpoints de conexão

Rotas adicionadas:

- `POST /admin/{slug}/payments/{provider}/connect`
- `GET /admin/{slug}/payments/{provider}/callback`
- `POST /admin/{slug}/payments/{provider}/disconnect`

Arquivo:

- `routes/web.php`

### 4) Controller integrado

No controller do admin foram adicionados:

- `connectPaymentProvider()`
- `paymentProviderCallback()`
- `disconnectPaymentProvider()`
- injeção dos status em `settings.payments.integrations`

Arquivo:

- `app/Http/Controllers/AdminRestauranteController.php`

### 5) Estrutura de banco para pagamentos

Tabelas criadas:

- `restaurant_payment_accounts`
- `payment_transactions`
- `payment_webhook_events`

Migration:

- `database/migrations/2026_06_25_233000_create_restaurant_payment_tables.php`

Model:

- `app/Models/RestaurantPaymentAccount.php`

### 6) Configuração de serviços e ENV

Adicionado em `config/services.php`:

- `mercadopago` (client_id, client_secret, oauth urls)
- `stripe_connect` (client_id, secret_key)

Adicionado em `.env.example`:

- `MP_CLIENT_ID`
- `MP_CLIENT_SECRET`
- `MP_OAUTH_AUTHORIZE_URL`
- `MP_OAUTH_TOKEN_URL`
- `MP_TIMEOUT`
- `STRIPE_CONNECT_CLIENT_ID`
- `STRIPE_SECRET`
- `STRIPE_TIMEOUT`

---

## O que falta para ativar de verdade

## Etapa A - Configurar credenciais da plataforma

Preencher no `.env` (produção/homologação da plataforma):

- Mercado Pago: `MP_CLIENT_ID`, `MP_CLIENT_SECRET`
- Stripe Connect: `STRIPE_CONNECT_CLIENT_ID`, `STRIPE_SECRET`

Depois:

- `php artisan config:clear`
- `php artisan cache:clear`

## Etapa B - Validar OAuth ponta a ponta

Para cada provider:

1. Entrar no admin de um restaurante
2. `Configurações > Pagamentos > Conectar`
3. Autorizar no provider
4. Confirmar retorno no callback e status `connected`

Conferir tabela:

- `restaurant_payment_accounts`

Campos esperados:

- `status=connected`
- `external_account_id` preenchido
- `access_token` criptografado

## Etapa C - Implementar pagamento real no checkout (ainda pendente)

Ainda não implementado nesta fase:

- criar transação real no Mercado Pago
- criar transação real no Stripe
- gravar e atualizar `payment_transactions`
- anexar `provider/external_id/status` no pedido

Sugestão técnica:

1. Criar `PaymentGatewayInterface`
2. Criar adapters:
   - `MercadoPagoGateway`
   - `StripeGateway`
3. Resolver gateway por restaurante conectado
4. No checkout, criar pagamento e retornar dados para frontend (ex.: pix qr code / checkout url)

## Etapa D - Webhooks de confirmação (ainda pendente)

Ainda falta:

- endpoint webhook Mercado Pago
- endpoint webhook Stripe
- validação de assinatura (`x-signature` MP, `Stripe-Signature` Stripe)
- idempotência usando `payment_webhook_events`
- atualização de `payment_transactions` e status do pedido

## Etapa E - Operação e monitoramento

Falta adicionar:

- tela de transações por restaurante
- log de erros de conexão/oauth
- rotina de refresh token (quando aplicável)
- reconciliação manual por `external_id`

---

## Observações importantes

- O fluxo está pronto para OAuth, mas sem credenciais no `.env` o botão Conectar retorna erro esperado de configuração.
- O restaurante não controla ambiente; essa decisão permanece no owner/plataforma.
- Tokens ficam criptografados no banco.

---

## Checklist rápido para retomada futura

- [ ] Preencher credenciais no `.env`
- [ ] Testar OAuth Mercado Pago
- [ ] Testar OAuth Stripe
- [ ] Implementar criação de pagamento no checkout
- [ ] Implementar webhooks e atualização de status
- [ ] Validar fluxo completo: pedido -> pagamento -> confirmação -> baixa
