@php
  $basePath = rtrim(request()->getBaseUrl(), '/');
  $loginUrl = ($basePath ?: '').'/login';
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Comece agora · DeliveryOS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --orange: #FF5500; --orange-2: #FF7A2E; --orange-dim: rgba(255,85,0,.10);
  --ink: #0F172A; --ink-2: #334155; --ink-3: #64748B;
  --card: #FFFFFF; --bg: #FAFAF8; --border: rgba(15,23,42,.08); --border-2: rgba(15,23,42,.14);
  --green: #059669; --red: #DC2626;
  --shadow-md: 0 10px 30px rgba(15,23,42,.08);
  --shadow-lg: 0 24px 60px rgba(15,23,42,.12);
  --shadow-orange: 0 12px 32px rgba(255,85,0,.24);
}
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  background: var(--bg);
  color: var(--ink);
  min-height: 100vh;
  padding: 40px 20px;
  position: relative;
  overflow-x: hidden;
}
body::before {
  content: ''; position: fixed; inset: 0; z-index: -1; pointer-events: none;
  background:
    radial-gradient(circle at 15% 10%, rgba(255,85,0,.10), transparent 50%),
    radial-gradient(circle at 90% 90%, rgba(255,201,77,.10), transparent 55%);
}
.wrap {
  max-width: 1080px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1fr 1.3fr;
  gap: 40px;
  align-items: start;
}
.brand {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 28px;
  letter-spacing: -.02em;
  margin-bottom: 30px;
}
.brand em { color: var(--orange); font-style: normal; }
.left { padding-top: 20px; }
.badge {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 6px 14px; border-radius: 999px;
  background: var(--orange-dim); color: var(--orange);
  font-size: 12px; font-weight: 700; letter-spacing: .06em;
  text-transform: uppercase; margin-bottom: 20px;
}
h1 {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 42px; line-height: 1.05; letter-spacing: -.03em;
  margin-bottom: 20px;
}
.sub { font-size: 16px; color: var(--ink-2); line-height: 1.6; margin-bottom: 32px; }
.bullets { display: flex; flex-direction: column; gap: 14px; }
.bullet {
  display: flex; align-items: flex-start; gap: 12px;
  padding: 14px 16px;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 12px;
  font-size: 14px;
  box-shadow: var(--shadow-md);
}
.bullet .icon {
  width: 34px; height: 34px; border-radius: 10px;
  background: linear-gradient(135deg, var(--orange), var(--orange-2));
  color: #fff; display: inline-flex; align-items: center; justify-content: center;
  font-size: 16px; flex-shrink: 0;
}
.bullet .txt strong { display: block; font-weight: 700; color: var(--ink); margin-bottom: 2px; }
.bullet .txt span { color: var(--ink-3); font-size: 13px; }

.card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 32px;
  box-shadow: var(--shadow-lg);
}
.card-h { margin-bottom: 24px; }
.card-h h2 {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 24px; letter-spacing: -.02em; margin-bottom: 6px;
}
.card-h p { color: var(--ink-3); font-size: 14px; }

.section-label {
  font-size: 11px; font-weight: 700; letter-spacing: .1em;
  color: var(--ink-3); text-transform: uppercase;
  margin: 24px 0 12px; padding-bottom: 6px;
  border-bottom: 1px dashed var(--border-2);
}
.section-label:first-of-type { margin-top: 0; }

.field { margin-bottom: 14px; }
.field label {
  display: block; font-size: 13px; font-weight: 600;
  margin-bottom: 6px; color: var(--ink-2);
}
.field .hint { font-size: 11px; color: var(--ink-3); margin-top: 4px; }
input[type="text"], input[type="email"], input[type="password"], input[type="tel"], select {
  width: 100%; padding: 12px 14px; border-radius: 10px;
  background: #fff; border: 1px solid var(--border-2);
  color: var(--ink); font-size: 14px; font-family: inherit;
  transition: border-color .15s, box-shadow .15s;
}
input:focus, select:focus {
  outline: none; border-color: var(--orange);
  box-shadow: 0 0 0 4px rgba(255,85,0,.12);
}

.row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

.slug-input {
  display: flex; align-items: center;
  background: #fff; border: 1px solid var(--border-2);
  border-radius: 10px; padding: 0 0 0 14px;
  overflow: hidden;
  transition: border-color .15s, box-shadow .15s;
}
.slug-input:focus-within {
  border-color: var(--orange);
  box-shadow: 0 0 0 4px rgba(255,85,0,.12);
}
.slug-input .prefix {
  color: var(--ink-3); font-size: 13px; font-family: 'SFMono-Regular', ui-monospace, monospace; white-space: nowrap;
}
.slug-input input {
  border: 0 !important; box-shadow: none !important;
  font-family: 'SFMono-Regular', ui-monospace, monospace;
  padding: 12px 14px !important;
}

.check {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 12px; border-radius: 10px;
  background: var(--orange-dim);
  margin: 8px 0 20px;
  font-size: 12px; color: var(--ink-2);
}
.check input { margin-top: 2px; flex-shrink: 0; }
.check a { color: var(--orange); font-weight: 600; text-decoration: none; }

.btn-submit {
  width: 100%;
  padding: 14px; border-radius: 12px; border: 0;
  background: var(--orange); color: #fff;
  font-family: inherit; font-weight: 700; font-size: 15px;
  cursor: pointer;
  box-shadow: var(--shadow-orange);
  transition: transform .15s, background .15s;
  display: flex; align-items: center; justify-content: center; gap: 10px;
}
.btn-submit:hover { background: var(--orange-2); transform: translateY(-1px); }
.btn-submit:disabled { opacity: .6; cursor: not-allowed; }

.error-list {
  background: rgba(220,38,38,.08); color: var(--red);
  border: 1px solid rgba(220,38,38,.2);
  padding: 12px 14px; border-radius: 10px;
  font-size: 13px; margin-bottom: 20px;
}
.error-list ul { margin-left: 18px; }

.foot {
  text-align: center; margin-top: 20px;
  font-size: 13px; color: var(--ink-3);
}
.foot a { color: var(--orange); font-weight: 600; text-decoration: none; }

@media (max-width: 900px) {
  .wrap { grid-template-columns: 1fr; gap: 24px; }
  .left { padding-top: 0; }
  h1 { font-size: 32px; }
  .card { padding: 24px; }
}
@media (max-width: 540px) {
  body { padding: 20px 12px; }
  .row2 { grid-template-columns: 1fr; }
  h1 { font-size: 28px; }
}
</style>
</head>
<body>

<div class="wrap">
  {{-- COLUNA ESQUERDA — pitch --}}
  <div class="left">
    <div class="brand">Delivery<em>OS</em></div>
    <div class="badge">🎁 {{ $trialDays }} dias grátis</div>
    <h1>Comece a receber pedidos hoje mesmo.</h1>
    <p class="sub">Cardápio online, pedidos organizados, gestão de entregas e emissão de nota. Tudo em um só lugar por R$ {{ number_format($price, 2, ',', '.') }}/mês. Sem fidelidade.</p>

    <div class="bullets">
      <div class="bullet">
        <div class="icon">⚡</div>
        <div class="txt"><strong>Loja no ar em 2 minutos</strong><span>Cadastre agora e comece a vender.</span></div>
      </div>
      <div class="bullet">
        <div class="icon">🎁</div>
        <div class="txt"><strong>{{ $trialDays }} dias grátis, sem cartão</strong><span>Teste tudo antes de pagar.</span></div>
      </div>
      <div class="bullet">
        <div class="icon">💰</div>
        <div class="txt"><strong>R$ {{ number_format($price, 2, ',', '.') }}/mês, para sempre</strong><span>Preço fixo, sem taxa por pedido, sem surpresa.</span></div>
      </div>
      <div class="bullet">
        <div class="icon">🚫</div>
        <div class="txt"><strong>Cancele quando quiser</strong><span>Sem multa, sem fidelidade.</span></div>
      </div>
    </div>
  </div>

  {{-- COLUNA DIREITA — form --}}
  <form method="POST" action="{{ route('onboarding.store') }}" class="card">
    @csrf
    <div class="card-h">
      <h2>Crie sua conta</h2>
      <p>Preencha os dados para começar seu período grátis.</p>
    </div>

    @if ($errors->any())
      <div class="error-list">
        <ul>
          @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
      </div>
    @endif

    <div class="section-label">Sobre você</div>
    <div class="field">
      <label for="owner_name">Seu nome</label>
      <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required maxlength="255">
    </div>
    <div class="row2">
      <div class="field">
        <label for="owner_email">Seu e-mail</label>
        <input type="email" id="owner_email" name="owner_email" value="{{ old('owner_email') }}" required maxlength="255">
      </div>
      <div class="field">
        <label for="owner_whatsapp">WhatsApp</label>
        <input type="tel" id="owner_whatsapp" name="owner_whatsapp" value="{{ old('owner_whatsapp') }}" required maxlength="15" placeholder="(11)99999-9999" inputmode="numeric" autocomplete="tel">
      </div>
    </div>
    <div class="field">
      <label for="owner_password">Senha</label>
      <input type="password" id="owner_password" name="owner_password" required minlength="8" autocomplete="new-password">
      <div class="hint">Mínimo 8 caracteres.</div>
    </div>

    <div class="section-label">Sua loja</div>
    <div class="row2">
      <div class="field">
        <label for="restaurant_name">Nome do restaurante</label>
        <input type="text" id="restaurant_name" name="restaurant_name" value="{{ old('restaurant_name') }}" required maxlength="255">
      </div>
      <div class="field">
        <label for="category">Categoria</label>
        <input type="text" id="category" name="category" value="{{ old('category', 'Pizza') }}" placeholder="Pizza, Hambúrguer…" maxlength="80">
      </div>
    </div>
    <div class="field">
      <label for="restaurant_slug">Link da sua loja</label>
      <div class="slug-input">
        <span class="prefix">contratadoaki.com.br/</span>
        <input type="text" id="restaurant_slug" name="restaurant_slug" value="{{ old('restaurant_slug') }}" required maxlength="80" pattern="[a-z0-9\-]+" placeholder="minha-pizzaria">
      </div>
      <div class="hint">Só letras minúsculas, números e hífen. Ex: <strong>pizzaria-do-jose</strong></div>
    </div>

    <div class="row2">
      <div class="field">
        <label for="person_type">Tipo de cadastro</label>
        <select id="person_type" name="person_type" required>
          <option value="cnpj" {{ old('person_type', 'cnpj') === 'cnpj' ? 'selected' : '' }}>Empresa / MEI (CNPJ)</option>
          <option value="cpf" {{ old('person_type') === 'cpf' ? 'selected' : '' }}>Pessoa Física (CPF)</option>
        </select>
      </div>
      <div class="field">
        <label for="document_number" id="document_number_label">CNPJ</label>
        <input type="text" id="document_number" name="document_number" value="{{ old('document_number') }}" required maxlength="20" placeholder="00.000.000/0000-00" inputmode="numeric">
        <div class="hint" id="document_number_hint">Emissão de nota fiscal (NFC-e) exige CNPJ. MEI serve.</div>
      </div>
    </div>

    <label class="check">
      <input type="checkbox" name="accept_terms" value="1" required>
      <span>Li e aceito os <a href="#" target="_blank">Termos de Uso</a> e a <a href="#" target="_blank">Política de Privacidade</a>. Autorizo iniciar o período grátis de {{ $trialDays }} dias.</span>
    </label>

    <button type="submit" class="btn-submit">
      🎁 Começar meu teste grátis de {{ $trialDays }} dias
    </button>

    <div class="foot">
      Já tem conta? <a href="{{ $loginUrl }}">Fazer login</a>
    </div>
  </form>
</div>

<script>
const BASE_URL = @json($basePath);
// Auto-sugerir slug a partir do nome do restaurante
(function() {
  const nameEl = document.getElementById('restaurant_name');
  const slugEl = document.getElementById('restaurant_slug');
  let userEdited = false;
  slugEl.addEventListener('input', () => { userEdited = true; });

  function slugify(s) {
    return s.toString().toLowerCase()
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s-]/g, '')
      .trim().replace(/\s+/g, '-').replace(/-+/g, '-');
  }

  let timer;
  nameEl.addEventListener('input', () => {
    if (userEdited) return;
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const name = nameEl.value.trim();
      if (name.length < 2) return;
      try {
        const res = await fetch(BASE_URL + '/onboarding/slug?name=' + encodeURIComponent(name));
        const data = await res.json();
        if (data.slug && !userEdited) slugEl.value = data.slug;
      } catch (e) {
        slugEl.value = slugify(name);
      }
    }, 300);
  });
})();

// Máscara de WhatsApp: (11)99999-9999
(function () {
  const waEl = document.getElementById('owner_whatsapp');
  if (!waEl) return;
  function formatWhatsapp(digits) {
    digits = digits.slice(0, 11);
    if (digits.length === 0) return '';
    if (digits.length <= 2) return '(' + digits;
    if (digits.length <= 7) return '(' + digits.slice(0, 2) + ')' + digits.slice(2);
    return '(' + digits.slice(0, 2) + ')' + digits.slice(2, 7) + '-' + digits.slice(7);
  }
  waEl.addEventListener('input', () => {
    const digits = waEl.value.replace(/\D+/g, '');
    waEl.value = formatWhatsapp(digits);
  });
  waEl.value = formatWhatsapp((waEl.value || '').replace(/\D+/g, ''));
})();

// Alterna entre CPF e CNPJ: ajusta label, placeholder, máscara e maxlength.
(function () {
  const typeEl = document.getElementById('person_type');
  const docEl = document.getElementById('document_number');
  const labelEl = document.getElementById('document_number_label');
  const hintEl = document.getElementById('document_number_hint');
  if (!typeEl || !docEl) return;

  function formatCnpj(digits) {
    digits = digits.slice(0, 14);
    return digits
      .replace(/^(\d{2})(\d)/, '$1.$2')
      .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/\.(\d{3})(\d)/, '.$1/$2')
      .replace(/(\d{4})(\d)/, '$1-$2');
  }
  function formatCpf(digits) {
    digits = digits.slice(0, 11);
    return digits
      .replace(/^(\d{3})(\d)/, '$1.$2')
      .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
  }

  function applyType() {
    const type = typeEl.value;
    if (type === 'cpf') {
      labelEl.textContent = 'CPF';
      docEl.placeholder = '000.000.000-00';
      docEl.maxLength = 14;
      hintEl.textContent = 'Cadastro como pessoa física. Emissão de NFC-e não estará disponível — regularize seu MEI para emitir notas.';
    } else {
      labelEl.textContent = 'CNPJ';
      docEl.placeholder = '00.000.000/0000-00';
      docEl.maxLength = 18;
      hintEl.textContent = 'Emissão de nota fiscal (NFC-e) exige CNPJ. MEI serve.';
    }
    // Reformata o valor atual conforme o novo tipo.
    const digits = (docEl.value || '').replace(/\D+/g, '');
    docEl.value = type === 'cpf' ? formatCpf(digits) : formatCnpj(digits);
  }

  docEl.addEventListener('input', () => {
    const digits = docEl.value.replace(/\D+/g, '');
    docEl.value = typeEl.value === 'cpf' ? formatCpf(digits) : formatCnpj(digits);
  });
  typeEl.addEventListener('change', applyType);
  applyType();
})();
</script>
</body>
</html>
