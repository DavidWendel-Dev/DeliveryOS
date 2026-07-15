@php
    $templatePath = base_path('loja-cliente.html');
    if (! is_file($templatePath)) {
        $templatePath = dirname(base_path()).DIRECTORY_SEPARATOR.'loja-cliente.html';
    }

    $templateHtml = is_file($templatePath) ? file_get_contents($templatePath) : '<h1>Template loja-cliente.html nao encontrado.</h1>';
    $templateHtml = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $templateHtml) ?? $templateHtml;

    $payload = json_encode($storefront, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
    // Reconstrói URL absoluta baseada no host da requisição atual, para funcionar
    // em qualquer ambiente (localhost, staging, produção) independente do APP_URL.
    // Assim evita CORS quando o front está em um host e o APP_URL aponta para outro.
    $storefrontHost = rtrim(request()->getSchemeAndHttpHost().request()->getBaseUrl(), '/');
    $placeOrderUrl = $storefrontHost.route('storefront.order.place', ['slug' => $storefront['slug'] ?? ''], false);
    $myOrdersUrl = $storefrontHost.route('storefront.orders.mine', ['slug' => $storefront['slug'] ?? ''], false);
    $orderStatusUrl = $storefrontHost.route('storefront.order.status', ['slug' => $storefront['slug'] ?? '', 'orderNumber' => '__ORDER__'], false);
    $authRegisterUrl = $storefrontHost.route('storefront.auth.register', ['slug' => $storefront['slug'] ?? ''], false);
    $authLoginUrl = $storefrontHost.route('storefront.auth.login', ['slug' => $storefront['slug'] ?? ''], false);
    $authLogoutUrl = $storefrontHost.route('storefront.auth.logout', ['slug' => $storefront['slug'] ?? ''], false);
    $authForgotUrl = $storefrontHost.route('storefront.auth.forgot-password', ['slug' => $storefront['slug'] ?? ''], false);
    $authResetUrl = $storefrontHost.route('storefront.auth.reset-password', ['slug' => $storefront['slug'] ?? ''], false);
    $csrfToken = csrf_token();

    $script = <<<'HTML'
<script>
window.STOREFRONT_DATA = __STOREFRONT_JSON__;
window.STOREFRONT_PLACE_ORDER_URL = '__PLACE_ORDER_URL__';
window.STOREFRONT_MY_ORDERS_URL = '__MY_ORDERS_URL__';
window.STOREFRONT_ORDER_STATUS_URL = '__ORDER_STATUS_URL__';
window.STOREFRONT_AUTH_REGISTER_URL = '__AUTH_REGISTER_URL__';
window.STOREFRONT_AUTH_LOGIN_URL = '__AUTH_LOGIN_URL__';
window.STOREFRONT_AUTH_LOGOUT_URL = '__AUTH_LOGOUT_URL__';
window.STOREFRONT_AUTH_FORGOT_URL = '__AUTH_FORGOT_URL__';
window.STOREFRONT_AUTH_RESET_URL = '__AUTH_RESET_URL__';
window.STOREFRONT_CSRF = '__CSRF_TOKEN__';

(function () {
  const data = window.STOREFRONT_DATA || {};
  const restaurant = data.restaurant || {};
  const delivery = data.delivery || {};
  const availability = data.availability || {};
  const coupons = Array.isArray(data.coupons) ? data.coupons : [];
  const featured = Array.isArray(data.featured) ? data.featured : [];
  const categories = Array.isArray(data.categories) ? data.categories : [];
  const currentCustomer = data.current_customer && typeof data.current_customer === 'object'
    ? data.current_customer
    : null;
  const authMode = String((data.security && data.security.customer_auth_mode) || 'optional');
  const allowPasswordReset = !!(data.security && data.security.allow_password_reset);
  window.storefrontCurrentCustomer = currentCustomer;

  // === Modo consumo local (dine-in) — cliente escaneou QR da mesa ===
  const dineinTable = data.table && data.table.id ? data.table : null;
  window.storefrontTable = dineinTable;
  if (dineinTable) {
    // Injeta banner fixo no topo indicando a mesa e botão de chamar garçom.
    document.addEventListener('DOMContentLoaded', () => {
      if (document.getElementById('dinein-banner')) return;
      const banner = document.createElement('div');
      banner.id = 'dinein-banner';
      banner.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:9999;background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;box-shadow:0 4px 14px rgba(249,115,22,.35);font-family:system-ui,sans-serif';
      banner.innerHTML = `
        <div style="display:flex;align-items:center;gap:10px;min-width:0">
          <div style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.2);display:grid;place-items:center;font-size:16px;flex-shrink:0">🍽️</div>
          <div style="min-width:0">
            <div style="font-size:11px;opacity:.9;font-weight:500;text-transform:uppercase;letter-spacing:.05em">Você está na</div>
            <div style="font-size:15px;font-weight:800;line-height:1.1">${escapeHtml(dineinTable.label)}</div>
          </div>
        </div>
        <button id="dinein-call-waiter" style="background:rgba(255,255,255,.22);color:#fff;border:1px solid rgba(255,255,255,.4);border-radius:999px;padding:8px 14px;font-weight:700;font-size:12px;cursor:pointer;white-space:nowrap">🔔 Chamar garçom</button>
      `;
      document.body.prepend(banner);
      document.body.style.paddingTop = (banner.offsetHeight + 4) + 'px';

      document.getElementById('dinein-call-waiter').addEventListener('click', async (ev) => {
        const btn = ev.currentTarget;
        const original = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Chamando...';
        try {
          const res = await fetch(dineinTable.call_waiter_url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.STOREFRONT_CSRF, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ reason: 'generico' }),
          });
          const body = await res.json().catch(() => ({}));
          if (res.ok) {
            btn.textContent = '✓ Garçom notificado';
            setTimeout(() => { btn.textContent = original; btn.disabled = false; }, 3500);
          } else {
            btn.textContent = body.message || 'Erro';
            setTimeout(() => { btn.textContent = original; btn.disabled = false; }, 3000);
          }
        } catch (_e) {
          btn.textContent = 'Erro de conexão';
          setTimeout(() => { btn.textContent = original; btn.disabled = false; }, 3000);
        }
      });
    });

    // Força modo mesa no checkout: sem delivery, sem retirada.
    window.checkoutDeliveryType = 'mesa';
    // Guarda o token para o placeOrder incluir no payload.
    window.storefrontTableToken = dineinTable.qr_token;
  }

  const money = (value) => 'R$ ' + Number(value || 0).toFixed(2).replace('.', ',');
  const escapeHtml = (value) => String(value || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

  const setText = (selector, value) => {
    const el = document.querySelector(selector);
    if (el) el.textContent = value;
  };

  const couponApplyLabel = (coupon) => {
    if (!coupon) return '';
    if (coupon.kind === 'free_shipping') return `${coupon.code} — Frete gratis`;
    return `${coupon.code} — ${Number(coupon.discount_percent || 0)}% OFF`;
  };

  const ensureGuestContactSection = () => {
    const body = document.querySelector('#checkoutContent .cm-body');
    if (!body) return;

    // Remove seção antiga (para caso o cliente logue/deslogue durante a sessão).
    const existing = document.getElementById('guest-contact-section');
    if (existing) existing.remove();

    // Se o cliente ja esta logado, nao precisa pedir nome/whatsapp novamente.
    if (window.storefrontCurrentCustomer) {
      const info = document.createElement('div');
      info.className = 'cm-section';
      info.id = 'guest-contact-section';
      info.innerHTML = `
        <div class="cm-section-title"><div class="step-num">0</div> Cliente</div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;background:#f8fafc;border-radius:10px;padding:10px 12px;">
          <div style="font:600 13px/1.3 sans-serif;color:#111827;">
            ${escapeHtml(window.storefrontCurrentCustomer.name || 'Cliente')}
            <div style="font:500 11px/1.2 sans-serif;color:#6b7280;margin-top:2px;">${escapeHtml(window.storefrontCurrentCustomer.whatsapp || '')}</div>
          </div>
          <button type="button" id="storefrontLogoutBtn" style="border:none;background:transparent;color:#ef4444;font:600 12px/1 sans-serif;cursor:pointer;">Sair</button>
        </div>
      `;
      body.insertBefore(info, body.firstChild);
      const logoutBtn = document.getElementById('storefrontLogoutBtn');
      if (logoutBtn) logoutBtn.addEventListener('click', doStorefrontLogout);
      return;
    }

    const section = document.createElement('div');
    section.className = 'cm-section';
    section.id = 'guest-contact-section';
    section.innerHTML = `
      <div class="cm-section-title"><div class="step-num">0</div> Seus dados para acompanhar</div>
      <div class="addr-input-wrap" style="margin-bottom:10px;">
        <span class="addr-icon">👤</span>
        <input id="checkoutCustomerName" class="addr-input" type="text" placeholder="Seu nome" autocomplete="name">
      </div>
      <div class="addr-input-wrap">
        <span class="addr-icon">💬</span>
        <input id="checkoutCustomerWhatsapp" class="addr-input" type="tel" placeholder="WhatsApp com DDD (ex: 11999999999)" autocomplete="tel">
      </div>
      <div style="margin-top:8px;font-size:12px;color:var(--ink3);line-height:1.45;">${authMode === 'required' ? 'Esta loja exige login. Clique em "Entrar / Cadastrar" no topo para continuar.' : (authMode === 'optional' ? 'Prefere agilidade? <a href="#" id="openAuthFromCheckout" style="color:var(--orange);font-weight:700;">Entre ou cadastre-se</a> para lembrarmos seus dados. Sem cadastro tambem funciona.' : 'Sem cadastro? Sem problema. Com seu WhatsApp, enviamos atualizacoes em tempo real: preparo, saida para entrega e conclusao.')}</div>
    `;

    body.insertBefore(section, body.firstChild);

    const nameInput = document.getElementById('checkoutCustomerName');
    const whatsappInput = document.getElementById('checkoutCustomerWhatsapp');
    if (currentCustomer) {
      if (nameInput && !nameInput.value) nameInput.value = String(currentCustomer.name || '').trim();
      if (whatsappInput && !whatsappInput.value) whatsappInput.value = String(currentCustomer.whatsapp || '').trim();
    }

    const openLink = document.getElementById('openAuthFromCheckout');
    if (openLink) openLink.addEventListener('click', (e) => { e.preventDefault(); openAuthModal('login'); });
  };

  const createMyOrdersUi = () => {
    if (document.getElementById('myOrdersTopBtn')) return;

    const topbar = document.querySelector('.topbar');
    const search = document.querySelector('.topbar-search');
    if (!topbar) return;

    const btn = document.createElement('button');
    btn.id = 'myOrdersTopBtn';
    btn.type = 'button';
    btn.textContent = 'Meus pedidos';
    btn.style.cssText = 'border:1.5px solid var(--orange-m);background:var(--orange-l);color:var(--orange);border-radius:999px;padding:7px 12px;font:700 12px/1 sans-serif;cursor:pointer;white-space:nowrap;';
    btn.addEventListener('click', openMyOrdersModal);

    if (search && search.parentElement) {
      search.parentElement.insertBefore(btn, search);
    } else {
      topbar.appendChild(btn);
    }

    const modal = document.createElement('div');
    modal.id = 'myOrdersModal';
    modal.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(17,24,39,.62);display:none;align-items:center;justify-content:center;padding:16px;';
    modal.innerHTML = '<div style="width:min(560px,100%);max-height:80vh;overflow:auto;background:#fff;border-radius:14px;padding:16px;box-shadow:0 12px 40px rgba(0,0,0,.25);"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;"><strong style="font:700 15px/1.2 sans-serif;color:#111827;">Meus pedidos</strong><button type="button" id="myOrdersClose" style="border:none;background:transparent;font-size:20px;line-height:1;color:#6b7280;cursor:pointer;">×</button></div><div id="myOrdersResult" style="display:grid;gap:8px;"></div></div>';
    modal.addEventListener('click', (event) => {
      if (event.target === modal) closeMyOrdersModal();
    });
    document.body.appendChild(modal);

    const close = document.getElementById('myOrdersClose');
    if (close) close.addEventListener('click', closeMyOrdersModal);
  };

  const createAuthUi = () => {
    if (document.getElementById('storefrontAuthTopBtn')) return;
    const topbar = document.querySelector('.topbar');
    if (!topbar) return;

    const btn = document.createElement('button');
    btn.id = 'storefrontAuthTopBtn';
    btn.type = 'button';
    btn.style.cssText = 'border:1.5px solid #d1d5db;background:#fff;color:#111827;border-radius:999px;padding:7px 12px;font:700 12px/1 sans-serif;cursor:pointer;white-space:nowrap;';
    updateAuthButton(btn);
    btn.addEventListener('click', () => {
      if (window.storefrontCurrentCustomer) doStorefrontLogout();
      else openAuthModal('login');
    });

    const myOrdersBtn = document.getElementById('myOrdersTopBtn');
    if (myOrdersBtn && myOrdersBtn.parentElement) myOrdersBtn.parentElement.insertBefore(btn, myOrdersBtn);
    else topbar.appendChild(btn);

    const modal = document.createElement('div');
    modal.id = 'storefrontAuthModal';
    modal.style.cssText = 'position:fixed;inset:0;z-index:10001;background:rgba(17,24,39,.62);display:none;align-items:center;justify-content:center;padding:16px;';
    modal.innerHTML = `
      <div style="width:min(420px,100%);background:#fff;border-radius:14px;padding:18px;box-shadow:0 12px 40px rgba(0,0,0,.25);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
          <strong id="storefrontAuthTitle" style="font:700 16px/1.2 sans-serif;color:#111827;">Entrar</strong>
          <button type="button" id="storefrontAuthClose" style="border:none;background:transparent;font-size:22px;line-height:1;color:#6b7280;cursor:pointer;">×</button>
        </div>
        <div style="display:flex;gap:6px;margin-bottom:14px;background:#f3f4f6;padding:4px;border-radius:999px;">
          <button type="button" data-auth-tab="login" class="storefront-auth-tab" style="flex:1;border:none;background:transparent;padding:8px;border-radius:999px;font:600 12px/1 sans-serif;color:#111827;cursor:pointer;">Entrar</button>
          <button type="button" data-auth-tab="register" class="storefront-auth-tab" style="flex:1;border:none;background:transparent;padding:8px;border-radius:999px;font:600 12px/1 sans-serif;color:#6b7280;cursor:pointer;">Cadastrar</button>
        </div>
        <form id="storefrontAuthForm" style="display:grid;gap:10px;">
          <div id="authFieldName" style="display:none;">
            <label style="font:600 11px/1 sans-serif;color:#6b7280;">Nome</label>
            <input type="text" name="name" placeholder="Seu nome completo" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font:500 13px/1.3 sans-serif;">
          </div>
          <div>
            <label style="font:600 11px/1 sans-serif;color:#6b7280;">WhatsApp</label>
            <input type="tel" name="whatsapp" placeholder="DDD + numero (ex: 11999999999)" autocomplete="tel" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font:500 13px/1.3 sans-serif;">
          </div>
          <div id="authFieldPassword">
            <label style="font:600 11px/1 sans-serif;color:#6b7280;">Senha</label>
            <input type="password" name="password" placeholder="Minimo 6 caracteres" autocomplete="current-password" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font:500 13px/1.3 sans-serif;">
          </div>
          <div id="authFieldResetCode" style="display:none;">
            <label style="font:600 11px/1 sans-serif;color:#6b7280;">Codigo recebido</label>
            <input type="text" name="reset_code" placeholder="Codigo enviado no WhatsApp" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font:500 13px/1.3 sans-serif;">
          </div>
          <div id="authFieldNewPassword" style="display:none;">
            <label style="font:600 11px/1 sans-serif;color:#6b7280;">Nova senha</label>
            <input type="password" name="new_password" placeholder="Nova senha" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font:500 13px/1.3 sans-serif;">
          </div>
          <div id="storefrontAuthMsg" style="display:none;font:600 12px/1.3 sans-serif;padding:8px 10px;border-radius:8px;"></div>
          <button type="submit" id="storefrontAuthSubmit" style="background:var(--orange);color:#fff;border:none;padding:11px;border-radius:10px;font:700 13px/1 sans-serif;cursor:pointer;">Entrar</button>
          <div id="authForgotWrap" style="text-align:center;">
            <a href="#" id="storefrontAuthForgot" style="font:600 12px/1 sans-serif;color:#6b7280;text-decoration:underline;">Esqueci minha senha</a>
          </div>
        </form>
      </div>`;
    modal.addEventListener('click', (event) => { if (event.target === modal) closeAuthModal(); });
    document.body.appendChild(modal);

    document.getElementById('storefrontAuthClose')?.addEventListener('click', closeAuthModal);
    document.querySelectorAll('.storefront-auth-tab').forEach((tab) => {
      tab.addEventListener('click', () => setAuthMode(tab.dataset.authTab));
    });
    document.getElementById('storefrontAuthForgot')?.addEventListener('click', (e) => { e.preventDefault(); setAuthMode('forgot'); });
    document.getElementById('storefrontAuthForm')?.addEventListener('submit', submitStorefrontAuth);
  };

  const updateAuthButton = (btn) => {
    const target = btn || document.getElementById('storefrontAuthTopBtn');
    if (!target) return;
    if (window.storefrontCurrentCustomer) {
      target.textContent = `Sair (${(window.storefrontCurrentCustomer.name || '').split(' ')[0] || 'sair'})`;
      target.style.borderColor = '#fecaca';
      target.style.background = '#fef2f2';
      target.style.color = '#b91c1c';
    } else {
      target.textContent = 'Entrar / Cadastrar';
      target.style.borderColor = '#d1d5db';
      target.style.background = '#fff';
      target.style.color = '#111827';
    }
  };

  window.openAuthModal = (mode) => {
    const modal = document.getElementById('storefrontAuthModal');
    if (!modal) return;
    modal.style.display = 'flex';
    setAuthMode(mode || 'login');
  };

  const closeAuthModal = () => {
    const modal = document.getElementById('storefrontAuthModal');
    if (modal) modal.style.display = 'none';
    const msg = document.getElementById('storefrontAuthMsg');
    if (msg) msg.style.display = 'none';
  };

  window.storefrontAuthMode = 'login';
  const setAuthMode = (mode) => {
    window.storefrontAuthMode = mode;
    const title = document.getElementById('storefrontAuthTitle');
    const submit = document.getElementById('storefrontAuthSubmit');
    const nameField = document.getElementById('authFieldName');
    const passField = document.getElementById('authFieldPassword');
    const codeField = document.getElementById('authFieldResetCode');
    const newPassField = document.getElementById('authFieldNewPassword');
    const forgotWrap = document.getElementById('authForgotWrap');

    const tabs = document.querySelectorAll('.storefront-auth-tab');
    tabs.forEach((t) => {
      const active = t.dataset.authTab === (mode === 'register' ? 'register' : 'login');
      t.style.background = active ? '#fff' : 'transparent';
      t.style.color = active ? '#111827' : '#6b7280';
      t.style.boxShadow = active ? '0 1px 3px rgba(17,24,39,.1)' : 'none';
    });

    if (mode === 'register') {
      title.textContent = 'Criar cadastro';
      submit.textContent = 'Cadastrar';
      nameField.style.display = '';
      passField.style.display = '';
      codeField.style.display = 'none';
      newPassField.style.display = 'none';
      forgotWrap.style.display = 'none';
    } else if (mode === 'forgot') {
      title.textContent = 'Recuperar senha';
      submit.textContent = 'Enviar codigo';
      nameField.style.display = 'none';
      passField.style.display = 'none';
      codeField.style.display = 'none';
      newPassField.style.display = 'none';
      forgotWrap.style.display = 'none';
    } else if (mode === 'reset') {
      title.textContent = 'Definir nova senha';
      submit.textContent = 'Redefinir';
      nameField.style.display = 'none';
      passField.style.display = 'none';
      codeField.style.display = '';
      newPassField.style.display = '';
      forgotWrap.style.display = 'none';
    } else {
      title.textContent = 'Entrar';
      submit.textContent = 'Entrar';
      nameField.style.display = 'none';
      passField.style.display = '';
      codeField.style.display = 'none';
      newPassField.style.display = 'none';
      forgotWrap.style.display = allowPasswordReset ? '' : 'none';
    }

    const msg = document.getElementById('storefrontAuthMsg');
    if (msg) msg.style.display = 'none';
  };

  const setAuthMessage = (text, kind) => {
    const msg = document.getElementById('storefrontAuthMsg');
    if (!msg) return;
    msg.textContent = text;
    msg.style.display = '';
    if (kind === 'error') { msg.style.background = '#fee2e2'; msg.style.color = '#b91c1c'; }
    else if (kind === 'ok') { msg.style.background = '#dcfce7'; msg.style.color = '#166534'; }
    else { msg.style.background = '#e5e7eb'; msg.style.color = '#374151'; }
  };

  const submitStorefrontAuth = async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const mode = window.storefrontAuthMode || 'login';
    const submitBtn = document.getElementById('storefrontAuthSubmit');
    const original = submitBtn ? submitBtn.textContent : '';
    if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Aguarde...'; }

    try {
      let url = window.STOREFRONT_AUTH_LOGIN_URL;
      let payload = {};
      if (mode === 'register') {
        url = window.STOREFRONT_AUTH_REGISTER_URL;
        payload = {
          name: String(form.name?.value || '').trim(),
          whatsapp: String(form.whatsapp?.value || '').trim(),
          password: String(form.password?.value || ''),
        };
      } else if (mode === 'forgot') {
        url = window.STOREFRONT_AUTH_FORGOT_URL;
        payload = { whatsapp: String(form.whatsapp?.value || '').trim() };
      } else if (mode === 'reset') {
        url = window.STOREFRONT_AUTH_RESET_URL;
        payload = {
          whatsapp: String(form.whatsapp?.value || '').trim(),
          token: String(form.reset_code?.value || '').trim(),
          password: String(form.new_password?.value || ''),
        };
      } else {
        payload = {
          whatsapp: String(form.whatsapp?.value || '').trim(),
          password: String(form.password?.value || ''),
        };
      }

      const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.STOREFRONT_CSRF, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(payload),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        setAuthMessage(body.message || 'Nao foi possivel completar a acao.', 'error');
        return;
      }

      if (mode === 'forgot') {
        setAuthMessage(body.message || 'Codigo enviado. Verifique o WhatsApp.', 'ok');
        setTimeout(() => setAuthMode('reset'), 800);
        return;
      }
      if (mode === 'reset') {
        setAuthMessage('Senha redefinida com sucesso. Faca login novamente.', 'ok');
        setTimeout(() => setAuthMode('login'), 800);
        return;
      }

      if (body.customer) {
        window.storefrontCurrentCustomer = body.customer;
        updateAuthButton();
        ensureGuestContactSection();
        closeAuthModal();
        showToast('✅ Sessao iniciada');
      }
    } catch (_error) {
      setAuthMessage('Erro de conexao. Tente novamente.', 'error');
    } finally {
      if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = original; }
    }
  };

  const doStorefrontLogout = async () => {
    try {
      await fetch(window.STOREFRONT_AUTH_LOGOUT_URL, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.STOREFRONT_CSRF },
      });
    } catch (_e) { /* ignore */ }
    window.storefrontCurrentCustomer = null;
    updateAuthButton();
    ensureGuestContactSection();
    showToast('👋 Sessao encerrada');
  };
  window.doStorefrontLogout = doStorefrontLogout;

  const closeMyOrdersModal = () => {
    const modal = document.getElementById('myOrdersModal');
    if (modal) modal.style.display = 'none';
  };

  const renderMyOrders = (orders, errorMsg = '') => {
    const target = document.getElementById('myOrdersResult');
    if (!target) return;

    if (errorMsg) {
      target.innerHTML = `<div style="font:600 12px/1.4 sans-serif;color:#b91c1c;background:#fee2e2;border-radius:10px;padding:10px;">${escapeHtml(errorMsg)}</div>`;
      return;
    }

    const list = Array.isArray(orders) ? orders : [];
    if (!list.length) {
      target.innerHTML = '<div style="font:500 12px/1.4 sans-serif;color:#6b7280;">Nenhum pedido encontrado.</div>';
      return;
    }

    target.innerHTML = list.map((order) => `<div style="border:1px solid #e5e7eb;border-radius:10px;padding:10px;"><div style="font:700 12px/1.2 sans-serif;color:#111827;">#${Number(order.order_number || 0)} · ${escapeHtml(order.status_label || order.status || 'Em andamento')}</div><div style="font:500 12px/1.4 sans-serif;color:#6b7280;margin-top:3px;">${money(order.total || 0)} · ${escapeHtml(order.time || '')}</div></div>`).join('');
  };

  async function openMyOrdersModal() {
    const modal = document.getElementById('myOrdersModal');
    if (modal) modal.style.display = 'flex';
    renderMyOrders([], 'Carregando...');

    try {
      const response = await fetch(window.STOREFRONT_MY_ORDERS_URL, {
        method: 'GET',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.STOREFRONT_CSRF },
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        renderMyOrders([], body.message || 'Nao foi possivel carregar seus pedidos.');
        return;
      }
      renderMyOrders(body.orders || []);
    } catch (_error) {
      renderMyOrders([], 'Erro de conexao ao consultar pedidos.');
    }
  }

  document.title = `${restaurant.name || 'Loja'} — DeliveryOS`;
  setText('.banner-name', restaurant.name || 'Meu Restaurante');
  const searchInput = document.querySelector('.topbar-search input');
  if (searchInput) searchInput.placeholder = `Buscar na ${restaurant.name || 'loja'}...`;
  const logo = document.querySelector('.topbar-logo');
  if (logo) logo.setAttribute('href', '/');

  const bannerChips = document.querySelectorAll('.banner-chip');
  if (bannerChips[1]) bannerChips[1].textContent = `🕐 ${Math.max(10, Number(delivery.avg_time_min || 45) - 10)}–${Number(delivery.avg_time_min || 45)} min`;
  if (bannerChips[2]) bannerChips[2].textContent = `📍 raio ${Number(delivery.radius_km || 0).toFixed(1).replace('.', ',')} km`;
  if (bannerChips[3]) bannerChips[3].textContent = Number(delivery.free_over || 0) > 0
    ? `🛵 Taxa ${money(delivery.fee)} · Grátis acima ${money(delivery.free_over)}`
    : `🛵 Taxa ${money(delivery.fee)}`;

  const infoChips = document.querySelectorAll('.info-bar .info-chip');
  if (infoChips[0]) infoChips[0].innerHTML = `<span class="ic">📦</span> Pedido mín: ${money(delivery.min_order || 0)}`;
  if (infoChips[1]) infoChips[1].innerHTML = `<span class="ic">🕐</span> Fecha ${availability.close_time || '--:--'}`;
  if (infoChips[2]) infoChips[2].style.display = 'none';

  const openBadge = document.querySelector('.open-badge');
  if (openBadge) {
    if (availability.is_open) {
      openBadge.innerHTML = '<div class="open-dot"></div> Aberto agora';
    } else {
      openBadge.style.background = 'var(--red-l)';
      openBadge.style.color = 'var(--red)';
      openBadge.innerHTML = '<div class="open-dot" style="background:var(--red)"></div> Fechado agora';
    }
  }

  const main = document.querySelector('.store-main');
  const catNav = main ? main.querySelector('.cat-nav') : null;
  if (!main || !catNav) return;

  const sections = [{ id: 'destaques', name: 'Destaques', icon: '🔥', products: featured }].concat(categories);
  catNav.innerHTML = sections
    .filter((s) => Array.isArray(s.products) && s.products.length > 0)
    .map((s, i) => `<button class="cat-btn ${i === 0 ? 'active' : ''}" onclick="filterSection(this,'${s.id}')">${s.icon || '🍽️'} ${escapeHtml(s.name)}</button>`)
    .join('');

  Array.from(main.querySelectorAll('[id^="sec-"]')).forEach((node) => node.remove());

  const productsById = {};
  sections.forEach((s) => {
    (s.products || []).forEach((p) => { productsById[String(p.id)] = p; });
  });

  const cardHtml = (p) => {
    const soldOut = !!p.manage_stock && Number(p.stock_qty || 0) <= 0;
    const oldHtml = Number(p.old_price || 0) > Number(p.price || 0) ? `<div class="prod-old">${money(p.old_price)}</div>` : '';
    return `<div class="prod-card ${soldOut ? 'sold-out' : ''}" data-id="${Number(p.id)}"><div class="prod-img" style="background:linear-gradient(135deg,#fff4f0,#ffe8df)"><div style="font-size:64px">${escapeHtml(p.emoji || '🍽️')}</div></div><div class="prod-body"><div class="prod-name">${escapeHtml(p.name)}</div><div class="prod-desc">${escapeHtml(p.description || 'Sem descrição')}</div><div class="prod-footer"><div class="prod-price-wrap">${oldHtml}<div class="prod-price">${money(p.price)}</div></div><button class="add-btn" ${soldOut ? 'disabled style="opacity:.4;cursor:not-allowed"' : ''}>+</button></div></div></div>`;
  };

  sections.filter((s) => Array.isArray(s.products) && s.products.length > 0).forEach((s) => {
    const block = document.createElement('div');
    block.id = `sec-${s.id}`;
    block.innerHTML = `<div class="sec-title">${s.icon || '🍽️'} ${escapeHtml(s.name)} <span class="sec-count">${s.products.length}</span></div><div class="products-grid">${s.products.map(cardHtml).join('')}</div>`;
    main.appendChild(block);
  });

  const couponMap = coupons.reduce((acc, c) => {
    if (!c || !c.code) return acc;
    const code = String(c.code).toUpperCase();
    acc[code] = {
      code,
      title: String(c.title || ''),
      kind: String(c.kind || 'percent'),
      discount_percent: Number(c.discount_percent || 0),
    };
    return acc;
  }, {});

  const promoStrip = document.querySelector('.promo-strip');
  if (promoStrip) {
    const featuredCoupon = coupons.length ? coupons[0] : null;
    if (!featuredCoupon || !featuredCoupon.code) {
      promoStrip.style.display = 'none';
    } else {
      const normalized = {
        code: String(featuredCoupon.code).toUpperCase(),
        title: String(featuredCoupon.title || 'Cupom disponível'),
        kind: String(featuredCoupon.kind || 'percent'),
        discount_percent: Number(featuredCoupon.discount_percent || 0),
      };
      const titleEl = promoStrip.querySelector('.promo-strip-title');
      const subEl = promoStrip.querySelector('.promo-strip-sub');
      const codeEl = promoStrip.querySelector('.promo-strip-code');
      if (titleEl) titleEl.textContent = normalized.kind === 'free_shipping' ? 'Frete gratis no seu pedido!' : `${normalized.discount_percent}% OFF no seu pedido!`;
      if (subEl) subEl.textContent = normalized.title || 'Use o cupom na hora de fechar o pedido';
      if (codeEl) codeEl.textContent = normalized.code;
      promoStrip.onclick = (event) => {
        event.preventDefault();
        window.coupon = normalized;
        const input = document.getElementById('couponInput');
        if (input) input.value = normalized.code;
        const row = document.getElementById('couponRow');
        const applied = document.getElementById('couponApplied');
        if (row) row.style.display = 'none';
        if (applied) applied.style.display = 'flex';
        setText('#couponAppliedText', couponApplyLabel(normalized));
        renderCart();
        showToast('🎟️ Cupom aplicado');
      };
    }
  }

  window.cart = [];
  window.coupon = null;
  window.checkoutDeliveryType = 'delivery';
  let trackingOrderNumber = null;
  let trackingCustomerName = '';
  let trackingUrl = '';
  let trackingTimer = null;
  const successSubEl = document.querySelector('#successScreen .success-sub');
  const successNoteEl = (() => {
    const nodes = Array.from(document.querySelectorAll('#successScreen div'));
    return nodes.find((node) => String(node.textContent || '').includes('Você receberá')) || null;
  })();
  const trackingLinkEl = (() => {
    const root = document.getElementById('successScreen');
    if (!root) return null;
    const el = document.createElement('a');
    el.style.display = 'none';
    el.style.marginTop = '8px';
    el.style.color = 'var(--green)';
    el.style.fontWeight = '700';
    el.target = '_blank';
    el.rel = 'noopener';
    el.textContent = 'Acompanhar entrega ao vivo';
    root.appendChild(el);
    return el;
  })();

  // Cria/atualiza bloco de pagamento no successScreen (PIX QR / Stripe / Mercado Pago)
  let paymentBlockEl = null;
  let paymentPollTimer = null;
  const ensurePaymentBlock = () => {
    if (paymentBlockEl) return paymentBlockEl;
    const root = document.getElementById('successScreen');
    if (!root) return null;
    const el = document.createElement('div');
    el.className = 'pay-block';
    el.style.cssText = 'margin-top:18px; padding:16px; border:1px solid rgba(255,177,66,.35); background:rgba(255,177,66,.06); border-radius:14px; text-align:left;';
    root.appendChild(el);
    paymentBlockEl = el;
    return el;
  };

  const stopPaymentPoll = () => {
    if (paymentPollTimer) { clearInterval(paymentPollTimer); paymentPollTimer = null; }
  };

  const renderPaymentBlock = (payment, total) => {
    stopPaymentPoll();
    if (!payment || !payment.method) {
      // Sem intent (ex.: dinheiro na entrega) — não renderiza card
      if (paymentBlockEl) paymentBlockEl.style.display = 'none';
      return;
    }
    const el = ensurePaymentBlock();
    if (!el) return;
    el.style.display = 'block';

    const method = String(payment.method || '').toLowerCase();
    const status = String(payment.status || 'pending').toLowerCase();
    const provider = String(payment.provider || '').toLowerCase();
    const totalTxt = money(total || 0);

    // Já pago (pouco provável neste ponto, mas trata)
    if (status === 'paid' || status === 'approved') {
      el.innerHTML = `
        <div style="font-weight:800; color:var(--green); font-size:16px; margin-bottom:6px;">✅ Pagamento confirmado</div>
        <div style="color:var(--t2); font-size:13px;">Recebemos ${totalTxt}. Seu pedido já está em preparo.</div>`;
      return;
    }

    // Cartão via Card Payment Brick do MP → formulário EMBUTIDO na loja (sem redirect)
    if (payment.brick && payment.brick.provider === 'mercadopago') {
      renderMpCardBrick(el, payment.brick, total);
      return;
    }

    // Cartão via redirect legado (fallback: apenas se ainda tiver checkout_url)
    if (payment.checkout_url) {
      const providerLabel = provider === 'stripe' ? 'Stripe' : (provider === 'mercadopago' || provider === 'mercado_pago' ? 'Mercado Pago' : 'gateway');
      el.innerHTML = `
        <div style="font-weight:800; font-size:16px; margin-bottom:6px;">💳 Finalize o pagamento</div>
        <div style="color:var(--t2); font-size:13px; margin-bottom:12px;">Total: <strong style="color:var(--t1);">${totalTxt}</strong> · via ${providerLabel}</div>
        <a href="${payment.checkout_url}" target="_blank" rel="noopener"
           style="display:inline-block; background:var(--orange); color:#fff; padding:12px 20px; border-radius:10px; text-decoration:none; font-weight:700; font-size:14px;">
          Pagar agora →
        </a>
        <div id="pay-status-msg" style="margin-top:10px; font-size:12px; color:var(--t2);">Aguardando confirmação do pagamento...</div>`;
      startPaymentPoll();
      return;
    }

    // PIX (QR code ou copia-e-cola)
    if (method === 'pix' || method === 'pix_manual' || payment.qr_code || payment.qr_code_image) {
      const qrImg = payment.qr_code_image
        ? `<img src="${payment.qr_code_image}" alt="QR Code PIX" style="width:220px; height:220px; background:#fff; padding:8px; border-radius:12px; display:block; margin:12px auto;" />`
        : (payment.qr_code
            ? `<div style="width:220px; height:220px; margin:12px auto; padding:8px; background:#fff; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#333; font-size:11px; text-align:center;">Use o código Pix abaixo para pagar</div>`
            : '');
      const pixCode = payment.qr_code || '';
      const pixInputHtml = pixCode ? `
        <div style="margin-top:12px;">
          <div style="font-size:12px; color:var(--t2); margin-bottom:6px;">Pix copia-e-cola:</div>
          <div style="display:flex; gap:8px;">
            <input id="pay-pix-code" type="text" readonly value="${escapeAttr(pixCode)}"
              style="flex:1; padding:10px; border-radius:8px; border:1px solid var(--border); background:var(--panel); color:var(--t1); font-family:monospace; font-size:11px;" />
            <button type="button" onclick="copyPixCode()"
              style="background:var(--green); color:#fff; border:none; padding:10px 14px; border-radius:8px; font-weight:700; cursor:pointer;">Copiar</button>
          </div>
        </div>` : '';
      const expiresHtml = payment.expires_at
        ? `<div style="margin-top:10px; font-size:11px; color:var(--t2); text-align:center;">Expira em ${new Date(String(payment.expires_at).replace(' ', 'T')).toLocaleString('pt-BR')}</div>`
        : '';
      el.innerHTML = `
        <div style="font-weight:800; font-size:16px; margin-bottom:4px; text-align:center;">Pague com Pix</div>
        <div style="color:var(--t2); font-size:13px; margin-bottom:8px; text-align:center;">Total: <strong style="color:var(--t1);">${totalTxt}</strong></div>
        ${qrImg}
        ${pixInputHtml}
        ${expiresHtml}
        <div id="pay-status-msg" style="margin-top:12px; font-size:12px; color:var(--t2); text-align:center;">Aguardando confirmação do pagamento...</div>`;
      startPaymentPoll();
      return;
    }

    // Dinheiro / outro método sem gateway
    el.innerHTML = `
      <div style="font-weight:800; font-size:15px; margin-bottom:4px;">💵 Pagamento na entrega</div>
      <div style="color:var(--t2); font-size:13px;">Total a pagar: <strong style="color:var(--t1);">${totalTxt}</strong></div>`;
  };

  const escapeAttr = (str) => String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

  window.copyPixCode = function () {
    const input = document.getElementById('pay-pix-code');
    if (!input) return;
    try {
      navigator.clipboard.writeText(input.value).then(() => showToast('📋 Código Pix copiado!'));
    } catch (_) {
      input.select(); document.execCommand('copy'); showToast('📋 Código Pix copiado!');
    }
  };

  // ── Card Payment Brick (Mercado Pago) ─────────────────────────────────────
  // Renderiza o formulário de cartão EMBUTIDO na loja. Cliente digita o cartão,
  // o SDK do MP tokeniza no browser, e enviamos SÓ o token pro nosso backend.
  let mpSdkPromise = null;
  const loadMpSdk = () => {
    if (window.MercadoPago) return Promise.resolve();
    if (mpSdkPromise) return mpSdkPromise;
    mpSdkPromise = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = 'https://sdk.mercadopago.com/js/v2';
      s.async = true;
      s.onload = () => resolve();
      s.onerror = () => reject(new Error('Falha ao carregar SDK do Mercado Pago.'));
      document.head.appendChild(s);
    });
    return mpSdkPromise;
  };

  let mpBrickController = null;

  const renderMpCardBrick = async (el, brick, total) => {
    const totalTxt = money(total || brick.amount || 0);
    el.innerHTML = `
      <div style="font-weight:800; font-size:16px; margin-bottom:4px;">💳 Pague com cartão</div>
      <div style="color:var(--t2); font-size:13px; margin-bottom:12px;">Total: <strong style="color:var(--t1);">${totalTxt}</strong> · seguro pelo Mercado Pago</div>
      <div id="mp-card-brick" style="min-height:280px;"></div>
      <div id="mp-card-msg" style="margin-top:10px; font-size:12px; color:var(--t2); text-align:center;"></div>`;

    const msgEl = document.getElementById('mp-card-msg');
    const setMsg = (txt, color) => { if (msgEl) { msgEl.textContent = txt; msgEl.style.color = color || 'var(--t2)'; } };

    try {
      await loadMpSdk();
    } catch (e) {
      setMsg('Erro ao carregar formulário do cartão. Recarregue a página.', '#dc2626');
      return;
    }

    if (!window.MercadoPago) {
      setMsg('SDK do Mercado Pago indisponível.', '#dc2626');
      return;
    }

    try {
      const mp = new window.MercadoPago(brick.public_key, { locale: 'pt-BR' });
      const bricksBuilder = mp.bricks();

      const settings = {
        initialization: {
          amount: Number(brick.amount || total || 0),
        },
        customization: {
          visual: { style: { theme: 'default' } },
          paymentMethods: { maxInstallments: 12 },
        },
        callbacks: {
          onReady: () => setMsg(''),
          onSubmit: async ({ formData }) => {
            setMsg('Processando pagamento...', 'var(--t2)');
            try {
              const csrf = window.STOREFRONT_CSRF || '';
              const payUrl = `{{ url('loja') }}/${encodeURIComponent(brick.restaurant_slug)}/pedido/${encodeURIComponent(brick.order_number)}/pagar-cartao`;
              const res = await fetch(payUrl, {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/json',
                  'Accept': 'application/json',
                  'X-CSRF-TOKEN': csrf,
                  'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                  token: formData.token,
                  payment_method_id: formData.payment_method_id,
                  installments: formData.installments,
                  issuer_id: formData.issuer_id,
                  payer_email: formData.payer?.email,
                  payer_id_type: formData.payer?.identification?.type,
                  payer_id_number: formData.payer?.identification?.number,
                }),
              });
              const data = await res.json().catch(() => ({}));
              if (!res.ok) {
                setMsg(data.message || 'Cartão recusado. Tente outro.', '#dc2626');
                return Promise.reject(data);
              }
              if (data.status === 'paid') {
                el.innerHTML = `
                  <div style="font-weight:800; color:var(--green); font-size:18px; margin-bottom:6px; text-align:center;">✅ Pagamento aprovado!</div>
                  <div style="color:var(--t2); font-size:13px; text-align:center;">Seu pedido já está em preparo.</div>`;
                stopPaymentPoll();
              } else if (data.status === 'pending') {
                setMsg('Pagamento em análise. Aguardando confirmação...', '#f59e0b');
                startPaymentPoll();
              } else {
                setMsg(`Pagamento ${data.status}. ${data.status_detail || ''}`.trim(), '#dc2626');
              }
              return Promise.resolve();
            } catch (err) {
              setMsg('Erro de comunicação. Tente novamente.', '#dc2626');
              return Promise.reject(err);
            }
          },
          onError: (err) => {
            console.warn('Brick error:', err);
            setMsg(err?.message || 'Erro no formulário.', '#dc2626');
          },
        },
      };

      // Destroi Brick anterior se houver
      if (mpBrickController) {
        try { mpBrickController.unmount(); } catch (_) {}
        mpBrickController = null;
      }
      mpBrickController = await bricksBuilder.create('cardPayment', 'mp-card-brick', settings);
    } catch (err) {
      console.error(err);
      setMsg('Não foi possível iniciar o formulário: ' + (err.message || 'erro desconhecido'), '#dc2626');
    }
  };

  const startPaymentPoll = () => {
    stopPaymentPoll();
    // Reutiliza polling do tracking (já atualiza status a cada 7s).
    // Quando o webhook confirmar, orderStatus retornará payment_status='paid'
    // e refreshTrackingStatus vai atualizar a UI naturalmente.
    paymentPollTimer = setInterval(async () => {
      try {
        if (!trackingOrderNumber) return;
        const res = await fetch(orderStatusUrl(trackingOrderNumber), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json().catch(() => ({}));
        const ps = String(data.payment_status || '').toLowerCase();
        if (ps === 'paid' || ps === 'approved') {
          const el = paymentBlockEl;
          if (el) {
            el.innerHTML = `
              <div style="font-weight:800; color:var(--green); font-size:16px; margin-bottom:6px; text-align:center;">✅ Pagamento confirmado!</div>
              <div style="color:var(--t2); font-size:13px; text-align:center;">Seu pedido já está em preparo.</div>`;
          }
          stopPaymentPoll();
        }
      } catch (_) { /* silencioso */ }
    }, 5000);
  };

  const stopTrackingPoll = () => {
    if (trackingTimer) {
      clearInterval(trackingTimer);
      trackingTimer = null;
    }
  };

  const orderStatusUrl = (orderNumber) => window.STOREFRONT_ORDER_STATUS_URL.replace('__ORDER__', encodeURIComponent(String(orderNumber || '')));

  const applyTrackingStep = (status) => {
    const steps = Array.from(document.querySelectorAll('.track-steps .track-step'));
    if (steps.length < 4) return;

    const flow = ['novo', 'preparo', 'saiu', 'entregue'];
    const idx = Math.max(0, flow.indexOf(String(status || 'novo')));

    steps.forEach((step, i) => {
      step.classList.remove('done', 'active');
      if (i < idx) {
        step.classList.add('done');
      } else if (i === idx) {
        step.classList.add('active');
      }
    });
  };

  const applyTrackingCopy = (status) => {
    const key = String(status || 'novo');
    const subMap = {
      novo: 'Seu pedido foi recebido e aguardando confirmação do restaurante.',
      preparo: 'Seu pedido foi confirmado e está em preparo agora.',
      saiu: 'Seu pedido saiu para entrega. Já está a caminho.',
      entregue: 'Pedido finalizado como entregue. Bom apetite! 🎉',
    };

    const noteMap = {
      novo: 'Acompanhe esta tela. O status muda quando o restaurante confirmar.',
      preparo: 'Estamos atualizando em tempo real conforme o restaurante avança o pedido.',
      saiu: 'Fique atento(a): seu pedido está em rota de entrega.',
      entregue: 'Se precisar de ajuda com este pedido, entre em contato com a loja.',
    };

    if (successSubEl) successSubEl.textContent = subMap[key] || subMap.novo;
    if (successNoteEl) successNoteEl.textContent = noteMap[key] || noteMap.novo;
    if (trackingLinkEl) {
      const show = !!trackingUrl && key === 'saiu';
      trackingLinkEl.style.display = show ? 'inline-block' : 'none';
      if (show) trackingLinkEl.href = trackingUrl;
    }
  };

  const refreshTrackingStatus = async () => {
    if (!trackingOrderNumber) return;
    try {
      const query = trackingCustomerName ? `?customer_name=${encodeURIComponent(trackingCustomerName)}` : '';
      const response = await fetch(`${orderStatusUrl(trackingOrderNumber)}${query}`, {
        method: 'GET',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.STOREFRONT_CSRF },
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) return;

      if (body.tracking_url) {
        trackingUrl = String(body.tracking_url || '');
      }

      applyTrackingStep(body.status || 'novo');
      applyTrackingCopy(body.status || 'novo');
      if ((body.status || '') === 'entregue') {
        stopTrackingPoll();
      }
    } catch (_error) {
      // noop
    }
  };

  const normalizeCart = () => {
    const merged = new Map();
    (Array.isArray(window.cart) ? window.cart : []).forEach((item) => {
      if (!item) return;
      const key = `${Number(item.product_id || 0)}|${String(item.extras || '')}`;
      if (!merged.has(key)) {
        merged.set(key, { product_id: Number(item.product_id || 0), name: String(item.name || 'Item'), emoji: String(item.emoji || '🍽️'), price: Number(item.price || 0), qty: 0, extras: String(item.extras || '') });
      }
      const row = merged.get(key);
      row.qty += Number(item.qty || 0);
      merged.set(key, row);
    });
    window.cart = Array.from(merged.values()).filter((x) => x.qty > 0 && x.price > 0 && x.product_id > 0);
  };

  const calcTotals = () => {
    normalizeCart();
    const count = window.cart.reduce((s, i) => s + i.qty, 0);
    if (count <= 0) {
      return { subtotal: 0, deliveryFee: 0, discount: 0, total: 0, count: 0 };
    }

    const subtotal = window.cart.reduce((s, i) => s + i.price * i.qty, 0);
    const baseDeliveryFee = window.checkoutDeliveryType === 'pickup' ? 0 : ((Number(delivery.free_over || 0) > 0 && subtotal >= Number(delivery.free_over || 0)) ? 0 : Number(delivery.fee || 0));
    const deliveryFee = window.coupon && window.coupon.kind === 'free_shipping' && window.checkoutDeliveryType !== 'pickup' ? 0 : baseDeliveryFee;
    const discount = window.coupon && window.coupon.kind !== 'free_shipping' ? subtotal * Number(window.coupon.discount_percent || 0) / 100 : 0;
    const total = subtotal + deliveryFee - discount;
    return { subtotal, deliveryFee, baseDeliveryFee, discount, total, count };
  };

  const renderCart = () => {
    const t = calcTotals();
    const cartBody = document.getElementById('cartBody');
    const cartFooter = document.getElementById('cartFooter');
    const mobileCart = document.getElementById('mobileCart');
    const checkoutBtn = document.getElementById('checkoutBtn');
    setText('#cartCount', String(t.count));
    setText('#mobileCartCount', String(t.count));
    setText('#mobileCartTotal', money(t.total));
    setText('#pbSubtotal', money(t.subtotal));
    setText('#pbTotal', money(t.total));
    const feeLabel = document.querySelector('#priceBreakdown .pb-row:nth-child(2) span:last-child');
    if (feeLabel) feeLabel.textContent = money(t.deliveryFee);

    if (t.count <= 0) {
      if (cartBody) {
        cartBody.innerHTML = '<div class="cart-empty" id="cartEmpty"><div class="ce-icon">🛒</div><div class="ce-title">Seu carrinho está vazio</div><div>Adicione itens para começar seu pedido</div></div>';
      }
      if (cartFooter) cartFooter.style.display = 'block';
      if (mobileCart) mobileCart.style.display = 'none';
      if (checkoutBtn) {
        checkoutBtn.disabled = true;
        checkoutBtn.style.opacity = '0.55';
        checkoutBtn.style.cursor = 'not-allowed';
        checkoutBtn.textContent = 'Adicione itens para pedir';
      }
      return;
    }

    if (cartFooter) cartFooter.style.display = 'block';
    if (mobileCart) mobileCart.style.display = 'block';
    if (checkoutBtn) {
      checkoutBtn.disabled = false;
      checkoutBtn.style.opacity = '';
      checkoutBtn.style.cursor = '';
      checkoutBtn.textContent = 'Fechar pedido →';
    }

    if (cartBody) {
      cartBody.innerHTML = window.cart.map((item, idx) => `<div class="cart-item"><div class="ci-emoji">${item.emoji}</div><div class="ci-info"><div class="ci-name">${escapeHtml(item.name)}</div>${item.extras ? `<div class="ci-extras">${escapeHtml(item.extras)}</div>` : ''}<div class="ci-bottom"><div class="ci-price">${money(item.price)}</div><div class="ci-qty"><button class="ci-qty-btn" onclick="cartQty(${idx},-1)">−</button><div class="ci-qty-num">${item.qty}</div><button class="ci-qty-btn" onclick="cartQty(${idx},1)">+</button></div></div></div></div>`).join('');
    }

    const discountRow = document.getElementById('pbDiscountRow');
    if (window.coupon && discountRow && (t.discount > 0 || window.coupon.kind === 'free_shipping')) {
      discountRow.style.display = 'flex';
      if (window.coupon.kind === 'free_shipping') {
        setText('#pbDiscountLabel', `Cupom ${window.coupon.code}`);
        setText('#pbDiscount', `- ${money(t.baseDeliveryFee)}`);
      } else {
        setText('#pbDiscountLabel', `Cupom ${window.coupon.code}`);
        setText('#pbDiscount', `- ${money(t.discount)}`);
      }
    } else if (discountRow) {
      discountRow.style.display = 'none';
    }
  };

  window.quickAdd = function (name, emoji, price, productId) {
    const p = productsById[String(productId || 0)];
    if (p && p.manage_stock) {
      const inCart = window.cart.filter((x) => Number(x.product_id || 0) === Number(productId || 0)).reduce((s, i) => s + i.qty, 0);
      if (inCart + 1 > Number(p.stock_qty || 0)) {
        showToast('⚠️ Estoque insuficiente');
        return;
      }
    }
    window.cart.push({ product_id: Number(productId || 0), name: String(name || 'Item'), emoji: String(emoji || '🍽️'), price: Number(price || 0), qty: 1, extras: '' });
    renderCart();
    showToast(`${emoji || '🍽️'} ${name || 'Item'} adicionado!`);
  };

  window.cartQty = function (idx, delta) {
    if (!Array.isArray(window.cart) || !window.cart[idx]) return;
    const row = window.cart[idx];
    if (delta > 0) {
      const p = productsById[String(row.product_id || 0)];
      if (p && p.manage_stock) {
        const inCart = window.cart.filter((x) => Number(x.product_id || 0) === Number(row.product_id || 0)).reduce((s, i) => s + i.qty, 0);
        if (inCart + 1 > Number(p.stock_qty || 0)) {
          showToast('⚠️ Estoque insuficiente');
          return;
        }
      }
    }
    row.qty += Number(delta || 0);
    if (row.qty <= 0) window.cart.splice(idx, 1);
    renderCart();
  };

  window.filterSection = function (el, id) {
    document.querySelectorAll('.cat-btn').forEach((b) => b.classList.remove('active'));
    if (el) el.classList.add('active');
    const sec = document.getElementById('sec-' + id);
    if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  window.showToast = function (msg) {
    const wrap = document.getElementById('toastWrap');
    if (!wrap) return;
    const t = document.createElement('div');
    t.className = 'toast';
    t.textContent = msg;
    wrap.appendChild(t);
    setTimeout(() => t.remove(), 2200);
  };

  window.tryCoupon = function () {
    const code = String(document.getElementById('couponInput')?.value || '').trim().toUpperCase();
    if (!code || !Object.prototype.hasOwnProperty.call(couponMap, code)) {
      showToast('❌ Cupom inválido');
      return;
    }
    window.coupon = couponMap[code];
    const row = document.getElementById('couponRow');
    const applied = document.getElementById('couponApplied');
    if (row) row.style.display = 'none';
    if (applied) applied.style.display = 'flex';
    setText('#couponAppliedText', couponApplyLabel(window.coupon));
    renderCart();
  };

  window.removeCoupon = function () {
    window.coupon = null;
    const row = document.getElementById('couponRow');
    const applied = document.getElementById('couponApplied');
    if (row) row.style.display = 'flex';
    if (applied) applied.style.display = 'none';
    const input = document.getElementById('couponInput');
    if (input) input.value = '';
    renderCart();
  };

  window.openCheckout = function () {
    if (!Array.isArray(window.cart) || window.cart.length === 0) return;
    buildOrderSummary();
    // Se estamos em modo mesa, força o layout de dine-in agora (esconde delivery/retirada).
    if (window.checkoutDeliveryType === 'mesa' && typeof window.selectDelivery === 'function') {
      try { window.selectDelivery({ classList: { add: () => {}, remove: () => {} } }, 'mesa'); } catch (_e) {}
    }
    const modal = document.getElementById('checkoutModal');
    if (modal) modal.classList.add('open');
  };

  window.closeCheckout = function () {
    const modal = document.getElementById('checkoutModal');
    if (modal) modal.classList.remove('open');
    stopTrackingPoll();
  };

  window.buildOrderSummary = function () {
    const t = calcTotals();
    const target = document.getElementById('orderSummary');
    if (!target) return;
    let html = window.cart.map((item) => `<div class="os-item"><span>${item.qty}× ${escapeHtml(item.name)}</span><span>${money(item.price * item.qty)}</span></div>`).join('');
    html += `<div class="os-item"><span>Taxa de entrega</span><span>${money(t.deliveryFee)}</span></div>`;
    if (window.coupon && (t.discount > 0 || window.coupon.kind === 'free_shipping')) {
      const value = window.coupon.kind === 'free_shipping' ? t.baseDeliveryFee : t.discount;
      html += `<div class="os-item" style="color:var(--green)"><span>Desconto (${window.coupon.code})</span><span>- ${money(value)}</span></div>`;
    }
    html += `<div class="os-item total"><span>Total</span><span class="osi-val">${money(t.total)}</span></div>`;
    target.innerHTML = html;
  };

  window.selectDelivery = function (el, type) {
    document.querySelectorAll('.delivery-opt').forEach((o) => o.classList.remove('selected'));
    if (el && el.classList && typeof el.classList.add === 'function') el.classList.add('selected');
    if (type === 'mesa') {
      window.checkoutDeliveryType = 'mesa';
    } else {
      window.checkoutDeliveryType = type === 'pickup' ? 'pickup' : 'delivery';
    }
    const addrWrap = document.getElementById('addrWrap');
    if (addrWrap) addrWrap.style.display = (window.checkoutDeliveryType === 'pickup' || window.checkoutDeliveryType === 'mesa') ? 'none' : 'block';

    // Modo mesa: esconde opções de delivery/retirada e mostra chip da mesa + escolha de pagamento
    if (window.checkoutDeliveryType === 'mesa' && window.storefrontTable) {
      const dOpts = document.querySelector('.delivery-opts');
      if (dOpts && !document.getElementById('dinein-checkout-block')) {
        dOpts.style.display = 'none';
        const block = document.createElement('div');
        block.id = 'dinein-checkout-block';
        block.style.cssText = 'display:flex;flex-direction:column;gap:10px;margin-bottom:12px';
        block.innerHTML = `
          <div style="background:linear-gradient(135deg,rgba(249,115,22,.14),rgba(249,115,22,.06));border:1px solid rgba(249,115,22,.35);border-radius:12px;padding:12px 14px;display:flex;align-items:center;gap:10px">
            <span style="font-size:20px">🍽️</span>
            <div style="font-size:13px;font-weight:700;color:#c2410c">Consumo na ${window.storefrontTable.label}</div>
          </div>
          <div style="font-size:12px;font-weight:600;color:#374151">Como você quer pagar?</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px" id="dinein-timing-opts">
            <button type="button" data-timing="later" class="dinein-timing-btn" style="padding:12px;border-radius:10px;border:2px solid #f97316;background:#fff7ed;color:#c2410c;font-weight:700;cursor:pointer;font-size:13px">💳 Pagar no caixa</button>
            <button type="button" data-timing="now" class="dinein-timing-btn" style="padding:12px;border-radius:10px;border:2px solid #e5e7eb;background:#fff;color:#6b7280;font-weight:700;cursor:pointer;font-size:13px">⚡ Pagar agora</button>
          </div>
        `;
        dOpts.parentNode.insertBefore(block, dOpts);
        window.checkoutPaymentTiming = 'later';
        block.querySelectorAll('.dinein-timing-btn').forEach((b) => {
          b.addEventListener('click', (ev) => {
            const t = ev.currentTarget.dataset.timing;
            window.checkoutPaymentTiming = t;
            block.querySelectorAll('.dinein-timing-btn').forEach((btn2) => {
              const active = btn2.dataset.timing === t;
              btn2.style.borderColor = active ? '#f97316' : '#e5e7eb';
              btn2.style.background = active ? '#fff7ed' : '#fff';
              btn2.style.color = active ? '#c2410c' : '#6b7280';
            });
          });
        });
      }
    }
    renderCart();
    buildOrderSummary();
  };

  window.selectPay = function (el) {
    document.querySelectorAll('.pay-method').forEach((m) => m.classList.remove('selected'));
    if (el) el.classList.add('selected');
  };

  window.confirmOrder = async function () {
    if (authMode === 'required' && !window.storefrontCurrentCustomer) {
      showToast('🔐 Faca login para finalizar o pedido');
      openAuthModal('login');
      return;
    }
    const selected = document.querySelector('.pay-method.selected .pm-label');
    const payLabel = String(selected ? selected.textContent : '').toLowerCase();
    const pay = payLabel.includes('pix') ? 'pix' : payLabel.includes('cart') ? 'credito' : payLabel.includes('dinheiro') ? 'dinheiro' : 'vale';
    const customerName = String(document.getElementById('checkoutCustomerName')?.value || '').trim();
    const customerWhatsapp = String(document.getElementById('checkoutCustomerWhatsapp')?.value || '').trim();
    const address = String(document.querySelector('#addrWrap .addr-input')?.value || '').trim();
    if (window.checkoutDeliveryType === 'delivery' && !address) {
      showToast('⚠️ Informe o endereço');
      return;
    }
    const payload = {
      customer_name: customerName || null,
      customer_whatsapp: customerWhatsapp,
      delivery_type: window.checkoutDeliveryType,
      address,
      payment_method: pay,
      notes: '',
      coupon_code: window.coupon ? window.coupon.code : null,
      items: window.cart.map((item) => ({ product_id: item.product_id, qty: item.qty, unit_price: item.price, extras: item.extras || '' })),
    };

    // Modo mesa: injeta token do QR + escolha de pagamento (agora / colocar na conta).
    if (window.checkoutDeliveryType === 'mesa' && window.storefrontTableToken) {
      payload.table_qr_token = window.storefrontTableToken;
      payload.payment_timing = window.checkoutPaymentTiming || 'later';
      // "later" = pagar depois no caixa → força método dinheiro (não cobra online)
      if (payload.payment_timing === 'later') {
        payload.payment_method = 'dinheiro';
      }
    }

    const btn = document.querySelector('.confirm-btn');
    const oldText = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Confirmando...'; }
    try {
      const response = await fetch(window.STOREFRONT_PLACE_ORDER_URL, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.STOREFRONT_CSRF },
        body: JSON.stringify(payload),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        showToast(`⚠️ ${body.message || 'Falha ao confirmar'}`);
        return;
      }

      const orderNum = document.querySelector('.order-num-val');
      if (orderNum) orderNum.textContent = `#${body.order_number}`;
      const checkoutContent = document.getElementById('checkoutContent');
      const success = document.getElementById('successScreen');
      const title = document.getElementById('checkoutTitle');
      if (checkoutContent) checkoutContent.style.display = 'none';
      if (success) success.classList.add('show');
      if (title) title.textContent = 'Pedido confirmado!';
      renderPaymentBlock(body.payment || null, Number(body.total || 0));
      trackingOrderNumber = Number(body.order_number || 0);
      trackingCustomerName = customerName;
      trackingUrl = String(body.tracking_url || '');
      applyTrackingStep('novo');
      applyTrackingCopy('novo');
      stopTrackingPoll();
      trackingTimer = setInterval(refreshTrackingStatus, 7000);
      refreshTrackingStatus();
      window.cart = [];
      window.coupon = null;
      renderCart();
    } catch (_error) {
      showToast('⚠️ Erro ao enviar pedido');
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = oldText || 'Confirmar pedido →'; }
    }
  };

  document.addEventListener('click', function (event) {
    const add = event.target && event.target.closest ? event.target.closest('.add-btn') : null;
    if (!add) return;
    const card = add.closest('.prod-card');
    if (!card) return;
    const id = Number(card.getAttribute('data-id') || 0);
    const p = productsById[String(id)];
    if (!p) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    quickAdd(p.name, p.emoji || '🍽️', Number(p.price || 0), Number(p.id || 0));
  }, true);

  ensureGuestContactSection();
  createMyOrdersUi();
  createAuthUi();
  renderCart();
})();
</script>
HTML;

    $output = str_replace(
        ['__STOREFRONT_JSON__', '__PLACE_ORDER_URL__', '__MY_ORDERS_URL__', '__ORDER_STATUS_URL__', '__AUTH_REGISTER_URL__', '__AUTH_LOGIN_URL__', '__AUTH_LOGOUT_URL__', '__AUTH_FORGOT_URL__', '__AUTH_RESET_URL__', '__CSRF_TOKEN__'],
        [$payload, $placeOrderUrl, $myOrdersUrl, $orderStatusUrl, $authRegisterUrl, $authLoginUrl, $authLogoutUrl, $authForgotUrl, $authResetUrl, $csrfToken],
        $script
    );

    echo str_contains($templateHtml, '</body>')
        ? str_replace('</body>', $output.'</body>', $templateHtml)
        : $templateHtml.$output;
@endphp
