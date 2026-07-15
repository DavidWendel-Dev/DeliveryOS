# Guia completo: Avaliacoes por WhatsApp (Evolution + DeliveryOS)

Este documento explica como funciona o fluxo de avaliacao por WhatsApp no projeto, como configurar em localhost e como diagnosticar problemas.

## 1) O que foi implementado

Quando um pedido muda para `entregue`, o sistema faz:

1. Envia mensagem de agradecimento no WhatsApp pedindo nota de `1` a `5`.
2. Cria um fluxo pendente em `order_whatsapp_review_flows` com status `awaiting_rating`.
3. Quando o cliente responde:
   - Se responder `1..5`: grava review em `reviews`, marca `needs_attention` para notas baixas (`<=3`) e pede comentario opcional.
   - Se responder texto depois: salva comentario e encerra fluxo.
   - Se responder `0`/"nao"/"pular": encerra sem comentario.

As avaliacoes entram no painel admin porque o painel ja le da tabela `reviews`.

## 2) Arquivos principais

- `app/app/Http/Controllers/AdminRestauranteController.php`
- `app/app/Http/Controllers/EvolutionWebhookController.php`
- `app/app/Services/EvolutionWhatsAppService.php`
- `app/routes/web.php`
- `app/config/services.php`
- `app/.env.example`
- `app/database/migrations/2026_06_24_180000_create_order_whatsapp_review_flows_table.php`

## 3) Endpoint inbound (webhook)

Rota criada no Laravel:

- `POST /webhooks/evolution/whatsapp`

Essa rota recebe mensagens que chegam no WhatsApp via Evolution. Sem isso, o sistema **nao consegue** capturar nota/comentario do cliente.

## 4) Variaveis de ambiente importantes

### 4.1 `EVOLUTION_INBOUND_WEBHOOK_URL`

Define para onde a Evolution deve enviar eventos de mensagem recebida.

- Se nao definir, o sistema tenta usar `APP_URL + /webhooks/evolution/whatsapp`.
- Em localhost, e melhor definir explicitamente.

Exemplo (Laragon local):

```env
EVOLUTION_INBOUND_WEBHOOK_URL=http://127.0.0.1/webhooks/evolution/whatsapp
```

Use a URL/porta real onde seu Laravel responde.

### 4.2 `EVOLUTION_WEBHOOK_SECRET`

Segredo opcional (recomendado) para proteger a rota inbound.

- A Evolution envia o header `x-evolution-secret`.
- O Laravel valida esse valor.
- Se nao bater, retorna `403`.

Exemplo:

```env
EVOLUTION_WEBHOOK_SECRET=minha-chave-local-123
```

## 5) Configuracao da Evolution (webhook set)

O sistema tenta configurar automaticamente o webhook inbound quando:

- conecta WhatsApp no admin (`/admin/{slug}/whatsapp/connect`), e
- envia solicitacao de avaliacao ao marcar pedido como `entregue`.

Path configuravel:

```env
EVOLUTION_API_WEBHOOK_SET_PATH=/webhook/set/{instance}
```

Evento usado para inbound:

- `MESSAGES_UPSERT`

## 6) Como testar em localhost

1. Suba Laravel e Evolution.
2. Confirme que a instancia WhatsApp esta conectada no admin.
3. Garanta `.env` com:

```env
EVOLUTION_WHATSAPP_ENABLED=true
EVOLUTION_API_BASE_URL=http://127.0.0.1:8080
EVOLUTION_API_KEY=SEU_API_KEY
EVOLUTION_API_INSTANCE_PREFIX=deliveryos_
EVOLUTION_INBOUND_WEBHOOK_URL=http://127.0.0.1/webhooks/evolution/whatsapp
EVOLUTION_WEBHOOK_SECRET=opcional-mas-recomendado
```

4. Crie pedido com WhatsApp no checkout.
5. No admin, avance o pedido ate `entregue`.
6. No telefone do cliente, responda `5`.
7. Envie um comentario de texto.
8. Verifique no admin (avaliacoes) e no banco:

- `reviews` (nota/comentario)
- `order_whatsapp_review_flows` (status do fluxo)
- `order_whatsapp_notifications` (historico de envio)

## 7) Fluxo de estados (`order_whatsapp_review_flows`)

- `awaiting_rating`: aguardando nota 1..5
- `awaiting_comment`: nota recebida, aguardando comentario opcional
- `completed`: fluxo encerrado

Campos importantes:

- `order_id`, `order_number`, `phone`, `instance_name`
- `rating`, `comment`, `review_id`
- `requested_at`, `rated_at`, `completed_at`, `expires_at`

## 8) Regras de negocio aplicadas

- Janela de validade do fluxo: 24h (`expires_at`).
- Dedupe por `order_id + phone`.
- Somente respostas de mensagens inbound (nao fromMe).
- Nota aceita apenas se texto bater com `1..5`.
- Nota baixa (`<=3`) marca `needs_attention=true` na review.

## 9) Troubleshooting rapido

### Problema: pedido foi entregue, mas cliente nao recebeu pergunta de avaliacao

Cheque:

1. `notifications.whatsapp` esta ativo no restaurante?
2. `order_whatsapp_notifications` tem linha `order_status=review_request`?
3. Instance da Evolution esta `open`?
4. Numero do pedido tem `customer_phone` valido?
5. Limite por hora (`EVOLUTION_API_MAX_MESSAGES_PER_HOUR`) nao foi atingido?

### Problema: cliente respondeu, mas nao entrou review

Cheque:

1. Evolution esta enviando webhook para URL correta?
2. URL do webhook e acessivel pelo processo da Evolution?
3. Secret bate (`x-evolution-secret`)?
4. Existe fluxo aberto em `order_whatsapp_review_flows` para esse telefone?
5. Mensagem recebida veio com texto simples (nao audio/sticker)?

## 10) Comandos uteis

No projeto Laravel (`C:\laragon\www\DeliveryOS\app`):

```powershell
php artisan migrate --force
php artisan route:list
php artisan test
php artisan view:cache
```

## 11) Observacao importante para localhost

Se Laravel e Evolution rodam na mesma maquina, normalmente funciona com URL local.

Se futuramente separar servicos/hosts, garanta que a URL em `EVOLUTION_INBOUND_WEBHOOK_URL` seja acessivel pela Evolution (rede/porta/firewall).
