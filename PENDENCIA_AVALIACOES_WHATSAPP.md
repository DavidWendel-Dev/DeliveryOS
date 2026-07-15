# Pendencia tecnica: Avaliacoes por WhatsApp (Evolution)

Status: **pendente de estabilizacao**

## Contexto

Foi implementado o fluxo de avaliacao via WhatsApp:

- pedido marcado como `entregue` -> envia mensagem pedindo nota `1..5`
- resposta do cliente deveria entrar pelo webhook inbound da Evolution
- sistema grava em `reviews` e exibe no admin

Apesar de funcionar em cenarios simulados, em testes reais do usuario houve comportamento inconsistente.

## Problema observado

- Em alguns pedidos, o cliente responde `5` e:
  - nao entra avaliacao no admin
  - nao dispara mensagem de confirmacao/agradecimento
- Inconsistencia entre payloads reais da Evolution e o parser atual (variacoes de estrutura e JID)
- Com multiplos fluxos abertos para o mesmo numero, o matching pode ficar ambiguo
- Em momentos anteriores houve erros de infraestrutura local (URL webhook/CSRF), parcialmente mitigados

## Diagnostico resumido

- Envio outbound da pergunta de avaliacao ocorre (registrado em `order_whatsapp_notifications` com `order_status=review_request`)
- Falha principal esta na confiabilidade do inbound (receber + interpretar + associar ao fluxo certo)
- Atualmente falta trilha de auditoria completa do webhook bruto para fechar diagnostico com 100% de certeza

## Opcao recomendada (Fase 1: Observabilidade real)

Antes de mexer em mais regra de negocio, implementar **telemetria inbound completa**:

1. Criar tabela `evolution_inbound_logs`
2. Salvar TODO webhook recebido, incluindo payload bruto
3. Registrar resultado do parse/processamento com motivo de descarte
4. Vincular quando possivel com `flow_id` e `review_id`

Campos sugeridos:

- `received_at`
- `instance_name`
- `remote_jid`
- `message_id`
- `message_text`
- `raw_payload` (json)
- `parse_status` (`received`, `parsed`, `ignored`, `error`)
- `ignore_reason`
- `matched_flow_id`
- `review_id`
- `final_status`

## Beneficio dessa opcao

- Para de depender de tentativa/erro
- Mostra com precisao se:
  - webhook chegou
  - chegou em formato inesperado
  - foi ignorado por regra especifica
  - gravou review ou falhou em qual etapa

## Proximo passo (quando voltar neste tema)

Implementar a Fase 1 primeiro e testar novamente no celular com pedido real.

Depois disso, evoluir para:

- parser inbound mais robusto (todos formatos)
- idempotencia por `message_id`
- processamento em fila com retry
- fallback por link/token de avaliacao

---

Observacao: este arquivo foi criado para congelar a pendencia e permitir foco em outras prioridades sem perder o contexto tecnico.
