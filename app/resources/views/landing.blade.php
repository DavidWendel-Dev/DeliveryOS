<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DeliveryOS — Seu restaurante online hoje</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg: #FAFAF8;
  --surface: #FFFFFF;
  --ink: #0F172A;
  --ink-2: #334155;
  --ink-3: #64748B;
  --orange: #FF5500;
  --orange-2: #FF7A2E;
  --orange-dim: rgba(255,85,0,0.10);
  --yellow: #FFC94D;
  --white: #FFFFFF;
  --gray: #64748B;
  --gray-dim: #F3F4F6;
  --line: rgba(15,23,42,0.08);
  --line-2: rgba(15,23,42,0.14);
  --shadow-sm: 0 1px 2px rgba(15,23,42,0.06);
  --shadow-md: 0 8px 24px rgba(15,23,42,0.08);
  --shadow-lg: 0 24px 60px rgba(15,23,42,0.10);
  --shadow-orange: 0 12px 32px rgba(255,85,0,0.24);
  --font-body: 'Plus Jakarta Sans', sans-serif;
  --font-display: 'Bricolage Grotesque', sans-serif;
}

html { scroll-behavior: smooth; }

body {
  font-family: var(--font-body);
  background: var(--bg);
  color: var(--ink);
  overflow-x: hidden;
}

/* ── TEXTURE OVERLAY (sutil) ── */
body::before {
  content: '';
  position: fixed; inset: 0; z-index: 0;
  pointer-events: none;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.06'/%3E%3C/svg%3E");
  background-size: 220px;
  opacity: .25;
}

/* ── NAV ── */
nav {
  position: fixed; top: 0; left: 0; right: 0; z-index: 100;
  display: flex; align-items: center; justify-content: space-between;
  padding: 18px 48px;
  background: rgba(250,250,248,0.85);
  backdrop-filter: saturate(140%) blur(14px);
  -webkit-backdrop-filter: saturate(140%) blur(14px);
  border-bottom: 1px solid var(--line);
}
.logo {
  font-family: var(--font-display);
  font-size: 22px; font-weight: 800;
  color: var(--ink); text-decoration: none; letter-spacing: -.02em;
}
.logo em { color: var(--orange); font-style: normal; }
.nav-cta {
  background: var(--orange); color: var(--white);
  font-family: var(--font-body); font-size: 14px; font-weight: 600;
  padding: 10px 22px; border-radius: 100px; border: none;
  cursor: pointer; text-decoration: none;
  box-shadow: var(--shadow-orange);
  transition: transform .2s, background .2s, box-shadow .2s;
}
.nav-cta:hover { background: var(--orange-2); transform: translateY(-1px); box-shadow: 0 16px 40px rgba(255,85,0,0.32); }

/* ── HERO ── */
.hero {
  position: relative; z-index: 1;
  min-height: 100vh;
  display: flex; flex-direction: column;
  justify-content: center; align-items: flex-start;
  padding: 0 48px; padding-top: 80px; padding-bottom: 140px;
  overflow: hidden;
}

.hero-bg-glow {
  position: absolute; top: -20%; right: -10%;
  width: 780px; height: 780px; border-radius: 50%;
  background: radial-gradient(circle, rgba(255,85,0,0.14) 0%, transparent 65%);
  pointer-events: none;
  filter: blur(20px);
}
.hero-bg-glow-2 {
  position: absolute; bottom: -30%; left: -15%;
  width: 640px; height: 640px; border-radius: 50%;
  background: radial-gradient(circle, rgba(255,201,77,0.18) 0%, transparent 65%);
  pointer-events: none;
  filter: blur(20px);
}

.hero-tag {
  display: inline-flex; align-items: center; gap: 8px;
  background: var(--surface);
  border: 1px solid var(--line-2);
  color: var(--orange); font-size: 12px; font-weight: 600; letter-spacing: .08em;
  text-transform: uppercase; padding: 7px 16px; border-radius: 100px;
  margin-bottom: 32px;
  box-shadow: var(--shadow-sm);
}
.hero-tag::before { content: '●'; font-size: 8px; animation: blink 1.5s ease-in-out infinite; }
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

.hero h1 {
  font-family: var(--font-display);
  font-size: clamp(48px, 7vw, 96px);
  font-weight: 800; line-height: .95; letter-spacing: -.04em;
  max-width: 900px; margin-bottom: 32px;
  color: var(--ink);
}
.hero h1 .line-orange {
  color: transparent;
  background: linear-gradient(135deg, var(--orange), #FF8A3D);
  -webkit-background-clip: text;
  background-clip: text;
  display: block;
}
.hero h1 .line-outline {
  -webkit-text-stroke: 2px rgba(15,23,42,0.18);
  color: transparent; display: block;
}

.hero-sub {
  font-size: 19px; font-weight: 400; color: var(--ink-2);
  max-width: 520px; line-height: 1.6; margin-bottom: 48px;
}

.hero-actions { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
.btn-primary {
  background: var(--orange); color: var(--white);
  font-family: var(--font-body); font-size: 16px; font-weight: 600;
  padding: 16px 34px; border-radius: 100px; border: none;
  cursor: pointer; text-decoration: none;
  transition: transform .2s, box-shadow .2s, background .2s;
  box-shadow: var(--shadow-orange);
  display: inline-flex; align-items: center; gap: 10px;
}
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 20px 48px rgba(255,85,0,0.36); background: var(--orange-2); }
.btn-ghost {
  color: var(--ink-2); font-size: 15px; text-decoration: none; font-weight: 500;
  display: flex; align-items: center; gap: 8px; transition: color .2s;
}
.btn-ghost:hover { color: var(--orange); }

.hero-scroll {
  position: absolute; bottom: 48px; left: 48px;
  display: flex; align-items: center; gap: 12px;
  color: var(--ink-3); font-size: 12px; letter-spacing: .1em; text-transform: uppercase; font-weight: 500;
}
.scroll-line {
  width: 40px; height: 1px; background: var(--line-2);
  position: relative; overflow: hidden;
}
.scroll-line::after {
  content: ''; position: absolute; left: -100%; top: 0;
  width: 100%; height: 100%; background: var(--orange);
  animation: slide 2s ease-in-out infinite;
}
@keyframes slide { 0%{left:-100%} 100%{left:100%} }

/* ── MARQUEE ── */
.marquee-wrap {
  position: relative; z-index: 1;
  border-top: 1px solid var(--line);
  border-bottom: 1px solid var(--line);
  padding: 18px 0; overflow: hidden;
  background: linear-gradient(90deg, rgba(255,85,0,0.05), rgba(255,201,77,0.05));
}
.marquee-track {
  display: flex; gap: 0;
  animation: marquee 20s linear infinite;
  width: max-content;
}
.marquee-item {
  display: flex; align-items: center; gap: 24px;
  padding: 0 32px;
  font-size: 13px; font-weight: 600; color: var(--ink-2);
  letter-spacing: .06em; text-transform: uppercase; white-space: nowrap;
}
.marquee-item .dot { color: var(--orange); font-size: 18px; }
@keyframes marquee { from{transform:translateX(0)} to{transform:translateX(-50%)} }

/* ── SECTIONS ── */
section { position: relative; z-index: 1; }

.section-label {
  font-size: 11px; font-weight: 700; letter-spacing: .14em;
  text-transform: uppercase; color: var(--orange);
  display: flex; align-items: center; gap: 10px; margin-bottom: 20px;
}
.section-label::before { content: ''; width: 24px; height: 2px; background: var(--orange); border-radius: 2px; }

/* ── FEATURES ── */
.features {
  padding: 120px 48px;
  display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center;
  border-bottom: 1px solid var(--line);
}
.features-left .section-label { margin-bottom: 24px; }
.features-left h2 {
  font-family: var(--font-display);
  font-size: clamp(36px, 4vw, 56px); font-weight: 800; line-height: 1.05;
  letter-spacing: -.03em; margin-bottom: 20px;
  color: var(--ink);
}
.features-left p { font-size: 16px; color: var(--ink-2); line-height: 1.7; }

.features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.feat-card {
  background: var(--surface);
  border: 1px solid var(--line);
  padding: 28px;
  border-radius: 16px;
  box-shadow: var(--shadow-sm);
  transition: transform .25s, box-shadow .25s, border-color .25s;
}
.feat-card:hover {
  transform: translateY(-4px);
  border-color: rgba(255,85,0,0.24);
  box-shadow: var(--shadow-md);
}
.feat-icon {
  width: 40px; height: 40px; margin-bottom: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px;
  background: linear-gradient(135deg, var(--orange-dim), rgba(255,201,77,0.14));
  border: 1px solid rgba(255,85,0,0.14);
  border-radius: 10px;
}
.feat-title { font-size: 15px; font-weight: 700; margin-bottom: 6px; color: var(--ink); }
.feat-desc { font-size: 13px; color: var(--ink-3); line-height: 1.6; }

/* ── HOW IT WORKS ── */
.how {
  padding: 120px 48px;
  border-bottom: 1px solid var(--line);
}
.how-header { max-width: 600px; margin-bottom: 80px; }
.how-header h2 {
  font-family: var(--font-display);
  font-size: clamp(36px, 4vw, 52px); font-weight: 800;
  line-height: 1.05; letter-spacing: -.03em; margin-top: 16px;
  color: var(--ink);
}
.steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
.step {
  padding: 32px;
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 20px;
  box-shadow: var(--shadow-sm);
  transition: transform .25s, box-shadow .25s;
}
.step:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
.step-num {
  font-family: var(--font-display);
  font-size: 72px; font-weight: 800; line-height: 1;
  color: transparent;
  background: linear-gradient(135deg, var(--orange), var(--yellow));
  -webkit-background-clip: text;
  background-clip: text;
  margin-bottom: -8px;
}
.step-title { font-size: 20px; font-weight: 700; margin-bottom: 12px; color: var(--ink); }
.step-desc { font-size: 14px; color: var(--ink-2); line-height: 1.7; }
.step-tag {
  display: inline-block; margin-top: 16px;
  background: var(--orange-dim); color: var(--orange);
  font-size: 11px; font-weight: 700; padding: 5px 12px;
  border-radius: 100px; letter-spacing: .04em;
  border: 1px solid rgba(255,85,0,0.16);
}

/* ── PRICE ── */
.price-section {
  padding: 80px 48px 120px;
  border-bottom: 1px solid var(--line);
  display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center;
}
.price-left h2 {
  font-family: var(--font-display);
  font-size: clamp(36px, 4vw, 52px); font-weight: 800;
  line-height: 1.05; letter-spacing: -.03em; margin: 16px 0 20px;
  color: var(--ink);
}
.price-left p { font-size: 16px; color: var(--ink-2); line-height: 1.7; max-width: 420px; }

.price-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 28px; padding: 48px;
  position: relative; overflow: hidden;
  box-shadow: var(--shadow-lg);
}
.price-card::before {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 4px;
  background: linear-gradient(to right, var(--orange), var(--yellow));
}
.price-glow {
  position: absolute; bottom: -40%; right: -20%;
  width: 320px; height: 320px; border-radius: 50%;
  background: radial-gradient(circle, rgba(255,85,0,0.10), transparent 70%);
  pointer-events: none;
  filter: blur(20px);
}
.price-badge {
  display: inline-flex; align-items: center; gap: 6px;
  background: linear-gradient(135deg, var(--orange), var(--yellow));
  color: #1F0A00; font-size: 11px; font-weight: 800;
  padding: 5px 13px; border-radius: 100px; letter-spacing: .06em;
  text-transform: uppercase; margin-bottom: 28px;
  box-shadow: 0 4px 12px rgba(255,85,0,0.20);
}
.price-amount {
  font-family: var(--font-display);
  font-size: 96px; font-weight: 800; line-height: .9;
  letter-spacing: -.04em; margin-bottom: 4px;
  color: var(--ink);
}
.price-amount .currency {
  font-size: 36px; vertical-align: top; margin-top: 14px;
  display: inline-block; color: var(--orange);
}
.price-note {
  font-size: 14px; color: var(--ink-3); margin-bottom: 36px; font-style: italic;
}
.price-divider { height: 1px; background: var(--line); margin-bottom: 32px; }
.price-features { list-style: none; display: grid; gap: 14px; margin-bottom: 36px; }
.price-features li {
  display: flex; align-items: flex-start; gap: 12px;
  font-size: 14px; color: var(--ink-2); line-height: 1.5;
}
.price-features li::before {
  content: '✓'; color: var(--orange); font-weight: 800;
  flex-shrink: 0; margin-top: 1px;
  width: 18px; height: 18px;
  display: inline-flex; align-items: center; justify-content: center;
  background: var(--orange-dim);
  border-radius: 50%;
  font-size: 11px;
}
.price-cta {
  width: 100%; padding: 16px;
  background: var(--orange); color: var(--white);
  font-family: var(--font-body); font-size: 16px; font-weight: 600;
  border: none; border-radius: 14px; cursor: pointer;
  transition: transform .2s, box-shadow .2s, background .2s;
  box-shadow: var(--shadow-orange);
}
.price-cta:hover { transform: translateY(-2px); box-shadow: 0 20px 48px rgba(255,85,0,0.36); background: var(--orange-2); }

/* ── PROOF ── */
.proof {
  padding: 120px 48px;
  border-bottom: 1px solid var(--line);
  background: linear-gradient(180deg, transparent, rgba(255,85,0,0.03));
}
.proof-header { text-align: center; max-width: 600px; margin: 0 auto 80px; }
.proof-header h2 {
  font-family: var(--font-display);
  font-size: clamp(32px, 4vw, 48px); font-weight: 800;
  line-height: 1.1; letter-spacing: -.03em; margin-top: 16px;
  color: var(--ink);
}
.testimonials { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.testi-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 20px; padding: 32px;
  transition: transform .25s, border-color .25s, box-shadow .25s;
  box-shadow: var(--shadow-sm);
  position: relative;
}
.testi-card::before {
  content: '"';
  position: absolute; top: 12px; right: 24px;
  font-family: var(--font-display);
  font-size: 96px; line-height: 1; color: var(--orange-dim);
  pointer-events: none;
}
.testi-card:hover {
  transform: translateY(-4px);
  border-color: rgba(255,85,0,0.24);
  box-shadow: var(--shadow-md);
}
.stars { color: var(--orange); font-size: 14px; margin-bottom: 16px; letter-spacing: 2px; }
.testi-text {
  font-size: 15px; color: var(--ink-2); line-height: 1.7;
  margin-bottom: 24px;
  position: relative; z-index: 1;
}
.testi-author { display: flex; align-items: center; gap: 12px; }
.testi-avatar {
  width: 48px; height: 48px; border-radius: 50%;
  overflow: hidden;
  border: 2px solid var(--surface);
  box-shadow: 0 0 0 2px var(--orange-dim);
  flex-shrink: 0;
}
.testi-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
.testi-name { font-size: 14px; font-weight: 700; color: var(--ink); }
.testi-place { font-size: 12px; color: var(--ink-3); margin-top: 2px; }

/* ── NUMBERS ── */
.numbers {
  padding: 80px 48px;
  display: grid; grid-template-columns: repeat(4, 1fr);
  gap: 0;
  border-bottom: 1px solid var(--line);
  background: linear-gradient(135deg, rgba(255,85,0,0.04), rgba(255,201,77,0.04));
}
.num-item {
  padding: 40px; border-right: 1px solid var(--line); text-align: center;
}
.num-item:last-child { border: none; }
.num-val {
  font-family: var(--font-display);
  font-size: 52px; font-weight: 800;
  line-height: 1; letter-spacing: -.04em;
  color: var(--ink); margin-bottom: 8px;
}
.num-val span {
  color: transparent;
  background: linear-gradient(135deg, var(--orange), #FF8A3D);
  -webkit-background-clip: text;
  background-clip: text;
}
.num-label { font-size: 13px; color: var(--ink-2); line-height: 1.5; font-weight: 500; }

/* ── FAQ ── */
.faq { padding: 120px 48px; border-bottom: 1px solid var(--line); }
.faq-inner { display: grid; grid-template-columns: 1fr 1.5fr; gap: 80px; align-items: start; }
.faq-left h2 {
  font-family: var(--font-display);
  font-size: clamp(32px, 3.5vw, 48px); font-weight: 800;
  line-height: 1.1; letter-spacing: -.03em; margin-top: 16px;
  color: var(--ink);
}
.faq-left p { font-size: 15px; color: var(--ink-2); line-height: 1.7; margin-top: 20px; }
.faq-list { display: grid; gap: 12px; }
.faq-item {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 14px;
  overflow: hidden;
  transition: border-color .2s, box-shadow .2s;
}
.faq-item:hover { border-color: rgba(255,85,0,0.24); box-shadow: var(--shadow-sm); }
.faq-q {
  padding: 20px 24px; font-size: 15px; font-weight: 600;
  display: flex; justify-content: space-between; align-items: center;
  cursor: pointer; user-select: none; gap: 16px;
  color: var(--ink);
}
.faq-icon { color: var(--orange); font-size: 20px; flex-shrink: 0; transition: transform .3s; font-weight: 800; }
.faq-a {
  max-height: 0; overflow: hidden; transition: max-height .3s ease;
  font-size: 14px; color: var(--ink-2); line-height: 1.7;
}
.faq-a-inner { padding: 0 24px 20px; }
.faq-item.open .faq-icon { transform: rotate(45deg); }
.faq-item.open .faq-a { max-height: 240px; }

/* ── CTA FINAL ── */
.cta-final {
  padding: 120px 48px;
  text-align: center; position: relative; overflow: hidden;
  background: linear-gradient(180deg, transparent, rgba(255,201,77,0.06));
}
.cta-final-glow {
  position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%);
  width: 720px; height: 480px; border-radius: 50%;
  background: radial-gradient(ellipse, rgba(255,85,0,0.12), transparent 65%);
  pointer-events: none;
  filter: blur(30px);
}
.cta-final h2 {
  font-family: var(--font-display);
  font-size: clamp(40px, 6vw, 80px); font-weight: 800;
  line-height: .95; letter-spacing: -.04em;
  margin-bottom: 24px; position: relative; z-index: 1;
  color: var(--ink);
}
.cta-final h2 span {
  color: transparent;
  background: linear-gradient(135deg, var(--orange), #FF8A3D);
  -webkit-background-clip: text;
  background-clip: text;
}
.cta-final p {
  font-size: 18px; color: var(--ink-2); max-width: 460px;
  margin: 0 auto 48px; line-height: 1.7; position: relative; z-index: 1;
}
.cta-final-actions { display: flex; justify-content: center; gap: 16px; flex-wrap: wrap; position: relative; z-index: 1; }
.cta-final-sub { margin-top: 20px; font-size: 13px; color: var(--ink-3); position: relative; z-index: 1; }

/* ── FOOTER ── */
footer {
  padding: 40px 48px;
  border-top: 1px solid var(--line);
  background: var(--surface);
  display: flex; justify-content: space-between; align-items: center;
  flex-wrap: wrap; gap: 16px;
}
.footer-logo {
  font-family: var(--font-display); font-size: 18px; font-weight: 800;
  text-decoration: none; color: var(--ink);
}
.footer-logo em { color: var(--orange); font-style: normal; }
.footer-copy { font-size: 13px; color: var(--ink-3); }
.footer-links { display: flex; gap: 24px; }
.footer-links a { font-size: 13px; color: var(--ink-2); text-decoration: none; transition: color .2s; font-weight: 500; }
.footer-links a:hover { color: var(--orange); }

/* ── RESPONSIVE ── */
@media (max-width: 900px) {
  nav { padding: 14px 20px; }
  .nav-cta { padding: 9px 16px; font-size: 13px; }
  .logo { font-size: 20px; }
  .hero { padding: 0 20px; padding-top: 96px; padding-bottom: 120px; min-height: auto; }
  .hero-tag { margin-bottom: 24px; padding: 6px 14px; font-size: 11px; }
  .hero h1 { margin-bottom: 24px; font-size: clamp(38px, 9vw, 64px); }
  .hero-sub { font-size: 17px; margin-bottom: 36px; }
  .hero-actions { width: 100%; }
  .hero-actions .btn-primary { flex: 1; justify-content: center; text-align: center; }
  .hero-scroll { left: 20px; bottom: 32px; font-size: 11px; }
  .hero-bg-glow, .hero-bg-glow-2 { width: 460px; height: 460px; }
  .marquee-item { padding: 0 20px; font-size: 12px; }
  .features { grid-template-columns: 1fr; gap: 40px; padding: 72px 20px; }
  .features-right { order: -1; }
  .how { padding: 72px 20px; }
  .steps { grid-template-columns: 1fr; gap: 16px; }
  .step { padding: 22px; }
  .price-section { grid-template-columns: 1fr; gap: 40px; padding: 72px 20px; }
  .proof { padding: 72px 20px; }
  .testimonials { grid-template-columns: 1fr; gap: 20px; }
  .numbers { grid-template-columns: 1fr 1fr; }
  .num-item { padding: 20px; }
  .num-item:nth-child(2) { border-right: none; }
  .num-item:nth-child(1), .num-item:nth-child(2) { border-bottom: 1px solid var(--line); }
  .faq { padding: 72px 20px; }
  .faq-inner { grid-template-columns: 1fr; gap: 32px; }
  .cta-final { padding: 72px 20px; }
  .cta-final-actions { flex-direction: column; align-items: stretch; }
  .cta-final-actions .btn-primary { justify-content: center; }
  footer { padding: 28px 20px; flex-direction: column; text-align: center; }
  .footer-links { flex-wrap: wrap; justify-content: center; gap: 16px; }
  .price-amount { font-size: 64px; }
  .price-card { padding: 32px 24px; }
  section h2 { font-size: clamp(30px, 6vw, 44px) !important; }
}

@media (max-width: 480px) {
  nav { padding: 12px 16px; }
  .nav-cta { padding: 8px 12px; font-size: 12px; }
  .logo { font-size: 18px; }
  .hero { padding: 0 16px; padding-top: 88px; padding-bottom: 100px; }
  .hero h1 { font-size: clamp(34px, 10vw, 48px); letter-spacing: -.03em; }
  .hero-sub { font-size: 15px; margin-bottom: 28px; }
  .btn-primary { padding: 14px 24px; font-size: 15px; width: 100%; }
  .btn-ghost { width: 100%; justify-content: center; padding: 8px 0; }
  .hero-scroll { left: 16px; bottom: 24px; }
  .hero-bg-glow, .hero-bg-glow-2 { width: 340px; height: 340px; }
  .marquee-wrap { padding: 14px 0; }
  .features { padding: 56px 16px; gap: 32px; }
  .how { padding: 56px 16px; }
  .step { padding: 18px; }
  .price-section { padding: 56px 16px; }
  .price-card { padding: 26px 20px; }
  .price-amount { font-size: 56px; }
  .proof { padding: 56px 16px; }
  .testimonial { padding: 24px; }
  .faq { padding: 56px 16px; }
  .cta-final { padding: 64px 16px; }
  footer { padding: 24px 16px; }
  .section-label { font-size: 10px; }
}

/* ── ANIMATIONS ── */
.reveal {
  opacity: 0; transform: translateY(32px);
  transition: opacity .7s ease, transform .7s ease;
}
.reveal.visible { opacity: 1; transform: translateY(0); }
</style>
</head>
<body>
@php
  $basePath = rtrim(request()->getBaseUrl(), '/');
  $landingUrl = ($basePath ?: '').'/';
  $registerUrl = ($basePath ?: '').'/comece-agora';
@endphp

<!-- NAV -->
<nav>
  <a href="{{ $landingUrl }}" class="logo">Delivery<em>OS</em></a>
  <a href="{{ $registerUrl }}" class="nav-cta">Começar agora — R$20/mês</a>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg-glow"></div>
  <div class="hero-bg-glow-2"></div>
  <div class="hero-tag">Plataforma de delivery</div>
  <h1>
    Seu restaurante
    <span class="line-orange">online em</span>
    <span class="line-outline">minutos.</span>
  </h1>
  <p class="hero-sub">Cardápio digital, pedidos em tempo real, cupons, fidelidade, rastreamento e muito mais. Tudo por um preço fixo que nunca muda.</p>
  <div class="hero-actions">
    <a href="{{ $registerUrl }}" class="btn-primary">Criar minha loja gratis</a>
    <a href="#funcionalidades" class="btn-ghost">Ver funcionalidades →</a>
  </div>
  <div class="hero-scroll"><div class="scroll-line"></div>Role para descobrir</div>
</section>

<!-- MARQUEE -->
<div class="marquee-wrap">
  <div class="marquee-track">
    <div class="marquee-item"><span class="dot">✦</span> Cardápio digital</div>
    <div class="marquee-item"><span class="dot">✦</span> Pedidos em tempo real</div>
    <div class="marquee-item"><span class="dot">✦</span> Pagamento via PIX</div>
    <div class="marquee-item"><span class="dot">✦</span> Cupons & promoções</div>
    <div class="marquee-item"><span class="dot">✦</span> Programa de fidelidade</div>
    <div class="marquee-item"><span class="dot">✦</span> Rastreamento de entrega</div>
    <div class="marquee-item"><span class="dot">✦</span> App do entregador</div>
    <div class="marquee-item"><span class="dot">✦</span> Relatórios completos</div>
    <div class="marquee-item"><span class="dot">✦</span> WhatsApp integrado</div>
    <div class="marquee-item"><span class="dot">✦</span> QR Code de mesa</div>
    <!-- duplicate for seamless loop -->
    <div class="marquee-item"><span class="dot">✦</span> Cardápio digital</div>
    <div class="marquee-item"><span class="dot">✦</span> Pedidos em tempo real</div>
    <div class="marquee-item"><span class="dot">✦</span> Pagamento via PIX</div>
    <div class="marquee-item"><span class="dot">✦</span> Cupons & promoções</div>
    <div class="marquee-item"><span class="dot">✦</span> Programa de fidelidade</div>
    <div class="marquee-item"><span class="dot">✦</span> Rastreamento de entrega</div>
    <div class="marquee-item"><span class="dot">✦</span> App do entregador</div>
    <div class="marquee-item"><span class="dot">✦</span> Relatórios completos</div>
    <div class="marquee-item"><span class="dot">✦</span> WhatsApp integrado</div>
    <div class="marquee-item"><span class="dot">✦</span> QR Code de mesa</div>
  </div>
</div>

<!-- FEATURES -->
<section class="features reveal" id="funcionalidades">
  <div class="features-left">
    <div class="section-label">Funcionalidades</div>
    <h2>Tudo que seu restaurante precisa para vender online</h2>
    <p>Enquanto outros cobram R$200, R$300 por mês — com planos, limites e taxas escondidas — a gente entrega tudo por um preço único, fixo e para sempre.</p>
  </div>
  <div class="features-grid">
    <div class="feat-card">
      <div class="feat-icon">🛒</div>
      <div class="feat-title">Loja completa</div>
      <div class="feat-desc">Página própria com seu logo, banner, categorias e produtos. Bonita no celular e no computador.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">⚡</div>
      <div class="feat-title">Pedidos ao vivo</div>
      <div class="feat-desc">Painel Kanban com alerta sonoro. Veja cada pedido em tempo real e avance com um clique.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">🎟️</div>
      <div class="feat-title">Cupons & promoções</div>
      <div class="feat-desc">Crie cupons de %, valor fixo, frete grátis, aniversário e primeira compra sem limite.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">⭐</div>
      <div class="feat-title">Fidelidade com pontos</div>
      <div class="feat-desc">Seu cliente acumula pontos a cada pedido e resgata como desconto. Automático.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">📍</div>
      <div class="feat-title">Rastreamento</div>
      <div class="feat-desc">O cliente acompanha o pedido em tempo real. Transparência que gera confiança.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">📊</div>
      <div class="feat-title">Relatórios</div>
      <div class="feat-desc">Veja seus produtos mais vendidos, horários de pico, ticket médio e muito mais.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">💳</div>
      <div class="feat-title">PIX & cartão</div>
      <div class="feat-desc">Aceite PIX automático, cartão de crédito/débito, dinheiro e vale-refeição.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon">📱</div>
      <div class="feat-title">QR Code de mesa</div>
      <div class="feat-desc">Cliente escaneia, pede e paga. Sem garçom, sem espera, sem erro.</div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="how reveal">
  <div class="how-header">
    <div class="section-label">Como funciona</div>
    <h2>Do zero ao primeiro pedido em menos de 1 hora</h2>
  </div>
  <div class="steps">
    <div class="step">
      <div class="step-num">01</div>
      <div class="step-title">Crie sua conta</div>
      <div class="step-desc">Cadastre o restaurante com nome, logo e horários. Sem burocracia, sem documento, sem espera de aprovação.</div>
      <span class="step-tag">5 minutos</span>
    </div>
    <div class="step">
      <div class="step-num">02</div>
      <div class="step-title">Monte seu cardápio</div>
      <div class="step-desc">Adicione categorias, produtos, fotos, variações e preços. Ou importe tudo de uma planilha de uma vez.</div>
      <span class="step-tag">30 minutos</span>
    </div>
    <div class="step">
      <div class="step-num">03</div>
      <div class="step-title">Divulgue e venda</div>
      <div class="step-desc">Compartilhe o link deliveryos.com.br/seurestaurante no WhatsApp, Instagram e pronto. O pedido chega direto no painel.</div>
      <span class="step-tag">Imediato</span>
    </div>
  </div>
</section>

<!-- PRICE -->
<section class="price-section reveal" id="plano">
  <div class="price-left">
    <div class="section-label">Preço</div>
    <h2>Um plano.<br>Para sempre.</h2>
    <p>Sem tiers, sem features bloqueadas, sem surpresa na fatura. R$20 por mês, tudo incluso, e esse preço nunca vai mudar para quem assinar agora.</p>
  </div>
  <div class="price-card">
    <div class="price-glow"></div>
    <div class="price-badge">✦ Completo</div>
    <div class="price-amount"><span class="currency">R$</span>20</div>
    <div class="price-note">por mês · preço fixo para sempre</div>
    <div class="price-divider"></div>
    <ul class="price-features">
      <li>Loja própria com URL personalizada</li>
      <li>Produtos e categorias ilimitados</li>
      <li>Painel de pedidos em tempo real</li>
      <li>PIX automático, cartão e mais formas de pagamento</li>
      <li>Cupons, promoções e programa de fidelidade</li>
      <li>Rastreamento de entrega ao vivo</li>
      <li>App do entregador (PWA)</li>
      <li>Relatórios e analytics completos</li>
      <li>QR Code de mesa para delivery presencial</li>
      <li>WhatsApp integrado com o painel</li>
      <li>Suporte por chat</li>
      <li>Sem comissão por pedido</li>
    </ul>
    <a href="{{ $registerUrl }}" class="price-cta">Começar agora — R$20/mês</a>
  </div>
</section>

<!-- NUMBERS -->
<div class="numbers reveal">
  <div class="num-item">
    <div class="num-val">+<span>2.400</span></div>
    <div class="num-label">Restaurantes ativos na plataforma</div>
  </div>
  <div class="num-item">
    <div class="num-val"><span>98</span>%</div>
    <div class="num-label">Taxa de satisfação dos clientes</div>
  </div>
  <div class="num-item">
    <div class="num-val">+<span>180k</span></div>
    <div class="num-label">Pedidos processados por mês</div>
  </div>
  <div class="num-item">
    <div class="num-val"><span>R$20</span></div>
    <div class="num-label">Preço fixo que nunca vai subir</div>
  </div>
</div>

<!-- TESTIMONIALS -->
<section class="proof reveal">
  <div class="proof-header">
    <div class="section-label">Depoimentos</div>
    <h2>Restaurantes reais. Resultados reais.</h2>
  </div>
  <div class="testimonials">
    <div class="testi-card">
      <div class="stars">★★★★★</div>
      <p class="testi-text">"Em 40 minutos eu tinha minha loja no ar. Meus clientes amaram o link do WhatsApp — agora recebo pedidos direto pelo painel sem confusão."</p>
      <div class="testi-author">
        <div class="testi-avatar"><img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?w=200&h=200&fit=crop&crop=faces&auto=format&q=80" alt="Carlos Andrade" loading="lazy"></div>
        <div>
          <div class="testi-name">Carlos Andrade</div>
          <div class="testi-place">Pizzaria do Carlão · São Paulo, SP</div>
        </div>
      </div>
    </div>
    <div class="testi-card">
      <div class="stars">★★★★★</div>
      <p class="testi-text">"Paguei R$180/mês na outra plataforma por menos funcionalidades. No DeliveryOS pago R$20 e ainda tenho programa de pontos. Não tem como voltar atrás."</p>
      <div class="testi-author">
        <div class="testi-avatar"><img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=200&h=200&fit=crop&crop=faces&auto=format&q=80" alt="Fernanda Lima" loading="lazy"></div>
        <div>
          <div class="testi-name">Fernanda Lima</div>
          <div class="testi-place">Burguer da Fer · Curitiba, PR</div>
        </div>
      </div>
    </div>
    <div class="testi-card">
      <div class="stars">★★★★★</div>
      <p class="testi-text">"O QR Code de mesa mudou meu restaurante. Os clientes pedem sozinhos, eu atendo mais mesas com menos funcionários. Melhor investimento que fiz."</p>
      <div class="testi-author">
        <div class="testi-avatar"><img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&h=200&fit=crop&crop=faces&auto=format&q=80" alt="Roberto Tanaka" loading="lazy"></div>
        <div>
          <div class="testi-name">Roberto Tanaka</div>
          <div class="testi-place">Sushi Tanaka · Belo Horizonte, MG</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="faq reveal">
  <div class="faq-inner">
    <div class="faq-left">
      <div class="section-label">Dúvidas</div>
      <h2>Perguntas frequentes</h2>
      <p>Não encontrou o que precisava? Fale com a gente pelo chat — respondemos em minutos.</p>
    </div>
    <div class="faq-list">
      <div class="faq-item">
        <div class="faq-q">O preço de R$20 realmente nunca muda? <span class="faq-icon">+</span></div>
        <div class="faq-a"><div class="faq-a-inner">Sim. Quem assinar pelo preço de R$20 mantém esse valor para sempre, independente de qualquer atualização que fizermos na plataforma. É nosso compromisso com você.</div></div>
      </div>
      <div class="faq-item">
        <div class="faq-q">Tem comissão por pedido? <span class="faq-icon">+</span></div>
        <div class="faq-a"><div class="faq-a-inner">Zero. Diferente dos grandes players do mercado, não cobramos nada sobre seus pedidos. R$20 por mês é tudo que você paga, não importa quanto você venda.</div></div>
      </div>
      <div class="faq-item">
        <div class="faq-q">Preciso saber programar para configurar? <span class="faq-icon">+</span></div>
        <div class="faq-a"><div class="faq-a-inner">Não. A plataforma foi pensada para donos de restaurante, não para técnicos. O cadastro é visual, intuitivo, e a maioria consegue colocar a loja no ar em menos de 1 hora.</div></div>
      </div>
      <div class="faq-item">
        <div class="faq-q">Posso usar meu próprio domínio? <span class="faq-icon">+</span></div>
        <div class="faq-a"><div class="faq-a-inner">Sim! Você pode usar sua URL personalizada (deliveryos.com.br/seurestaurante) ou apontar um domínio próprio como pedidos.pizzariaxyz.com.br. Incluso no plano.</div></div>
      </div>
      <div class="faq-item">
        <div class="faq-q">Como funciona o pagamento via PIX? <span class="faq-icon">+</span></div>
        <div class="faq-a"><div class="faq-a-inner">O cliente gera um QR Code PIX no checkout, paga, e a confirmação chega automática no seu painel. Sem intermediário, o dinheiro cai direto na sua conta.</div></div>
      </div>
      <div class="faq-item">
        <div class="faq-q">Posso cancelar quando quiser? <span class="faq-icon">+</span></div>
        <div class="faq-a"><div class="faq-a-inner">Sim, sem multa, sem burocracia. Cancele pelo painel em qualquer momento. Seu plano segue ativo até o final do período já pago.</div></div>
      </div>
    </div>
  </div>
</section>

<!-- CTA FINAL -->
<section class="cta-final reveal">
  <div class="cta-final-glow"></div>
  <h2>Seu restaurante<br>merece vender<br><span>mais hoje.</span></h2>
  <p>Crie sua conta agora e tenha sua loja online em menos de uma hora. R$20 por mês, para sempre.</p>
  <div class="cta-final-actions">
    <a href="{{ $registerUrl }}" class="btn-primary">Criar minha loja — R$20/mês</a>
  </div>
  <div class="cta-final-sub">Sem cartão de crédito para começar · Cancele quando quiser</div>
</section>

<!-- FOOTER -->
<footer>
  <a href="{{ $landingUrl }}" class="footer-logo">Delivery<em>OS</em></a>
  <div class="footer-links">
    <a href="#">Termos</a>
    <a href="#">Privacidade</a>
    <a href="#">Suporte</a>
  </div>
  <div class="footer-copy">© 2025 DeliveryOS. Todos os direitos reservados.</div>
</footer>

<script>
// FAQ toggle
document.querySelectorAll('.faq-q').forEach(q => {
  q.addEventListener('click', () => {
    const item = q.parentElement;
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
  });
});

// Scroll reveal
const observer = new IntersectionObserver((entries) => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); } });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
</script>
</body>
</html>
