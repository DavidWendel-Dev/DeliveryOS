# 🍽️ DeliveryOS — Blueprint Completo do Sistema
> Plataforma SaaS de Cardápio & Delivery Multi-Restaurante

---

## 🧭 Visão Geral

**DeliveryOS** é uma plataforma SaaS white-label onde donos de restaurantes criam sua loja em minutos, clientes pedem pelo link `/restaurante`, e o dono da plataforma administra tudo com controle total.

**Stack sugerida:**
- **Frontend:** Next.js 14 (App Router) + Tailwind CSS + shadcn/ui
- **Backend:** Node.js + Fastify (ou Next.js API Routes)
- **Banco de Dados:** PostgreSQL (Supabase ou Neon) + Redis (cache/sessões)
- **Pagamentos:** Stripe + Mercado Pago (Brasil) + PIX nativo
- **Storage:** Cloudflare R2 ou AWS S3 (imagens de produtos)
- **Realtime:** Supabase Realtime ou Pusher (status do pedido ao vivo)
- **Auth:** NextAuth.js ou Supabase Auth (multi-role)
- **Deploy:** Vercel + Railway (ou Render)

---

## 👥 Tipos de Usuário (Roles)

| Role | Acesso |
|------|--------|
| **Super Admin** (você) | Controle total da plataforma |
| **Restaurante Owner** | Admin do próprio restaurante |
| **Restaurante Staff** | Atende pedidos, vê painel operacional |
| **Cliente** | Compra, rastreia, avalia |
| **Entregador** | App de entregas, aceita/finaliza corridas |

---

## 🏗️ MÓDULOS DO SISTEMA

---

### 1. 🛠️ SUPER ADMIN (você) — Painel Mestre

#### 1.1 Dashboard Global
- Receita total da plataforma (dia/semana/mês/ano)
- Número de restaurantes ativos / inativos / em teste
- Pedidos totais processados
- Taxa de conversão média por restaurante
- Mapa de calor geográfico de pedidos
- Restaurantes com melhor e pior desempenho
- Alertas: restaurantes sem pedidos há X dias, pagamentos pendentes

#### 1.2 Gestão de Restaurantes
- Listar, filtrar, buscar todos os restaurantes
- Aprovar/rejeitar novos cadastros (modo curado)
- Ativar / suspender / banir restaurante
- Impersonar restaurante (entrar como admin deles sem senha)
- Ver histórico completo de pedidos de qualquer restaurante
- Editar dados do restaurante manualmente
- Enviar notificação/aviso para restaurante específico ou todos

#### 1.3 Planos & Assinaturas
- Criar/editar planos (Grátis, Básico, Pro, Enterprise)
- Definir limites por plano:
  - Nº máximo de produtos
  - Nº máximo de categorias
  - Uso de domínio customizado
  - Comissão por pedido (%)
  - Acesso a recursos premium (relatórios avançados, API, etc.)
- Ver status de pagamento de cada restaurante
- Cobranças via Stripe Billing (recorrente mensal/anual)
- Inadimplência: suspensão automática + notificação

#### 1.4 Financeiro da Plataforma
- Receita de assinaturas (MRR / ARR)
- Receita de comissões por pedido
- Repasses devidos a restaurantes
- Extrato completo por restaurante
- Emissão de relatórios financeiros (CSV/PDF)
- Integração com notas fiscais (NF-e via API)

#### 1.5 Cupons Globais
- Criar cupons válidos em TODOS os restaurantes
- Cupons de parceria (ex: "NUBANK10" — 10% off)
- Relatório de uso de cupons globais

#### 1.6 Configurações da Plataforma
- Nome, logo, domínio, cores (white-label)
- Configurar taxas de comissão padrão
- Templates de e-mail (boas-vindas, pedido confirmado, etc.)
- Integrações globais (Stripe, Mercado Pago, WhatsApp Business API)
- Configurar países/moedas suportadas
- SEO global (meta tags, sitemap, robots.txt)
- Termos de uso e política de privacidade (editável)

#### 1.7 Moderação & Suporte
- Ticket de suporte de qualquer restaurante ou cliente
- Chat interno (responder tickets)
- Avaliações reportadas pelos restaurantes
- Log de atividades suspeitas

---

### 2. 🍕 PAINEL DO RESTAURANTE (Admin)

#### 2.1 Onboarding Inteligente
- Wizard de cadastro em 5 etapas:
  1. Dados do restaurante (nome, CNPJ, endereço)
  2. Upload de logo e banner
  3. Configuração de horários de funcionamento
  4. Cadastro do primeiro produto
  5. Configuração de pagamento e entrega
- Checklist de progresso visível no dashboard

#### 2.2 Dashboard do Restaurante
- Pedidos do dia (pendentes / em preparo / saiu para entrega / entregues)
- Receita hoje vs. ontem vs. média da semana
- Produto mais vendido do dia
- Avaliação média atual
- Gráfico de pedidos por hora (picos de movimento)
- Alertas: produto esgotado, avaliação negativa recente

#### 2.3 Cardápio
- Categorias (ex: Entradas, Pizzas, Bebidas, Sobremesas)
  - Ordenação drag-and-drop
  - Ativar/desativar categoria
  - Categoria com horário (ex: "Café da Manhã" só das 7h às 11h)
- Produtos
  - Nome, descrição, foto (upload com crop)
  - Preço + preço promocional (com período de validade)
  - Estoque (ilimitado ou controlado por quantidade)
  - Tags: #vegano #sem-glúten #picante #mais-pedido #novo
  - Variações (ex: Tamanho: P / M / G com preços diferentes)
  - Adicionais / Complementos (ex: bordas, molhos extras)
  - Obrigatório / opcional, mínimo e máximo de seleção
  - Produto ativo/inativo com 1 clique
  - Importar cardápio em massa (CSV)
  - Duplicar produto

#### 2.4 Pedidos
- Painel Kanban em tempo real:
  - Coluna: Novo → Confirmado → Em Preparo → Saiu para Entrega → Entregue
  - Arrastar ou botão de avanço
- Som de alerta para novo pedido
- Detalhe do pedido: itens, adicionais, obs do cliente, endereço, forma de pagamento
- Imprimir comanda (compatível com impressora térmica via USB/Bluetooth)
- Tempo estimado de entrega (configurável e por pedido)
- Motivo de cancelamento obrigatório
- Histórico completo com busca e filtros

#### 2.5 Entregadores
- Cadastrar entregadores vinculados ao restaurante
- Atribuir pedido a entregador específico (ou auto-assign)
- Ver localização do entregador em tempo real (app mobile)
- Histórico de entregas por entregador
- Avaliação do entregador pelo cliente

#### 2.6 Cupons & Promoções
- Criar cupons de desconto:
  - Percentual (%) ou valor fixo (R$)
  - Pedido mínimo
  - Limite de usos total / por cliente
  - Validade por data
  - Aplicável a categorias ou produtos específicos
  - Cupom de primeira compra
  - Cupom de aniversário (automático, integrado ao cliente)
- Promoções automáticas:
  - "Leve 2, Pague 1"
  - Frete grátis acima de X reais
  - Desconto progressivo (5% 3 itens, 10% 5+ itens)
  - Combo (produto A + B com desconto)
- Relatório de performance de cada cupom/promoção

#### 2.7 Configurações de Entrega
- Raio de entrega (mapa interativo com polígono)
- Taxa de entrega por bairro/distância (km) ou fixa
- Entrega grátis acima de X reais
- Tempo médio de entrega (minutos)
- Retirada no local (take away)
- Comer no local (para pedido de mesa via QR Code)
- Integração com motoboys externos (iFood Entrega, Lalamove, Loggi)

#### 2.8 Formas de Pagamento
- PIX (geração automática de QR Code)
- Cartão de crédito/débito online (Stripe / MP)
- Pagamento na entrega (dinheiro, maquininha)
- Vale-refeição (VR, Alelo, Ticket, Sodexo)
- Carteira do cliente (saldo de créditos)

#### 2.9 Avaliações
- Ver todas as avaliações (nota + comentário)
- Responder publicamente
- Reportar avaliação falsa (vai para moderação do Super Admin)
- Nota média por categoria (comida, entrega, embalagem)

#### 2.10 Relatórios do Restaurante
- Vendas por período (dia/semana/mês)
- Produto mais vendido / menos vendido
- Ticket médio
- Clientes recorrentes vs. novos
- Horários de pico
- Mapa de bairros com mais pedidos
- Desempenho de cupons
- Exportar tudo em CSV ou PDF

#### 2.11 Fidelidade & CRM
- Programa de pontos: X pontos a cada R$1 gasto
- Resgatar pontos como desconto
- Segmentos de clientes: Novos / Recorrentes / VIP / Inativos
- Enviar campanha de push/email/WhatsApp para segmento
- Mensagem automática de retorno ("Sentimos sua falta! 15% off")

#### 2.12 Personalização da Loja
- Escolher tema de cores da página pública
- Banner principal (imagem ou vídeo curto)
- Redes sociais vinculadas
- URL customizada (ex: /pizza-do-ze ou pizzadoze.com.br com domínio próprio)
- SEO da loja (título, descrição, imagem open graph)

---

### 3. 🛒 LOJA DO CLIENTE (/{restaurante})

#### 3.1 Página Inicial da Loja
- Banner do restaurante + logo
- Status: Aberto / Fechado / Abre às Xh
- Tempo estimado de entrega + taxa
- Avaliação geral (estrelas)
- Barra de busca de produtos
- Filtros: Categoria, Vegano, Sem Glúten, Mais Pedidos, Promoções
- Produtos em destaque / em promoção (carrossel)
- Categorias com scroll horizontal

#### 3.2 Card de Produto
- Foto, nome, descrição curta, preço
- Badge de promoção, novo, destaque, esgotado
- Modal ao clicar:
  - Foto grande
  - Variações e adicionais interativos
  - Campo de observações
  - Contador de quantidade
  - Botão "Adicionar ao carrinho"

#### 3.3 Carrinho
- Sidebar deslizante (não sai da página)
- Resumo de itens com foto miniatura
- Subtotal, taxa de entrega, desconto de cupom, total
- Campo de cupom com validação em tempo real
- Botão "Finalizar Pedido"

#### 3.4 Checkout
- Endereço de entrega (Google Maps autocomplete)
- Salvar endereços anteriores
- Escolher forma de pagamento
- Troco (se pagamento em dinheiro)
- Observação geral do pedido
- Resumo final antes de confirmar
- Confirmação com número do pedido

#### 3.5 Rastreamento do Pedido
- Página de acompanhamento em tempo real
- Timeline visual: Recebido → Confirmado → Preparando → Saiu → Entregue
- Mapa com localização do entregador (se habilitado)
- Tempo estimado atualizado
- WhatsApp do restaurante para contato direto

#### 3.6 Conta do Cliente
- Histórico de pedidos (repetir pedido com 1 clique)
- Endereços salvos
- Carteira de saldo/créditos
- Meus cupons
- Avaliações feitas
- Programa de pontos e histórico de resgates
- Configurações de notificação

#### 3.7 Busca Global (homepage da plataforma)
- Encontrar restaurantes por:
  - Localização (GPS ou CEP)
  - Categoria de culinária
  - Avaliação
  - Tempo de entrega
  - Frete grátis
  - Aberto agora
- Listagem com cards dos restaurantes

---

### 4. 📱 APP DO ENTREGADOR (Mobile Web / PWA)

- Login com código do restaurante
- Ver pedidos atribuídos a ele
- Aceitar / recusar pedido
- Navegação por GPS (abre Google Maps / Waze)
- Confirmar retirada no restaurante
- Confirmar entrega ao cliente
- Histórico de entregas e ganhos do dia
- Status online/offline

---

### 5. 🔔 SISTEMA DE NOTIFICAÇÕES

| Evento | Canal |
|--------|-------|
| Novo pedido | Push, Som, Email, WhatsApp |
| Pedido confirmado pelo restaurante | Push, WhatsApp |
| Pedido saiu para entrega | Push, WhatsApp |
| Pedido entregue | Push, Email |
| Avaliação recebida | Email, Push |
| Cupom de aniversário gerado | Push, Email, WhatsApp |
| Cliente inativo há X dias | Email automatizado |
| Plano prestes a vencer | Email, Push |

---

### 6. 💡 FUNCIONALIDADES DIFERENCIAIS (Acima da Concorrência)

#### 6.1 QR Code de Mesa
- Restaurante gera QR por mesa
- Cliente escaneia, abre cardápio, pede e paga sem garçom
- Pedidos vão direto para cozinha (impressora)
- Conta da mesa: vários clientes, divisão automática

#### 6.2 Cardápio em Múltiplos Idiomas
- Tradução automática via API para inglês, espanhol, etc.
- Ideal para restaurantes turísticos

#### 6.3 Modo Escuro na Loja
- Toggle automático (segue preferência do sistema)

#### 6.4 Agendamento de Pedidos
- Cliente agenda entrega para horário futuro
- Ex: "Quero receber às 19h30 de amanhã"

#### 6.5 Pedido em Grupo (Social Order)
- Link compartilhável onde cada pessoa adiciona seus itens
- Um paga, todos pedem junto

#### 6.6 IA de Recomendação
- "Você pode gostar também..." baseado em histórico
- Sugestão de complemento no carrinho ("Adicione uma bebida?")

#### 6.7 Análise de Sentimento nas Avaliações
- IA analisa texto das avaliações e classifica automaticamente
- Dashboard mostra tendências: o que clientes elogiam e reclamam

#### 6.8 WhatsApp Order Bot (Opcional)
- Restaurante ativa bot no WhatsApp
- Cliente manda "oi" e recebe o cardápio e faz pedido pelo chat

#### 6.9 Modo "Só Retirada" ou "Só Delivery"
- Restaurante configura por horário ou permanente

#### 6.10 Impressão Automática de Comanda
- Ao confirmar pedido, imprime automaticamente na cozinha (ESC/POS)

#### 6.11 Teste A/B de Preços
- Restaurante testa 2 preços para o mesmo produto com clientes divididos

#### 6.12 Loja Offline Automática
- Se restaurante não responde pedidos em X minutos, plataforma pausa automaticamente e notifica dono

#### 6.13 Split de Pagamento
- Pedido pago por 2 pessoas com valores diferentes

#### 6.14 Cashback
- Restaurante define % de cashback que vira crédito na próxima compra

#### 6.15 Widget para Site Próprio
- Restaurante incorpora o cardápio no site deles com `<iframe>` ou script

---

## 🗺️ ROADMAP DE DESENVOLVIMENTO

### Fase 1 — MVP (2-3 meses)
- [ ] Auth multi-role (Super Admin, Restaurante, Cliente)
- [ ] Cadastro de restaurante + onboarding
- [ ] CRUD de cardápio (categorias + produtos + variações)
- [ ] Loja pública `/{restaurante}`
- [ ] Carrinho + Checkout + PIX + Cartão
- [ ] Painel de pedidos em tempo real (Kanban)
- [ ] Rastreamento básico de pedido (timeline)
- [ ] Super Admin: listagem e gestão de restaurantes

### Fase 2 — Crescimento (2 meses)
- [ ] Cupons e promoções avançadas
- [ ] Avaliações e respostas
- [ ] Relatórios básicos
- [ ] App do entregador (PWA)
- [ ] Notificações push + WhatsApp
- [ ] Planos e assinaturas (Stripe Billing)

### Fase 3 — Diferenciação (2 meses)
- [ ] QR Code de mesa
- [ ] Programa de fidelidade com pontos
- [ ] CRM e campanhas automáticas
- [ ] Domínio customizado por restaurante
- [ ] Agendamento de pedidos
- [ ] IA de recomendação

### Fase 4 — Escala (contínuo)
- [ ] WhatsApp Bot
- [ ] Pedido em grupo
- [ ] Análise de sentimento
- [ ] Teste A/B
- [ ] API pública para integrações
- [ ] App nativo (React Native)

---

## 💰 MODELO DE NEGÓCIO

| Plano | Preço/mês | Produtos | Comissão | Recursos |
|-------|-----------|----------|----------|----------|
| **Gratuito** | R$ 0 | 20 | 5% por pedido | Básico |
| **Starter** | R$ 49 | 100 | 3% | + Cupons, Relatórios |
| **Pro** | R$ 99 | Ilimitado | 2% | + CRM, Fidelidade, WhatsApp |
| **Enterprise** | R$ 249 | Ilimitado | 0% | + Domínio próprio, API, Suporte prioritário |

---

## 🔐 SEGURANÇA

- JWT com refresh tokens
- Rate limiting por IP e por restaurante
- Validação de endereço via CEP/Correios
- Logs de auditoria de todas as ações críticas
- LGPD: consentimento, exportação e exclusão de dados
- Webhooks com assinatura HMAC
- SSL obrigatório, headers de segurança (CSP, HSTS)

---

*DeliveryOS — Blueprint v1.0 | Gerado para planejamento técnico*
