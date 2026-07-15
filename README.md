<div align="center">

# 🍽️ DeliveryOS

**Plataforma SaaS white-label de cardápio digital, delivery e PDV multi-restaurante**

*Cada restaurante monta sua loja em minutos, o cliente pede em `/loja/{slug}`, e o dono da plataforma controla tudo.*

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-8-646CFF?logo=vite&logoColor=white)
![Tailwind](https://img.shields.io/badge/TailwindCSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Evolution API](https://img.shields.io/badge/Evolution%20API-WhatsApp-25D366?logo=whatsapp&logoColor=white)
![License](https://img.shields.io/badge/license-Proprietary-red)

</div>

---

## 📌 Sobre o projeto

**DeliveryOS** é uma plataforma SaaS multi-tenant onde cada restaurante tem seu próprio painel, sua loja pública, seu PDV para o salão e seu app PWA para entregadores. O dono da plataforma (Super Admin) administra assinaturas, comissões, integrações e todos os restaurantes através de um painel mestre.

O sistema cobre o ciclo completo de operação de um restaurante:

- **Loja online** com cardápio, carrinho, checkout PIX/cartão e rastreamento em tempo real
- **Painel administrativo** do restaurante com pedidos em Kanban ao vivo (SSE)
- **PDV para garçons** com controle de mesas via QR Code, comandas, caixa e pagamento na hora
- **App PWA para entregadores** com corridas, geolocalização em tempo real e ganhos
- **Emissão fiscal** de NF-e e NFC-e via Focus NFe
- **Notificações via WhatsApp** através da Evolution API integrada
- **Cobrança SaaS** dos restaurantes via Mercado Pago (PIX/cartão)

---

## 🧭 Arquitetura

Monorepo com dois serviços independentes:

```
DeliveryOS/
├── app/                       # Backend principal — Laravel 13 + PHP 8.3
│   ├── app/
│   │   ├── Console/Commands/  # superadmin:create, subscription:check
│   │   ├── Http/
│   │   │   ├── Controllers/   # Storefront, PDV, Driver, SuperAdmin, etc.
│   │   │   └── Middleware/    # EnsureSuperAdmin, EnsureSubscriptionActive
│   │   ├── Models/            # Restaurante, Pedido, Cliente, NotaFiscal, User
│   │   └── Services/
│   │       ├── Payments/      # Mercado Pago, Stripe, PIX manual, Mock
│   │       ├── FocusNfeService.php
│   │       ├── EvolutionWhatsAppService.php
│   │       ├── MapboxService.php
│   │       ├── DeliveryTrackingService.php
│   │       └── SubscriptionService.php
│   ├── config/deliveryos.php  # Config central (driver, tracking, orders, WA)
│   ├── database/migrations/   # 45+ migrations MySQL
│   ├── resources/views/       # Blade (landing, admin, storefront, PDV, driver PWA)
│   └── routes/web.php         # Todas as rotas do sistema
│
├── evolution-api/             # WhatsApp API (Node.js + TypeScript)
│                              # https://github.com/EvolutionAPI/evolution-api
│
├── LICENSE                    # Proprietária — todos os direitos reservados
└── .htaccess                  # Guardrail da raiz (bloqueia acesso a docs/mockups)
```

---

## ⚙️ Stack técnica

| Camada | Tecnologia |
|--------|-----------|
| **Backend** | Laravel 13.8 · PHP 8.3 · Composer |
| **Banco de dados** | **MySQL 8.4** (base `deliveryos`) |
| **Frontend** | Blade · Vite 8 · Tailwind CSS 4 · JavaScript vanilla |
| **Realtime** | Server-Sent Events (SSE) nativo do Laravel |
| **WhatsApp** | Evolution API v2.3 (Node.js, TypeScript, Prisma) |
| **Fiscal** | Focus NFe (NF-e / NFC-e) |
| **Pagamentos** | Mercado Pago (OAuth Marketplace) · Stripe Connect · PIX manual |
| **Mapas** | Mapbox (geocoding + directions) |
| **Auth Super Admin** | 2FA por TOTP + recovery codes |
| **PWA Entregador** | Service Worker + Web Manifest próprios |
| **QR Code** | endroid/qr-code |

---

## 👥 Papéis (roles)

| Papel | Onde entra | O que faz |
|-------|-----------|-----------|
| **Super Admin** | `/superadmin` | Controla toda a plataforma, assinaturas, restaurantes, tickets, e-mails |
| **Restaurante Owner** | `/admin/{slug}` | Gerencia o próprio restaurante (cardápio, pedidos, cupons, mesas, entregadores) |
| **Garçom (PDV)** | `/pdv/{slug}` | Atende mesas, abre/fecha comandas, opera o caixa, emite NFC-e |
| **Entregador** | `/driver/{slug}/app` | PWA para aceitar corridas, seguir rota e confirmar entregas |
| **Cliente** | `/loja/{slug}` | Faz pedidos, paga, rastreia entrega, avalia |

---

## 🗺️ Módulos principais

### 1. Storefront público — `/loja/{slug}`
Cardápio, carrinho, checkout, PIX/cartão, rastreamento em tempo real por token, cadastro/login de cliente, histórico de pedidos.

### 2. QR Code de mesa (dine-in) — `/loja/{slug}/mesa/{token}`
Cliente escaneia, pede pelo celular, chama garçom.

### 3. Painel do Restaurante — `/admin/{slug}`
Dashboard, pedidos em Kanban SSE (Novo → Preparo → Saiu → Entregue), CRUD de produtos/cupons/entregadores/mesas/garçons, WhatsApp, integrações de pagamento por OAuth, emissão fiscal, assinatura da plataforma.

### 4. PDV (garçons) — `/pdv/{slug}`
Login por Bearer token, visão geral das mesas, comandas, PIX na mesa, caixa (abertura/fechamento/movimentação), venda direta balcão/delivery/retirada, NFC-e manual, atendimento a chamados de garçom.

### 5. App do Entregador (PWA) — `/driver/{slug}/app`
Service Worker + manifest, corridas disponíveis, aceitar/iniciar/completar, upload de foto de perfil, envio contínuo de localização (GPS), histórico e ganhos.

### 6. Super Admin — `/superadmin`
Login com 2FA obrigatório, dashboard, gestão de restaurantes (pausar/ativar/impersonar), usuários, faturamento, OAuth Marketplace Mercado Pago da plataforma, templates de e-mail transacional, logs de e-mail e tickets de suporte.

### 7. Onboarding público — `/comece-agora`
Wizard de cadastro do restaurante com sugestão automática de slug único.

---

## 🗄️ Banco de dados

Rodando em **MySQL 8.4** (Laragon). Banco: `deliveryos` · Usuário: `root` · Sem senha (padrão local do Laragon).

**47 tabelas** organizadas por domínio:

<details>
<summary><b>Ver estrutura completa</b></summary>

| Domínio | Tabelas |
|---------|--------|
| **Core Laravel** | `users`, `sessions`, `password_reset_tokens`, `migrations`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |
| **Restaurantes** | `restaurants`, `restaurant_settings`, `restaurant_activities`, `restaurant_tables`, `restaurant_payment_accounts` |
| **Cardápio & pedidos** | `products`, `orders`, `coupons`, `reviews` |
| **Clientes** | `customers`, `customer_password_resets` |
| **PDV / salão** | `waiters`, `waiter_sessions`, `table_waiter_calls`, `cash_sessions`, `cash_movements` |
| **Entregadores** | `drivers`, `driver_sessions`, `delivery_runs`, `driver_location_points` |
| **Pagamentos** | `payment_intents`, `payment_transactions`, `payment_webhook_events` |
| **Fiscal** | `notas_fiscais` |
| **WhatsApp** | `evolution_inbound_logs`, `order_whatsapp_notifications`, `order_whatsapp_review_flows` |
| **Plataforma SaaS** | `platform_settings`, `platform_invoices`, `platform_email_templates`, `platform_email_logs`, `super_admin_activity_log` |
| **Suporte** | `support_tickets`, `support_ticket_messages`, `support_ticket_attachments` |

</details>

---

## 🚀 Como rodar localmente (Laragon)

### Pré-requisitos
- **Laragon** com Apache + MySQL 8+ e PHP 8.3+
- **Composer** 2.x
- **Node.js** 20+ e **npm**
- (Opcional) **Docker** para rodar a Evolution API

### 1. Clonar o projeto na pasta do Laragon
```powershell
cd C:\laragon\www
git clone https://github.com/DavidWendel-Dev/DeliveryOS.git
cd DeliveryOS\app
```

### 2. Instalar dependências
```powershell
composer install
npm install
```

### 3. Configurar o `.env`
```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Ajuste as variáveis principais:
```dotenv
APP_URL=http://localhost/DeliveryOS/app/public
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=deliveryos
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Criar o banco no MySQL do Laragon
```sql
CREATE DATABASE deliveryos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Rodar migrations
```powershell
php artisan migrate
```

### 6. Criar o primeiro Super Admin
```powershell
php artisan superadmin:create --email=seu@email.com --name="Seu Nome"
```
A senha temporária será exibida no terminal.

### 7. Buildar os assets do frontend
```powershell
npm run build
```
Para desenvolvimento com hot reload:
```powershell
npm run dev
```

### 8. Acessar
- **Landing:** http://localhost/DeliveryOS/app/public/
- **Super Admin:** http://localhost/DeliveryOS/app/public/superadmin/login
- **Onboarding restaurante:** http://localhost/DeliveryOS/app/public/comece-agora
- **Health check:** http://localhost/DeliveryOS/app/public/up

---

## 📲 Ativar WhatsApp (Evolution API)

A pasta [evolution-api/](file:///c:/laragon/www/DeliveryOS/evolution-api) contém a Evolution API v2.3 embarcada. Ela roda em Node.js e conversa com o Laravel via webhook.

### Subir a Evolution API
```powershell
cd C:\laragon\www\DeliveryOS\evolution-api
npm install
Copy-Item .env.example .env  # ajustar DATABASE_PROVIDER e DATABASE_CONNECTION_URI
npm run db:generate
npm run db:deploy:win
npm run start:prod
```

Ou use os scripts na raiz:
```powershell
.\start-evolution.cmd   # inicia
.\stop-evolution.cmd    # para
```

### Configurar no `.env` do Laravel
```dotenv
EVOLUTION_WHATSAPP_ENABLED=true
EVOLUTION_API_BASE_URL=http://127.0.0.1:8080
EVOLUTION_API_KEY=<sua_api_key_da_evolution>
EVOLUTION_INBOUND_WEBHOOK_URL=http://localhost/DeliveryOS/app/public/webhooks/evolution/whatsapp
```

Cada restaurante conecta seu próprio WhatsApp em `/admin/{slug}` na aba WhatsApp, que gera um QR Code para escanear com o celular.

---

## 💳 Integrações de pagamento

O SaaS é **multi-gateway multi-tenant**: cada restaurante conecta a própria conta via OAuth (Marketplace), e o ambiente (sandbox/produção) é definido pela plataforma.

| Gateway | Uso | Fluxo |
|---------|-----|-------|
| **Mercado Pago** | Pedidos da loja + assinatura SaaS | OAuth Marketplace |
| **Stripe Connect** | Pedidos da loja | OAuth Connect |
| **PIX manual** | Fallback / pequenos comércios | QR Code manual |
| **Mock** | Desenvolvimento local | `PAYMENTS_ALLOW_MOCK=true` |

Chaves necessárias no `.env`:
```dotenv
MP_CLIENT_ID=
MP_CLIENT_SECRET=
STRIPE_CONNECT_CLIENT_ID=
STRIPE_SECRET=
```

Webhooks públicos já registrados:
- `POST /webhooks/mercadopago`
- `POST /webhooks/stripe`
- `POST /webhook/mercadopago/subscription` (assinaturas SaaS)

---

## 🧾 Emissão fiscal (NF-e / NFC-e)

Integração com **Focus NFe** ([focusnfe.com.br](https://focusnfe.com.br)) para emissão de:
- **NFC-e** — pedido do balcão / delivery ao consumidor final
- **NF-e** — nota fiscal eletrônica completa

Configuração:
```dotenv
FOCUS_NFE_BASE_URL=https://api.focusnfe.com.br/v2
FOCUS_NFE_AMBIENTE=homologacao   # ou "producao"
FOCUS_NFE_TOKEN_HOMOLOGACAO=
FOCUS_NFE_TOKEN_PRODUCAO=
```

Cada restaurante cadastra seus dados fiscais e certificado A1 (`.pfx`) no painel.

---

## 🔐 Segurança

- **CSRF** ativo em todas as rotas web, exceto webhooks e API do PDV (que usa Bearer token de `waiter_sessions`)
- **2FA obrigatório** para Super Admin via TOTP + recovery codes
- **Rate limiting** por rota crítica (`throttle:10,1` até `throttle:240,1` no location updates do driver)
- **Impersonação segura** — Super Admin pode entrar como qualquer restaurante e sair via `/impersonate/leave`
- **Certificados fiscais** (`.pfx`) armazenados com senha criptografada no banco
- **`.htaccess` de guardrail** na raiz bloqueia acesso a docs, mockups e arquivos sensíveis

---

## 🧪 Comandos úteis

```powershell
# Rodar migrations
php artisan migrate

# Criar super admin
php artisan superadmin:create --email=x@y.com --name="Nome"

# Verificar assinaturas vencidas
php artisan subscription:check

# Testes
php artisan test

# Limpar caches
php artisan optimize:clear

# Rodar dev stack (server + queue + logs + vite)
composer dev
```

---

## 📄 Licença

Este é um software **proprietário**. Todos os direitos reservados a **David Wendel Batista dos Santos Valois**.

O código está publicado neste repositório com finalidade exclusivamente de **portfólio e avaliação técnica**. Qualquer uso, cópia, modificação, distribuição, comercialização ou treinamento de modelos de IA depende de **autorização escrita, prévia e expressa** do titular.

Leia o arquivo [LICENSE](file:///c:/laragon/www/DeliveryOS/LICENSE) para os termos completos.

---

## 👤 Autor

**David Wendel Batista dos Santos Valois**

[![LinkedIn](https://img.shields.io/badge/LinkedIn-david--wendel-0A66C2?logo=linkedin&logoColor=white)](https://www.linkedin.com/in/david-wendel-10296b418)
[![GitHub](https://img.shields.io/badge/GitHub-DavidWendel--Dev-181717?logo=github&logoColor=white)](https://github.com/DavidWendel-Dev)

> Para propostas comerciais, licenciamento ou parcerias, entre em contato pelo LinkedIn.

---

<div align="center">

**DeliveryOS**® — © 2026 David Wendel Batista dos Santos Valois.
Todos os direitos reservados.

</div>
