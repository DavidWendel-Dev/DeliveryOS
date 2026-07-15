<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>DeliveryOS — Painel do Restaurante</title>
<script>
  // Aplica tema salvo o mais cedo possível (evita flash)
  (function() {
    try {
      var saved = localStorage.getItem('deliveryos-admin-theme');
      if (saved === 'dark' || saved === 'light') {
        document.documentElement.setAttribute('data-theme', saved);
      }
    } catch (e) {}
  })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  /* ── TEMA CLARO (padrão) ── */
  --bg:        #FAFAF8;
  --sidebar:   #FFFFFF;
  --card:      #FFFFFF;
  --card2:     #F3F4F6;
  --panel:     #FFFFFF;
  --border:    rgba(15,23,42,0.08);
  --border2:   rgba(15,23,42,0.14);
  --orange:    #FF5500;
  --orange-d:  rgba(255,85,0,0.10);
  --orange-g:  rgba(255,85,0,0.05);
  --green:     #059669;
  --green-d:   rgba(5,150,105,0.10);
  --blue:      #2563EB;
  --blue-d:    rgba(37,99,235,0.10);
  --yellow:    #B45309;
  --yellow-d:  rgba(180,83,9,0.10);
  --red:       #DC2626;
  --red-d:     rgba(220,38,38,0.10);
  --purple:    #7C3AED;
  --purple-d:  rgba(124,58,237,0.10);
  --white:     #0F172A;
  --t1:        #0F172A;
  --t2:        #334155;
  --t3:        #64748B;
  --shadow-sm: 0 1px 2px rgba(15,23,42,0.06);
  --shadow-md: 0 8px 24px rgba(15,23,42,0.08);
  --sidebar-w: 240px;
}

/* ── TEMA ESCURO ── */
[data-theme="dark"] {
  --bg:        #0F0F12;
  --sidebar:   #13131A;
  --card:      #1C1C26;
  --card2:     #22222E;
  --panel:     #1C1C26;
  --border:    rgba(255,255,255,0.07);
  --border2:   rgba(255,255,255,0.12);
  --orange:    #FF5500;
  --orange-d:  rgba(255,85,0,0.15);
  --orange-g:  rgba(255,85,0,0.06);
  --green:     #00C896;
  --green-d:   rgba(0,200,150,0.12);
  --blue:      #4D9FFF;
  --blue-d:    rgba(77,159,255,0.12);
  --yellow:    #FFB800;
  --yellow-d:  rgba(255,184,0,0.12);
  --red:       #FF4560;
  --red-d:     rgba(255,69,96,0.12);
  --purple:    #A855F7;
  --purple-d:  rgba(168,85,247,0.12);
  --white:     #FFFFFF;
  --t1:        rgba(255,255,255,0.90);
  --t2:        rgba(255,255,255,0.55);
  --t3:        rgba(255,255,255,0.28);
  --shadow-sm: 0 1px 2px rgba(0,0,0,0.4);
  --shadow-md: 0 12px 32px rgba(0,0,0,0.4);
}

html, body { height: 100%; }
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  background: var(--bg); color: var(--t1);
  display: flex; overflow: hidden;
}

/* ═══════════════ SIDEBAR ═══════════════ */
.sidebar {
  width: var(--sidebar-w); flex-shrink: 0;
  background: var(--sidebar);
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column;
  height: 100vh; overflow-y: auto;
  position: relative; z-index: 10;
}
.sidebar::-webkit-scrollbar { width: 0; }

.sb-logo {
  padding: 20px 20px 16px;
  border-bottom: 1px solid var(--border);
}
.sb-logo-text {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 18px; font-weight: 800; letter-spacing: -.02em;
  color: var(--white);
}
.sb-logo-text em { color: var(--orange); font-style: normal; }
.sb-rest-name {
  font-size: 11px; color: var(--t3); margin-top: 4px; letter-spacing: .03em;
}

.sb-section-label {
  font-size: 10px; font-weight: 700; letter-spacing: .1em;
  text-transform: uppercase; color: var(--t3);
  padding: 20px 20px 8px;
}

.sb-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 16px; margin: 1px 8px;
  border-radius: 8px; cursor: pointer;
  font-size: 13.5px; font-weight: 500; color: var(--t2);
  transition: all .15s; position: relative; text-decoration: none;
}
.sb-item:hover { background: var(--card2); color: var(--t1); }
.sb-item.active { background: var(--orange-d); color: var(--orange); }
.sb-item.active .sb-icon { color: var(--orange); }
.sb-icon { font-size: 16px; width: 20px; text-align: center; flex-shrink: 0; }
.sb-badge {
  margin-left: auto; background: var(--orange); color: white;
  font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 20px;
  animation: pulse-badge 2s ease-in-out infinite;
}
.sb-badge.green { background: var(--green); animation: none; }
.sb-badge.red { background: var(--red); }
@keyframes pulse-badge { 0%,100%{opacity:1} 50%{opacity:.6} }

.sb-bottom {
  margin-top: auto; padding: 16px 8px;
  border-top: 1px solid var(--border);
}
.sb-status {
  display: flex; align-items: center; gap: 8px;
  padding: 10px 12px; border-radius: 8px;
  background: var(--green-d); border: 1px solid rgba(0,200,150,.2);
  margin-bottom: 8px;
}
.sb-status-dot {
  width: 8px; height: 8px; border-radius: 50%; background: var(--green);
  flex-shrink: 0; animation: pulse-dot 2s ease-in-out infinite;
}
@keyframes pulse-dot { 0%,100%{box-shadow:0 0 0 0 rgba(0,200,150,.5)} 50%{box-shadow:0 0 0 5px rgba(0,200,150,0)} }
.sb-status-text { font-size: 12px; font-weight: 600; color: var(--green); }
.sb-status-sub { font-size: 10px; color: var(--t3); }
.sb-profile {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 12px; border-radius: 8px; cursor: pointer;
  transition: background .15s;
}
.sb-profile:hover { background: var(--card2); }
.sb-avatar {
  width: 32px; height: 32px; border-radius: 8px; background: var(--orange-d);
  display: flex; align-items: center; justify-content: center; font-size: 14px;
  border: 1px solid rgba(255,85,0,.2); flex-shrink: 0;
}
.sb-pname { font-size: 13px; font-weight: 600; }
.sb-prole { font-size: 11px; color: var(--t3); }

/* ═══════════════ MAIN ═══════════════ */
.main {
  flex: 1; display: flex; flex-direction: column;
  height: 100vh; overflow: hidden;
}

/* ── TOPBAR ── */
.topbar {
  display: flex; align-items: center; gap: 16px;
  padding: 0 28px; height: 60px; flex-shrink: 0;
  border-bottom: 1px solid var(--border);
  background: var(--bg);
}
.topbar-title {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 17px; font-weight: 800; letter-spacing: -.02em;
}
.topbar-sub { font-size: 12px; color: var(--t3); margin-top: 1px; }
.topbar-spacer { flex: 1; }
.topbar-search {
  display: flex; align-items: center; gap: 8px;
  background: var(--card); border: 1px solid var(--border);
  border-radius: 8px; padding: 7px 12px; width: 220px;
}
.topbar-search input {
  background: none; border: none; outline: none;
  font-size: 13px; color: var(--t1); font-family: inherit; width: 100%;
}
.topbar-search input::placeholder { color: var(--t3); }
.topbar-search span { color: var(--t3); font-size: 14px; }
.topbar-btn {
  width: 36px; height: 36px; border-radius: 8px;
  background: var(--card); border: 1px solid var(--border);
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; font-size: 16px; transition: all .15s; position: relative;
}
.topbar-btn:hover { border-color: var(--border2); background: var(--card2); }
.topbar-notif {
  position: absolute; top: 6px; right: 6px;
  width: 7px; height: 7px; border-radius: 50%;
  background: var(--orange); border: 1.5px solid var(--bg);
}
.topbar-time {
  font-size: 12px; color: var(--t3); font-weight: 500;
  padding: 6px 12px; background: var(--card);
  border: 1px solid var(--border); border-radius: 8px;
}
.store-status-btn {
  border: 1px solid var(--border);
  background: var(--card);
  color: var(--t1);
  height: 36px;
  border-radius: 8px;
  padding: 0 12px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}
.store-status-btn.open { background: var(--green-d); color: var(--green); border-color: rgba(0,200,150,.35); }
.store-status-btn.closed { background: var(--red-d); color: var(--red); border-color: rgba(255,69,96,.35); }

/* ── CONTENT ── */
.content {
  flex: 1; overflow-y: auto; padding: 24px 28px;
}
.content::-webkit-scrollbar { width: 4px; }
.content::-webkit-scrollbar-track { background: transparent; }
.content::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }

/* panels */
.panel { display: none; }
.panel.active { display: block; }

/* ── KPI ROW ── */
.kpi-row {
  display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px;
  margin-bottom: 20px;
}
.kpi {
  background: var(--card); border: 1px solid var(--border);
  border-radius: 14px; padding: 20px;
  transition: border-color .2s;
}
.kpi:hover { border-color: var(--border2); }
.kpi-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.kpi-icon {
  width: 36px; height: 36px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center; font-size: 16px;
}
.kpi-trend {
  font-size: 11px; font-weight: 600; padding: 3px 8px;
  border-radius: 20px;
}
.up { background: var(--green-d); color: var(--green); }
.dn { background: var(--red-d); color: var(--red); }
.kpi-val {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 28px; font-weight: 800; letter-spacing: -.03em; line-height: 1;
  margin-bottom: 4px;
}
.kpi-label { font-size: 12px; color: var(--t2); }
.kpi-sub { font-size: 11px; color: var(--t3); margin-top: 4px; }

/* ── GRID 2 COLS ── */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
.grid-3 { display: grid; grid-template-columns: 1.6fr 1fr; gap: 14px; margin-bottom: 14px; }

/* ── CARD ── */
.card {
  background: var(--card); border: 1px solid var(--border);
  border-radius: 14px; overflow: hidden;
}
.card-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 16px 20px; border-bottom: 1px solid var(--border);
}
.card-title { font-size: 14px; font-weight: 700; }
.card-sub { font-size: 11px; color: var(--t3); margin-top: 2px; }
.card-action {
  font-size: 12px; color: var(--orange); cursor: pointer; font-weight: 600;
  background: var(--orange-d); padding: 5px 12px; border-radius: 6px;
  transition: background .15s;
}
.card-action:hover { background: rgba(255,85,0,.25); }
.card-body { padding: 16px 20px; }

/* ── KANBAN ── */
.kanban { display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; }

/* ── KANBAN MOBILE TABS ── */
.kanban-tabs {
  display: none;
  gap: 6px;
  margin-bottom: 6px;
  overflow-x: auto;
  overflow-y: hidden;
  scroll-snap-type: x mandatory;
  padding-bottom: 4px;
  -webkit-overflow-scrolling: touch;
  max-width: 100%;
  min-width: 0;
  width: 100%;
  scrollbar-width: none;   /* Firefox */
  -ms-overflow-style: none; /* IE/Edge legado */
}
.kanban-tabs::-webkit-scrollbar { display: none; height: 0; width: 0; }
.kanban-swipe-hint {
  display: none;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin: 0 0 12px;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: .04em;
  color: var(--t3);
  text-transform: uppercase;
}
.kanban-swipe-hint .swipe-arrow {
  display: inline-block;
  animation: swipeHint 1.6s ease-in-out infinite;
}
.kanban-swipe-hint .swipe-arrow.left  { animation-delay: 0s; }
.kanban-swipe-hint .swipe-arrow.right { animation-delay: .3s; }
@keyframes swipeHint {
  0%, 100% { transform: translateX(0); opacity: .5; }
  50%      { transform: translateX(4px); opacity: 1; }
}
.kanban-swipe-hint .swipe-arrow.left { animation-name: swipeHintLeft; }
@keyframes swipeHintLeft {
  0%, 100% { transform: translateX(0); opacity: .5; }
  50%      { transform: translateX(-4px); opacity: 1; }
}
.kanban-tab {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 9px 14px; border-radius: 999px;
  background: var(--card); border: 1px solid var(--border);
  color: var(--t2); font-family: inherit;
  font-size: 13px; font-weight: 600;
  cursor: pointer; white-space: nowrap; scroll-snap-align: start;
  transition: all .15s;
  flex-shrink: 0;
}
.kanban-tab:hover { color: var(--t1); border-color: var(--border2); }
.kanban-tab.active {
  background: var(--orange-d);
  color: var(--orange);
  border-color: rgba(255,85,0,.3);
}
.kanban-tab .kt-dot {
  width: 8px; height: 8px; border-radius: 50%;
  display: inline-block; flex-shrink: 0;
}
.kanban-tab .kt-count {
  min-width: 22px; text-align: center;
  padding: 1px 7px; border-radius: 999px;
  background: var(--card2); color: var(--t2);
  font-size: 11px; font-weight: 700;
}
.kanban-tab.active .kt-count {
  background: var(--orange);
  color: #fff;
}
.kanban-col-head {
  display: flex; align-items: center; gap: 8px;
  margin-bottom: 10px;
}
.kanban-col-dot { width: 8px; height: 8px; border-radius: 50%; }
.kanban-col-title { font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--t2); }
.kanban-col-count {
  margin-left: auto; font-size: 11px; font-weight: 700;
  background: var(--card2); padding: 2px 7px; border-radius: 20px; color: var(--t2);
}
.order-card {
  background: var(--card2); border: 1px solid var(--border);
  border-radius: 10px; padding: 14px; margin-bottom: 8px;
  cursor: pointer; transition: all .2s;
}
.order-card:hover { border-color: var(--border2); transform: translateY(-1px); }
.order-card.new-order { animation: slideIn .4s ease; }
@keyframes slideIn {
  from { opacity: 0; transform: translateY(-16px) scale(.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}
.oc-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.oc-num { font-size: 12px; font-weight: 700; color: var(--t1); }
.oc-time { font-size: 10px; color: var(--t3); }
.oc-items { font-size: 12px; color: var(--t2); margin-bottom: 8px; line-height: 1.5; }
.oc-footer { display: flex; align-items: center; justify-content: space-between; }
.oc-value { font-size: 13px; font-weight: 700; color: var(--white); }
.oc-type {
  font-size: 10px; font-weight: 600; padding: 2px 7px;
  border-radius: 20px; letter-spacing: .03em;
}
.oc-delivery { background: var(--blue-d); color: var(--blue); }
.oc-pickup   { background: var(--yellow-d); color: var(--yellow); }
.oc-table    { background: var(--purple-d); color: var(--purple); }
.oc-btn {
  width: 100%; margin-top: 10px; padding: 8px;
  border-radius: 7px; border: none; font-family: inherit;
  font-size: 12px; font-weight: 600; cursor: pointer; transition: all .15s;
}
.oc-btn-confirm { background: var(--orange-d); color: var(--orange); }
.oc-btn-confirm:hover { background: rgba(255,85,0,.3); }
.oc-btn-prep    { background: var(--blue-d); color: var(--blue); }
.oc-btn-prep:hover { background: rgba(77,159,255,.3); }
.oc-btn-send    { background: var(--green-d); color: var(--green); }
.oc-btn-send:hover { background: rgba(0,200,150,.3); }
.oc-btn-cancel  { background: rgba(255,68,88,.15); color: var(--red); margin-top: 6px; }
.oc-btn-cancel:hover { background: rgba(255,68,88,.28); }
.oc-btn-assign  { background: rgba(139,109,255,.18); color: #b39bff; margin-top: 6px; }
.oc-btn-assign:hover { background: rgba(139,109,255,.32); }
.oc-btn-details { background: rgba(77,159,255,.14); color: var(--blue); margin-top: 6px; }
.oc-btn-details:hover { background: rgba(77,159,255,.28); }
.oc-btn-resend  { background: rgba(0,200,150,.14); color: var(--green); margin-top: 6px; }
.oc-btn-resend:hover { background: rgba(0,200,150,.28); }
.od-section { margin-bottom: 18px; }
.od-section-title { font-size: 12px; font-weight: 700; color: var(--t2); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 8px; }
.od-row { display:flex; justify-content:space-between; align-items:flex-start; padding:6px 0; border-bottom:1px dashed var(--border); gap:10px; font-size:13px; }
.od-row:last-child { border-bottom:none; }
.od-row .k { color: var(--t2); flex-shrink:0; }
.od-row .v { color: var(--t1); font-weight:600; text-align:right; word-break: break-word; }
.od-items { display:flex; flex-direction:column; gap:8px; }
.od-item { padding:10px 12px; background:var(--panel); border:1px solid var(--border); border-radius:10px; }
.od-item-head { display:flex; justify-content:space-between; gap:10px; font-size:13px; font-weight:600; }
.od-item-extras { font-size:12px; color:var(--t2); margin-top:4px; padding-left:6px; }
.od-item-obs { font-size:12px; color:var(--orange); margin-top:4px; font-style: italic; }
.od-timeline { display:flex; flex-direction:column; gap:6px; }
.od-tl-row { display:flex; align-items:center; gap:10px; font-size:12px; color:var(--t2); }
.od-tl-dot { width:10px; height:10px; border-radius:50%; background:var(--green); flex-shrink:0; }
.od-tl-dot.pending { background: var(--border); }
.od-status-badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; }
.od-track-box { display:flex; gap:8px; align-items:center; padding:10px 12px; background:var(--panel); border:1px solid var(--border); border-radius:8px; font-size:12px; word-break:break-all; }
.od-track-box code { flex:1; color: var(--blue); }
.filter-bar { display:flex; gap:8px; flex-wrap:wrap; padding:12px 16px; background:var(--card); border:1px solid var(--border); border-radius:12px; margin-bottom:12px; align-items:center; }
.filter-bar input, .filter-bar select { background:var(--panel); border:1px solid var(--border); color:var(--t1); border-radius:8px; padding:8px 10px; font-size:13px; }
.filter-bar input:focus, .filter-bar select:focus { outline:none; border-color:var(--orange); }
.new-order-pulse { animation: pulseBorder 1.4s ease-in-out infinite; }
@keyframes pulseBorder { 0%,100%{box-shadow:0 0 0 0 rgba(255,85,0,.5);} 50%{box-shadow:0 0 0 6px rgba(255,85,0,0);} }

/* ── CHART BAR ── */
.chart-bar-wrap { display: flex; align-items: flex-end; gap: 8px; height: 220px; margin-bottom: 8px; padding: 8px 4px 0; }
.chart-bar-col { flex: 1 1 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 6px; height: 100%; }
.chart-bar-col > .chart-bar { transition: height .4s ease; }
.chart-bar {
  width: 22px; border-radius: 6px 6px 0 0;
  transition: opacity .15s; cursor: pointer;
}
.chart-bar:hover { opacity: .85; }
.chart-bar-label { font-size: 11px; color: var(--t3); font-weight: 600; text-align: center; margin-top: 2px; }

.report-toolbar {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  flex-wrap: wrap;
  align-items: center;
}
.report-ranges {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
.report-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-left: auto;
}
.report-layout {
  display: grid;
  grid-template-columns: 1.7fr 1fr;
  gap: 14px;
}
.report-stack {
  display: grid;
  gap: 14px;
}
.report-chart-card {
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--card);
  padding: 14px;
}
.report-chart-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 8px;
}
.report-chart-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--t1);
}
.report-chart-sub {
  font-size: 11px;
  color: var(--t3);
}
.rpt-chart {
  height: 240px;
}
.rpt-chart.rpt-chart-small {
  height: 180px;
}
.rpt-shell {
  height: 100%;
  display: grid;
  grid-template-columns: 40px 1fr;
  gap: 8px;
}
.rpt-y {
  position: relative;
  font-size: 10px;
  color: var(--t3);
  padding: 10px 0 22px;
}
.rpt-y span {
  position: absolute;
  right: 0;
  transform: translateY(-50%);
  white-space: nowrap;
}
.rpt-plot {
  position: relative;
  border-left: 1px solid var(--border2);
  border-bottom: 1px solid var(--border2);
  padding: 10px 8px 8px 8px;
  overflow: hidden;
}
.rpt-grid {
  position: absolute;
  inset: 10px 8px 8px 8px;
  pointer-events: none;
}
.rpt-grid-line {
  position: absolute;
  left: 0;
  right: 0;
  border-top: 1px dashed var(--border);
}
.rpt-bars {
  position: relative;
  height: 100%;
  display: flex;
  align-items: stretch;
  gap: 6px;
  width: 100%;
}
.rpt-bars.rpt-bars-fill {
  width: 100%;
  justify-content: space-between;
}
.rpt-col {
  flex: 1 1 0;
  min-width: 0;
  display: grid;
  grid-template-rows: auto 1fr auto;
  justify-items: center;
  align-items: end;
  row-gap: 6px;
}
.rpt-value {
  font-size: 10px;
  line-height: 1;
  font-weight: 700;
  color: var(--t2);
}
.rpt-bar-wrap {
  width: min(22px, 100%);
  height: 100%;
  min-height: 90px;
  display: flex;
  align-items: flex-end;
}
.rpt-bar {
  width: 100%;
  min-height: 4px;
  border-radius: 2px 2px 0 0;
  box-shadow: 0 0 0 1px var(--border) inset;
}
.rpt-label {
  font-size: 10px;
  font-weight: 600;
  color: var(--t3);
  white-space: nowrap;
  line-height: 1;
}
.report-breakdown {
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px;
  background: var(--card);
}
.report-breakdown h4 {
  margin: 0 0 10px;
  font-size: 13px;
  color: var(--t1);
}
.report-list-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  font-size: 12px;
  color: var(--t2);
  padding: 8px 0;
  border-bottom: 1px solid var(--border);
}
.report-list-row:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}
.report-progress {
  margin-top: 4px;
  height: 6px;
  border-radius: 20px;
  overflow: hidden;
  background: var(--card2);
}
.report-progress > span {
  display: block;
  height: 100%;
}
@media (max-width: 1100px) {
  .report-layout { grid-template-columns: 1fr; }
}

/* ── TOP PRODUCTS ── */
.prod-row {
  display: flex; align-items: center; gap: 12px;
  padding: 10px 0; border-bottom: 1px solid var(--border);
}
.prod-row:last-child { border: none; }
.prod-emoji {
  width: 36px; height: 36px; border-radius: 8px;
  background: var(--card2); display: flex; align-items: center;
  justify-content: center; font-size: 18px; flex-shrink: 0;
}
.prod-name { font-size: 13px; font-weight: 600; }
.prod-qty { font-size: 11px; color: var(--t3); margin-top: 2px; }
.prod-bar-wrap { flex: 1; height: 4px; background: var(--card2); border-radius: 2px; overflow: hidden; }
.prod-bar { height: 100%; border-radius: 2px; background: var(--orange); }
.prod-val { font-size: 13px; font-weight: 700; color: var(--white); flex-shrink: 0; }

/* ── REVIEWS ── */
.review-card {
  background: var(--card2); border-radius: 10px;
  padding: 14px; margin-bottom: 10px;
}
.review-top { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 8px; }
.rev-stars { color: var(--yellow); font-size: 12px; letter-spacing: 1px; }
.rev-time { font-size: 11px; color: var(--t3); }
.rev-text { font-size: 13px; color: var(--t2); line-height: 1.6; margin-bottom: 10px; }
.rev-author { font-size: 12px; font-weight: 600; color: var(--t1); }
.rev-reply-btn {
  font-size: 11px; color: var(--orange); cursor: pointer; font-weight: 600;
  background: var(--orange-d); padding: 4px 10px; border-radius: 5px; border: none;
  font-family: inherit; transition: background .15s; margin-top: 8px;
}
.rev-reply-btn:hover { background: rgba(255,85,0,.25); }

/* ── ACTIVITY LIST ── */
.activity-item {
  display: flex; gap: 12px; padding: 10px 0;
  border-bottom: 1px solid var(--border);
}
.activity-item:last-child { border: none; }
.act-dot {
  width: 8px; height: 8px; border-radius: 50%;
  flex-shrink: 0; margin-top: 5px;
}
.act-text { font-size: 13px; color: var(--t2); line-height: 1.5; }
.act-time { font-size: 11px; color: var(--t3); margin-top: 2px; }

/* ── MENU PAGE ── */
.menu-toolbar {
  display: flex; align-items: center; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;
}
.search-field {
  display: flex; align-items: center; gap: 8px;
  background: var(--card); border: 1px solid var(--border);
  border-radius: 8px; padding: 8px 12px; flex: 1; min-width: 200px;
}
.search-field input {
  background: none; border: none; outline: none;
  font-size: 13px; color: var(--t1); font-family: inherit; width: 100%;
}
.search-field input::placeholder { color: var(--t3); }
.btn {
  display: flex; align-items: center; gap: 7px;
  padding: 9px 16px; border-radius: 8px; border: none;
  font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer;
  transition: all .15s; text-decoration: none;
}
.btn-primary { background: var(--orange); color: white; }
.btn-primary:hover { background: #e64d00; }
.btn-primary:disabled { opacity: .5; cursor: not-allowed; }
.btn-secondary { background: var(--panel); color: var(--t1); border: 1px solid var(--border); padding: 8px 16px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 500; }
.btn-secondary:hover { background: var(--card); }
.btn-danger { background: var(--red); color: white; padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-size: 13px; font-weight: 500; }
.btn-danger:hover { background: #d63d4d; }
.btn-danger:disabled { opacity: .5; cursor: not-allowed; }
.input { width: 100%; background: var(--panel); border: 1px solid var(--border); color: var(--t1); border-radius: 8px; padding: 10px 12px; font-size: 13px; font-family: inherit; }
.input:focus { outline: none; border-color: var(--orange); }
select.input option, select.input optgroup { background: var(--card); color: var(--t1); }
.field-label { display: block; font-size: 12px; color: var(--t2); margin-bottom: 6px; font-weight: 500; }
.modal-body { padding: 20px 24px; }
.btn-ghost {
  background: var(--card); color: var(--t2);
  border: 1px solid var(--border);
}
.btn-ghost:hover { background: var(--card2); color: var(--t1); }

.cat-pills { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 16px; }
.cat-pill {
  padding: 6px 14px; border-radius: 20px;
  font-size: 12px; font-weight: 600; cursor: pointer;
  border: 1px solid var(--border); color: var(--t2);
  transition: all .15s;
}
.cat-pill:hover { border-color: var(--border2); color: var(--t1); }
.cat-pill.active { background: var(--orange-d); color: var(--orange); border-color: rgba(255,85,0,.3); }

.products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px,1fr)); gap: 12px; }
.product-card {
  background: var(--card); border: 1px solid var(--border);
  border-radius: 12px; overflow: hidden; transition: all .2s;
}
.product-card:hover { border-color: var(--border2); transform: translateY(-2px); }
.product-img {
  height: 120px; display: flex; align-items: center;
  justify-content: center; font-size: 48px;
  background: var(--card2);
}
.product-body { padding: 14px; }
.product-name { font-size: 14px; font-weight: 700; margin-bottom: 4px; }
.product-desc { font-size: 12px; color: var(--t2); line-height: 1.5; margin-bottom: 10px; }
.product-footer { display: flex; align-items: center; justify-content: space-between; }
.product-price { font-size: 16px; font-weight: 800; color: var(--white); }
.product-badge {
  font-size: 10px; font-weight: 700; padding: 3px 8px;
  border-radius: 20px; text-transform: uppercase; letter-spacing: .04em;
}
.badge-active { background: var(--green-d); color: var(--green); }
.badge-off { background: var(--red-d); color: var(--red); }
.badge-promo { background: var(--orange-d); color: var(--orange); }
.product-actions { display: flex; gap: 6px; margin-top: 10px; }
.product-actions button {
  flex: 1; padding: 7px; border-radius: 6px;
  font-family: inherit; font-size: 11px; font-weight: 600;
  cursor: pointer; border: none; transition: all .15s;
}
.btn-edit { background: var(--card2); color: var(--t2); }
.btn-edit:hover { color: var(--t1); }
.btn-customer-delete {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: 1px solid rgba(255,69,96,.35);
  background: var(--red-d);
  color: var(--red);
  border-radius: 999px;
  padding: 7px 12px;
  font-size: 11px;
  font-weight: 700;
  cursor: pointer;
  transition: all .15s;
}
.btn-customer-delete:hover {
  border-color: rgba(255,69,96,.6);
  background: rgba(255,69,96,.16);
  transform: translateY(-1px);
}
.btn-toggle { background: var(--green-d); color: var(--green); }
.btn-toggle.off { background: var(--red-d); color: var(--red); }

/* ── CUPONS PAGE ── */
.coupon-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px,1fr)); gap: 12px; }
.coupon-card {
  background: var(--card); border: 1px solid var(--border);
  border-radius: 14px; padding: 20px; position: relative; overflow: hidden;
  transition: border-color .2s;
}
.coupon-card:hover { border-color: var(--border2); }
.coupon-card::before {
  content: ''; position: absolute;
  left: 0; top: 0; bottom: 0; width: 4px;
}
.coupon-card.orange::before { background: var(--orange); }
.coupon-card.green::before  { background: var(--green);  }
.coupon-card.blue::before   { background: var(--blue);   }
.coupon-card.purple::before { background: var(--purple); }
.coupon-top { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 14px; }
.coupon-code {
  font-family: 'Bricolage Grotesque', sans-serif; font-size: 20px; font-weight: 800;
  letter-spacing: .04em; color: var(--white);
}
.coupon-type-badge {
  font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 20px;
}
.coupon-desc { font-size: 13px; color: var(--t2); line-height: 1.6; margin-bottom: 14px; }
.coupon-stats { display: flex; gap: 20px; }
.coupon-stat-val { font-size: 16px; font-weight: 700; }
.coupon-stat-label { font-size: 11px; color: var(--t3); margin-top: 2px; }
.coupon-footer {
  display: flex; align-items: center; justify-content: space-between;
  margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border);
}
.coupon-exp { font-size: 11px; color: var(--t3); }
.coupon-actions { display: flex; gap: 6px; align-items: center; }
.coupon-action-btn {
  border: 1px solid var(--border);
  background: var(--card2);
  color: var(--t2);
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  cursor: pointer;
  transition: all .15s;
}
.coupon-action-btn:hover {
  color: var(--t1);
  border-color: var(--border2);
}
.coupon-action-btn.danger {
  background: var(--red-d);
  color: var(--red);
  border-color: rgba(255,69,96,.35);
}
.coupon-action-btn.danger:hover {
  background: rgba(255,69,96,.16);
  border-color: rgba(255,69,96,.6);
}
.toggle-sw {
  width: 36px; height: 20px; border-radius: 20px;
  background: var(--green); cursor: pointer; position: relative; flex-shrink: 0;
  transition: background .2s;
}
.toggle-sw::after {
  content: ''; position: absolute; top: 2px; left: 2px;
  width: 16px; height: 16px; border-radius: 50%; background: white;
  transition: left .2s;
}
.toggle-sw.off { background: var(--card2); }
.toggle-sw.off::after { left: 18px; }

/* ── RELATÓRIOS ── */
.chart-area {
  height: 180px; background: var(--card2);
  border-radius: 10px; position: relative; overflow: hidden;
  display: flex; align-items: flex-end; gap: 2px; padding: 16px 12px 0;
  margin-bottom: 12px;
}
.chart-svg { width: 100%; height: 100%; }
.report-stat-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; }
.rstat {
  background: var(--card2); border-radius: 10px; padding: 14px; text-align: center;
}
.rstat-val { font-family: 'Bricolage Grotesque', sans-serif; font-size: 22px; font-weight: 800; }
.rstat-label { font-size: 11px; color: var(--t3); margin-top: 4px; }

/* ── SETTINGS ── */
.settings-grid { display: grid; grid-template-columns: 220px 1fr; gap: 16px; }
.settings-nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 14px; border-radius: 8px; cursor: pointer;
  font-size: 13px; font-weight: 500; color: var(--t2); transition: all .15s;
}
.settings-nav-item:hover { background: var(--card2); color: var(--t1); }
.settings-nav-item.active { background: var(--orange-d); color: var(--orange); }
.settings-form { display: grid; gap: 14px; }
.settings-panel-section { display: grid; gap: 14px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-group label { display: block; font-size: 12px; font-weight: 600; color: var(--t2); margin-bottom: 6px; }
.form-input {
  width: 100%; padding: 10px 14px;
  background: var(--card2); border: 1px solid var(--border);
  border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--t1);
  outline: none; transition: border-color .15s;
}
.form-input:focus { border-color: var(--orange); }
.form-input.input-invalid, .form-select.input-invalid, .form-textarea.input-invalid { border-color: var(--red); }
.field-error { font-size: 11px; color: var(--red); margin-top: 6px; }
.form-select {
  width: 100%; padding: 10px 14px;
  background: var(--card2); border: 1px solid var(--border);
  border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--t1);
  outline: none; appearance: none; cursor: pointer;
}
.form-textarea {
  width: 100%; padding: 10px 14px; min-height: 80px; resize: vertical;
  background: var(--card2); border: 1px solid var(--border);
  border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--t1);
  outline: none; transition: border-color .15s;
}
.form-textarea:focus { border-color: var(--orange); }
.toggle-row {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px; background: var(--card2); border-radius: 8px;
}
.toggle-info { font-size: 13px; font-weight: 600; }
.toggle-info span { display: block; font-size: 11px; color: var(--t3); font-weight: 400; margin-top: 2px; }
.save-bar {
  display: flex; justify-content: flex-end; gap: 10px;
  padding-top: 20px; border-top: 1px solid var(--border); margin-top: 8px;
}
.btn-loading { opacity: .7; pointer-events: none; }

.schedule-grid { display: grid; gap: 10px; }
.schedule-row { display: grid; grid-template-columns: 120px 1fr auto; gap: 12px; align-items: center; background: var(--card2); border-radius: 10px; padding: 10px 12px; }
.schedule-day { font-size: 13px; font-weight: 700; color: var(--t1); }
.schedule-time { display: flex; align-items: center; gap: 8px; }
.time-input { width: 120px; padding: 8px 10px; background: var(--card); border: 1px solid var(--border); border-radius: 8px; color: var(--t1); }
.time-sep { font-size: 12px; color: var(--t3); }

/* ── ENTREGADORES ── */
.entregador-row {
  display: flex; align-items: center; gap: 14px;
  padding: 14px; border-radius: 10px;
  background: var(--card2); margin-bottom: 8px;
  border: 1px solid transparent;
  transition: background .15s, border-color .15s;
}
.entregador-row:hover { background: var(--card); border-color: var(--border2); }
.ent-avatar {
  width: 42px; height: 42px; border-radius: 10px;
  background: var(--blue-d); display: flex; align-items: center;
  justify-content: center; font-size: 20px; flex-shrink: 0;
}
.ent-name { font-size: 14px; font-weight: 700; }
.ent-status { font-size: 11px; margin-top: 2px; }
.ent-stats { display: flex; gap: 20px; margin-left: auto; }
.ent-stat-val { font-size: 14px; font-weight: 700; text-align: center; }
.ent-stat-lbl { font-size: 10px; color: var(--t3); text-align: center; margin-top: 1px; }
.ent-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.ent-online  { background: var(--green-d); color: var(--green); }
.ent-offline { background: var(--card); color: var(--t3); }
.ent-busy    { background: var(--yellow-d); color: var(--yellow); }

/* ── TOAST ── */
.toast-wrap { position: fixed; top: 20px; right: 20px; z-index: 999; display: flex; flex-direction: column; gap: 8px; }
.toast {
  display: flex; align-items: center; gap: 10px;
  padding: 12px 16px; border-radius: 10px; min-width: 280px;
  background: var(--card2); border: 1px solid var(--border2);
  animation: toastIn .3s ease;
  box-shadow: 0 12px 40px rgba(15,23,42,.14);
}
.toast.new-order { border-color: rgba(255,85,0,.4); }
@keyframes toastIn { from{opacity:0;transform:translateX(20px)} to{opacity:1;transform:translateX(0)} }
.toast-icon { font-size: 20px; }
.toast-body { flex: 1; }
.toast-title { font-size: 13px; font-weight: 700; }
.toast-sub { font-size: 11px; color: var(--t2); margin-top: 2px; }
.toast-close { color: var(--t3); cursor: pointer; font-size: 16px; transition: color .15s; }
.toast-close:hover { color: var(--t1); }

/* ── MODAL ── */
.modal-overlay {
  position: fixed; inset: 0; z-index: 200;
  background: rgba(15,23,42,.55); backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center;
  opacity: 0; pointer-events: none; transition: opacity .2s;
}
.modal-overlay.open { opacity: 1; pointer-events: all; }
.modal {
  background: var(--card); border: 1px solid var(--border2);
  border-radius: 16px; padding: 28px; width: 480px; max-width: 95vw;
  transform: translateY(16px) scale(.98); transition: transform .2s;
}
.modal-overlay.open .modal { transform: translateY(0) scale(1); }
.modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.modal-title { font-size: 16px; font-weight: 700; }
.modal-close { color: var(--t3); cursor: pointer; font-size: 20px; line-height: 1; transition: color .15s; }
.modal-close:hover { color: var(--t1); }
.modal-footer { display: flex; gap: 10px; margin-top: 20px; }

/* ── MISC ── */
.section-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.section-head-title { font-size: 14px; font-weight: 700; }
.section-head-sub { font-size: 12px; color: var(--t3); margin-top: 2px; }
.empty-state { text-align: center; padding: 40px; color: var(--t3); font-size: 14px; }
.pill {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 10px; border-radius: 20px;
  font-size: 11px; font-weight: 600;
}

/* Horario schedule */
.schedule-grid { display: grid; gap: 8px; }
.schedule-row {
  display: flex; align-items: center; gap: 12px;
  padding: 12px 14px; background: var(--card2); border-radius: 8px;
}
.schedule-day { font-size: 13px; font-weight: 600; width: 90px; }
.schedule-time { flex: 1; display: flex; align-items: center; gap: 8px; }
.time-input {
  padding: 6px 10px; background: var(--card);
  border: 1px solid var(--border); border-radius: 6px;
  font-family: inherit; font-size: 12px; color: var(--t1);
  outline: none; width: 90px;
}
.time-sep { color: var(--t3); }
.schedule-toggle { margin-left: auto; }

/* ═══ MOBILE / HAMBURGER / THEME TOGGLE ═══ */
.mobile-menu-btn {
  display: none;
  width: 40px; height: 40px; border-radius: 10px;
  background: var(--card); border: 1px solid var(--border);
  color: var(--t1); font-size: 20px; line-height: 1;
  cursor: pointer; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.mobile-menu-btn:hover { background: var(--card2); }
.sidebar-backdrop {
  display: none;
  position: fixed; inset: 0; z-index: 90;
  background: rgba(15,23,42,.5);
  backdrop-filter: blur(2px);
  opacity: 0; transition: opacity .2s;
}
.sidebar-backdrop.open { opacity: 1; }
.theme-toggle-btn {
  width: 36px; height: 36px; border-radius: 8px;
  background: var(--card); border: 1px solid var(--border);
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; font-size: 16px; transition: all .15s;
  color: var(--t1);
}
.theme-toggle-btn:hover { border-color: var(--border2); background: var(--card2); }
.theme-toggle-btn .icon-dark { display: none; }
[data-theme="dark"] .theme-toggle-btn .icon-light { display: none; }
[data-theme="dark"] .theme-toggle-btn .icon-dark { display: inline; }

@media (max-width: 1100px) {
  .topbar-search { width: 180px; }
}

@media (max-width: 900px) {
  html, body { overflow-x: hidden; max-width: 100vw; }
  body { overflow-y: auto; }
  .main { height: auto; min-height: 100vh; overflow: visible; min-width: 0; max-width: 100vw; }
  .mobile-menu-btn { display: flex; }
  .sidebar {
    position: fixed;
    left: 0; top: 0; bottom: 0;
    height: 100vh;
    transform: translateX(-100%);
    transition: transform .25s ease;
    z-index: 9995;
    box-shadow: 0 24px 60px rgba(15,23,42,.25);
    display: flex;
  }
  .sidebar.open { transform: translateX(0); }
  .sidebar-backdrop { z-index: 9994; }
  .sidebar-backdrop.open { display: block; }
  .topbar {
    position: sticky; top: 0; z-index: 50;
    padding: 0 16px; gap: 10px;
    background: var(--bg);
  }
  .topbar-title { font-size: 15px; }
  .topbar-sub { display: none; }
  .topbar-search { display: none; }
  .topbar-time { display: none; }
  .store-status-btn { padding: 0 10px; font-size: 11px; }
  .content { overflow-y: visible; overflow-x: hidden; padding: 16px; min-width: 0; max-width: 100%; }
  .panel { min-width: 0; max-width: 100%; }
  .kpi-row { grid-template-columns: 1fr 1fr; gap: 10px; }
  .kpi { padding: 14px; }
  .kpi-val { font-size: 22px; }
  .grid-2, .grid-3 { grid-template-columns: 1fr; gap: 12px; }
  .kanban { grid-template-columns: 1fr; gap: 14px; }
  .kanban-tabs { display: flex; }
  .kanban-swipe-hint { display: flex; }
  #panel-pedidos .kanban > [data-kanban-status] { display: none; }
  #panel-pedidos .kanban[data-mobile-tab="new"]       > [data-kanban-status="new"],
  #panel-pedidos .kanban[data-mobile-tab="prep"]      > [data-kanban-status="prep"],
  #panel-pedidos .kanban[data-mobile-tab="send"]      > [data-kanban-status="send"],
  #panel-pedidos .kanban[data-mobile-tab="done"]      > [data-kanban-status="done"],
  #panel-pedidos .kanban[data-mobile-tab="cancelado"] > [data-kanban-status="cancelado"] { display: block; }
  #panel-pedidos .kanban .kanban-col-head { display: none; }
  .settings-grid { grid-template-columns: 1fr; }
  .form-row { grid-template-columns: 1fr; }
  .products-grid { grid-template-columns: 1fr 1fr; }
  .coupon-grid { grid-template-columns: 1fr; }
  .report-layout { grid-template-columns: 1fr; }
  .report-toolbar { gap: 8px; }
  .report-actions { margin-left: 0; width: 100%; }
  .rpt-chart { height: 220px; }
  .rpt-chart.rpt-chart-small { height: 170px; }
  .rpt-bar-wrap { width: min(18px, 100%); }
  .rpt-value { font-size: 9px; }
  .rpt-label { font-size: 9px; }
  .rpt-shell { grid-template-columns: 34px 1fr; gap: 6px; }
  .rpt-y { font-size: 9px; }
  .card-header { padding: 14px 16px; }
  .card-body { padding: 14px 16px; }
  .entregador-row { flex-wrap: wrap; gap: 10px; }
  .ent-stats { margin-left: 0; width: 100%; justify-content: space-between; }
  .schedule-row { flex-wrap: wrap; }
  .modal { padding: 20px; width: 100%; max-width: calc(100vw - 24px); }
  .toast-wrap { top: 12px; right: 12px; left: 12px; }
  .toast { min-width: 0; }
}

@media (max-width: 560px) {
  .content { padding: 12px; }
  .kpi-row { grid-template-columns: 1fr 1fr; }
  .products-grid { grid-template-columns: 1fr; }
  .topbar-btn { width: 34px; height: 34px; font-size: 14px; }
  .theme-toggle-btn { width: 34px; height: 34px; font-size: 14px; }
  .store-status-btn { height: 34px; }
  .mobile-menu-btn { width: 38px; height: 38px; font-size: 18px; }
  .modal { padding: 18px; border-radius: 14px; }
  .filter-bar { padding: 10px; gap: 6px; }
  .filter-bar input, .filter-bar select { flex: 1; min-width: 0; }
  .report-ranges { width: 100%; }
  .report-ranges .btn { flex: 1; padding: 8px 10px; font-size: 12px; }
  .report-chart-head { flex-wrap: wrap; }
}

/* ── PRINT (Exportar PDF via impressão do navegador) ── */
@media print {
  @page { margin: 12mm; }
  html, body {
    background: #fff !important;
    color: #111 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  .sidebar, .sidebar-backdrop, .topbar, .mobile-menu-btn,
  .kanban-tabs, .kanban-swipe-hint,
  .toast-wrap, .modal-overlay, .whatsapp-fab,
  .save-bar, .settings-nav-item, .btn { display: none !important; }
  .main { overflow: visible !important; height: auto !important; margin: 0 !important; padding: 0 !important; }
  .content { overflow: visible !important; padding: 0 !important; }

  /* Só o panel atualmente visível é impresso (padrão do sistema) */
  .panel { display: none !important; }
  .panel.active { display: block !important; break-inside: avoid; page-break-inside: avoid; }

  /* Panel relatórios com layout otimizado para PDF */
  body.printing-report #panel-relatorios .report-toolbar,
  body.printing-report #panel-relatorios .report-actions { display: none !important; }
  body.printing-report #panel-relatorios .report-layout { grid-template-columns: 1fr !important; gap: 10mm !important; }
  body.printing-report #panel-relatorios .rpt-chart,
  body.printing-report #panel-relatorios .rpt-chart-small { height: 55mm !important; }
  body.printing-report::before {
    content: 'Relatório · ' attr(data-print-date);
    display: block;
    font-family: 'Bricolage Grotesque', sans-serif;
    font-size: 16pt;
    font-weight: 700;
    color: #111;
    padding: 0 0 6mm;
    border-bottom: 1px solid #d1d5db;
    margin-bottom: 8mm;
  }

  .report-chart-card, .report-breakdown, .kpi {
    border: 1px solid #d1d5db !important;
    background: #fff !important;
    color: #111 !important;
    break-inside: avoid;
    page-break-inside: avoid;
  }
  .rpt-bar { box-shadow: 0 0 0 1px #cbd5e1 inset !important; }
  .kpi-val { color: #111 !important; }
  .kpi-label { color: #4b5563 !important; }
  .report-chart-title, .report-breakdown h4 { color: #111 !important; }
  .report-chart-sub, .rpt-label, .rpt-value, .rpt-y { color: #4b5563 !important; }
}
  /* Banner de impersonação (super admin visualizando como) */
  .impersonation-banner {
    position: fixed;
    top: 0;
    left: var(--sidebar-w);
    right: 0;
    z-index: 200;
    background: linear-gradient(135deg, #DC2626, #EF4444);
    color: #fff;
    padding: 6px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
    font-weight: 600;
    box-shadow: 0 4px 14px rgba(220,38,38,.25);
    flex-wrap: nowrap;
    min-height: 34px;
  }
  body.has-impersonation-banner .main { padding-top: 34px; }
  .impersonation-banner .imp-msg { display: flex; align-items: center; gap: 8px; min-width: 0; flex: 1; }
  .impersonation-banner .imp-msg .imp-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: #fff; box-shadow: 0 0 0 3px rgba(255,255,255,.25);
    animation: impPulse 1.4s infinite ease-in-out;
    flex-shrink: 0;
  }
  @keyframes impPulse {
    0%, 100% { box-shadow: 0 0 0 3px rgba(255,255,255,.25); }
    50%      { box-shadow: 0 0 0 6px rgba(255,255,255,.05); }
  }
  .impersonation-banner .imp-msg span {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .impersonation-banner .imp-back {
    background: rgba(255,255,255,.95);
    color: #DC2626;
    border: 0;
    padding: 5px 12px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 11px;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    transition: transform .15s;
    flex-shrink: 0;
  }
  .impersonation-banner .imp-back:hover { transform: scale(1.04); }
  @media (max-width: 900px) {
    .impersonation-banner { left: 0; padding: 6px 10px; font-size: 11px; }
    .impersonation-banner .imp-msg span { font-size: 11px; }
    .impersonation-banner .imp-back { padding: 4px 10px; font-size: 10px; }
  }

  /* Banner de assinatura / trial (fixado no topo, respeita a sidebar) */
  .subscription-banner {
    position: fixed;
    top: 0;
    left: var(--sidebar-w);
    right: 0;
    z-index: 190;
    background: linear-gradient(135deg, #FEF3C7, #FDE68A);
    color: #92400E;
    padding: 6px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
    font-weight: 600;
    border-bottom: 1px solid #F59E0B;
    box-shadow: 0 4px 14px rgba(180,83,9,.15);
    flex-wrap: nowrap;
    min-height: 34px;
  }
  body.has-impersonation-banner .subscription-banner { top: 34px; }
  body.has-subscription-banner .main { padding-top: 34px; }
  body.has-impersonation-banner.has-subscription-banner .main { padding-top: 68px; }
  .subscription-banner .sub-msg {
    display: flex; align-items: center; gap: 8px;
    min-width: 0; flex: 1;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  .subscription-banner .sub-cta {
    background: #FF5500;
    color: #fff;
    padding: 5px 12px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 11px;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    transition: transform .15s;
  }
  .subscription-banner .sub-cta:hover { transform: scale(1.04); }
  @media (max-width: 900px) {
    .subscription-banner { left: 0; padding: 6px 10px; font-size: 11px; }
    .subscription-banner .sub-msg { font-size: 11px; }
    .subscription-banner .sub-cta { padding: 4px 10px; font-size: 10px; }
  }
</style>
</head>
@php
  $showSubBanner = !empty($subscriptionState) && (($subscriptionState['is_trial'] ?? false) || ($subscriptionState['show_warning'] ?? false));
  $bodyClasses = [];
  if (!empty($impersonation['active'])) $bodyClasses[] = 'has-impersonation-banner';
  if ($showSubBanner) $bodyClasses[] = 'has-subscription-banner';
@endphp
<body class="{{ implode(' ', $bodyClasses) }}">

@if(!empty($impersonation['active']))
  <div class="impersonation-banner">
    <div class="imp-msg">
      <span class="imp-dot"></span>
      <span>Visualizando como <strong>{{ $impersonation['target_user_name'] }}</strong></span>
    </div>
    <form method="POST" action="{{ route('superadmin.impersonate.leave') }}" style="margin:0;">
      @csrf
      <button type="submit" class="imp-back">⇦ Voltar</button>
    </form>
  </div>
@endif

@if($showSubBanner)
  <div class="subscription-banner">
    <div class="sub-msg">
      @if($subscriptionState['is_trial'])
        <span>🎁 Você está no período grátis. Faltam <strong>{{ $subscriptionState['days_left'] }} dia(s)</strong> — cadastre um pagamento antes que acabe.</span>
      @else
        <span>⚠ Sua assinatura vence em <strong>{{ $subscriptionState['days_left'] }} dia(s)</strong>.</span>
      @endif
    </div>
    <a href="{{ url('/admin/' . ($restaurant->slug ?? request()->route('slug')) . '/assinatura') }}" class="sub-cta">
      Ver assinatura →
    </a>
  </div>
@endif

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<aside class="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-text">Delivery<em>OS</em></div>
    <div class="sb-rest-name">🍕 {{ auth()->user()->restaurant_name ?? 'Meu Restaurante' }}</div>
  </div>

  <div class="sb-section-label">Principal</div>
  <div class="sb-item active" data-panel="dashboard" onclick="nav('dashboard',this)"><span class="sb-icon">▦</span> Dashboard</div>
  <div class="sb-item" data-panel="pedidos" onclick="nav('pedidos',this)"><span class="sb-icon">🧾</span> Pedidos <span class="sb-badge" id="sb-badge-orders">0</span></div>
  <div class="sb-item" data-panel="cardapio" onclick="nav('cardapio',this)"><span class="sb-icon">🍽️</span> Cardápio</div>

  <div class="sb-section-label">Gestão</div>
  <div class="sb-item" data-panel="cupons" onclick="nav('cupons',this)"><span class="sb-icon">🎟️</span> Cupons & Promoções</div>
  <div class="sb-item" data-panel="clientes" onclick="nav('clientes',this)"><span class="sb-icon">👥</span> Clientes <span class="sb-badge green" id="sb-badge-customers">0</span></div>
  <div class="sb-item" data-panel="entregadores" onclick="nav('entregadores',this)"><span class="sb-icon">🛵</span> Entregadores</div>
  <div class="sb-item" data-panel="avaliacoes" onclick="nav('avaliacoes',this)"><span class="sb-icon">⭐</span> Avaliações</div>

  <div class="sb-section-label">Análise</div>
  <div class="sb-item" data-panel="relatorios" onclick="nav('relatorios',this)"><span class="sb-icon">📊</span> Relatórios</div>

  <div class="sb-section-label">Configurações</div>
  <div class="sb-item" data-panel="configuracoes" onclick="nav('configuracoes',this)"><span class="sb-icon">⚙️</span> Configurações</div>
  <div class="sb-item" data-panel="suporte" onclick="nav('suporte',this)"><span class="sb-icon">🎫</span> Suporte <span class="sb-badge red" id="sb-badge-support" style="display:none;">0</span></div>
  <div class="sb-item" onclick="navToSettingsSection('notifications')"><span class="sb-icon">🔔</span> Notificações</div>
  <div class="sb-item" onclick="window.open('{{ route('storefront.show', ['slug' => $restaurantSlug]) }}','_blank')"><span class="sb-icon">🔗</span> Ver minha loja ↗</div>

  <div class="sb-bottom">
    <div class="sb-status">
      <div class="sb-status-dot"></div>
      <div>
        <div class="sb-status-text" id="sb-status-text">Loja fechada</div>
        <div class="sb-status-sub" id="sb-status-sub">Verifique seus horários</div>
      </div>
    </div>
    <div class="sb-profile">
      <div class="sb-avatar">👨‍🍳</div>
      <div>
        <div class="sb-pname">{{ auth()->user()->name }}</div>
        <div class="sb-prole">{{ str_replace('_', ' ', auth()->user()->role) }}</div>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}" style="padding: 8px 4px 0;">
      @csrf
      <button type="submit" class="sb-item" style="width:100%;justify-content:flex-start;border:none;background:transparent;">
        <span class="sb-icon">↩</span> Sair
      </button>
    </form>
  </div>
</aside>

<!-- ═══════════════ MAIN ═══════════════ -->
<div class="sidebar-backdrop" id="sidebar-backdrop" onclick="closeMobileSidebar()"></div>
<div class="main">
  <!-- TOPBAR -->
  <div class="topbar">
    <button type="button" class="mobile-menu-btn" onclick="openMobileSidebar()" aria-label="Abrir menu">☰</button>
    <div>
      <div class="topbar-title" id="topbar-title">Dashboard</div>
      <div class="topbar-sub" id="topbar-sub">Visão geral do seu restaurante</div>
    </div>
    <div class="topbar-spacer"></div>
    <div class="topbar-search">
      <span>🔍</span>
      <input type="search" id="topbar-search-input" placeholder="Buscar pedido, produto..." name="admin_search" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false">
    </div>
    <button class="store-status-btn" id="store-status-btn" onclick="toggleStoreStatus()">Loja: --</button>
    <button type="button" class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Alternar tema" title="Alternar tema">
      <span class="icon-light">🌙</span><span class="icon-dark">☀️</span>
    </button>
    <div class="topbar-btn" onclick="openNotificationsPanel()">
      🔔<div class="topbar-notif" id="topbar-notif-dot"></div>
    </div>
    <div class="topbar-btn" onclick="navToSettingsSection('general')">⚙️</div>
    <div class="topbar-time" id="clock"></div>
  </div>

  <!-- CONTENT -->
  <div class="content">
    @if (empty($panelData))
      <div class="card" style="margin-bottom: 14px; border-color: rgba(255,184,0,0.35);">
        <div class="card-body" style="color: var(--yellow); font-size: 13px;">
          Nao foi possivel carregar os dados do painel.
        </div>
      </div>
    @endif

    <!-- ═══ DASHBOARD ═══ -->
    <div class="panel active" id="panel-dashboard">
      <div class="kpi-row">
        <div class="kpi">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:var(--orange-d)">💰</div>
            <span class="kpi-trend up">↑ 18%</span>
          </div>
          <div class="kpi-val" id="kpi-revenue">R$2.840</div>
          <div class="kpi-label">Receita hoje</div>
          <div class="kpi-sub">vs. R$2.406 ontem</div>
        </div>
        <div class="kpi">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:var(--blue-d)">🧾</div>
            <span class="kpi-trend up">↑ 7%</span>
          </div>
          <div class="kpi-val" id="kpi-orders">47</div>
          <div class="kpi-label">Pedidos hoje</div>
          <div class="kpi-sub">3 em andamento agora</div>
        </div>
        <div class="kpi">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:var(--green-d)">🎯</div>
            <span class="kpi-trend up">↑ 3%</span>
          </div>
          <div class="kpi-val" id="kpi-ticket">R$60,40</div>
          <div class="kpi-label">Ticket médio</div>
          <div class="kpi-sub">vs. R$58,60 ontem</div>
        </div>
        <div class="kpi">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:var(--yellow-d)">⭐</div>
            <span class="kpi-trend dn">↓ 0.1</span>
          </div>
          <div class="kpi-val" id="kpi-rating">4.8</div>
          <div class="kpi-label">Avaliação média</div>
          <div class="kpi-sub">128 avaliações no mês</div>
        </div>
      </div>

      <div class="grid-3">
        <!-- Gráfico de vendas -->
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Vendas esta semana</div>
              <div class="card-sub">Por dia · últimos 7 dias</div>
            </div>
            <div class="card-action">Ver relatório</div>
          </div>
          <div class="card-body" id="weekly-sales-box">
            <div class="chart-bar-wrap">
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:45%;background:var(--card2)"></div>
                <div class="chart-bar-label">Seg</div>
              </div>
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:60%;background:var(--card2)"></div>
                <div class="chart-bar-label">Ter</div>
              </div>
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:38%;background:var(--card2)"></div>
                <div class="chart-bar-label">Qua</div>
              </div>
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:72%;background:var(--card2)"></div>
                <div class="chart-bar-label">Qui</div>
              </div>
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:88%;background:var(--orange)"></div>
                <div class="chart-bar-label">Sex</div>
              </div>
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:100%;background:var(--orange)"></div>
                <div class="chart-bar-label">Sáb</div>
              </div>
              <div class="chart-bar-col">
                <div class="chart-bar" style="height:55%;background:linear-gradient(to top,var(--orange),rgba(255,85,0,.3))" ></div>
                <div class="chart-bar-label">Dom</div>
              </div>
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:12px;">
              <div><div style="font-size:12px;color:var(--t3)">Total semana</div><div style="font-size:18px;font-weight:800;font-family:'Bricolage Grotesque',sans-serif" id="weekly-total">R$16.240</div></div>
              <div style="text-align:right"><div style="font-size:12px;color:var(--t3)">Pico</div><div style="font-size:14px;font-weight:700;color:var(--orange)">Sábado 20h</div></div>
            </div>
          </div>
        </div>

        <!-- Top produtos -->
        <div class="card">
          <div class="card-header">
            <div><div class="card-title">Mais pedidos hoje</div><div class="card-sub">Top 4 produtos</div></div>
          </div>
          <div class="card-body" id="top-products-list">
            <div class="prod-row">
              <div class="prod-emoji">🍕</div>
              <div><div class="prod-name">Margherita G</div><div class="prod-qty">18 pedidos</div></div>
              <div class="prod-bar-wrap"><div class="prod-bar" style="width:90%"></div></div>
              <div class="prod-val">R$684</div>
            </div>
            <div class="prod-row">
              <div class="prod-emoji">🍕</div>
              <div><div class="prod-name">Frango & Catupiry</div><div class="prod-qty">12 pedidos</div></div>
              <div class="prod-bar-wrap"><div class="prod-bar" style="width:60%"></div></div>
              <div class="prod-val">R$552</div>
            </div>
            <div class="prod-row">
              <div class="prod-emoji">🥤</div>
              <div><div class="prod-name">Coca-Cola 2L</div><div class="prod-qty">9 pedidos</div></div>
              <div class="prod-bar-wrap"><div class="prod-bar" style="width:45%"></div></div>
              <div class="prod-val">R$108</div>
            </div>
            <div class="prod-row">
              <div class="prod-emoji">🍰</div>
              <div><div class="prod-name">Petit Gâteau</div><div class="prod-qty">6 pedidos</div></div>
              <div class="prod-bar-wrap"><div class="prod-bar" style="width:30%"></div></div>
              <div class="prod-val">R$132</div>
            </div>
          </div>
        </div>
      </div>

      <div class="grid-2">
        <!-- Atividade recente -->
        <div class="card">
          <div class="card-header">
            <div><div class="card-title">Atividade recente</div><div class="card-sub">Últimas ações no restaurante</div></div>
          </div>
          <div class="card-body" id="activity-list">
            <div class="empty-state">Carregando atividades...</div>
          </div>
        </div>

        <!-- Resumo financeiro -->
        <div class="card">
          <div class="card-header">
            <div><div class="card-title">Formas de pagamento</div><div class="card-sub">Distribuição de hoje</div></div>
          </div>
          <div class="card-body">
            <div style="display:grid;gap:10px;">
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:10px;height:10px;border-radius:50%;background:var(--green);flex-shrink:0"></div>
                <div style="flex:1;font-size:13px;">PIX</div>
                <div style="width:120px;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div id="pay-pix-bar" style="width:52%;height:100%;background:var(--green);border-radius:3px;"></div></div>
                <div id="pay-pix-val" style="font-size:13px;font-weight:700;width:40px;text-align:right">52%</div>
              </div>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:10px;height:10px;border-radius:50%;background:var(--blue);flex-shrink:0"></div>
                <div style="flex:1;font-size:13px;">Cartão crédito</div>
                <div style="width:120px;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div id="pay-credit-bar" style="width:31%;height:100%;background:var(--blue);border-radius:3px;"></div></div>
                <div id="pay-credit-val" style="font-size:13px;font-weight:700;width:40px;text-align:right">31%</div>
              </div>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:10px;height:10px;border-radius:50%;background:var(--yellow);flex-shrink:0"></div>
                <div style="flex:1;font-size:13px;">Dinheiro</div>
                <div style="width:120px;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div id="pay-cash-bar" style="width:11%;height:100%;background:var(--yellow);border-radius:3px;"></div></div>
                <div id="pay-cash-val" style="font-size:13px;font-weight:700;width:40px;text-align:right">11%</div>
              </div>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:10px;height:10px;border-radius:50%;background:var(--purple);flex-shrink:0"></div>
                <div style="flex:1;font-size:13px;">Vale-refeição</div>
                <div style="width:120px;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div id="pay-meal-bar" style="width:6%;height:100%;background:var(--purple);border-radius:3px;"></div></div>
                <div id="pay-meal-val" style="font-size:13px;font-weight:700;width:40px;text-align:right">6%</div>
              </div>
            </div>
            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);display:flex;justify-content:space-between;">
              <div><div style="font-size:11px;color:var(--t3)">Total recebido</div><div id="pay-total" style="font-size:20px;font-weight:800;font-family:'Bricolage Grotesque',sans-serif;color:var(--green)">R$2.840</div></div>
              <div style="text-align:right"><div style="font-size:11px;color:var(--t3)">Taxa plataforma</div><div style="font-size:14px;font-weight:700;color:var(--t2)">R$0,00</div></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ PEDIDOS ═══ -->
    <div class="panel" id="panel-pedidos">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
        <button class="btn btn-primary" onclick="addNewOrder()">+ Simular novo pedido</button>
        <button class="btn btn-ghost" onclick="printOrders()">🖨️ Imprimir tudo</button>
        <button class="btn btn-ghost" onclick="openOrderHistory()">📋 Histórico</button>
          <div style="margin-left:auto;display:flex;gap:6px;flex-wrap:wrap;">
          <span class="pill" id="pill-delivery" style="background:var(--orange-d);color:var(--orange)">● Delivery: 18</span>
          <span class="pill" id="pill-retirada" style="background:var(--yellow-d);color:var(--yellow)">● Retirada: 5</span>
          <span class="pill" id="pill-mesa" style="background:var(--purple-d);color:var(--purple)">● Mesa: 3</span>
          </div>
      </div>
      <div class="filter-bar" role="search">
        <input type="text" id="order-filter-search" oninput="onOrderFilterChange()" placeholder="Buscar por nº do pedido ou cliente..." style="flex:1; min-width:220px;" />
        <select id="order-filter-type" onchange="onOrderFilterChange()">
          <option value="">Todos os tipos</option>
          <option value="delivery">Delivery</option>
          <option value="retirada">Retirada</option>
          <option value="mesa">Mesa</option>
        </select>
        <select id="order-filter-status" onchange="onOrderFilterChange()">
          <option value="">Todos os status</option>
          <option value="novo">Novo</option>
          <option value="preparo">Em preparo</option>
          <option value="saiu">Saiu p/ entrega</option>
          <option value="entregue">Entregue</option>
          <option value="cancelado">Cancelado</option>
        </select>
        <button class="btn-secondary" onclick="clearOrderFilter()" style="padding:8px 12px;">Limpar</button>
      </div>
      <div class="kanban-tabs" id="kanban-tabs" role="tablist" aria-label="Filtrar pedidos por status">
        <button type="button" class="kanban-tab active" data-tab="new" role="tab" aria-selected="true" onclick="setKanbanTab('new')">
          <span class="kt-dot" style="background:var(--orange)"></span>
          <span class="kt-label">Novos</span>
          <span class="kt-count" id="tab-cnt-new">0</span>
        </button>
        <button type="button" class="kanban-tab" data-tab="prep" role="tab" aria-selected="false" onclick="setKanbanTab('prep')">
          <span class="kt-dot" style="background:var(--blue)"></span>
          <span class="kt-label">Preparando</span>
          <span class="kt-count" id="tab-cnt-prep">0</span>
        </button>
        <button type="button" class="kanban-tab" data-tab="send" role="tab" aria-selected="false" onclick="setKanbanTab('send')">
          <span class="kt-dot" style="background:var(--yellow)"></span>
          <span class="kt-label">Saiu p/ entrega</span>
          <span class="kt-count" id="tab-cnt-send">0</span>
        </button>
        <button type="button" class="kanban-tab" data-tab="done" role="tab" aria-selected="false" onclick="setKanbanTab('done')">
          <span class="kt-dot" style="background:var(--green)"></span>
          <span class="kt-label">Entregues</span>
          <span class="kt-count" id="tab-cnt-done">0</span>
        </button>
        <button type="button" class="kanban-tab" data-tab="cancelado" role="tab" aria-selected="false" onclick="setKanbanTab('cancelado')">
          <span class="kt-dot" style="background:var(--red)"></span>
          <span class="kt-label">Cancelados</span>
          <span class="kt-count" id="tab-cnt-cancelado">0</span>
        </button>
      </div>
      <div class="kanban-swipe-hint" id="kanban-swipe-hint" aria-hidden="true">
        <span class="swipe-arrow left">‹</span>
        <span>Deslize para ver mais</span>
        <span class="swipe-arrow right">›</span>
      </div>
      <div class="kanban" id="kanban" data-mobile-tab="new">
        <!-- NOVOS -->
        <div data-kanban-status="new">
          <div class="kanban-col-head">
            <div class="kanban-col-dot" style="background:var(--orange)"></div>
            <div class="kanban-col-title">Novos</div>
            <div class="kanban-col-count" id="cnt-new">2</div>
          </div>
          <div id="col-new">
            <div class="order-card new-order">
              <div class="oc-top"><div class="oc-num">#1048</div><div class="oc-time">Há 2 min</div></div>
              <div class="oc-items">1× Margherita G<br>2× Coca-Cola 350ml<br><span style="color:var(--t3);font-size:11px;">Obs: sem azeitona</span></div>
              <div class="oc-footer"><div class="oc-value">R$64,00</div><span class="oc-type oc-delivery">Delivery</span></div>
              <button class="oc-btn oc-btn-confirm" onclick="moveOrder(this,'col-prep','cnt-prep');decrementCount('cnt-new');showToast('✅','Pedido #1048 confirmado','Enviado para preparo','green')">✓ Confirmar pedido</button>
            </div>
            <div class="order-card">
              <div class="oc-top"><div class="oc-num">#1049</div><div class="oc-time">Há 4 min</div></div>
              <div class="oc-items">1× Frango & Catupiry M<br>1× Petit Gâteau</div>
              <div class="oc-footer"><div class="oc-value">R$68,00</div><span class="oc-type oc-table">Mesa 4</span></div>
              <button class="oc-btn oc-btn-confirm" onclick="moveOrder(this,'col-prep','cnt-prep');decrementCount('cnt-new');showToast('✅','Pedido #1049 confirmado','Enviado para preparo','green')">✓ Confirmar pedido</button>
            </div>
          </div>
        </div>
        <!-- PREPARANDO -->
        <div data-kanban-status="prep">
          <div class="kanban-col-head">
            <div class="kanban-col-dot" style="background:var(--blue)"></div>
            <div class="kanban-col-title">Preparando</div>
            <div class="kanban-col-count" id="cnt-prep">1</div>
          </div>
          <div id="col-prep">
            <div class="order-card">
              <div class="oc-top"><div class="oc-num">#1047</div><div class="oc-time">Há 12 min</div></div>
              <div class="oc-items">2× Portuguesa G<br>1× Refrigerante 2L</div>
              <div class="oc-footer"><div class="oc-value">R$112,00</div><span class="oc-type oc-delivery">Delivery</span></div>
              <button class="oc-btn oc-btn-prep" onclick="moveOrder(this,'col-send','cnt-send');decrementCount('cnt-prep');showToast('🛵','Pedido #1047 saiu!','Entregador a caminho','blue')">🛵 Saiu para entrega</button>
            </div>
          </div>
        </div>
        <!-- SAIU -->
        <div data-kanban-status="send">
          <div class="kanban-col-head">
            <div class="kanban-col-dot" style="background:var(--yellow)"></div>
            <div class="kanban-col-title">Saiu p/ entrega</div>
            <div class="kanban-col-count" id="cnt-send">0</div>
          </div>
          <div id="col-send"></div>
        </div>
        <!-- ENTREGUES -->
        <div data-kanban-status="done">
          <div class="kanban-col-head">
            <div class="kanban-col-dot" style="background:var(--green)"></div>
            <div class="kanban-col-title">Entregues</div>
            <div class="kanban-col-count" id="cnt-done">3</div>
          </div>
          <div id="col-done">
            <div class="order-card" style="opacity:.6">
              <div class="oc-top"><div class="oc-num">#1044</div><div class="oc-time">Há 45 min</div></div>
              <div class="oc-items">1× Pizza 4 Queijos G</div>
              <div class="oc-footer"><div class="oc-value">R$58,00</div><span class="oc-type oc-delivery">Delivery</span></div>
            </div>
          </div>
        </div>
        <!-- CANCELADOS -->
        <div data-kanban-status="cancelado">
          <div class="kanban-col-head">
            <div class="kanban-col-dot" style="background:var(--red)"></div>
            <div class="kanban-col-title">Cancelados</div>
            <div class="kanban-col-count" id="cnt-cancelado">0</div>
          </div>
          <div id="col-cancelado"></div>
        </div>
      </div>
    </div>

    <!-- ═══ CARDÁPIO ═══ -->
    <div class="panel" id="panel-cardapio">
        <div class="menu-toolbar">
        <div class="search-field"><span>🔍</span><input type="text" id="products-search-input" placeholder="Buscar produto..."></div>
        <button class="btn btn-ghost" onclick="toggleProductSort()">↑↓ Reordenar</button>
        <button class="btn btn-ghost" onclick="triggerProductImport()">📥 Importar CSV</button>
        <button class="btn btn-primary" onclick="openModal()">+ Novo produto</button>
      </div>
      <div class="cat-pills" id="menu-categories">
        <div class="cat-pill active" onclick="filterCat(this)">Todos (24)</div>
        <div class="cat-pill" onclick="filterCat(this)">🍕 Pizzas (12)</div>
        <div class="cat-pill" onclick="filterCat(this)">🥗 Entradas (4)</div>
        <div class="cat-pill" onclick="filterCat(this)">🥤 Bebidas (6)</div>
        <div class="cat-pill" onclick="filterCat(this)">🍰 Sobremesas (2)</div>
        <div class="cat-pill" onclick="filterCat(this)">🔥 Promoções (3)</div>
      </div>
      <div class="products-grid" id="products-grid">
        <div class="product-card">
          <div class="product-img" style="background:rgba(255,85,0,.08)">🍕</div>
          <div class="product-body">
            <div class="product-name">Pizza Margherita</div>
            <div class="product-desc">Molho de tomate, mussarela fresca, manjericão, azeite. P/M/G</div>
            <div class="product-footer"><div class="product-price">R$38,00</div><span class="product-badge badge-active">Ativo</span></div>
            <div class="product-actions">
              <button class="btn-edit" onclick="openModal()">✏️ Editar</button>
              <button class="btn-toggle">✓ Ativo</button>
            </div>
          </div>
        </div>
        <div class="product-card">
          <div class="product-img" style="background:rgba(77,159,255,.08)">🍕</div>
          <div class="product-body">
            <div class="product-name">Frango & Catupiry</div>
            <div class="product-desc">Frango desfiado temperado, catupiry original, azeitona verde</div>
            <div class="product-footer"><div class="product-price">R$44,00</div><span class="product-badge badge-promo">Promoção</span></div>
            <div class="product-actions">
              <button class="btn-edit" onclick="openModal()">✏️ Editar</button>
              <button class="btn-toggle">✓ Ativo</button>
            </div>
          </div>
        </div>
        <div class="product-card">
          <div class="product-img" style="background:rgba(255,69,96,.06)">🍕</div>
          <div class="product-body">
            <div class="product-name">Pizza de Atum</div>
            <div class="product-desc">Atum em lascas, cebola, azeitona preta, molho de tomate</div>
            <div class="product-footer"><div class="product-price">R$42,00</div><span class="product-badge badge-off">Esgotado</span></div>
            <div class="product-actions">
              <button class="btn-edit" onclick="openModal()">✏️ Editar</button>
              <button class="btn-toggle off">✗ Pausado</button>
            </div>
          </div>
        </div>
        <div class="product-card">
          <div class="product-img" style="background:rgba(0,200,150,.06)">🥤</div>
          <div class="product-body">
            <div class="product-name">Coca-Cola 2L</div>
            <div class="product-desc">Gelada, entregue lacrada</div>
            <div class="product-footer"><div class="product-price">R$14,00</div><span class="product-badge badge-active">Ativo</span></div>
            <div class="product-actions">
              <button class="btn-edit" onclick="openModal()">✏️ Editar</button>
              <button class="btn-toggle">✓ Ativo</button>
            </div>
          </div>
        </div>
        <div class="product-card">
          <div class="product-img" style="background:rgba(255,184,0,.06)">🍰</div>
          <div class="product-body">
            <div class="product-name">Petit Gâteau</div>
            <div class="product-desc">Bolo quente com recheio líquido de chocolate + sorvete de creme</div>
            <div class="product-footer"><div class="product-price">R$22,00</div><span class="product-badge badge-active">Ativo</span></div>
            <div class="product-actions">
              <button class="btn-edit" onclick="openModal()">✏️ Editar</button>
              <button class="btn-toggle">✓ Ativo</button>
            </div>
          </div>
        </div>
        <div class="product-card" style="border:1.5px dashed var(--border);cursor:pointer;display:flex;align-items:center;justify-content:center;min-height:200px;" onclick="openModal()">
          <div style="text-align:center;color:var(--t3)">
            <div style="font-size:32px;margin-bottom:8px">+</div>
            <div style="font-size:13px;font-weight:600">Adicionar produto</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ CUPONS ═══ -->
    <div class="panel" id="panel-cupons">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;">
        <button class="btn btn-primary" onclick="createCouponPrompt()">+ Criar cupom</button>
        <button class="btn btn-ghost" onclick="openCouponReport()">📊 Ver relatório de uso</button>
      </div>
      <div class="coupon-grid" id="coupon-grid">
        <div class="empty-state">Carregando cupons...</div>
      </div>
    </div>

    <!-- ═══ CLIENTES ═══ -->
    <div class="panel" id="panel-clientes">
      <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
        <div class="search-field" style="max-width:300px;"><span>🔍</span><input type="text" id="customers-search-input" placeholder="Buscar cliente..."></div>
        <button class="btn btn-ghost" onclick="openCampaignModal()">📧 Enviar campanha</button>
        <button class="btn btn-ghost" onclick="exportCustomersCsv()">📊 Exportar CSV</button>
        <div style="margin-left:auto;display:flex;gap:6px;">
          <span class="pill" id="customers-vip" style="background:var(--green-d);color:var(--green)">VIP: 0</span>
          <span class="pill" id="customers-recurrent" style="background:var(--blue-d);color:var(--blue)">Recorrentes: 0</span>
          <span class="pill" id="customers-inactive" style="background:var(--red-d);color:var(--red)">Inativos: 0</span>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title">Todos os clientes</div><div class="card-action">Segmentar</div></div>
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
          <thead>
            <tr>
              <th style="text-align:left;padding:12px 20px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Cliente</th>
              <th style="text-align:left;padding:12px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Pedidos</th>
              <th style="text-align:left;padding:12px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Total gasto</th>
              <th style="text-align:left;padding:12px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Pontos</th>
              <th style="text-align:left;padding:12px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Segmento</th>
              <th style="text-align:left;padding:12px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Último pedido</th>
              <th style="text-align:left;padding:12px;background:var(--card2);color:var(--t3);font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;">Ações</th>
            </tr>
          </thead>
          <tbody id="customers-tbody">
            <tr>
              <td colspan="7" class="empty-state">Carregando clientes...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ═══ ENTREGADORES ═══ -->
    <div class="panel" id="panel-entregadores">
      <div style="display:flex;gap:10px;margin-bottom:20px;">
        <button class="btn btn-primary" onclick="createDriverPrompt()">+ Cadastrar entregador</button>
        <button class="btn btn-ghost" onclick="openDriverReport()">📊 Relatório de corridas</button>
      </div>
      <div class="grid-2">
        <div class="card">
          <div class="card-header"><div class="card-title">Entregadores</div><div class="card-sub" id="drivers-online-sub">3 online agora</div></div>
          <div class="card-body" id="drivers-list">
            <div class="entregador-row">
              <div class="ent-avatar">🛵</div>
              <div><div class="ent-name">João Motoboy</div><div class="ent-status" style="color:var(--green)">● Online · Em corrida</div></div>
              <div class="ent-stats">
                <div><div class="ent-stat-val">8</div><div class="ent-stat-lbl">Corridas hoje</div></div>
                <div><div class="ent-stat-val">⭐4.9</div><div class="ent-stat-lbl">Avaliação</div></div>
              </div>
              <span class="ent-badge ent-busy">Em corrida</span>
            </div>
            <div class="entregador-row">
              <div class="ent-avatar">🛵</div>
              <div><div class="ent-name">Pedro Delivery</div><div class="ent-status" style="color:var(--green)">● Online · Disponível</div></div>
              <div class="ent-stats">
                <div><div class="ent-stat-val">5</div><div class="ent-stat-lbl">Corridas hoje</div></div>
                <div><div class="ent-stat-val">⭐4.7</div><div class="ent-stat-lbl">Avaliação</div></div>
              </div>
              <span class="ent-badge ent-online">Disponível</span>
            </div>
            <div class="entregador-row">
              <div class="ent-avatar">🚲</div>
              <div><div class="ent-name">Lucas Ciclista</div><div class="ent-status" style="color:var(--t3)">● Offline</div></div>
              <div class="ent-stats">
                <div><div class="ent-stat-val">0</div><div class="ent-stat-lbl">Corridas hoje</div></div>
                <div><div class="ent-stat-val">⭐4.8</div><div class="ent-stat-lbl">Avaliação</div></div>
              </div>
              <span class="ent-badge ent-offline">Offline</span>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div class="card-title">Corridas em andamento</div><div class="card-sub">Rastreamento ao vivo</div></div>
          <div class="card-body" id="active-rides-box">
            <div style="background:var(--card2);border-radius:10px;height:200px;display:flex;align-items:center;justify-content:center;margin-bottom:12px;position:relative;overflow:hidden;">
              <div style="position:absolute;inset:0;background:linear-gradient(135deg,rgba(77,159,255,.05),rgba(0,200,150,.05));"></div>
              <div style="text-align:center;color:var(--t3);">
                <div style="font-size:32px;margin-bottom:8px;">🗺️</div>
                <div style="font-size:13px;">Mapa de rastreamento</div>
                <div style="font-size:11px;margin-top:4px;">João está a 1,2km do cliente</div>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;background:var(--card2);border-radius:8px;padding:12px;">
              <div style="width:8px;height:8px;border-radius:50%;background:var(--green);animation:pulse-dot 2s infinite;flex-shrink:0;"></div>
              <div><div style="font-size:13px;font-weight:600;">Pedido #1047 — João Motoboy</div><div style="font-size:11px;color:var(--t3);margin-top:2px;">Previsão: chega em ~8 minutos</div></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ AVALIAÇÕES ═══ -->
    <div class="panel" id="panel-avaliacoes">
      <div class="grid-2" style="margin-bottom:14px;">
        <div class="card">
          <div class="card-body" id="review-summary-main" style="display:flex;align-items:center;gap:24px;">
            <div style="text-align:center;">
              <div style="font-family:'Bricolage Grotesque',sans-serif;font-size:64px;font-weight:800;line-height:1;color:var(--yellow)">4.8</div>
              <div style="color:var(--yellow);font-size:20px;letter-spacing:3px;margin:6px 0;">★★★★★</div>
              <div style="font-size:12px;color:var(--t3);">128 avaliações</div>
            </div>
            <div style="flex:1;display:grid;gap:8px;">
              <div style="display:flex;align-items:center;gap:8px;font-size:12px;"><span style="color:var(--t3);width:16px;">5★</span><div style="flex:1;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div style="width:78%;height:100%;background:var(--yellow);border-radius:3px;"></div></div><span style="color:var(--t2);width:24px;">78%</span></div>
              <div style="display:flex;align-items:center;gap:8px;font-size:12px;"><span style="color:var(--t3);width:16px;">4★</span><div style="flex:1;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div style="width:14%;height:100%;background:var(--yellow);border-radius:3px;"></div></div><span style="color:var(--t2);width:24px;">14%</span></div>
              <div style="display:flex;align-items:center;gap:8px;font-size:12px;"><span style="color:var(--t3);width:16px;">3★</span><div style="flex:1;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div style="width:5%;height:100%;background:var(--yellow);border-radius:3px;"></div></div><span style="color:var(--t2);width:24px;">5%</span></div>
              <div style="display:flex;align-items:center;gap:8px;font-size:12px;"><span style="color:var(--t3);width:16px;">2★</span><div style="flex:1;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div style="width:2%;height:100%;background:var(--red);border-radius:3px;"></div></div><span style="color:var(--t2);width:24px;">2%</span></div>
              <div style="display:flex;align-items:center;gap:8px;font-size:12px;"><span style="color:var(--t3);width:16px;">1★</span><div style="flex:1;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div style="width:1%;height:100%;background:var(--red);border-radius:3px;"></div></div><span style="color:var(--t2);width:24px;">1%</span></div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-body" id="review-summary-categories" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="rstat"><div class="rstat-val" style="color:var(--green)">4.9</div><div class="rstat-label">Comida</div></div>
            <div class="rstat"><div class="rstat-val" style="color:var(--blue)">4.7</div><div class="rstat-label">Entrega</div></div>
            <div class="rstat"><div class="rstat-val" style="color:var(--yellow)">4.8</div><div class="rstat-label">Embalagem</div></div>
            <div class="rstat"><div class="rstat-val" style="color:var(--orange)">4.8</div><div class="rstat-label">Atendimento</div></div>
          </div>
        </div>
      </div>
      <div id="reviews-list">
      <div class="review-card">
        <div class="review-top"><div><div class="rev-stars">★★★★★</div><div class="rev-author">Maria Silva</div></div><div class="rev-time">Hoje, 20:14</div></div>
        <div class="rev-text">"Pizza chegou quentinha e no tempo certo. Recheio generoso, massa fininha do jeito que eu gosto. Com certeza vou pedir de novo!"</div>
        <button class="rev-reply-btn">↩ Responder</button>
      </div>
      <div class="review-card">
        <div class="review-top"><div><div class="rev-stars">★★★★☆</div><div class="rev-author">Carlos Andrade</div></div><div class="rev-time">Ontem, 19:32</div></div>
        <div class="rev-text">"Boa pizza, chegou dentro do prazo. Só achei a embalagem um pouco amassada, mas a pizza em si estava perfeita."</div>
        <button class="rev-reply-btn">↩ Responder</button>
      </div>
      <div class="review-card" style="border:1px solid rgba(255,69,96,.2);">
        <div class="review-top"><div><div class="rev-stars" style="color:var(--red)">★★☆☆☆</div><div class="rev-author">Paulo R. <span style="font-weight:400;color:var(--t3)">(requer atenção)</span></div></div><div class="rev-time">Há 2 dias</div></div>
        <div class="rev-text">"Pedido chegou 40 minutos atrasado e frio. Pizzas coladas uma na outra. Decepcionante considerando as boas avaliações."</div>
        <button class="rev-reply-btn" style="background:var(--red-d);color:var(--red);">↩ Responder urgente</button>
      </div>
      </div>
    </div>

    <!-- ═══ RELATÓRIOS ═══ -->
    <div class="panel" id="panel-relatorios">
      <div class="report-toolbar">
        <div class="report-ranges">
          <button class="btn btn-ghost" id="report-range-today" onclick="setReportRange('today')">Hoje</button>
          <button class="btn btn-ghost" id="report-range-week" onclick="setReportRange('week')">7 dias</button>
          <button class="btn btn-ghost" id="report-range-month" onclick="setReportRange('month')">30 dias</button>
        </div>
        <div class="report-actions">
          <button class="btn btn-ghost" onclick="exportReportCsv()">📥 Exportar CSV</button>
          <button class="btn btn-primary" onclick="exportReportPdf()">📄 Exportar PDF</button>
        </div>
      </div>
      <div class="kpi-row" style="margin-bottom:16px;">
        <div class="kpi"><div class="kpi-top"><div class="kpi-icon" style="background:var(--orange-d)">💰</div></div><div class="kpi-val" id="report-revenue">R$0</div><div class="kpi-label">Receita do mês</div></div>
        <div class="kpi"><div class="kpi-top"><div class="kpi-icon" style="background:var(--blue-d)">🧾</div></div><div class="kpi-val" id="report-orders">0</div><div class="kpi-label">Pedidos no mês</div></div>
        <div class="kpi"><div class="kpi-top"><div class="kpi-icon" style="background:var(--green-d)">👤</div></div><div class="kpi-val" id="report-customers">0</div><div class="kpi-label">Clientes únicos</div></div>
        <div class="kpi"><div class="kpi-top"><div class="kpi-icon" style="background:var(--purple-d)">🎟️</div></div><div class="kpi-val" id="report-ticket">R$0</div><div class="kpi-label">Ticket médio</div></div>
      </div>
      <div class="report-layout">
        <div class="report-stack">
          <div class="report-chart-card">
            <div class="report-chart-head">
              <div class="report-chart-title">Vendas por dia</div>
              <div class="report-chart-sub">Colunas verticais por faturamento</div>
            </div>
            <div id="report-sales-chart" class="rpt-chart">
              <div class="empty-state" style="padding:28px 0;">Carregando vendas...</div>
            </div>
          </div>

          <div class="report-chart-card">
            <div class="report-chart-head">
              <div class="report-chart-title">Pedidos por hora</div>
              <div class="report-chart-sub">Pico às <strong id="report-peak-hour">--:--</strong></div>
            </div>
            <div id="report-hourly-chart" class="rpt-chart rpt-chart-small">
              <div class="empty-state" style="padding:24px 0;">Carregando horários...</div>
            </div>
          </div>

          <div class="report-chart-card">
            <div class="report-chart-head">
              <div class="report-chart-title">Receita por dia da semana</div>
              <div class="report-chart-sub">Últimos 30 dias</div>
            </div>
            <div id="report-weekday-chart" class="rpt-chart rpt-chart-small">
              <div class="empty-state" style="padding:24px 0;">Carregando semana...</div>
            </div>
          </div>
        </div>

        <div class="report-stack">
          <div class="report-breakdown" id="report-status-breakdown">
            <h4>Pedidos por status</h4>
            <div class="empty-state">Carregando status...</div>
          </div>

          <div class="report-breakdown" id="report-type-breakdown">
            <h4>Tipos de pedido</h4>
            <div class="empty-state">Carregando tipos...</div>
          </div>

          <div class="report-breakdown" id="report-payment-breakdown">
            <h4>Receita por pagamento</h4>
            <div class="empty-state">Carregando pagamentos...</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ CONFIGURAÇÕES ═══ -->
    <div class="panel" id="panel-configuracoes">
      <div class="settings-grid">
        <div>
          <div class="settings-nav-item active" id="settings-nav-general" onclick="settingsNav(this, 'general')"><span>🏪</span> Meu restaurante</div>
          <div class="settings-nav-item" id="settings-nav-hours" onclick="settingsNav(this, 'hours')"><span>🕐</span> Horários</div>
          <div class="settings-nav-item" id="settings-nav-delivery" onclick="settingsNav(this, 'delivery')"><span>🛵</span> Entrega & taxas</div>
          <div class="settings-nav-item" id="settings-nav-payments" onclick="settingsNav(this, 'payments')"><span>💳</span> Pagamentos</div>
          <div class="settings-nav-item" id="settings-nav-notifications" onclick="settingsNav(this, 'notifications')"><span>🔔</span> Notificações</div>
          <div class="settings-nav-item" id="settings-nav-appearance" onclick="settingsNav(this, 'appearance')"><span>🎨</span> Aparência da loja</div>
          <div class="settings-nav-item" id="settings-nav-security" onclick="settingsNav(this, 'security')"><span>🔐</span> Conta & segurança</div>
          <div class="settings-nav-item" id="settings-nav-fiscal" onclick="settingsNav(this, 'fiscal')"><span>🧾</span> NFC/NFE</div>
        </div>
        <div class="card">
          <div class="card-header"><div><div class="card-title" id="settings-section-title">Meu restaurante</div><div class="card-sub" id="settings-section-subtitle">Informações públicas da sua loja</div></div></div>
          <div class="card-body">
            <div class="settings-form settings-panel-section" id="settings-section-general">
              <div class="form-row">
                <div class="form-group"><label>Nome do restaurante</label><input class="form-input" id="settings-name" type="text" value="Pizzaria do Zé"></div>
                <div class="form-group"><label>Categoria</label><select class="form-select" id="settings-category"><option>Pizza</option><option>Hamburguer</option><option>Japonesa</option></select></div>
              </div>
              <div class="form-group"><label>Descrição</label><textarea class="form-textarea" id="settings-description">As melhores pizzas artesanais da cidade, feitas no forno a lenha desde 1998.</textarea></div>
              <div class="form-row">
                <div class="form-group">
                  <label>Tipo de cadastro</label>
                  <select class="form-select" id="settings-person-type">
                    <option value="cnpj">Empresa / MEI (CNPJ)</option>
                    <option value="cpf">Pessoa Física (CPF)</option>
                  </select>
                </div>
                <div class="form-group">
                  <label id="settings-document-label">CNPJ</label>
                  <input class="form-input" id="settings-cnpj" type="text" placeholder="00.000.000/0000-00">
                </div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Telefone / WhatsApp</label><input class="form-input" id="settings-phone" type="text" value="(11) 98765-4321"></div>
                <div class="form-group"><label>Endereço</label><input class="form-input" id="settings-address" type="text" value="Rua das Pizzas, 123 — Moema, São Paulo/SP"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Instagram</label><input class="form-input" id="settings-instagram" type="text" value="@pizzariadoze"></div>
                <div class="form-group"><label>URL da loja</label><input class="form-input" id="settings-url" type="text" value="deliveryos.com/pizzariadoze"></div>
              </div>
              <div class="toggle-row">
                <div class="toggle-info">Loja visível ao público <span>Quando desativado, a loja fica em modo manutenção</span></div>
                <div class="toggle-sw" id="settings-public-toggle" onclick="this.classList.toggle('off')"></div>
              </div>
              <div class="toggle-row">
                <div class="toggle-info">Aceitar novos pedidos <span>Pause temporariamente sem fechar a loja</span></div>
                <div class="toggle-sw" id="settings-accepting-toggle" onclick="this.classList.toggle('off')"></div>
              </div>
              <div class="save-bar">
                <button class="btn btn-ghost" onclick="restoreSettingsDefaults('general')">Restaurar padrão</button>
                <button class="btn btn-primary settings-save-btn" data-section="general" onclick="saveSettings('general')">Salvar alterações</button>
              </div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-hours" style="display:none;">
              <div class="schedule-grid">
                <div class="schedule-row"><div class="schedule-day">Segunda</div><div class="schedule-time"><input class="time-input" id="hours-mon-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-mon-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-mon-enabled" onclick="this.classList.toggle('off')"></div></div>
                <div class="schedule-row"><div class="schedule-day">Terça</div><div class="schedule-time"><input class="time-input" id="hours-tue-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-tue-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-tue-enabled" onclick="this.classList.toggle('off')"></div></div>
                <div class="schedule-row"><div class="schedule-day">Quarta</div><div class="schedule-time"><input class="time-input" id="hours-wed-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-wed-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-wed-enabled" onclick="this.classList.toggle('off')"></div></div>
                <div class="schedule-row"><div class="schedule-day">Quinta</div><div class="schedule-time"><input class="time-input" id="hours-thu-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-thu-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-thu-enabled" onclick="this.classList.toggle('off')"></div></div>
                <div class="schedule-row"><div class="schedule-day">Sexta</div><div class="schedule-time"><input class="time-input" id="hours-fri-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-fri-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-fri-enabled" onclick="this.classList.toggle('off')"></div></div>
                <div class="schedule-row"><div class="schedule-day">Sábado</div><div class="schedule-time"><input class="time-input" id="hours-sat-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-sat-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-sat-enabled" onclick="this.classList.toggle('off')"></div></div>
                <div class="schedule-row"><div class="schedule-day">Domingo</div><div class="schedule-time"><input class="time-input" id="hours-sun-open" type="time"><span class="time-sep">até</span><input class="time-input" id="hours-sun-close" type="time"></div><div class="schedule-toggle toggle-sw" id="hours-sun-enabled" onclick="this.classList.toggle('off')"></div></div>
              </div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('hours')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" data-section="hours" onclick="saveSettings('hours')">Salvar horários</button></div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-delivery" style="display:none;">
              <div class="form-row">
                <div class="form-group"><label>Raio de entrega (km)</label><input class="form-input" id="delivery-radius" type="number" min="0" step="0.1"></div>
                <div class="form-group"><label>Taxa base (R$)</label><input class="form-input" id="delivery-fee" type="number" min="0" step="0.01"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Frete grátis acima de (R$)</label><input class="form-input" id="delivery-free-over" type="number" min="0" step="0.01"></div>
                <div class="form-group"><label>Pedido mínimo (R$)</label><input class="form-input" id="delivery-min-order" type="number" min="0" step="0.01"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Tempo médio (min)</label><input class="form-input" id="delivery-time" type="number" min="0"></div>
                <div class="form-group"></div>
              </div>
              <div class="toggle-row"><div class="toggle-info">Permitir retirada no local</div><div class="toggle-sw" id="delivery-pickup" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Permitir pedido de mesa (QR)</div><div class="toggle-sw" id="delivery-dinein" onclick="this.classList.toggle('off')"></div></div>
              <div class="form-group"><label>Link de instalação do App do Motoboy</label><input class="form-input" id="delivery-driver-app-url" type="text" readonly></div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button class="btn btn-ghost" type="button" onclick="copyDriverAppLink()">Copiar link do app</button>
                <button class="btn btn-ghost" type="button" onclick="openDriverAppLink()">Abrir página de instalação</button>
              </div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('delivery')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" data-section="delivery" onclick="saveSettings('delivery')">Salvar entrega</button></div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-payments" style="display:none;">
              <div class="toggle-row"><div class="toggle-info">Aceitar PIX</div><div class="toggle-sw" id="payments-pix" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Aceitar cartão</div><div class="toggle-sw" id="payments-card" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Aceitar dinheiro</div><div class="toggle-sw" id="payments-cash" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Aceitar vale-refeição</div><div class="toggle-sw" id="payments-meal" onclick="this.classList.toggle('off')"></div></div>
              <div class="form-group"><label>Chave PIX</label><input class="form-input" id="payments-pix-key" type="text" placeholder="email/cpf/telefone/chave aleatória"></div>
              <div class="card" style="margin-top:10px;">
                <div class="card-body" style="display:grid;gap:12px;">
                  <div style="font-size:13px;color:var(--t2);">Gateways online (SaaS): conecte sua conta para receber online.</div>
                  <div class="form-row">
                    <div class="card" style="background:var(--card2);border:1px solid var(--border);">
                      <div class="card-body" style="display:grid;gap:8px;">
                        <div style="font-weight:700;">Mercado Pago</div>
                        <div id="payments-mp-status" style="font-size:12px;color:var(--t2);">Status: não conectado</div>
                        <div id="payments-mp-account" style="font-size:11px;color:var(--t3);">Conta: --</div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                          <button class="btn btn-ghost" type="button" onclick="connectPaymentProvider('mercadopago')">Conectar</button>
                          <button class="btn btn-ghost" type="button" onclick="disconnectPaymentProvider('mercadopago')">Desconectar</button>
                        </div>
                      </div>
                    </div>
                    <div class="card" style="background:var(--card2);border:1px solid var(--border);">
                      <div class="card-body" style="display:grid;gap:8px;">
                        <div style="font-weight:700;">Stripe</div>
                        <div id="payments-stripe-status" style="font-size:12px;color:var(--t2);">Status: não conectado</div>
                        <div id="payments-stripe-account" style="font-size:11px;color:var(--t3);">Conta: --</div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                          <button class="btn btn-ghost" type="button" onclick="connectPaymentProvider('stripe')">Conectar</button>
                          <button class="btn btn-ghost" type="button" onclick="disconnectPaymentProvider('stripe')">Desconectar</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div style="font-size:11px;color:var(--t3);line-height:1.5;">Ambiente de operação é definido pela plataforma (owner). Restaurantes apenas conectam/desconectam suas contas.</div>
                </div>
              </div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('payments')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" data-section="payments" onclick="saveSettings('payments')">Salvar pagamentos</button></div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-notifications" style="display:none;">
              <div class="toggle-row"><div class="toggle-info">Som em novo pedido</div><div class="toggle-sw" id="notifications-sound" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Notificar no WhatsApp</div><div class="toggle-sw" id="notifications-whatsapp" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Notificar por e-mail</div><div class="toggle-sw" id="notifications-email" onclick="this.classList.toggle('off')"></div></div>
              <div class="card" style="margin-top:10px;">
                <div class="card-body" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                  <div style="font-size:13px;color:var(--t2);">Conexão WhatsApp (Evolution)</div>
                  <span class="pill" id="wa-conn-state" style="background:var(--card2);color:var(--t3)">Verificando...</span>
                  <span class="pill" id="wa-conn-instance" style="background:var(--card2);color:var(--t3)">Instância: --</span>
                  <button class="btn btn-ghost" id="wa-connect-btn" type="button" onclick="openWhatsappQrModal()">🔗 Conectar QR Code</button>
                  <button class="btn btn-ghost" id="wa-disconnect-btn" type="button" onclick="disconnectWhatsapp()">⛔ Desconectar</button>
                </div>
              </div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('notifications')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" data-section="notifications" onclick="saveSettings('notifications')">Salvar notificações</button></div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-appearance" style="display:none;">
              <div class="form-row">
                <div class="form-group"><label>Cor principal</label><input class="form-input" id="appearance-primary" type="text" placeholder="#FF5500"></div>
                <div class="form-group"><label>Cor secundária</label><input class="form-input" id="appearance-secondary" type="text" placeholder="#FFE500"></div>
              </div>
              <div class="form-group"><label>Tema da loja</label><select class="form-select" id="appearance-theme"><option value="moderno">Moderno</option><option value="minimal">Minimal</option><option value="classico">Clássico</option></select></div>
              <div class="form-group"><label>URL do banner</label><input class="form-input" id="appearance-banner" type="text" placeholder="https://..."></div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('appearance')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" data-section="appearance" onclick="saveSettings('appearance')">Salvar aparência</button></div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-security" style="display:none;">
              <div class="toggle-row"><div class="toggle-info">Exigir confirmação em ações críticas</div><div class="toggle-sw" id="security-critical" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Sessão expira automaticamente</div><div class="toggle-sw" id="security-session-toggle" onclick="this.classList.toggle('off')"></div></div>
              <div class="toggle-row"><div class="toggle-info">Permitir recuperação de senha por WhatsApp</div><div class="toggle-sw" id="security-password-reset-toggle" onclick="this.classList.toggle('off')"></div></div>
              <div class="form-group"><label>Expiração da sessão (min)</label><input class="form-input" id="security-session-min" type="number" min="5" step="5"></div>
              <div class="form-group"><label>Login/cadastro da loja online</label><select class="form-select" id="security-customer-auth-mode"><option value="guest">Sem login (checkout livre)</option><option value="optional">Login opcional</option><option value="required">Login obrigatório para pedir</option></select></div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('security')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" data-section="security" onclick="saveSettings('security')">Salvar segurança</button></div>
            </div>

            <div class="settings-form settings-panel-section" id="settings-section-fiscal" style="display:none;">
              <div id="fiscal-cpf-warning" style="display:none; background:#fff7ed; border:1px solid #fdba74; color:#7c2d12; border-radius:12px; padding:16px 18px; margin-bottom:16px;">
                <div style="font-weight:700; margin-bottom:6px;">⚠️ Emissão de nota fiscal indisponível</div>
                <div style="font-size:13px; line-height:1.5;">
                  Seu restaurante está cadastrado como <strong>Pessoa Física (CPF)</strong>. A emissão de NFC-e/NF-e exige um <strong>CNPJ</strong> como emitente.<br>
                  Se você já é MEI, cadastre o CNPJ do MEI na aba <strong>Geral</strong> (trocando o tipo para "Empresa / MEI (CNPJ)"). Caso ainda não seja MEI, é possível regularizar em <a href="https://www.gov.br/empresas-e-negocios/pt-br/empreendedor" target="_blank" rel="noopener">gov.br/empreendedor</a>.
                </div>
              </div>
              <div id="fiscal-form-body">
              <div class="form-row">
                <div class="form-group"><label>CNPJ emitente</label><input class="form-input" id="fiscal-cnpj" type="text" placeholder="00.000.000/0000-00"></div>
                <div class="form-group"><label>Razao social</label><input class="form-input" id="fiscal-razao-social" type="text" placeholder="Razao social da empresa"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Nome fantasia</label><input class="form-input" id="fiscal-nome-fantasia" type="text" placeholder="Nome fantasia"></div>
                <div class="form-group"><label>Email fiscal</label><input class="form-input" id="fiscal-email" type="email" placeholder="fiscal@empresa.com" autocomplete="off"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Inscricao estadual</label><input class="form-input" id="fiscal-ie" type="text" placeholder="Opcional"></div>
                <div class="form-group"><label>Inscricao municipal</label><input class="form-input" id="fiscal-im" type="text" placeholder="Opcional"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Regime tributario</label><select class="form-select" id="fiscal-regime"><option value="1">1 - Simples Nacional</option><option value="2">2 - Simples c/ sublimite</option><option value="3">3 - Regime Normal</option><option value="4">4 - Simples Nacional - MEI</option></select></div>
                <div class="form-group"><label>CSC (NFC-e)</label><input class="form-input" id="fiscal-csc" type="text" placeholder="Codigo de Seguranca do Contribuinte"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>ID Token CSC (homologacao)</label><input class="form-input" id="fiscal-csc-id" type="text" placeholder="Ex.: 000001"></div>
                <div class="form-group"><label>UF</label><input class="form-input" id="fiscal-uf" type="text" maxlength="2" placeholder="PR"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Municipio</label><input class="form-input" id="fiscal-municipio" type="text" placeholder="Curitiba"></div>
                <div class="form-group"><label>Bairro</label><input class="form-input" id="fiscal-bairro" type="text" placeholder="Centro"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Logradouro</label><input class="form-input" id="fiscal-logradouro" type="text" placeholder="Rua Exemplo"></div>
                <div class="form-group"><label>Numero</label><input class="form-input" id="fiscal-numero" type="text" placeholder="123"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Complemento</label><input class="form-input" id="fiscal-complemento" type="text" placeholder="Sala 1 (opcional)"></div>
                <div class="form-group"><label>CEP</label><input class="form-input" id="fiscal-cep" type="text" placeholder="00000-000"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Certificado A1 (.pfx/.p12)</label><input class="form-input" id="fiscal-cert-file" type="file" accept=".pfx,.p12"></div>
                <div class="form-group"><label>Caminho salvo do certificado</label><input class="form-input" id="fiscal-cert-path" type="text" placeholder="certificados/restaurante-x/certificado_a1-...pfx"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Senha do certificado</label><input class="form-input" id="fiscal-cert-password" type="password" placeholder="Senha do .pfx/.p12" autocomplete="new-password"></div>
                <div class="form-group"><label>Status da senha</label><input class="form-input" id="fiscal-cert-password-status" type="text" readonly value="Senha nao cadastrada"></div>
              </div>
              <div class="form-group"><label>Status Focus</label><input class="form-input" id="fiscal-focus-sync-status" type="text" readonly value="Nao sincronizado"></div>
              <div style="font-size:12px;color:var(--t3);line-height:1.6;">Ao salvar, o sistema atualiza os dados locais e sincroniza automaticamente o restaurante na Focus NFe (cria ou atualiza empresa).</div>
              <div class="save-bar"><button class="btn btn-ghost" onclick="restoreSettingsDefaults('fiscal')">Restaurar padrão</button><button class="btn btn-primary settings-save-btn" id="fiscal-save-btn" data-section="fiscal" onclick="saveSettings('fiscal')">Salvar NFC/NFE</button></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ SUPORTE ═══ -->
    <div class="panel" id="panel-suporte">
      <div class="card" style="margin-bottom: 12px;">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
          <div>
            <div class="card-title">🎫 Central de suporte</div>
            <div class="card-sub">Fale diretamente com nosso time DeliveryOS</div>
          </div>
          <button class="btn btn-primary" onclick="openNewTicketModal()">+ Novo ticket</button>
        </div>
      </div>

      <div id="support-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px;"></div>

      <div class="card" style="display:grid;grid-template-columns:340px 1fr;min-height:520px;">
        <div id="support-list" style="border-right:1px solid var(--border);overflow-y:auto;max-height:600px;">
          <div style="padding:20px;text-align:center;color:var(--t3);">Carregando…</div>
        </div>
        <div id="support-conversation" style="padding:16px;overflow-y:auto;max-height:600px;">
          <div style="text-align:center;color:var(--t3);padding:60px 20px;">Selecione um ticket para ver a conversa</div>
        </div>
      </div>
    </div>

  </div><!-- /content -->
</div><!-- /main -->

<!-- ═══ MODAL NOVO TICKET ═══ -->
<div class="modal-overlay" id="new-ticket-modal" onclick="if(event.target===this)closeNewTicketModal()">
  <div class="modal" style="max-width:520px;">
    <div class="modal-header">
      <div class="modal-title">Novo ticket de suporte</div>
      <div class="modal-close" onclick="closeNewTicketModal()">×</div>
    </div>
    <form id="new-ticket-form" onsubmit="submitNewTicket(event)" enctype="multipart/form-data">
      <div class="field">
        <label>Categoria</label>
        <select name="category" required class="input">
          <option value="duvida">💬 Dúvidas</option>
          <option value="tecnico">🛠️ Técnico (bug/erro)</option>
          <option value="financeiro">💰 Financeiro (pagamento, fatura)</option>
          <option value="sugestao">💡 Sugestão</option>
        </select>
      </div>
      <div class="field">
        <label>Prioridade</label>
        <select name="priority" class="input">
          <option value="baixa">🟢 Baixa</option>
          <option value="normal" selected>🔵 Normal</option>
          <option value="alta">🟡 Alta</option>
          <option value="urgente">🔴 Urgente</option>
        </select>
      </div>
      <div class="field">
        <label>Assunto</label>
        <input type="text" name="subject" required maxlength="200" class="input" placeholder="Ex: Pedido não chegou na cozinha">
      </div>
      <div class="field">
        <label>Descreva o problema</label>
        <textarea name="body" required rows="5" minlength="5" maxlength="5000" class="input" placeholder="Descreva com o máximo de detalhes possível..."></textarea>
      </div>
      <div class="field">
        <label>Anexar imagens (opcional, até 5)</label>
        <input type="file" name="attachments[]" accept="image/*" multiple class="input">
        <div style="font-size:11px;color:var(--t3);margin-top:4px;">JPG, PNG, WEBP · máx 5MB cada</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeNewTicketModal()">Cancelar</button>
        <button type="submit" class="btn btn-primary">Criar ticket</button>
      </div>
    </form>
  </div>
</div>

<style>
.kpi-mini { background: var(--card2); border: 1px solid var(--border); border-radius: 10px; padding: 12px; text-align: center; }
.kpi-mini-val { font-size: 20px; font-weight: 800; color: var(--t1); }
.kpi-mini-label { font-size: 11px; color: var(--t3); text-transform: uppercase; letter-spacing: .05em; margin-top: 4px; }
</style>

<!-- ═══ MODAL PRODUTO ═══ -->
<div class="modal-overlay" id="product-modal" onclick="if(event.target===this)closeProductModal()">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="product-modal-title">Novo produto</div>
      <div class="modal-close" onclick="closeProductModal()">×</div>
    </div>
    <div class="settings-form">
      <div class="form-group"><label>Nome do produto</label><input class="form-input" id="product-name" type="text" placeholder="Ex: Pizza Margherita G"></div>
      <div class="form-group"><label>Descrição</label><textarea class="form-textarea" id="product-description" placeholder="Descreva os ingredientes..."></textarea></div>
      <div class="form-row">
        <div class="form-group"><label>Preço (R$)</label><input class="form-input" id="product-price" type="text" placeholder="0,00"></div>
        <div class="form-group"><label>Categoria</label><select class="form-select" id="product-category"><option>Pizzas</option><option>Entradas</option><option>Bebidas</option><option>Sobremesas</option></select></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Controlar estoque</label><select class="form-select" id="product-manage-stock"><option value="0">Não</option><option value="1">Sim</option></select></div>
        <div class="form-group"><label>Estoque atual</label><input class="form-input" id="product-stock-qty" type="number" min="0" step="1" placeholder="0"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Tamanhos (1 por linha: Nome|Preço)</label><textarea class="form-textarea" id="product-size-options" placeholder="Pequena|28\nMédia|38\nGrande|46"></textarea></div>
        <div class="form-group"><label>Adicionais (1 por linha: Nome|Preço)</label><textarea class="form-textarea" id="product-extra-options" placeholder="Borda catupiry|4\nBacon extra|3"></textarea></div>
      </div>
      <div style="font-size:12px;color:var(--t3);line-height:1.5;">Classificação fiscal automática ativa: NCM, CFOP, CSOSN/CST e unidade são preenchidos pelo sistema.</div>
      <div class="form-group"><label>Status</label><select class="form-select" id="product-status"><option value="active">Ativo</option><option value="promo">Promoção</option><option value="inactive">Pausado</option></select></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeProductModal()">Cancelar</button>
      <button class="btn btn-primary" id="product-save-btn" onclick="saveProduct()">Salvar produto</button>
    </div>
  </div>
</div>

<!-- ═══ MODAL CUPOM ═══ -->
<div class="modal-overlay" id="coupon-modal" onclick="if(event.target===this)closeCouponModal()">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="coupon-modal-title">Novo cupom</div>
      <div class="modal-close" onclick="closeCouponModal()">×</div>
    </div>
    <div class="settings-form">
      <div class="form-row">
        <div class="form-group"><label>Código</label><input class="form-input" id="coupon-code" type="text" placeholder="Ex: PROMO10"></div>
        <div class="form-group"><label>Tipo</label><input class="form-input" id="coupon-type" type="text" placeholder="Ex: 10% OFF"></div>
      </div>
      <div class="form-group"><label>Descrição</label><textarea class="form-textarea" id="coupon-description" placeholder="Detalhes do cupom..."></textarea></div>
      <div class="form-row">
        <div class="form-group"><label>Limite total de usos</label><input class="form-input" id="coupon-limit" type="number" min="1" step="1" placeholder="Ex: 200 (vazio = sem limite)"></div>
        <div class="form-group"><label>Validade (data)</label><input class="form-input" id="coupon-expires-at" type="date" required></div>
      </div>
      <div class="form-group"><label>Limite por cliente</label><select class="form-select" id="coupon-per-customer"><option value="1">1 uso por cliente</option><option value="0">Sem limite por cliente</option></select></div>
      <div class="form-group"><label>Cor</label><select class="form-select" id="coupon-color"><option value="orange">Laranja</option><option value="green">Verde</option><option value="blue">Azul</option><option value="purple">Roxo</option></select></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeCouponModal()">Cancelar</button>
      <button class="btn btn-primary" id="coupon-save-btn" onclick="saveCoupon()">Salvar cupom</button>
    </div>
  </div>
</div>

<!-- ═══ MODAL ENTREGADOR ═══ -->
<div class="modal-overlay" id="driver-modal" onclick="if(event.target===this)closeDriverModal()">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="driver-modal-title">Novo entregador</div>
      <div class="modal-close" onclick="closeDriverModal()">×</div>
    </div>
    <div class="settings-form">
      <div class="form-group"><label>Nome completo</label><input class="form-input" id="driver-name" type="text" placeholder="Nome completo do entregador"></div>
      <div class="form-row">
        <div class="form-group"><label>Telefone</label><input class="form-input" id="driver-phone" type="text" placeholder="(11) 99999-9999"></div>
        <div class="form-group"><label>E-mail (opcional)</label><input class="form-input" id="driver-email" type="email" placeholder="entregador@email.com"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Veículo</label><select class="form-select" id="driver-vehicle"><option value="moto">Moto</option><option value="bike">Bike</option></select></div>
        <div class="form-group"><label>Senha</label><input class="form-input" id="driver-password" type="password" placeholder="Mínimo 8 caracteres"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeDriverModal()">Cancelar</button>
      <button class="btn btn-primary" id="driver-save-btn" onclick="saveDriver()">Salvar entregador</button>
    </div>
  </div>
</div>

<!-- ═══ MODAL CANCELAR PEDIDO ═══ -->
<div class="modal-overlay" id="cancel-order-modal" onclick="if(event.target===this)closeCancelOrderModal()">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Cancelar pedido <span id="cancel-order-number"></span></div>
      <div class="modal-close" onclick="closeCancelOrderModal()">×</div>
    </div>
    <div class="modal-body">
      <label class="field-label">Motivo do cancelamento *</label>
      <select id="cancel-order-reason-preset" class="input" onchange="onCancelReasonPresetChange()">
        <option value="">Selecione um motivo</option>
        <option value="Cliente desistiu">Cliente desistiu</option>
        <option value="Endereço fora da área de entrega">Endereço fora da área de entrega</option>
        <option value="Item indisponível">Item indisponível</option>
        <option value="Loja sobrecarregada">Loja sobrecarregada</option>
        <option value="Problema no pagamento">Problema no pagamento</option>
        <option value="Suspeita de fraude">Suspeita de fraude</option>
        <option value="__custom__">Outro (digitar)</option>
      </select>
      <label class="field-label" style="margin-top:12px;">Detalhes (opcional)</label>
      <textarea id="cancel-order-reason-custom" class="input" rows="3" placeholder="Explique com mais detalhes..." maxlength="500"></textarea>
      <div style="margin-top:12px; padding:10px 12px; background:rgba(255,68,88,.08); border:1px solid rgba(255,68,88,.25); border-radius:8px; color:var(--red); font-size:12px;">
        ⚠️ O cliente será notificado por WhatsApp sobre o cancelamento e o motivo.
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-secondary" onclick="closeCancelOrderModal()">Voltar</button>
      <button class="btn-danger" onclick="confirmCancelOrder()" id="cancel-order-confirm-btn">Cancelar pedido</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="assign-driver-modal" onclick="if(event.target===this)closeAssignDriverModal()">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Atribuir motoboy ao pedido <span id="assign-driver-order-number"></span></div>
      <div class="modal-close" onclick="closeAssignDriverModal()">×</div>
    </div>
    <div class="modal-body">
      <label class="field-label">Selecione o entregador</label>
      <select id="assign-driver-select" class="input">
        <option value="">Carregando entregadores...</option>
      </select>
      <div id="assign-driver-empty" style="display:none; margin-top:12px; padding:10px 12px; background:rgba(255,177,66,.1); border:1px solid rgba(255,177,66,.3); border-radius:8px; color:var(--orange); font-size:12px;">
        Nenhum entregador cadastrado. Cadastre em <b>Entregadores</b> antes de atribuir.
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-secondary" onclick="closeAssignDriverModal()">Cancelar</button>
      <button class="btn-primary" onclick="confirmAssignDriver()" id="assign-driver-confirm-btn">Atribuir</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="reply-modal-placeholder" style="display:none"></div>

<!-- ═══ MODAL DETALHES DO PEDIDO ═══ -->
<div class="modal-overlay" id="order-details-modal" onclick="if(event.target===this)closeOrderDetailsModal()">
  <div class="modal" style="max-width:720px;">
    <div class="modal-header">
      <div class="modal-title">
        Pedido <span id="od-order-number">—</span>
        <span id="od-status-badge" class="od-status-badge" style="margin-left:8px;"></span>
      </div>
      <div class="modal-close" onclick="closeOrderDetailsModal()">×</div>
    </div>
    <div class="modal-body" id="order-details-body" style="max-height:70vh; overflow:auto;">
      <div id="od-loading" style="padding:40px; text-align:center; color:var(--t2);">Carregando detalhes...</div>
      <div id="od-content" style="display:none;"></div>
    </div>
    <div class="modal-footer">
      <button class="btn-secondary" onclick="closeOrderDetailsModal()">Fechar</button>
      <button class="btn-primary" id="od-btn-resend" style="display:none;" onclick="resendTrackingLinkFromModal()">📲 Reenviar link de acompanhamento</button>
    </div>
  </div>
</div>

<!-- ═══ MODAL RESPOSTA AVALIAÇÃO ═══ -->
<div class="modal-overlay" id="reply-modal" onclick="if(event.target===this)closeReplyModal()">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Responder avaliação</div>
      <div class="modal-close" onclick="closeReplyModal()">×</div>
    </div>
    <div class="settings-form">
      <div class="form-group"><label>Sua resposta</label><textarea class="form-textarea" id="reply-text" placeholder="Digite a resposta para o cliente..."></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeReplyModal()">Cancelar</button>
      <button class="btn btn-primary" onclick="saveReviewReply()">Enviar resposta</button>
    </div>
  </div>
</div>

<!-- ═══ MODAL CONFIRMAÇÃO ═══ -->
<div class="modal-overlay" id="confirm-modal" onclick="if(event.target===this)closeConfirmModal()">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Confirmar ação</div>
      <div class="modal-close" onclick="closeConfirmModal()">×</div>
    </div>
    <div class="settings-form">
      <div class="form-group"><div id="confirm-message" style="font-size:14px;color:var(--t2);line-height:1.7;">Tem certeza?</div></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeConfirmModal()">Cancelar</button>
      <button class="btn" style="background:var(--red);color:#fff;" onclick="confirmAction()">Excluir</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="notifications-modal" onclick="if(event.target===this)closeNotificationsPanel()">
  <div class="modal" style="max-width:680px;">
    <div class="modal-header">
      <div class="modal-title">Notificações</div>
      <div class="modal-close" onclick="closeNotificationsPanel()">×</div>
    </div>
    <div class="card-body" id="notifications-list" style="max-height:420px;overflow:auto;"></div>
  </div>
</div>

<div class="modal-overlay" id="history-modal" onclick="if(event.target===this)closeOrderHistory()">
  <div class="modal" style="max-width:760px;">
    <div class="modal-header">
      <div class="modal-title">Histórico de pedidos</div>
      <div class="modal-close" onclick="closeOrderHistory()">×</div>
    </div>
    <div class="card-body" id="order-history-list" style="max-height:420px;overflow:auto;"></div>
  </div>
</div>

<div class="modal-overlay" id="report-modal" onclick="if(event.target===this)closeReportModal()">
  <div class="modal" style="max-width:760px;">
    <div class="modal-header">
      <div class="modal-title" id="report-modal-title">Relatório</div>
      <div class="modal-close" onclick="closeReportModal()">×</div>
    </div>
    <div class="card-body" id="report-modal-body" style="max-height:420px;overflow:auto;"></div>
  </div>
</div>

<div class="modal-overlay" id="campaign-modal" onclick="if(event.target===this)closeCampaignModal()">
  <div class="modal" style="max-width:620px;">
    <div class="modal-header">
      <div class="modal-title">Campanha para clientes</div>
      <div class="modal-close" onclick="closeCampaignModal()">×</div>
    </div>
    <div class="settings-form">
      <div class="form-group"><label>Mensagem</label><textarea class="form-textarea" id="campaign-message" placeholder="Ex: Cupom de 15% para quem está sem pedir há 30 dias"></textarea></div>
      <div class="form-group"><label>Segmento</label><select class="form-select" id="campaign-segment"><option value="todos">Todos</option><option value="vip">VIP</option><option value="recorrente">Recorrentes</option><option value="inativo">Inativos</option><option value="novo">Novos</option></select></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeCampaignModal()">Cancelar</button>
      <button class="btn btn-primary" onclick="sendCampaignPreview()">Gerar lista</button>
    </div>
  </div>
</div>

<input type="file" id="product-csv-input" accept=".csv,text/csv" style="display:none">

<div class="modal-overlay" id="whatsapp-qr-modal" onclick="if(event.target===this)closeWhatsappQrModal()">
  <div class="modal" style="max-width:520px;">
    <div class="modal-header">
      <div class="modal-title">Conectar WhatsApp</div>
      <div class="modal-close" onclick="closeWhatsappQrModal()">×</div>
    </div>
    <div class="settings-form" style="justify-items:center;">
      <div id="wa-qr-status" style="font-size:13px;color:var(--t3);text-align:center;">Gerando QR Code...</div>
      <div id="wa-qr-wrap" style="width:260px;height:260px;border:1px solid var(--border);border-radius:14px;display:flex;align-items:center;justify-content:center;background:var(--card2);overflow:hidden;">
        <div style="font-size:12px;color:var(--t3);text-align:center;padding:14px;">Aguardando QR Code</div>
      </div>
      <div style="font-size:12px;color:var(--t3);text-align:center;">Abra o WhatsApp no celular e escaneie o QR.</div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="refreshWhatsappQr()">Atualizar QR</button>
      <button class="btn btn-primary" onclick="closeWhatsappQrModal()">Fechar</button>
    </div>
  </div>
</div>

<!-- ═══ TOASTS ═══ -->
<div class="toast-wrap" id="toasts"></div>

<script>
// ── Theme toggle ──
function toggleTheme() {
  const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  const next = current === 'dark' ? 'light' : 'dark';
  if (next === 'dark') {
    document.documentElement.setAttribute('data-theme', 'dark');
  } else {
    document.documentElement.removeAttribute('data-theme');
  }
  try { localStorage.setItem('deliveryos-admin-theme', next); } catch (e) {}
}

// ── Mobile sidebar ──
function openMobileSidebar() {
  document.querySelector('.sidebar')?.classList.add('open');
  document.getElementById('sidebar-backdrop')?.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeMobileSidebar() {
  document.querySelector('.sidebar')?.classList.remove('open');
  document.getElementById('sidebar-backdrop')?.classList.remove('open');
  document.body.style.overflow = '';
}
window.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeMobileSidebar(); });

// ── Kanban mobile tabs ──
function setKanbanTab(status) {
  const kanban = document.getElementById('kanban');
  if (!kanban) return;
  kanban.setAttribute('data-mobile-tab', status);
  document.querySelectorAll('.kanban-tab').forEach(btn => {
    const isActive = btn.getAttribute('data-tab') === status;
    btn.classList.toggle('active', isActive);
    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
  });
}
function syncKanbanTabCounts() {
  const map = { new: 'cnt-new', prep: 'cnt-prep', send: 'cnt-send', done: 'cnt-done', cancelado: 'cnt-cancelado' };
  Object.keys(map).forEach(k => {
    const src = document.getElementById(map[k]);
    const dst = document.getElementById('tab-' + map[k]);
    if (src && dst) dst.textContent = src.textContent || '0';
  });
}
// Observa mudanças nos contadores para manter as abas em sincronia
(function observeKanbanCounts() {
  const ids = ['cnt-new','cnt-prep','cnt-send','cnt-done','cnt-cancelado'];
  const observer = new MutationObserver(syncKanbanTabCounts);
  const start = () => {
    ids.forEach(id => {
      const el = document.getElementById(id);
      if (el) observer.observe(el, { childList: true, characterData: true, subtree: true });
    });
    syncKanbanTabCounts();
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();

// A dica "Deslize para ver mais" é permanente no mobile — não some.
// Mantida sempre visível via CSS (@media max-width: 900px).

// ── Clock ──
function updateClock() {
  const now = new Date();
  setText('clock', now.toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'}));
}
updateClock(); setInterval(updateClock, 1000);

// ── Navigation ──
const titles = {
  dashboard:      ['Dashboard','Visão geral do seu restaurante'],
  pedidos:        ['Pedidos ao vivo','Gerencie seus pedidos em tempo real'],
  cardapio:       ['Cardápio','Gerencie produtos, categorias e preços'],
  cupons:         ['Cupons & Promoções','Crie e gerencie suas ofertas'],
  clientes:       ['Clientes','Base de clientes e CRM'],
  entregadores:   ['Entregadores','Gerencie sua equipe de entrega'],
  avaliacoes:     ['Avaliações','Veja e responda o que dizem sobre você'],
  relatorios:     ['Relatórios','Análise completa do seu negócio'],
  configuracoes:  ['Configurações','Configure seu restaurante'],
  suporte:        ['Suporte','Fale com nosso time DeliveryOS'],
};
function isValidPanel(panel) {
  return Object.prototype.hasOwnProperty.call(titles, panel);
}

function readTabFromUrl() {
  const params = new URLSearchParams(window.location.search);
  const tab = (params.get('tab') || '').trim();
  return isValidPanel(tab) ? tab : null;
}

function writeTabToUrl(tab) {
  if (!isValidPanel(tab)) return;
  const url = new URL(window.location.href);
  url.searchParams.set('tab', tab);
  window.history.replaceState({}, '', url);
}

function nav(id, el, options = {}) {
  if (!isValidPanel(id)) {
    return;
  }

  const shouldSyncUrl = options.syncUrl !== false;
  const panelElement = document.getElementById('panel-' + id);
  if (!panelElement) {
    return;
  }

  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.sb-item').forEach(i => i.classList.remove('active'));
  panelElement.classList.add('active');

  if (el) {
    el.classList.add('active');
  }

  const [t,s] = titles[id] || [id,''];
  setText('topbar-title', t);
  setText('topbar-sub', s);
  document.querySelector('.content').scrollTop = 0;

  if (shouldSyncUrl) {
    writeTabToUrl(id);
  }

  if (id === 'pedidos') {
    refreshPanelDataWithOptions({ silent: true });
  }

  closeMobileSidebar();
}

function navTo(panel, options = {}) {
  const el = document.querySelector(`.sb-item[data-panel="${panel}"]`);
  if (!el) return;
  nav(panel, el, options);
}

function restorePanelFromUrl() {
  const tab = readTabFromUrl() || 'dashboard';
  navTo(tab, { syncUrl: false });
}

function navToSettingsSection(section = 'general') {
  navTo('configuracoes');
  const target = document.getElementById(`settings-nav-${section}`);
  if (target) {
    settingsNav(target, section);
  }
}

function normalizeText(value) {
  return String(value || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase();
}

const settingsSectionsMeta = {
  general: ['Meu restaurante', 'Informações públicas da sua loja'],
  hours: ['Horários', 'Configure funcionamento por dia da semana'],
  delivery: ['Entrega & taxas', 'Raio, taxa e regras de entrega'],
  payments: ['Pagamentos', 'Defina métodos aceitos no checkout'],
  notifications: ['Notificações', 'Alertas operacionais e canais de aviso'],
  appearance: ['Aparência da loja', 'Tema, cores e banner da sua loja pública'],
  security: ['Conta & segurança', 'Preferências de proteção operacional'],
  fiscal: ['NFC/NFE', 'Dados fiscais para emissão por restaurante'],
};

const settingsDefaults = {
  hours: {
    mon: { enabled: true, open: '11:00', close: '23:00' },
    tue: { enabled: true, open: '11:00', close: '23:00' },
    wed: { enabled: true, open: '11:00', close: '23:00' },
    thu: { enabled: true, open: '11:00', close: '23:00' },
    fri: { enabled: true, open: '11:00', close: '23:59' },
    sat: { enabled: true, open: '11:00', close: '23:59' },
    sun: { enabled: true, open: '11:00', close: '22:00' },
  },
  delivery: {
    radius_km: 8,
    fee: 6,
    free_over: 80,
    min_order: 25,
    avg_time_min: 45,
    allow_pickup: true,
    allow_dinein: false,
  },
  payments: {
    pix_enabled: true,
    card_enabled: true,
    cash_enabled: true,
    meal_enabled: false,
    pix_key: '',
    integrations: {
      mercadopago: { provider: 'mercadopago', status: 'disconnected', connected: false, account_id: null, account_email: null, last_error: null },
      stripe: { provider: 'stripe', status: 'disconnected', connected: false, account_id: null, account_email: null, last_error: null },
    },
  },
  notifications: {
    sound: true,
    whatsapp: false,
    email: true,
  },
  appearance: {
    primary_color: '#FF5500',
    secondary_color: '#FFE500',
    theme: 'moderno',
    banner_url: '',
  },
  security: {
    critical_confirm: true,
    session_auto_expire: true,
    session_minutes: 120,
    customer_auth_mode: 'optional',
    allow_password_reset: true,
  },
  fiscal: {
    cnpj: '',
    razao_social: '',
    nome_fantasia: '',
    email: '',
    inscricao_estadual: '',
    inscricao_municipal: '',
    regime_tributario: 1,
    fiscal_logradouro: '',
    fiscal_numero: '',
    fiscal_complemento: '',
    fiscal_bairro: '',
    fiscal_municipio: '',
    fiscal_uf: '',
    fiscal_cep: '',
    csc: '',
    csc_id_homologacao: '',
    certificado_a1_path: '',
    certificado_a1_password_set: false,
    focus_sync_status: 'nao_sincronizado',
    focus_sync_message: '',
  },
};

// ── Settings nav ──
function settingsNav(el, section = 'general') {
  document.querySelectorAll('.settings-nav-item').forEach(i => i.classList.remove('active'));
  el.classList.add('active');
  document.querySelectorAll('.settings-panel-section').forEach((panel) => { panel.style.display = 'none'; });
  const activePanel = document.getElementById(`settings-section-${section}`);
  if (activePanel) {
    activePanel.style.display = 'grid';
  }
  const [title, subtitle] = settingsSectionsMeta[section] || settingsSectionsMeta.general;
  setText('settings-section-title', title);
  setText('settings-section-subtitle', subtitle);
}

function formatCnpj(value) {
  const digits = String(value || '').replace(/\D/g, '').slice(0, 14);
  return digits
    .replace(/^(\d{2})(\d)/, '$1.$2')
    .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
    .replace(/\.(\d{3})(\d)/, '.$1/$2')
    .replace(/(\d{4})(\d)/, '$1-$2');
}

function formatCpf(value) {
  const digits = String(value || '').replace(/\D/g, '').slice(0, 11);
  return digits
    .replace(/^(\d{3})(\d)/, '$1.$2')
    .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
    .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
}

// Alterna o input #settings-cnpj entre máscara de CPF e CNPJ conforme o tipo escolhido.
function applySettingsDocumentType(personType) {
  const input = document.getElementById('settings-cnpj');
  const label = document.getElementById('settings-document-label');
  if (!input) return;
  const digits = String(input.value || '').replace(/\D/g, '');
  if (personType === 'cpf') {
    if (label) label.textContent = 'CPF';
    input.placeholder = '000.000.000-00';
    input.maxLength = 14;
    input.value = formatCpf(digits);
  } else {
    if (label) label.textContent = 'CNPJ';
    input.placeholder = '00.000.000/0000-00';
    input.maxLength = 18;
    input.value = formatCnpj(digits);
  }
}

// Quando pessoa física, mostra aviso na aba Fiscal e desabilita salvar.
function applyFiscalAvailability(personType) {
  const banner = document.getElementById('fiscal-cpf-warning');
  const form = document.getElementById('fiscal-form-body');
  const saveBtn = document.getElementById('fiscal-save-btn');
  const disabled = personType === 'cpf';
  if (banner) banner.style.display = disabled ? '' : 'none';
  if (form) form.style.display = disabled ? 'none' : '';
  if (saveBtn) saveBtn.disabled = disabled;
}

function formatPhoneBr(value) {
  const digits = String(value || '').replace(/\D/g, '').slice(0, 11);
  if (digits.length <= 10) {
    return digits
      .replace(/^(\d{2})(\d)/, '($1) $2')
      .replace(/(\d{4})(\d)/, '$1-$2');
  }
  return digits
    .replace(/^(\d{2})(\d)/, '($1) $2')
    .replace(/(\d{5})(\d)/, '$1-$2');
}

function clearSettingsErrors() {
  document.querySelectorAll('#panel-configuracoes .input-invalid').forEach((el) => el.classList.remove('input-invalid'));
  document.querySelectorAll('#panel-configuracoes .field-error').forEach((el) => el.remove());
}

function setFieldError(fieldId, message) {
  const input = document.getElementById(fieldId);
  if (!input) return;
  input.classList.add('input-invalid');
  const error = document.createElement('div');
  error.className = 'field-error';
  error.textContent = message;
  const parent = input.closest('.form-group') || input.parentElement;
  if (parent) {
    parent.appendChild(error);
  }
}

function renderSettingsErrors(section, errors = {}) {
  const map = {
    general: {
      name: 'settings-name', category: 'settings-category', description: 'settings-description', cnpj: 'settings-cnpj',
      phone: 'settings-phone', address: 'settings-address', instagram: 'settings-instagram', url: 'settings-url',
    },
    delivery: {
      radius_km: 'delivery-radius', fee: 'delivery-fee', free_over: 'delivery-free-over', min_order: 'delivery-min-order', avg_time_min: 'delivery-time',
    },
    payments: { pix_key: 'payments-pix-key' },
    appearance: { primary_color: 'appearance-primary', secondary_color: 'appearance-secondary', theme: 'appearance-theme', banner_url: 'appearance-banner' },
    security: { session_minutes: 'security-session-min', customer_auth_mode: 'security-customer-auth-mode' },
    fiscal: {
      cnpj: 'fiscal-cnpj', razao_social: 'fiscal-razao-social', nome_fantasia: 'fiscal-nome-fantasia', email: 'fiscal-email',
      inscricao_estadual: 'fiscal-ie', inscricao_municipal: 'fiscal-im', regime_tributario: 'fiscal-regime',
      fiscal_logradouro: 'fiscal-logradouro', fiscal_numero: 'fiscal-numero', fiscal_complemento: 'fiscal-complemento',
      fiscal_bairro: 'fiscal-bairro', fiscal_municipio: 'fiscal-municipio', fiscal_uf: 'fiscal-uf', fiscal_cep: 'fiscal-cep',
      csc: 'fiscal-csc', csc_id_homologacao: 'fiscal-csc-id', certificado_a1_path: 'fiscal-cert-path',
      senha_certificado: 'fiscal-cert-password', certificado: 'fiscal-cert-file',
    },
  };

  Object.entries(errors || {}).forEach(([key, values]) => {
    if (section === 'hours') {
      const match = key.match(/^hours\.(mon|tue|wed|thu|fri|sat|sun)\.(open|close)$/);
      if (match) {
        const fieldId = `hours-${match[1]}-${match[2]}`;
        setFieldError(fieldId, Array.isArray(values) ? values[0] : String(values || 'Horário inválido'));
        return;
      }
    }
    const inputId = map[section]?.[key];
    if (!inputId) return;
    setFieldError(inputId, Array.isArray(values) ? values[0] : String(values || 'Valor inválido'));
  });
}

function setSettingsSaving(section, isSaving) {
  const btn = document.querySelector(`.settings-save-btn[data-section="${section}"]`);
  if (!btn) return;
  if (!btn.dataset.originalText) btn.dataset.originalText = btn.textContent;
  btn.classList.toggle('btn-loading', isSaving);
  btn.disabled = isSaving;
  btn.textContent = isSaving ? 'Salvando...' : btn.dataset.originalText;
}

function restoreSettingsDefaults(section) {
  if (section === 'hours') {
    const hours = settingsDefaults.hours;
    ['mon','tue','wed','thu','fri','sat','sun'].forEach((day) => {
      const openEl = document.getElementById(`hours-${day}-open`);
      const closeEl = document.getElementById(`hours-${day}-close`);
      const toggleEl = document.getElementById(`hours-${day}-enabled`);
      if (openEl) openEl.value = hours[day].open;
      if (closeEl) closeEl.value = hours[day].close;
      if (toggleEl) toggleEl.classList.toggle('off', !hours[day].enabled);
    });
  }

  if (section === 'delivery') {
    const data = settingsDefaults.delivery;
    const radius = document.getElementById('delivery-radius');
    const fee = document.getElementById('delivery-fee');
    const free = document.getElementById('delivery-free-over');
    const minOrder = document.getElementById('delivery-min-order');
    const time = document.getElementById('delivery-time');
    if (radius) radius.value = String(data.radius_km);
    if (fee) fee.value = String(data.fee);
    if (free) free.value = String(data.free_over);
    if (minOrder) minOrder.value = String(data.min_order);
    if (time) time.value = String(data.avg_time_min);
    const pickupToggle = document.getElementById('delivery-pickup');
    const dineinToggle = document.getElementById('delivery-dinein');
    if (pickupToggle) pickupToggle.classList.toggle('off', !data.allow_pickup);
    if (dineinToggle) dineinToggle.classList.toggle('off', !data.allow_dinein);
  }

  if (section === 'payments') {
    const data = settingsDefaults.payments;
    const payPix = document.getElementById('payments-pix');
    const payCard = document.getElementById('payments-card');
    const payCash = document.getElementById('payments-cash');
    const payMeal = document.getElementById('payments-meal');
    if (payPix) payPix.classList.toggle('off', !data.pix_enabled);
    if (payCard) payCard.classList.toggle('off', !data.card_enabled);
    if (payCash) payCash.classList.toggle('off', !data.cash_enabled);
    if (payMeal) payMeal.classList.toggle('off', !data.meal_enabled);
    const pixKey = document.getElementById('payments-pix-key');
    if (pixKey) pixKey.value = data.pix_key;
  }

  if (section === 'notifications') {
    const data = settingsDefaults.notifications;
    const notifSound = document.getElementById('notifications-sound');
    const notifWhatsapp = document.getElementById('notifications-whatsapp');
    const notifEmail = document.getElementById('notifications-email');
    if (notifSound) notifSound.classList.toggle('off', !data.sound);
    if (notifWhatsapp) notifWhatsapp.classList.toggle('off', !data.whatsapp);
    if (notifEmail) notifEmail.classList.toggle('off', !data.email);
  }

  if (section === 'appearance') {
    const data = settingsDefaults.appearance;
    const primary = document.getElementById('appearance-primary');
    const secondary = document.getElementById('appearance-secondary');
    const theme = document.getElementById('appearance-theme');
    const banner = document.getElementById('appearance-banner');
    if (primary) primary.value = data.primary_color;
    if (secondary) secondary.value = data.secondary_color;
    if (theme) theme.value = data.theme;
    if (banner) banner.value = data.banner_url;
  }

  if (section === 'security') {
    const data = settingsDefaults.security;
    const securityCritical = document.getElementById('security-critical');
    const securitySession = document.getElementById('security-session-toggle');
    const securityReset = document.getElementById('security-password-reset-toggle');
    if (securityCritical) securityCritical.classList.toggle('off', !data.critical_confirm);
    if (securitySession) securitySession.classList.toggle('off', !data.session_auto_expire);
    if (securityReset) securityReset.classList.toggle('off', !data.allow_password_reset);
    const minutes = document.getElementById('security-session-min');
    if (minutes) minutes.value = String(data.session_minutes);
    const authMode = document.getElementById('security-customer-auth-mode');
    if (authMode) authMode.value = data.customer_auth_mode || 'optional';
  }

  if (section === 'fiscal') {
    const data = settingsDefaults.fiscal;
    const fiscalCnpj = document.getElementById('fiscal-cnpj');
    const fiscalRazao = document.getElementById('fiscal-razao-social');
    const fiscalFantasia = document.getElementById('fiscal-nome-fantasia');
    const fiscalEmail = document.getElementById('fiscal-email');
    const fiscalIe = document.getElementById('fiscal-ie');
    const fiscalIm = document.getElementById('fiscal-im');
    const fiscalRegime = document.getElementById('fiscal-regime');
    const fiscalLogradouro = document.getElementById('fiscal-logradouro');
    const fiscalNumero = document.getElementById('fiscal-numero');
    const fiscalComplemento = document.getElementById('fiscal-complemento');
    const fiscalBairro = document.getElementById('fiscal-bairro');
    const fiscalMunicipio = document.getElementById('fiscal-municipio');
    const fiscalUf = document.getElementById('fiscal-uf');
    const fiscalCep = document.getElementById('fiscal-cep');
    const fiscalCsc = document.getElementById('fiscal-csc');
    const fiscalCscId = document.getElementById('fiscal-csc-id');
    const fiscalCertPath = document.getElementById('fiscal-cert-path');
    const fiscalCertFile = document.getElementById('fiscal-cert-file');
    const fiscalCertPassword = document.getElementById('fiscal-cert-password');
    const fiscalCertPasswordStatus = document.getElementById('fiscal-cert-password-status');
    const fiscalFocusStatus = document.getElementById('fiscal-focus-sync-status');
    if (fiscalCnpj) fiscalCnpj.value = document.getElementById('settings-cnpj')?.value || data.cnpj;
    if (fiscalRazao) fiscalRazao.value = data.razao_social;
    if (fiscalFantasia) fiscalFantasia.value = data.nome_fantasia;
    if (fiscalEmail) fiscalEmail.value = data.email;
    if (fiscalIe) fiscalIe.value = data.inscricao_estadual;
    if (fiscalIm) fiscalIm.value = data.inscricao_municipal;
    if (fiscalRegime) fiscalRegime.value = String(data.regime_tributario || 1);
    if (fiscalLogradouro) fiscalLogradouro.value = data.fiscal_logradouro;
    if (fiscalNumero) fiscalNumero.value = data.fiscal_numero;
    if (fiscalComplemento) fiscalComplemento.value = data.fiscal_complemento;
    if (fiscalBairro) fiscalBairro.value = data.fiscal_bairro;
    if (fiscalMunicipio) fiscalMunicipio.value = data.fiscal_municipio;
    if (fiscalUf) fiscalUf.value = data.fiscal_uf;
    if (fiscalCep) fiscalCep.value = data.fiscal_cep;
    if (fiscalCsc) fiscalCsc.value = data.csc;
    if (fiscalCscId) fiscalCscId.value = data.csc_id_homologacao;
    if (fiscalCertPath) fiscalCertPath.value = data.certificado_a1_path;
    if (fiscalCertFile) fiscalCertFile.value = '';
    if (fiscalCertPassword) fiscalCertPassword.value = '';
    if (fiscalCertPasswordStatus) fiscalCertPasswordStatus.value = 'Senha nao cadastrada';
    if (fiscalFocusStatus) fiscalFocusStatus.value = 'Nao sincronizado';
  }

  showToast('↺', 'Padrões aplicados', 'Revise e salve para persistir no banco.', 'green');
}

// ── Category pills ──
function filterCat(el) {
  document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
  el.classList.add('active');
  const text = (el?.textContent || '').trim();
  const category = text.replace(/\(.*\)$/, '').trim();
  const all = normalizeText(category).startsWith('todos');
  document.querySelectorAll('#products-grid .product-card').forEach((card) => {
    const cardCategory = card.getAttribute('data-category') || '';
    card.style.display = all || normalizeText(cardCategory) === normalizeText(category) ? '' : 'none';
  });
}

// ── Modals ──
let productEditingId = null;
let couponEditingId = null;
let driverEditingId = null;
let reviewReplyId = null;
let pendingConfirmAction = null;

function openModal() { openProductCreateModal(); }

function optionRowsToText(rows) {
  const list = Array.isArray(rows) ? rows : [];
  return list
    .filter((row) => row && row.label)
    .map((row) => `${String(row.label).trim()}|${String(Number(row.price || 0)).replace('.', ',')}`)
    .join('\n');
}

function parseOptionRows(text) {
  return String(text || '')
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const parts = line.split('|');
      const label = (parts[0] || '').trim();
      const priceText = (parts[1] || '0').trim().replace('.', '').replace(',', '.');
      return { label, price: Number(priceText || 0) };
    })
    .filter((row) => row.label.length > 0);
}

function openProductCreateModal() {
  productEditingId = null;
  document.getElementById('product-modal-title').textContent = 'Novo produto';
  document.getElementById('product-save-btn').textContent = 'Salvar produto';
  document.getElementById('product-name').value = '';
  document.getElementById('product-description').value = '';
  document.getElementById('product-price').value = '';
  document.getElementById('product-category').value = 'Pizzas';
  document.getElementById('product-manage-stock').value = '0';
  document.getElementById('product-stock-qty').value = '0';
  document.getElementById('product-size-options').value = '';
  document.getElementById('product-extra-options').value = '';
  document.getElementById('product-status').value = 'active';
  document.getElementById('product-modal').classList.add('open');
}

function openProductEditModal(product) {
  productEditingId = Number(product.id);
  document.getElementById('product-modal-title').textContent = 'Editar produto';
  document.getElementById('product-save-btn').textContent = 'Salvar alterações';
  document.getElementById('product-name').value = product.name || '';
  document.getElementById('product-description').value = product.description || '';
  document.getElementById('product-price').value = String(product.price || '').replace('.', ',');
  document.getElementById('product-category').value = product.category || 'Pizzas';
  document.getElementById('product-manage-stock').value = product.manage_stock ? '1' : '0';
  document.getElementById('product-stock-qty').value = String(Number(product.stock_qty || 0));
  document.getElementById('product-size-options').value = optionRowsToText(product.size_options || []);
  document.getElementById('product-extra-options').value = optionRowsToText(product.extra_options || []);
  document.getElementById('product-status').value = ['active', 'promo', 'inactive'].includes(product.status) ? product.status : 'active';
  document.getElementById('product-modal').classList.add('open');
}

function closeProductModal() { document.getElementById('product-modal').classList.remove('open'); }

function openCouponCreateModal() {
  couponEditingId = null;
  document.getElementById('coupon-modal-title').textContent = 'Novo cupom';
  document.getElementById('coupon-save-btn').textContent = 'Salvar cupom';
  document.getElementById('coupon-code').value = '';
  document.getElementById('coupon-type').value = '';
  document.getElementById('coupon-description').value = '';
  document.getElementById('coupon-limit').value = '';
  const defaultExpiry = new Date();
  defaultExpiry.setDate(defaultExpiry.getDate() + 30);
  document.getElementById('coupon-expires-at').value = defaultExpiry.toISOString().slice(0, 10);
  document.getElementById('coupon-per-customer').value = '1';
  document.getElementById('coupon-color').value = 'orange';
  document.getElementById('coupon-modal').classList.add('open');
}

function openCouponEditModal(coupon) {
  couponEditingId = Number(coupon.id);
  document.getElementById('coupon-modal-title').textContent = 'Editar cupom';
  document.getElementById('coupon-save-btn').textContent = 'Salvar alterações';
  document.getElementById('coupon-code').value = coupon.code || '';
  document.getElementById('coupon-type').value = coupon.type_label || '';
  document.getElementById('coupon-description').value = coupon.description || '';
  document.getElementById('coupon-limit').value = coupon.usage_limit || '';
  const parsedExpiry = (() => {
    if (coupon.expires_at) return coupon.expires_at;
    const text = String(coupon.expires_text || '').trim();
    const m = text.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if (!m) return '';
    return `${m[3]}-${m[2]}-${m[1]}`;
  })();
  document.getElementById('coupon-expires-at').value = parsedExpiry || new Date().toISOString().slice(0, 10);
  document.getElementById('coupon-per-customer').value = coupon.per_customer_limit ? '1' : '0';
  document.getElementById('coupon-color').value = coupon.color || 'orange';
  document.getElementById('coupon-modal').classList.add('open');
}

function closeCouponModal() { document.getElementById('coupon-modal').classList.remove('open'); }

function openDriverCreateModal() {
  driverEditingId = null;
  document.getElementById('driver-modal-title').textContent = 'Novo entregador';
  document.getElementById('driver-save-btn').textContent = 'Salvar entregador';
  document.getElementById('driver-name').value = '';
  document.getElementById('driver-phone').value = '';
  document.getElementById('driver-email').value = '';
  document.getElementById('driver-vehicle').value = 'moto';
  document.getElementById('driver-password').value = '';
  document.getElementById('driver-modal').classList.add('open');
}

function openDriverEditModal(driver) {
  driverEditingId = Number(driver.id);
  document.getElementById('driver-modal-title').textContent = 'Editar entregador';
  document.getElementById('driver-save-btn').textContent = 'Salvar alterações';
  document.getElementById('driver-name').value = driver.name || '';
  document.getElementById('driver-phone').value = driver.phone || '';
  document.getElementById('driver-email').value = driver.email || '';
  document.getElementById('driver-vehicle').value = driver.vehicle || 'moto';
  document.getElementById('driver-password').value = '';
  document.getElementById('driver-modal').classList.add('open');
}

function closeDriverModal() { document.getElementById('driver-modal').classList.remove('open'); }

function openReplyModal(reviewId) {
  reviewReplyId = Number(reviewId);
  document.getElementById('reply-text').value = '';
  document.getElementById('reply-modal').classList.add('open');
}

function closeReplyModal() { document.getElementById('reply-modal').classList.remove('open'); }

function openConfirmModal(message, action) {
  const criticalConfirm = !!(currentPanelData?.settings?.security?.critical_confirm ?? true);
  if (!criticalConfirm && typeof action === 'function') {
    action();
    return;
  }
  pendingConfirmAction = action;
  document.getElementById('confirm-message').textContent = message;
  document.getElementById('confirm-modal').classList.add('open');
}

function closeConfirmModal() {
  pendingConfirmAction = null;
  document.getElementById('confirm-modal').classList.remove('open');
}

async function confirmAction() {
  if (!pendingConfirmAction) return;
  const action = pendingConfirmAction;
  closeConfirmModal();
  await action();
}

// ── Toast ──
function showToast(icon, title, sub, type) {
  const wrap = document.getElementById('toasts');
  const t = document.createElement('div');
  t.className = 'toast' + (type === 'orange' ? ' new-order' : '');
  t.innerHTML = `<div class="toast-icon">${icon}</div><div class="toast-body"><div class="toast-title">${title}</div><div class="toast-sub">${sub}</div></div><div class="toast-close" onclick="this.parentElement.remove()">×</div>`;
  wrap.appendChild(t);
  setTimeout(() => t.remove(), 4000);
}

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const routes = {
  panelData: "{{ route('admin.restaurante.panel-data', ['slug' => $restaurantSlug]) }}",
  stream: "{{ route('admin.restaurante.stream', ['slug' => $restaurantSlug]) }}",
  metrics: "{{ route('admin.restaurante.metrics', ['slug' => $restaurantSlug]) }}",
  orderCreate: "{{ route('admin.restaurante.orders.simulate', ['slug' => $restaurantSlug]) }}",
  orderStatus: "{{ route('admin.restaurante.orders.status', ['slug' => $restaurantSlug, 'order' => '__ORDER__']) }}",
  orderAssignDriver: "{{ route('admin.restaurante.orders.assign-driver', ['slug' => $restaurantSlug, 'order' => '__ORDER__']) }}",
  orderDetails: "{{ route('admin.restaurante.orders.details', ['slug' => $restaurantSlug, 'order' => '__ORDER__']) }}",
  orderResendTracking: "{{ route('admin.restaurante.orders.resend-tracking', ['slug' => $restaurantSlug, 'order' => '__ORDER__']) }}",
  productStore: "{{ route('admin.restaurante.products.store', ['slug' => $restaurantSlug]) }}",
  productUpdate: "{{ route('admin.restaurante.products.update', ['slug' => $restaurantSlug, 'product' => '__PRODUCT__']) }}",
  productToggle: "{{ route('admin.restaurante.products.toggle', ['slug' => $restaurantSlug, 'product' => '__PRODUCT__']) }}",
  productDelete: "{{ route('admin.restaurante.products.delete', ['slug' => $restaurantSlug, 'product' => '__PRODUCT__']) }}",
  couponStore: "{{ route('admin.restaurante.coupons.store', ['slug' => $restaurantSlug]) }}",
  couponUpdate: "{{ route('admin.restaurante.coupons.update', ['slug' => $restaurantSlug, 'coupon' => '__COUPON__']) }}",
  couponToggle: "{{ route('admin.restaurante.coupons.toggle', ['slug' => $restaurantSlug, 'coupon' => '__COUPON__']) }}",
  couponDelete: "{{ route('admin.restaurante.coupons.delete', ['slug' => $restaurantSlug, 'coupon' => '__COUPON__']) }}",
  driverStore: "{{ route('admin.restaurante.drivers.store', ['slug' => $restaurantSlug]) }}",
  driverUpdate: "{{ route('admin.restaurante.drivers.update', ['slug' => $restaurantSlug, 'driver' => '__DRIVER__']) }}",
  driverDelete: "{{ route('admin.restaurante.drivers.delete', ['slug' => $restaurantSlug, 'driver' => '__DRIVER__']) }}",
  customerDelete: "{{ route('admin.restaurante.customers.delete', ['slug' => $restaurantSlug, 'customer' => '__CUSTOMER__']) }}",
  settingsSave: "{{ route('admin.restaurante.settings.save', ['slug' => $restaurantSlug]) }}",
  paymentConnect: "{{ route('admin.restaurante.payments.connect', ['slug' => $restaurantSlug, 'provider' => '__PROVIDER__']) }}",
  paymentDisconnect: "{{ route('admin.restaurante.payments.disconnect', ['slug' => $restaurantSlug, 'provider' => '__PROVIDER__']) }}",
  storeStatus: "{{ route('admin.restaurante.store-status', ['slug' => $restaurantSlug]) }}",
  reviewReply: "{{ route('admin.restaurante.reviews.reply', ['slug' => $restaurantSlug, 'review' => '__REVIEW__']) }}",
  whatsappStatus: "{{ route('admin.restaurante.whatsapp.status', ['slug' => $restaurantSlug]) }}",
  whatsappConnect: "{{ route('admin.restaurante.whatsapp.connect', ['slug' => $restaurantSlug]) }}",
  whatsappDisconnect: "{{ route('admin.restaurante.whatsapp.disconnect', ['slug' => $restaurantSlug]) }}",
};

const withId = (template, marker, value) => template.replace(marker, encodeURIComponent(String(value)));

async function apiRequest(url, method = 'GET', payload = null) {
  const options = {
    method,
    headers: {
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
    },
  };

  if (payload) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(payload);
  }

  const response = await fetch(url, options);
  const body = await response.json().catch(() => ({}));

  if (!response.ok) {
    const error = new Error(body.message || 'Falha na operacao.');
    error.details = body.errors || {};
    throw error;
  }

  return body;
}

async function refreshPanelData() {
  return refreshPanelDataWithOptions({ silent: false });
}

let panelRefreshInFlight = false;
let panelRefreshTimer = null;

async function refreshPanelDataWithOptions({ silent = true } = {}) {
  if (panelRefreshInFlight) return;
  panelRefreshInFlight = true;
  try {
    const result = await apiRequest(routes.panelData);
    if (result?.data) {
      renderPanelData(result.data);
    }
  } catch (error) {
    if (!silent) {
      showToast('⚠️', 'Falha ao atualizar painel', error.message || 'Tente novamente.', 'orange');
    }
  } finally {
    panelRefreshInFlight = false;
  }
}

let panelStreamSource = null;
let panelStreamBackoffMs = 3000;

function applyStreamPayload(payload) {
  if (!payload || typeof payload !== 'object') return;
  try {
    // Reaproveita a função renderPanelData quando disponível. Envolvemos o payload
    // no mesmo shape retornado pelo endpoint panelData.
    if (typeof renderPanelData === 'function') {
      const merged = Object.assign({}, window.__lastPanelData || {}, payload);
      window.__lastPanelData = merged;
      renderPanelData(merged);
    }
  } catch (err) {
    console.warn('Falha ao aplicar payload SSE', err);
  }
}

function startPanelAutoRefresh() {
  // Preferência: SSE. Se falhar 3x, cai para polling clássico.
  if (typeof EventSource === 'undefined') {
    return startLegacyPolling();
  }

  const openStream = () => {
    if (panelStreamSource) {
      try { panelStreamSource.close(); } catch (e) {}
    }
    panelStreamSource = new EventSource(routes.stream, { withCredentials: true });

    panelStreamSource.addEventListener('tick', (ev) => {
      try {
        const data = JSON.parse(ev.data);
        applyStreamPayload(data);
        panelStreamBackoffMs = 3000; // reset após sucesso.
      } catch (err) {
        console.warn('SSE tick parse falhou', err);
      }
    });

    panelStreamSource.addEventListener('reconnect', () => {
      try { panelStreamSource.close(); } catch (e) {}
      setTimeout(openStream, 500);
    });

    panelStreamSource.onerror = () => {
      try { panelStreamSource.close(); } catch (e) {}
      panelStreamSource = null;
      // Retry com backoff exponencial (limite 30s).
      setTimeout(openStream, panelStreamBackoffMs);
      panelStreamBackoffMs = Math.min(panelStreamBackoffMs * 2, 30000);
    };
  };

  openStream();

  // Fallback: mesmo com SSE ativo, faz refresh completo a cada 30s garantindo consistência.
  if (!panelRefreshTimer) {
    panelRefreshTimer = setInterval(() => {
      if (document.hidden) return;
      refreshPanelDataWithOptions({ silent: true });
    }, 30000);
  }
}

function startLegacyPolling() {
  if (panelRefreshTimer) return;
  panelRefreshTimer = setInterval(() => {
    if (document.hidden) return;
    refreshPanelDataWithOptions({ silent: true });
  }, 8000);
}

async function addNewOrder() {
  try {
    await apiRequest(routes.orderCreate, 'POST', {});
    showToast('✅', 'Pedido criado', 'Novo pedido salvo no banco.', 'green');
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao criar pedido', error.message, 'orange');
  }
}

function moveOrder() {}
function decrementCount() {}

async function advanceOrder(orderId, nextStatus) {
  try {
    await apiRequest(withId(routes.orderStatus, '__ORDER__', orderId), 'PATCH', { status: nextStatus });
    showToast('✅', 'Status atualizado', 'Pedido movido no fluxo.', 'green');
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao atualizar pedido', error.message, 'orange');
  }
}

async function saveProduct() {
  const priceText = (document.getElementById('product-price')?.value || '0').replace('.', '').replace(',', '.');
  const payload = {
    name: document.getElementById('product-name')?.value?.trim() || '',
    description: document.getElementById('product-description')?.value?.trim() || '',
    category: document.getElementById('product-category')?.value?.trim() || 'Geral',
    price: Number(priceText || 0),
    manage_stock: document.getElementById('product-manage-stock')?.value === '1',
    stock_qty: Number(document.getElementById('product-stock-qty')?.value || 0),
    status: document.getElementById('product-status')?.value || 'active',
    emoji: '🍽️',
    size_options: parseOptionRows(document.getElementById('product-size-options')?.value || ''),
    extra_options: parseOptionRows(document.getElementById('product-extra-options')?.value || ''),
  };

  try {
    if (productEditingId) {
      await apiRequest(withId(routes.productUpdate, '__PRODUCT__', productEditingId), 'PUT', payload);
      showToast('✅', 'Produto atualizado', 'Alterações salvas no banco.', 'green');
    } else {
      await apiRequest(routes.productStore, 'POST', payload);
      showToast('✅', 'Produto criado', 'Produto salvo no banco.', 'green');
    }
    closeProductModal();
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao salvar produto', error.message, 'orange');
  }
}

async function toggleProduct(productId) {
  try {
    await apiRequest(withId(routes.productToggle, '__PRODUCT__', productId), 'PATCH', {});
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao alterar produto', error.message, 'orange');
  }
}

async function editProduct(productId) {
  const product = (currentPanelData?.products || []).find((p) => Number(p.id) === Number(productId));
  if (!product) return;
  openProductEditModal(product);
}

async function deleteProduct(productId) {
  const product = (currentPanelData?.products || []).find((p) => Number(p.id) === Number(productId));
  if (!product) return;
  openConfirmModal(`Excluir produto "${product.name}"?`, async () => {
    try {
      await apiRequest(withId(routes.productDelete, '__PRODUCT__', productId), 'DELETE');
      showToast('✅', 'Produto removido', `${product.name} foi excluido.`, 'green');
      await refreshPanelData();
    } catch (error) {
      showToast('⚠️', 'Falha ao excluir produto', error.message, 'orange');
    }
  });
}

function createCouponPrompt() {
  openCouponCreateModal();
}

async function saveCoupon() {
  const payload = {
    code: (document.getElementById('coupon-code')?.value || '').trim().toUpperCase(),
    type_label: (document.getElementById('coupon-type')?.value || 'Cupom').trim(),
    description: (document.getElementById('coupon-description')?.value || '').trim(),
    usage_limit: (() => {
      const raw = String(document.getElementById('coupon-limit')?.value || '').trim();
      return raw === '' ? null : Number(raw);
    })(),
    expires_at: (document.getElementById('coupon-expires-at')?.value || '').trim(),
    per_customer_limit: document.getElementById('coupon-per-customer')?.value === '1',
    color: document.getElementById('coupon-color')?.value || 'orange',
  };

  if (!payload.code) {
    showToast('⚠️', 'Código obrigatório', 'Informe o código do cupom.', 'orange');
    return;
  }

  if (!payload.expires_at) {
    showToast('⚠️', 'Validade obrigatória', 'Informe a data de validade do cupom.', 'orange');
    return;
  }

  try {
    if (couponEditingId) {
      await apiRequest(withId(routes.couponUpdate, '__COUPON__', couponEditingId), 'PUT', payload);
      showToast('✅', 'Cupom atualizado', `${payload.code} foi atualizado.`, 'green');
    } else {
      await apiRequest(routes.couponStore, 'POST', payload);
      showToast('✅', 'Cupom criado', `${payload.code} cadastrado com sucesso.`, 'green');
    }
    closeCouponModal();
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao salvar cupom', error.message, 'orange');
  }
}

async function toggleCoupon(couponId) {
  try {
    await apiRequest(withId(routes.couponToggle, '__COUPON__', couponId), 'PATCH', {});
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao alterar cupom', error.message, 'orange');
  }
}

async function editCoupon(couponId) {
  const coupon = (currentPanelData?.coupons || []).find((c) => Number(c.id) === Number(couponId));
  if (!coupon) return;
  openCouponEditModal(coupon);
}

async function deleteCoupon(couponId) {
  const coupon = (currentPanelData?.coupons || []).find((c) => Number(c.id) === Number(couponId));
  if (!coupon) return;
  openConfirmModal(`Excluir cupom "${coupon.code}"?`, async () => {
    try {
      await apiRequest(withId(routes.couponDelete, '__COUPON__', couponId), 'DELETE');
      showToast('✅', 'Cupom removido', `${coupon.code} foi excluido.`, 'green');
      await refreshPanelData();
    } catch (error) {
      showToast('⚠️', 'Falha ao excluir cupom', error.message, 'orange');
    }
  });
}

function createDriverPrompt() {
  openDriverCreateModal();
}

async function saveDriver() {
  const payload = {
    name: (document.getElementById('driver-name')?.value || '').trim(),
    phone: (document.getElementById('driver-phone')?.value || '').trim(),
    email: (document.getElementById('driver-email')?.value || '').trim() || null,
    vehicle: document.getElementById('driver-vehicle')?.value || 'moto',
    password: document.getElementById('driver-password')?.value || '',
  };

  if (!payload.name) {
    showToast('⚠️', 'Nome obrigatório', 'Informe o nome do entregador.', 'orange');
    return;
  }

  if (!payload.phone) {
    showToast('⚠️', 'Telefone obrigatório', 'Informe o telefone do entregador.', 'orange');
    return;
  }

  if (!driverEditingId && payload.password.length < 8) {
    showToast('⚠️', 'Senha obrigatória', 'A senha deve ter no mínimo 8 caracteres.', 'orange');
    return;
  }

  if (driverEditingId && payload.password && payload.password.length < 8) {
    showToast('⚠️', 'Senha inválida', 'Se informada, a senha deve ter no mínimo 8 caracteres.', 'orange');
    return;
  }

  try {
    if (driverEditingId) {
      await apiRequest(withId(routes.driverUpdate, '__DRIVER__', driverEditingId), 'PUT', payload);
      showToast('✅', 'Entregador atualizado', `${payload.name} foi atualizado.`, 'green');
    } else {
      await apiRequest(routes.driverStore, 'POST', payload);
      showToast('✅', 'Entregador cadastrado', `${payload.name} foi adicionado.`, 'green');
    }
    closeDriverModal();
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao salvar entregador', error.message, 'orange');
  }
}

async function editDriver(driverId) {
  const driver = (currentPanelData?.drivers || []).find((d) => Number(d.id) === Number(driverId));
  if (!driver) return;
  openDriverEditModal(driver);
}

async function toggleStoreStatus() {
  const btn = document.getElementById('store-status-btn');
  const isOpen = btn ? btn.classList.contains('open') : true;

  try {
    await apiRequest(routes.storeStatus, 'PATCH', { is_open: !isOpen });
    showToast('🏪', !isOpen ? 'Loja aberta' : 'Loja fechada', !isOpen ? 'A loja voltou a aceitar pedidos.' : 'A loja parou de aceitar pedidos.', !isOpen ? 'green' : 'orange');
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao alterar status da loja', error.message, 'orange');
  }
}

async function deleteDriver(driverId) {
  const driver = (currentPanelData?.drivers || []).find((d) => Number(d.id) === Number(driverId));
  if (!driver) return;
  openConfirmModal(`Excluir entregador "${driver.name}"?`, async () => {
    try {
      await apiRequest(withId(routes.driverDelete, '__DRIVER__', driverId), 'DELETE');
      showToast('✅', 'Entregador removido', `${driver.name} foi excluido.`, 'green');
      await refreshPanelData();
    } catch (error) {
      showToast('⚠️', 'Falha ao excluir entregador', error.message, 'orange');
    }
  });
}

function copyDriverAppLink() {
  const input = document.getElementById('delivery-driver-app-url');
  const value = String(input?.value || '').trim();
  if (!value) {
    showToast('⚠️', 'Link indisponível', 'Atualize o painel para carregar o link.', 'orange');
    return;
  }
  if (navigator.clipboard?.writeText) {
    navigator.clipboard.writeText(value)
      .then(() => showToast('✅', 'Link copiado', 'Envie para o motoboy instalar o app.', 'green'))
      .catch(() => showToast('⚠️', 'Falha ao copiar', 'Copie manualmente o link.', 'orange'));
    return;
  }
  if (input) {
    input.select();
    document.execCommand('copy');
  }
  showToast('✅', 'Link copiado', 'Envie para o motoboy instalar o app.', 'green');
}

function openDriverAppLink() {
  const value = String(document.getElementById('delivery-driver-app-url')?.value || '').trim();
  if (!value) {
    showToast('⚠️', 'Link indisponível', 'Atualize o painel para carregar o link.', 'orange');
    return;
  }
  window.open(value, '_blank');
}

async function deleteCustomer(customerId) {
  const customer = (currentPanelData?.customers || []).find((c) => Number(c.id) === Number(customerId));
  if (!customer) return;
  openConfirmModal(`Excluir cliente "${customer.name}" da base?`, async () => {
    try {
      await apiRequest(withId(routes.customerDelete, '__CUSTOMER__', customerId), 'DELETE');
      showToast('✅', 'Cliente removido', `${customer.name} foi excluido da base de clientes.`, 'green');
      await refreshPanelData();
    } catch (error) {
      showToast('⚠️', 'Falha ao excluir cliente', error.message, 'orange');
    }
  });
}

async function saveSettings(section = 'general') {
  clearSettingsErrors();
  setSettingsSaving(section, true);
  let payload = { section };

  if (section === 'general') {
    const personType = document.getElementById('settings-person-type')?.value === 'cpf' ? 'cpf' : 'cnpj';
    const docValue = document.getElementById('settings-cnpj')?.value?.trim() || '';
    payload = {
      ...payload,
      name: document.getElementById('settings-name')?.value?.trim() || 'Meu Restaurante',
      category: document.getElementById('settings-category')?.value?.trim() || 'Pizza',
      description: document.getElementById('settings-description')?.value?.trim() || '',
      person_type: personType,
      cnpj: personType === 'cnpj' ? docValue : '',
      cpf: personType === 'cpf' ? docValue : '',
      phone: document.getElementById('settings-phone')?.value?.trim() || '',
      address: document.getElementById('settings-address')?.value?.trim() || '',
      instagram: document.getElementById('settings-instagram')?.value?.trim() || '',
      url: document.getElementById('settings-url')?.value?.trim() || '',
      is_public: !document.getElementById('settings-public-toggle')?.classList.contains('off'),
      accepting_orders: !document.getElementById('settings-accepting-toggle')?.classList.contains('off'),
    };

    const docDigits = String(docValue).replace(/\D/g, '');
    const phoneDigits = String(payload.phone || '').replace(/\D/g, '');
    if (personType === 'cnpj' && docValue && docDigits.length !== 14) {
      setFieldError('settings-cnpj', 'CNPJ deve conter 14 dígitos.');
      setSettingsSaving(section, false);
      return;
    }
    if (personType === 'cpf' && docValue && docDigits.length !== 11) {
      setFieldError('settings-cnpj', 'CPF deve conter 11 dígitos.');
      setSettingsSaving(section, false);
      return;
    }
    if (payload.phone && phoneDigits.length < 10) {
      setFieldError('settings-phone', 'Telefone inválido.');
      setSettingsSaving(section, false);
      return;
    }
  }

  if (section === 'hours') {
    const day = (key) => ({
      enabled: !document.getElementById(`hours-${key}-enabled`)?.classList.contains('off'),
      open: document.getElementById(`hours-${key}-open`)?.value || '',
      close: document.getElementById(`hours-${key}-close`)?.value || '',
    });
    payload = { ...payload, hours: {
      mon: day('mon'), tue: day('tue'), wed: day('wed'), thu: day('thu'), fri: day('fri'), sat: day('sat'), sun: day('sun'),
    }};
  }

  if (section === 'delivery') {
    payload = {
      ...payload,
      radius_km: Number(document.getElementById('delivery-radius')?.value || 0),
      fee: Number(document.getElementById('delivery-fee')?.value || 0),
      free_over: Number(document.getElementById('delivery-free-over')?.value || 0),
      min_order: Number(document.getElementById('delivery-min-order')?.value || 0),
      avg_time_min: Number(document.getElementById('delivery-time')?.value || 0),
      allow_pickup: !document.getElementById('delivery-pickup')?.classList.contains('off'),
      allow_dinein: !document.getElementById('delivery-dinein')?.classList.contains('off'),
    };
  }

  if (section === 'payments') {
    payload = {
      ...payload,
      pix_enabled: !document.getElementById('payments-pix')?.classList.contains('off'),
      card_enabled: !document.getElementById('payments-card')?.classList.contains('off'),
      cash_enabled: !document.getElementById('payments-cash')?.classList.contains('off'),
      meal_enabled: !document.getElementById('payments-meal')?.classList.contains('off'),
      pix_key: document.getElementById('payments-pix-key')?.value?.trim() || '',
    };
  }

  if (section === 'notifications') {
    payload = {
      ...payload,
      sound: !document.getElementById('notifications-sound')?.classList.contains('off'),
      whatsapp: !document.getElementById('notifications-whatsapp')?.classList.contains('off'),
      email: !document.getElementById('notifications-email')?.classList.contains('off'),
    };
  }

  if (section === 'appearance') {
    payload = {
      ...payload,
      primary_color: document.getElementById('appearance-primary')?.value?.trim() || '#FF5500',
      secondary_color: document.getElementById('appearance-secondary')?.value?.trim() || '#FFE500',
      theme: document.getElementById('appearance-theme')?.value || 'moderno',
      banner_url: document.getElementById('appearance-banner')?.value?.trim() || '',
    };
  }

  if (section === 'security') {
    payload = {
      ...payload,
      critical_confirm: !document.getElementById('security-critical')?.classList.contains('off'),
      session_auto_expire: !document.getElementById('security-session-toggle')?.classList.contains('off'),
      allow_password_reset: !document.getElementById('security-password-reset-toggle')?.classList.contains('off'),
      session_minutes: Number(document.getElementById('security-session-min')?.value || 120),
      customer_auth_mode: document.getElementById('security-customer-auth-mode')?.value || 'optional',
    };
  }

  if (section === 'fiscal') {
    const fiscalCnpj = document.getElementById('fiscal-cnpj')?.value?.trim() || '';
    const cnpjDigits = fiscalCnpj.replace(/\D/g, '');
    const fiscalCep = document.getElementById('fiscal-cep')?.value?.trim() || '';
    const cepDigits = fiscalCep.replace(/\D/g, '');
    const fiscalUf = (document.getElementById('fiscal-uf')?.value?.trim() || '').toUpperCase();
    if (cnpjDigits.length !== 14) {
      setFieldError('fiscal-cnpj', 'CNPJ deve conter 14 dígitos.');
      setSettingsSaving(section, false);
      return;
    }
    if (cepDigits.length !== 8) {
      setFieldError('fiscal-cep', 'CEP deve conter 8 dígitos.');
      setSettingsSaving(section, false);
      return;
    }
    if (fiscalUf.length !== 2) {
      setFieldError('fiscal-uf', 'UF deve conter 2 caracteres.');
      setSettingsSaving(section, false);
      return;
    }

    const certFileInput = document.getElementById('fiscal-cert-file');
    const certFile = certFileInput?.files && certFileInput.files.length ? certFileInput.files[0] : null;
    let certBase64 = '';
    let certName = '';
    if (certFile) {
      const ext = String(certFile.name || '').toLowerCase();
      if (!(ext.endsWith('.pfx') || ext.endsWith('.p12'))) {
        setFieldError('fiscal-cert-file', 'Envie um certificado .pfx ou .p12.');
        setSettingsSaving(section, false);
        return;
      }
      certBase64 = await new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(new Error('Falha ao ler certificado.'));
        reader.readAsDataURL(certFile);
      }).catch(() => '');
      if (!certBase64) {
        showToast('⚠️', 'Falha no certificado', 'Não foi possível ler o arquivo do certificado.', 'orange');
        setSettingsSaving(section, false);
        return;
      }
      certName = certFile.name || '';
    }

    payload = {
      ...payload,
      cnpj: fiscalCnpj,
      razao_social: document.getElementById('fiscal-razao-social')?.value?.trim() || '',
      nome_fantasia: document.getElementById('fiscal-nome-fantasia')?.value?.trim() || '',
      email: document.getElementById('fiscal-email')?.value?.trim() || '',
      inscricao_estadual: document.getElementById('fiscal-ie')?.value?.trim() || '',
      inscricao_municipal: document.getElementById('fiscal-im')?.value?.trim() || '',
      regime_tributario: Number(document.getElementById('fiscal-regime')?.value || 1),
      fiscal_logradouro: document.getElementById('fiscal-logradouro')?.value?.trim() || '',
      fiscal_numero: document.getElementById('fiscal-numero')?.value?.trim() || '',
      fiscal_complemento: document.getElementById('fiscal-complemento')?.value?.trim() || '',
      fiscal_bairro: document.getElementById('fiscal-bairro')?.value?.trim() || '',
      fiscal_municipio: document.getElementById('fiscal-municipio')?.value?.trim() || '',
      fiscal_uf: fiscalUf,
      fiscal_cep: fiscalCep,
      csc: document.getElementById('fiscal-csc')?.value?.trim() || '',
      csc_id_homologacao: document.getElementById('fiscal-csc-id')?.value?.trim() || '',
      certificado_a1_path: document.getElementById('fiscal-cert-path')?.value?.trim() || '',
      certificado: certBase64,
      certificado_nome: certName,
      senha_certificado: document.getElementById('fiscal-cert-password')?.value?.trim() || '',
    };
  }

  try {
    await apiRequest(routes.settingsSave, 'PUT', payload);
    showToast('✅', 'Configurações salvas', 'Alterações persistidas no banco.', 'green');
    await refreshPanelData();
  } catch (error) {
    renderSettingsErrors(section, error.details || {});
    showToast('⚠️', 'Falha ao salvar configurações', error.message, 'orange');
  } finally {
    setSettingsSaving(section, false);
  }
}

function paymentProviderLabel(provider) {
  return provider === 'mercadopago' ? 'Mercado Pago' : provider === 'stripe' ? 'Stripe' : provider;
}

function renderPaymentIntegration(provider, data = {}) {
  const statusEl = document.getElementById(provider === 'mercadopago' ? 'payments-mp-status' : 'payments-stripe-status');
  const accountEl = document.getElementById(provider === 'mercadopago' ? 'payments-mp-account' : 'payments-stripe-account');
  if (!statusEl || !accountEl) return;

  const status = String(data.status || 'disconnected');
  const statusLabel = {
    connected: 'Conectado',
    connecting: 'Conectando',
    disconnected: 'Não conectado',
    error: 'Erro de conexão',
  }[status] || status;

  statusEl.textContent = `Status: ${statusLabel}`;
  if (status === 'connected') {
    statusEl.style.color = 'var(--green)';
  } else if (status === 'error') {
    statusEl.style.color = 'var(--red)';
  } else if (status === 'connecting') {
    statusEl.style.color = 'var(--yellow)';
  } else {
    statusEl.style.color = 'var(--t2)';
  }

  const accountParts = [];
  if (data.account_email) accountParts.push(String(data.account_email));
  if (data.account_id) accountParts.push(`#${String(data.account_id)}`);
  if (data.last_error) accountParts.push(`Erro: ${String(data.last_error)}`);
  accountEl.textContent = `Conta: ${accountParts.length ? accountParts.join(' · ') : '--'}`;
}

async function connectPaymentProvider(provider) {
  try {
    const response = await apiRequest(withId(routes.paymentConnect, '__PROVIDER__', provider), 'POST', {});
    if (!response.redirect_url) {
      throw new Error('URL de autorização indisponível.');
    }
    window.location.href = response.redirect_url;
  } catch (error) {
    showToast('⚠️', `Falha ao conectar ${paymentProviderLabel(provider)}`, error.message || 'Erro ao iniciar autenticação.', 'orange');
  }
}

async function disconnectPaymentProvider(provider) {
  const label = paymentProviderLabel(provider);
  openConfirmModal(`Desconectar ${label}?`, async () => {
    try {
      await apiRequest(withId(routes.paymentDisconnect, '__PROVIDER__', provider), 'POST', {});
      showToast('✅', `${label} desconectado`, 'Conta desvinculada com sucesso.', 'green');
      await refreshPanelData();
    } catch (error) {
      showToast('⚠️', `Falha ao desconectar ${label}`, error.message || 'Erro ao desconectar conta.', 'orange');
    }
  });
}

async function replyReview(reviewId) {
  openReplyModal(reviewId);
}

async function saveReviewReply() {
  const reply = (document.getElementById('reply-text')?.value || '').trim();
  if (!reply || !reviewReplyId) {
    showToast('⚠️', 'Resposta obrigatória', 'Digite a resposta para enviar.', 'orange');
    return;
  }

  try {
    await apiRequest(withId(routes.reviewReply, '__REVIEW__', reviewReplyId), 'POST', { reply });
    closeReplyModal();
    showToast('✅', 'Resposta enviada', 'A resposta foi registrada.', 'green');
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao responder avaliação', error.message, 'orange');
  }
}

const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
let currentPanelData = null;
let currentReportRange = 'month';

function starText(rating) {
  const full = '★'.repeat(Math.max(0, Math.min(5, rating)));
  const empty = '☆'.repeat(Math.max(0, 5 - rating));
  return `${full}${empty}`;
}

function escapeHtml(value) {
  return String(value || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function formatOrderPhone(value) {
  const raw = String(value || '').trim();
  if (!raw) return 'Não informado';

  let digits = raw.replace(/\D/g, '');
  if (digits.startsWith('55') && (digits.length === 12 || digits.length === 13)) {
    digits = digits.slice(2);
  }

  if (digits.length === 11) {
    return `(${digits.slice(0, 2)})${digits.slice(2, 7)}-${digits.slice(7)}`;
  }

  if (digits.length === 10) {
    return `(${digits.slice(0, 2)})${digits.slice(2, 6)}-${digits.slice(6)}`;
  }

  return raw;
}

function setText(id, value) {
  const el = document.getElementById(id);
  if (el) {
    el.textContent = value;
  }
}

function updateReportRangeButtons() {
  const map = { week: 'report-range-week', month: 'report-range-month', today: 'report-range-today' };
  Object.keys(map).forEach((key) => {
    const btn = document.getElementById(map[key]);
    if (!btn) return;
    const active = key === currentReportRange;
    btn.style.borderColor = active ? 'rgba(255,85,0,.35)' : 'var(--border)';
    btn.style.background = active ? 'var(--orange-d)' : 'var(--card)';
    btn.style.color = active ? 'var(--orange)' : 'var(--t2)';
  });
}

function formatShortMoney(value) {
  const number = Number(value || 0);
  if (number >= 1_000_000) return `${(number / 1_000_000).toFixed(1).replace('.', ',')}M`;
  if (number >= 1_000) return `${(number / 1_000).toFixed(1).replace('.', ',')}k`;
  return String(Math.round(number));
}

function renderVerticalChart(targetId, rows, options = {}) {
  const target = document.getElementById(targetId);
  if (!target) return;

  if (!rows.length) {
    target.innerHTML = '<div class="empty-state" style="padding:24px 0;">Sem dados no período.</div>';
    return;
  }

  const max = Math.max(...rows.map((row) => Number(row.value || 0)), 1);
  const ticks = [1, 0.75, 0.5, 0.25, 0];

  const yAxis = ticks
    .map((tick, index) => `<span style="bottom:${Math.round(tick * 100)}%;">${index === ticks.length - 1 ? '0' : formatShortMoney(max * tick)}</span>`)
    .join('');

  const grid = ticks
    .map((tick) => `<div class="rpt-grid-line" style="top:${Math.round((1 - tick) * 100)}%;"></div>`)
    .join('');

  const bars = rows.map((row, index) => {
    const value = Number(row.value || 0);
    const height = value <= 0 ? 4 : Math.max(10, Math.round((value / max) * 100));
    const color = typeof options.colorFor === 'function'
      ? options.colorFor(row, index)
      : 'linear-gradient(180deg, #FF7A33 0%, #FF5500 100%)';

    const valueLabel = typeof options.valueLabel === 'function'
      ? options.valueLabel(row)
      : (value > 0 ? formatShortMoney(value) : '');

    const showLabel = typeof options.showLabel === 'function'
      ? options.showLabel(row, index, rows)
      : true;

    const tooltip = escapeHtml(row.tooltip || `${row.label}: ${value}`);
    const label = showLabel ? escapeHtml(row.label || '') : '&nbsp;';

    return `<div class="rpt-col"><div class="rpt-value">${valueLabel}</div><div class="rpt-bar-wrap"><div class="rpt-bar" title="${tooltip}" style="height:${height}%;background:${color};"></div></div><div class="rpt-label">${label}</div></div>`;
  }).join('');

  const barsClass = rows.length <= 10 ? 'rpt-bars rpt-bars-fill' : 'rpt-bars';
  target.innerHTML = `<div class="rpt-shell"><div class="rpt-y">${yAxis}</div><div class="rpt-plot"><div class="rpt-grid">${grid}</div><div class="${barsClass}">${bars}</div></div></div>`;
}

function renderReportSection(report) {
  const peak = document.getElementById('report-peak-hour');

  const allSales = Array.isArray(report.sales_daily) ? report.sales_daily : [];
  const allDates = Array.isArray(report.sales_daily_dates) ? report.sales_daily_dates : [];
  const salesRows = currentReportRange === 'week' ? allSales.slice(-7) : currentReportRange === 'today' ? allSales.slice(-1) : allSales;
  const salesDates = currentReportRange === 'week' ? allDates.slice(-7) : currentReportRange === 'today' ? allDates.slice(-1) : allDates;
  const salesData = salesRows
    .map((value, index) => ({
      label: salesDates[index] || String(index + 1),
      value: Number(value || 0),
      tooltip: `${salesDates[index] || String(index + 1)}: ${money.format(Number(value || 0))}`,
    }))
    .filter((row) => row.value > 0);
  const salesAvg = salesData.length ? salesData.reduce((sum, row) => sum + row.value, 0) / salesData.length : 0;

  renderVerticalChart('report-sales-chart', salesData, {
    colorFor: (row) => row.value > salesAvg
      ? 'linear-gradient(180deg, #FF7A33 0%, #FF5500 100%)'
      : 'linear-gradient(180deg, rgba(255,167,122,.95) 0%, rgba(255,122,71,.75) 100%)',
    valueLabel: (row) => row.value > 0 ? row.value >= 1000 ? formatShortMoney(row.value) : money.format(row.value).replace('R$\u00a0', '') : '',
    showLabel: (_row, index, arr) => arr.length <= 10 || index % Math.ceil(arr.length / 8) === 0 || index === arr.length - 1,
  });

  const hourlyRows = currentReportRange === 'today' ? (report.hourly_today || []) : (report.hourly || []);
  const peakHour = Number((currentReportRange === 'today' ? report.peak_hour_today : report.peak_hour) ?? -1);
  if (peak) peak.textContent = peakHour >= 0 ? `${String(peakHour).padStart(2, '0')}h00` : '--:--';

  renderVerticalChart('report-hourly-chart', hourlyRows.map((row) => {
    const hour = Number(row.hour || 0);
    const qty = Number(row.qty || 0);
    return {
      label: `${String(hour).padStart(2, '0')}h`,
      value: qty,
      hour,
      tooltip: `${String(hour).padStart(2, '0')}h: ${qty} pedido(s)`,
    };
  }), {
    colorFor: (row) => row.hour === peakHour
      ? 'linear-gradient(180deg, #FFB347 0%, #FF7A00 100%)'
      : 'linear-gradient(180deg, rgba(122,190,255,.95) 0%, rgba(77,159,255,.75) 100%)',
    valueLabel: (row) => row.value > 0 ? row.value : '',
    showLabel: (_row, index, arr) => arr.length <= 12 || index % 2 === 0,
  });

  const weekdayRows = Array.isArray(report.weekday_revenue) ? report.weekday_revenue : [];
  renderVerticalChart('report-weekday-chart', weekdayRows.map((row) => ({
    label: String(row.label || ''),
    value: Number(row.total || 0),
    tooltip: `${row.label}: ${money.format(Number(row.total || 0))}`,
  })), {
    colorFor: () => 'linear-gradient(180deg, rgba(122,190,255,.95) 0%, rgba(77,159,255,.75) 100%)',
    valueLabel: (row) => row.value > 0 ? formatShortMoney(row.value) : '',
  });

  const statusTarget = document.getElementById('report-status-breakdown');
  if (statusTarget) {
    const status = report.status_counts_month || {};
    const list = [
      { key: 'novo', label: 'Novos', color: 'var(--orange)' },
      { key: 'preparo', label: 'Preparo', color: 'var(--blue)' },
      { key: 'saiu', label: 'Saiu', color: 'var(--yellow)' },
      { key: 'entregue', label: 'Entregues', color: 'var(--green)' },
    ];
    const total = list.reduce((sum, item) => sum + Number(status[item.key] || 0), 0);
    statusTarget.innerHTML = `<h4>Pedidos por status</h4>${list.map((item) => {
      const qty = Number(status[item.key] || 0);
      const pct = total > 0 ? Math.round((qty / total) * 100) : 0;
      return `<div style="margin-bottom:10px;"><div class="report-list-row"><span>${item.label}</span><strong>${qty} (${pct}%)</strong></div><div class="report-progress"><span style="width:${Math.max(4, pct)}%;background:${item.color};"></span></div></div>`;
    }).join('')}`;
  }

  const typeTarget = document.getElementById('report-type-breakdown');
  if (typeTarget) {
    const rows = report.type_counts_month || {};
    const items = [
      { key: 'delivery', label: 'Delivery' },
      { key: 'retirada', label: 'Retirada' },
      { key: 'mesa', label: 'Mesa' },
    ];
    const total = items.reduce((sum, item) => sum + Number(rows[item.key] || 0), 0);
    typeTarget.innerHTML = `<h4>Tipos de pedido</h4>${items.map((item) => {
      const qty = Number(rows[item.key] || 0);
      const pct = total > 0 ? Math.round((qty / total) * 100) : 0;
      return `<div class="report-list-row"><span>${item.label}</span><strong>${qty} (${pct}%)</strong></div>`;
    }).join('')}`;
  }

  const paymentTarget = document.getElementById('report-payment-breakdown');
  if (paymentTarget) {
    const payments = report.payment_monthly || {};
    const rows = [
      { key: 'pix', label: 'PIX' },
      { key: 'credito', label: 'Cartão' },
      { key: 'dinheiro', label: 'Dinheiro' },
      { key: 'vale', label: 'Vale' },
    ];
    paymentTarget.innerHTML = `<h4>Receita por pagamento</h4>${rows.map((row) => {
      const info = payments[row.key] || {};
      return `<div class="report-list-row"><span>${row.label}</span><strong>${Number(info.qty || 0)} · ${money.format(Number(info.total || 0))}</strong></div>`;
    }).join('')}`;
  }

  updateReportRangeButtons();
}

function downloadCsv(filename, rows) {
  if (!Array.isArray(rows) || rows.length === 0) {
    showToast('ℹ️', 'Sem dados para exportar', 'Nenhuma linha encontrada.', 'orange');
    return;
  }
  const csv = rows.map((row) => row.map((cell) => `"${String(cell ?? '').replace(/"/g, '""')}"`).join(';')).join('\n');
  const bom = '\uFEFF'; // BOM UTF-8 para abrir corretamente no Excel
  const blob = new Blob([bom + csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}

function openReportModal(title, html) {
  setText('report-modal-title', title);
  const body = document.getElementById('report-modal-body');
  if (body) body.innerHTML = html;
  document.getElementById('report-modal')?.classList.add('open');
}

function closeReportModal() { document.getElementById('report-modal')?.classList.remove('open'); }

function openNotificationsPanel() {
  const rows = currentPanelData?.activities || [];
  const list = document.getElementById('notifications-list');
  if (list) {
    list.innerHTML = rows.length
      ? rows.map((n) => `<div class="activity-item"><div class="act-dot" style="background:${n.color || 'var(--blue)'}"></div><div><div class="act-text">${n.message}</div><div class="act-time">${n.time}</div></div></div>`).join('')
      : '<div class="empty-state">Nenhuma notificação.</div>';
  }
  document.getElementById('notifications-modal')?.classList.add('open');
}

function closeNotificationsPanel() { document.getElementById('notifications-modal')?.classList.remove('open'); }

function openOrderHistory() {
  const all = ['entregue', 'saiu', 'preparo', 'novo'].flatMap((status) => currentPanelData?.kanban?.[status] || []);
  const list = document.getElementById('order-history-list');
  if (list) {
    list.innerHTML = all.length
      ? all.map((o) => `<div class="order-card"><div class="oc-top"><div class="oc-num">#${o.number}</div><div class="oc-time">${o.time}</div></div><div class="oc-items">${escapeHtml(o.items)}<br><span style="color:var(--t3);font-size:11px;">Cliente: ${escapeHtml(o.customer || 'Não informado')}</span><br><span style="color:var(--t3);font-size:11px;">WhatsApp: ${escapeHtml(formatOrderPhone(o.customer_phone))}</span></div><div class="oc-footer"><div class="oc-value">${money.format(Number(o.total || 0))}</div><span class="oc-type ${o.type === 'retirada' ? 'oc-pickup' : o.type === 'mesa' ? 'oc-table' : 'oc-delivery'}">${o.type === 'retirada' ? 'Retirada' : o.type === 'mesa' ? (o.table_label || 'Mesa') : 'Delivery'}</span></div></div>`).join('')
      : '<div class="empty-state">Sem histórico de pedidos.</div>';
  }
  document.getElementById('history-modal')?.classList.add('open');
}

function closeOrderHistory() { document.getElementById('history-modal')?.classList.remove('open'); }

function printOrders() {
  navTo('pedidos');
  setTimeout(() => window.print(), 120);
}

let productSortMode = 'updated';
function toggleProductSort() {
  productSortMode = productSortMode === 'updated' ? 'name' : productSortMode === 'name' ? 'price' : 'updated';
  showToast('↕️', 'Reordenação aplicada', productSortMode === 'name' ? 'Ordenado por nome' : productSortMode === 'price' ? 'Ordenado por preço' : 'Ordenado por atualização', 'green');
  renderPanelData(currentPanelData);
}

function triggerProductImport() { document.getElementById('product-csv-input')?.click(); }

async function handleProductCsvUpload(file) {
  if (!file) return;
  const text = await file.text();
  const lines = text.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
  if (lines.length < 2) {
    showToast('⚠️', 'CSV inválido', 'Use cabeçalho e pelo menos uma linha.', 'orange');
    return;
  }
  const head = lines[0].split(/[;,]/).map((h) => normalizeText(h));
  const idx = (name) => head.findIndex((h) => h === name);
  const iName = idx('nome');
  const iDesc = idx('descricao');
  const iPrice = idx('preco');
  const iCat = idx('categoria');
  if (iName < 0 || iPrice < 0) {
    showToast('⚠️', 'CSV inválido', 'Colunas obrigatórias: nome, preco.', 'orange');
    return;
  }

  let created = 0;
  for (let i = 1; i < lines.length; i++) {
    const cells = lines[i].split(/[;,]/).map((c) => c.trim());
    const payload = {
      name: cells[iName] || '',
      description: iDesc >= 0 ? (cells[iDesc] || '') : '',
      price: Number(String(cells[iPrice] || '0').replace('.', '').replace(',', '.')),
      category: iCat >= 0 ? (cells[iCat] || 'Geral') : 'Geral',
      status: 'active',
      emoji: '🍽️',
      manage_stock: false,
      stock_qty: 0,
      size_options: [],
      extra_options: [],
      fiscal_ncm: '21069090',
      fiscal_cfop: '5102',
      fiscal_unidade: 'UN',
      fiscal_icms_origem: '0',
      fiscal_icms_cst: '102',
    };
    if (!payload.name || payload.price <= 0) continue;
    await apiRequest(routes.productStore, 'POST', payload);
    created += 1;
  }
  showToast('✅', 'Importação finalizada', `${created} produto(s) importado(s).`, 'green');
  await refreshPanelData();
}

function openCouponReport() {
  const rows = currentPanelData?.coupons || [];
  const html = rows.length
    ? `<table style="width:100%;border-collapse:collapse"><thead><tr><th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Cupom</th><th style="text-align:right;padding:8px;border-bottom:1px solid var(--border)">Usos</th><th style="text-align:right;padding:8px;border-bottom:1px solid var(--border)">Receita</th><th style="text-align:right;padding:8px;border-bottom:1px solid var(--border)">Status</th></tr></thead><tbody>${rows.map((c) => `<tr><td style="padding:8px;border-bottom:1px solid var(--border)">${escapeHtml(c.code)}</td><td style="padding:8px;border-bottom:1px solid var(--border);text-align:right">${Number(c.uses || 0)}</td><td style="padding:8px;border-bottom:1px solid var(--border);text-align:right">${money.format(Number(c.revenue || 0))}</td><td style="padding:8px;border-bottom:1px solid var(--border);text-align:right">${c.active ? 'Ativo' : 'Inativo'}</td></tr>`).join('')}</tbody></table>`
    : '<div class="empty-state">Sem cupons cadastrados.</div>';
  openReportModal('Relatório de cupons', html);
}

function openDriverReport() {
  const rows = currentPanelData?.drivers || [];
  const html = rows.length
    ? `<table style="width:100%;border-collapse:collapse"><thead><tr><th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Entregador</th><th style="text-align:right;padding:8px;border-bottom:1px solid var(--border)">Corridas hoje</th><th style="text-align:right;padding:8px;border-bottom:1px solid var(--border)">Avaliação</th><th style="text-align:right;padding:8px;border-bottom:1px solid var(--border)">Status</th></tr></thead><tbody>${rows.map((d) => `<tr><td style="padding:8px;border-bottom:1px solid var(--border)">${escapeHtml(d.name)}</td><td style="padding:8px;border-bottom:1px solid var(--border);text-align:right">${Number(d.trips_today || 0)}</td><td style="padding:8px;border-bottom:1px solid var(--border);text-align:right">${Number(d.rating || 0).toFixed(1)}</td><td style="padding:8px;border-bottom:1px solid var(--border);text-align:right">${d.is_online ? (d.is_busy ? 'Em corrida' : 'Disponível') : 'Offline'}</td></tr>`).join('')}</tbody></table>`
    : '<div class="empty-state">Sem entregadores cadastrados.</div>';
  openReportModal('Relatório de corridas', html);
}

function openCampaignModal() { document.getElementById('campaign-modal')?.classList.add('open'); }
function closeCampaignModal() { document.getElementById('campaign-modal')?.classList.remove('open'); }

function sendCampaignPreview() {
  const msg = (document.getElementById('campaign-message')?.value || '').trim();
  const seg = document.getElementById('campaign-segment')?.value || 'todos';
  if (!msg) {
    showToast('⚠️', 'Mensagem obrigatória', 'Digite o conteúdo da campanha.', 'orange');
    return;
  }
  const rows = (currentPanelData?.customers || []).filter((c) => seg === 'todos' || normalizeText(c.segment) === normalizeText(seg));
  const csvRows = [['cliente', 'segmento', 'mensagem']].concat(rows.map((c) => [c.name, c.segment, msg]));
  downloadCsv(`campanha-${seg}-${Date.now()}.csv`, csvRows);
  closeCampaignModal();
  showToast('✅', 'Lista gerada', `${rows.length} cliente(s) selecionado(s).`, 'green');
}

function exportCustomersCsv() {
  const rows = currentPanelData?.customers || [];
  const data = [['cliente', 'pedidos', 'total_gasto', 'pontos', 'segmento', 'ultimo_pedido']]
    .concat(rows.map((c) => [c.name, c.orders, Number(c.total_spent || 0).toFixed(2), c.points, c.segment, c.last_order]));
  downloadCsv(`clientes-${Date.now()}.csv`, data);
}

function setReportRange(range) {
  const report = currentPanelData?.report || {};
  currentReportRange = ['week', 'month', 'today'].includes(range) ? range : 'month';
  renderReportSection(report);

  const rows = Array.isArray(report.sales_daily) ? report.sales_daily : [];
  if (currentReportRange === 'week') {
    const total = rows.slice(-7).reduce((s, n) => s + Number(n || 0), 0);
    showToast('📅', 'Últimos 7 dias', `Receita: ${money.format(total)}.`, 'green');
  } else if (currentReportRange === 'today') {
    const today = Number(rows[rows.length - 1] || 0);
    showToast('📅', 'Hoje', `Receita: ${money.format(today)}.`, 'green');
  } else {
    showToast('📅', 'Últimos 30 dias', `Receita: ${money.format(Number(report.revenue_month || 0))}.`, 'green');
  }
}

function exportReportCsv() {
  const report = currentPanelData?.report || {};
  const rows = [];

  rows.push(['Métrica', 'Valor']);
  rows.push(['Receita do mês', Number(report.revenue_month || 0).toFixed(2)]);
  rows.push(['Pedidos do mês', Number(report.orders_month || 0)]);
  rows.push(['Clientes únicos', Number(report.customers_month || 0)]);
  rows.push(['Ticket médio', Number(report.ticket_month || 0).toFixed(2)]);
  rows.push(['Pico do mês (hora)', Number(report.peak_hour || -1) >= 0 ? `${String(report.peak_hour).padStart(2, '0')}h00` : '--:--']);
  rows.push(['Pico de hoje (hora)', Number(report.peak_hour_today || -1) >= 0 ? `${String(report.peak_hour_today).padStart(2, '0')}h00` : '--:--']);
  rows.push([]);

  rows.push(['Vendas diárias', '']);
  rows.push(['Dia', 'Receita']);
  const daily = Array.isArray(report.sales_daily) ? report.sales_daily : [];
  const dates = Array.isArray(report.sales_daily_dates) ? report.sales_daily_dates : [];
  daily.forEach((value, index) => {
    rows.push([dates[index] || String(index + 1), Number(value || 0).toFixed(2)]);
  });
  rows.push([]);

  rows.push(['Pedidos por status', '']);
  const status = report.status_counts_month || {};
  ['novo', 'preparo', 'saiu', 'entregue'].forEach((key) => {
    rows.push([key, Number(status[key] || 0)]);
  });
  rows.push([]);

  rows.push(['Pedidos por tipo', '']);
  const types = report.type_counts_month || {};
  ['delivery', 'retirada', 'mesa'].forEach((key) => {
    rows.push([key, Number(types[key] || 0)]);
  });
  rows.push([]);

  rows.push(['Receita por pagamento', 'Qtd', 'Total']);
  const pay = report.payment_monthly || {};
  ['pix', 'credito', 'dinheiro', 'vale'].forEach((key) => {
    const info = pay[key] || {};
    rows.push([key, Number(info.qty || 0), Number(info.total || 0).toFixed(2)]);
  });

  downloadCsv(`relatorio-${new Date().toISOString().slice(0, 10)}.csv`, rows);
  showToast('📥', 'CSV exportado', 'Arquivo baixado com sucesso.', 'green');
}

function exportReportPdf() {
  navTo('relatorios');
  // Aguarda o painel ficar visível e renderizar antes de imprimir
  setTimeout(() => {
    const today = new Date().toLocaleDateString('pt-BR', {
      day: '2-digit', month: '2-digit', year: 'numeric'
    });
    document.body.setAttribute('data-print-date', today);
    document.body.classList.add('printing-report');
    const cleanup = () => {
      document.body.classList.remove('printing-report');
      document.body.removeAttribute('data-print-date');
      window.removeEventListener('afterprint', cleanup);
    };
    window.addEventListener('afterprint', cleanup);
    window.print();
  }, 200);
}

function applySearchFilters(query) {
  const term = normalizeText(query);
  const filterNodeList = (selector) => {
    document.querySelectorAll(selector).forEach((node) => {
      const ok = !term || normalizeText(node.textContent).includes(term);
      node.style.display = ok ? '' : 'none';
    });
  };
  filterNodeList('#col-new .order-card, #col-prep .order-card, #col-send .order-card, #col-done .order-card, #col-cancelado .order-card');
  filterNodeList('#products-grid .product-card');
  filterNodeList('#customers-tbody tr');
  filterNodeList('#coupon-grid .coupon-card');
  filterNodeList('#drivers-list .entregador-row');
  filterNodeList('#reviews-list .review-card');
}

let waQrPollTimer = null;

function renderWhatsappConnectionBadge(payload = {}) {
  const stateEl = document.getElementById('wa-conn-state');
  const instanceEl = document.getElementById('wa-conn-instance');
  const connectBtn = document.getElementById('wa-connect-btn');
  const disconnectBtn = document.getElementById('wa-disconnect-btn');
  if (instanceEl) instanceEl.textContent = `Instância: ${payload.instance || '--'}`;

  if (!stateEl) return;
  if (!payload.configured) {
    stateEl.textContent = 'API não configurada';
    stateEl.style.background = 'var(--red-d)';
    stateEl.style.color = 'var(--red)';
    if (connectBtn) {
      connectBtn.disabled = true;
      connectBtn.style.display = '';
    }
    if (disconnectBtn) {
      disconnectBtn.disabled = true;
      disconnectBtn.style.display = 'none';
    }
    return;
  }

  if (payload.connected) {
    stateEl.textContent = 'Conectado';
    stateEl.style.background = 'var(--green-d)';
    stateEl.style.color = 'var(--green)';
    if (connectBtn) {
      connectBtn.disabled = false;
      connectBtn.style.display = 'none';
    }
    if (disconnectBtn) {
      disconnectBtn.disabled = false;
      disconnectBtn.style.display = '';
    }
    return;
  }

  stateEl.textContent = 'Desconectado';
  stateEl.style.background = 'var(--orange-d)';
  stateEl.style.color = 'var(--orange)';
  if (connectBtn) {
    connectBtn.disabled = false;
    connectBtn.style.display = '';
  }
  if (disconnectBtn) {
    disconnectBtn.disabled = true;
    disconnectBtn.style.display = 'none';
  }
}

async function loadWhatsappConnectionStatus() {
  try {
    const result = await apiRequest(routes.whatsappStatus);
    renderWhatsappConnectionBadge(result || {});
  } catch (_error) {
    renderWhatsappConnectionBadge({ configured: false, instance: '--', connected: false, state: 'error' });
  }
}

async function openWhatsappQrModal() {
  const modal = document.getElementById('whatsapp-qr-modal');
  if (modal) modal.classList.add('open');
  await refreshWhatsappQr();
}

function closeWhatsappQrModal() {
  if (waQrPollTimer) {
    clearInterval(waQrPollTimer);
    waQrPollTimer = null;
  }
  document.getElementById('whatsapp-qr-modal')?.classList.remove('open');
}

async function refreshWhatsappQr() {
  const wrap = document.getElementById('wa-qr-wrap');
  const status = document.getElementById('wa-qr-status');
  if (status) status.textContent = 'Gerando QR Code...';
  if (wrap) wrap.innerHTML = '<div style="font-size:12px;color:var(--t3);text-align:center;padding:14px;">Carregando...</div>';

  try {
    const result = await apiRequest(routes.whatsappConnect, 'POST', {});
    renderWhatsappConnectionBadge({ configured: true, instance: result.instance, connected: !!result.connected, state: result.state || 'unknown' });

    if (result.connected) {
      if (status) status.textContent = 'WhatsApp já conectado.';
      if (wrap) wrap.innerHTML = '<div style="font-size:13px;color:var(--green);font-weight:600;">✅ Conectado</div>';
      if (waQrPollTimer) {
        clearInterval(waQrPollTimer);
        waQrPollTimer = null;
      }
      return;
    }

    if (!result.qr_code) {
      if (status) status.textContent = 'QR Code ainda não disponível. Tente atualizar.';
      if (wrap) wrap.innerHTML = '<div style="font-size:12px;color:var(--t3);text-align:center;padding:14px;">QR indisponível</div>';
      return;
    }

    if (status) status.textContent = 'Escaneie com o WhatsApp do estabelecimento.';
    if (wrap) wrap.innerHTML = `<img src="${result.qr_code}" alt="QR Code WhatsApp" style="width:100%;height:100%;object-fit:contain;">`;

    if (waQrPollTimer) clearInterval(waQrPollTimer);
    waQrPollTimer = setInterval(async () => {
      try {
        const check = await apiRequest(routes.whatsappStatus);
        renderWhatsappConnectionBadge(check || {});
        if (check.connected) {
          if (status) status.textContent = 'Conectado com sucesso.';
          if (wrap) wrap.innerHTML = '<div style="font-size:13px;color:var(--green);font-weight:600;">✅ Conectado</div>';
          clearInterval(waQrPollTimer);
          waQrPollTimer = null;
        }
      } catch (_error) {
        // noop
      }
    }, 5000);
  } catch (error) {
    if (status) status.textContent = 'Falha ao carregar QR Code.';
    if (wrap) wrap.innerHTML = '<div style="font-size:12px;color:var(--red);text-align:center;padding:14px;">Erro ao obter QR</div>';
    showToast('⚠️', 'Falha no WhatsApp', error.message || 'Não foi possível conectar.', 'orange');
  }
}

async function disconnectWhatsapp() {
  try {
    await apiRequest(routes.whatsappDisconnect, 'POST', {});
    showToast('✅', 'WhatsApp desconectado', 'Sessão encerrada na Evolution.', 'green');
    await loadWhatsappConnectionStatus();
  } catch (error) {
    showToast('⚠️', 'Falha ao desconectar', error.message, 'orange');
  }
}

let autoLogoutTimer = null;
let sessionListenersBound = false;
let sessionResetHandler = null;
function setupSessionAutoExpire() {
  if (autoLogoutTimer) {
    clearTimeout(autoLogoutTimer);
    autoLogoutTimer = null;
  }
  const security = currentPanelData?.settings?.security || {};
  if (!(security.session_auto_expire ?? true)) return;
  const minutes = Math.max(5, Number(security.session_minutes || 120));
  sessionResetHandler = () => {
    if (autoLogoutTimer) clearTimeout(autoLogoutTimer);
    autoLogoutTimer = setTimeout(() => {
      showToast('🔐', 'Sessão encerrada', 'Tempo de inatividade atingido.', 'orange');
      const form = document.querySelector('form[action="{{ route('logout') }}"]');
      if (form) form.submit();
    }, minutes * 60 * 1000);
  };
  if (!sessionListenersBound) {
    ['click', 'keydown', 'mousemove', 'scroll', 'touchstart'].forEach((evt) => {
      window.addEventListener(evt, () => {
        if (sessionResetHandler) sessionResetHandler();
      }, { passive: true });
    });
    sessionListenersBound = true;
  }
  sessionResetHandler();
}

function renderStoreStatusButton(settings = {}) {
  const btn = document.getElementById('store-status-btn');
  if (!btn) return;
  const isOpen = !!settings.accepting_orders;
  btn.classList.remove('open', 'closed');
  btn.classList.add(isOpen ? 'open' : 'closed');
  btn.textContent = isOpen ? 'Loja: Aberta' : 'Loja: Fechada';

  const sbStatusText = document.getElementById('sb-status-text');
  if (sbStatusText) sbStatusText.textContent = isOpen ? 'Loja aberta' : 'Loja fechada';
}

function renderPanelData(data) {
  if (!data) return;
  currentPanelData = data;
  window.__lastPanelData = data;

  const k = data.kpis || {};
  setText('kpi-revenue', money.format(Number(k.revenue_today || 0)));
  setText('kpi-orders', String(Number(k.orders_today || 0)));
  setText('kpi-ticket', money.format(Number(k.avg_ticket || 0)));
  setText('kpi-rating', Number(k.avg_rating || 0).toFixed(1));
  setText('weekly-total', money.format(Number(k.weekly_total || 0)));

  const weeklySales = document.getElementById('weekly-sales-box');
  if (weeklySales) {
    const bars = Array.isArray(data.weekly_bars) ? data.weekly_bars : [];
    const max = Math.max(...bars.map((b) => Number(b.total || 0)), 1);
    const hasAny = bars.some((b) => Number(b.total || 0) > 0);
    weeklySales.innerHTML = bars.length ? `
      <div class="chart-bar-wrap">
        ${bars.map((b) => {
          const val = Number(b.total || 0);
          // Altura proporcional ao maior valor. Mínimo 10% para valores > 0 (visíveis)
          // e 4% para zerados (base fininha) para o gráfico ficar "em pé" e alto.
          const heightPct = val > 0 ? Math.max(10, Math.round((val / max) * 100)) : 4;
          const isToday = !!b.is_today;
          const color = isToday ? 'linear-gradient(to top, var(--orange), rgba(255,85,0,.5))' : (val > 0 ? 'var(--orange)' : 'var(--card2)');
          const valueTag = val > 0 ? `<div style="font-size:10px;font-weight:700;color:${isToday ? 'var(--orange)' : 'var(--t2)'};white-space:nowrap">R$${val.toFixed(0)}</div>` : '<div style="height:14px"></div>';
          return `<div class="chart-bar-col">${valueTag}<div class="chart-bar" style="height:${heightPct}%;background:${color};min-height:6px"></div><div class="chart-bar-label" style="${isToday ? 'color:var(--orange);font-weight:800' : ''}">${escapeHtml(b.label || '')}</div></div>`;
        }).join('')}
      </div>
      ${!hasAny ? '<div style="text-align:center;font-size:12px;color:var(--t3);margin-top:8px">Sem vendas registradas nesta semana ainda.</div>' : ''}
      <div style="display:flex;justify-content:space-between;margin-top:12px;">
        <div><div style="font-size:12px;color:var(--t3)">Total semana</div><div style="font-size:18px;font-weight:800;font-family:'Bricolage Grotesque',sans-serif" id="weekly-total">${money.format(Number(k.weekly_total || 0))}</div></div>
        <div style="text-align:right"><div style="font-size:12px;color:var(--t3)">Média dia</div><div style="font-size:14px;font-weight:700;color:var(--orange)">${money.format(bars.length ? (Number(k.weekly_total || 0) / bars.length) : 0)}</div></div>
      </div>
    ` : '<div class="empty-state">Sem vendas na semana.</div>';
  }

  const topProducts = document.getElementById('top-products-list');
  if (topProducts) {
    const rows = data.top_products || [];
    topProducts.innerHTML = rows.length ? rows.map((p, i) => `
      <div class="prod-row">
        <div class="prod-emoji">${p.emoji || '🍽️'}</div>
        <div><div class="prod-name">${p.name}</div><div class="prod-qty">${p.qty} pedidos</div></div>
        <div class="prod-bar-wrap"><div class="prod-bar" style="width:${Math.max(8, 100 - i * 18)}%"></div></div>
        <div class="prod-val">${money.format(Number(p.revenue || 0))}</div>
      </div>
    `).join('') : '<div class="empty-state">Sem produtos vendidos hoje.</div>';
  }

  const activities = document.getElementById('activity-list');
  if (activities) {
    const rows = data.activities || [];
    activities.innerHTML = rows.length ? rows.map((a) => `
      <div class="activity-item">
        <div class="act-dot" style="background:${a.color || 'var(--blue)'}"></div>
        <div><div class="act-text">${a.message}</div><div class="act-time">${a.time}</div></div>
      </div>
    `).join('') : '<div class="empty-state">Sem atividades recentes.</div>';
  }

  const p = data.payment || {};
  [['pix','pix'],['credit','credit'],['cash','cash'],['meal','meal']].forEach(([id, key]) => {
    const bar = document.getElementById(`pay-${id}-bar`);
    const val = document.getElementById(`pay-${id}-val`);
    const pct = Number(p[key] || 0);
    if (bar) bar.style.width = `${pct}%`;
    if (val) val.textContent = `${pct}%`;
  });
  const payTotal = document.getElementById('pay-total');
  if (payTotal) payTotal.textContent = money.format(Number(p.total || 0));

  const typeCounts = data.order_type_counts || {};
  setText('pill-delivery', `● Delivery: ${Number(typeCounts.delivery || 0)}`);
  setText('pill-retirada', `● Retirada: ${Number(typeCounts.retirada || 0)}`);
  setText('pill-mesa', `● Mesa: ${Number(typeCounts.mesa || 0)}`);
  setText('sb-badge-orders', String((data.kanban?.novo || []).length));

  const statusMap = { novo: 'col-new', preparo: 'col-prep', saiu: 'col-send', entregue: 'col-done', cancelado: 'col-cancelado' };
  const countMap = { novo: 'cnt-new', preparo: 'cnt-prep', saiu: 'cnt-send', entregue: 'cnt-done', cancelado: 'cnt-cancelado' };
  Object.keys(statusMap).forEach((status) => {
    const col = document.getElementById(statusMap[status]);
    const cnt = document.getElementById(countMap[status]);
    const rows = (data.kanban && data.kanban[status]) ? data.kanban[status] : [];
    if (cnt) cnt.textContent = String(rows.length);
    if (!col) return;
    col.innerHTML = rows.length ? rows.map((o) => `
      <div class="order-card ${status === 'novo' ? 'new-order' : ''}" data-order-id="${o.id}" data-order-status="${status}" data-order-number="${o.number}" data-order-type="${o.type || 'delivery'}" data-order-customer="${escapeHtml(o.customer || '')}" ${status === 'entregue' ? 'style="opacity:.6"' : ''}>
        <div class="oc-top" onclick="openOrderDetailsModal('${o.id}')" style="cursor:pointer;"><div class="oc-num">#${o.number}</div><div class="oc-time">${o.time}</div></div>
        <div class="oc-items" onclick="openOrderDetailsModal('${o.id}')" style="cursor:pointer;">${escapeHtml(o.items)}<br><span style="color:var(--t3);font-size:11px;">Cliente: ${escapeHtml(o.customer || 'Não informado')}</span><br><span style="color:var(--t3);font-size:11px;">WhatsApp: ${escapeHtml(formatOrderPhone(o.customer_phone))}</span>${o.assigned_driver_name ? `<br><span style=\"color:var(--blue);font-size:11px;\">Motoboy: ${escapeHtml(o.assigned_driver_name)}</span>` : ''}${status === 'cancelado' && o.cancel_reason ? `<br><span style=\"color:var(--red);font-size:11px;\">Cancelado: ${escapeHtml(o.cancel_reason)}</span>` : ''}</div>
        <div class="oc-footer"><div class="oc-value">${money.format(Number(o.total || 0))}</div><span class="oc-type ${o.type === 'retirada' ? 'oc-pickup' : o.type === 'mesa' ? 'oc-table' : 'oc-delivery'}">${o.type === 'retirada' ? 'Retirada' : o.type === 'mesa' ? (o.table_label || 'Mesa') : 'Delivery'}</span></div>
        <button class="oc-btn oc-btn-details" onclick="openOrderDetailsModal('${o.id}')">👁️ Ver detalhes</button>
        ${status === 'novo' ? `<button class="oc-btn oc-btn-confirm" onclick="advanceOrder('${o.id}','preparo')">✓ Confirmar pedido</button>` : ''}
        ${status === 'preparo' ? (o.type === 'delivery'
          ? `<button class="oc-btn oc-btn-prep" onclick="advanceOrder('${o.id}','saiu')">🛵 Saiu para entrega</button>`
          : `<button class="oc-btn oc-btn-send" onclick="advanceOrder('${o.id}','entregue')">✓ ${o.type === 'retirada' ? 'Marcar retirado' : 'Marcar finalizado'}</button>`
        ) : ''}
        ${status === 'saiu' ? `<button class="oc-btn oc-btn-send" onclick="advanceOrder('${o.id}','entregue')">✓ Marcar entregue</button>` : ''}
        ${(status === 'preparo' && o.type === 'delivery' && !o.assigned_driver_name) ? `<button class="oc-btn oc-btn-assign" onclick="openAssignDriverModal('${o.id}','${o.number}')">🛵 Atribuir motoboy</button>` : ''}
        ${(o.type === 'delivery' && status !== 'entregue' && status !== 'cancelado') ? `<button class="oc-btn oc-btn-resend" onclick="resendTrackingLink('${o.id}','${o.number}')">📲 Reenviar link</button>` : ''}
        ${(status !== 'entregue' && status !== 'cancelado') ? `<button class="oc-btn oc-btn-cancel" onclick="openCancelOrderModal('${o.id}','${o.number}')">✗ Cancelar</button>` : ''}
      </div>
    `).join('') : '<div class="empty-state">Sem pedidos.</div>';
  });

  const categories = document.getElementById('menu-categories');
  if (categories) {
    const rows = data.categories || [];
    categories.innerHTML = rows.length ? rows.map((c, i) => `<div class="cat-pill ${i===0?'active':''}" onclick="filterCat(this)">${c.name} (${c.qty})</div>`).join('') : '<div class="empty-state">Sem categorias.</div>';
  }

  const products = document.getElementById('products-grid');
  if (products) {
    const rows = data.products || [];
    const sortedRows = [...rows].sort((a, b) => {
      if (productSortMode === 'name') return String(a.name || '').localeCompare(String(b.name || ''));
      if (productSortMode === 'price') return Number(a.price || 0) - Number(b.price || 0);
      return Number(b.id || 0) - Number(a.id || 0);
    });
    products.innerHTML = sortedRows.length ? sortedRows.map((p) => `
      <div class="product-card" data-category="${escapeHtml(p.category || 'Geral')}" data-name="${escapeHtml(p.name || '')}">
        <div class="product-img" style="background:rgba(255,85,0,.08)">${p.emoji || '🍽️'}</div>
        <div class="product-body">
          <div class="product-name">${escapeHtml(p.name)}</div>
          <div class="product-desc">${escapeHtml(p.description || 'Sem descrição')}</div>
          ${p.manage_stock ? `<div class="product-desc" style="margin-bottom:8px;color:${Number(p.stock_qty || 0) > 0 ? 'var(--blue)' : 'var(--red)'}">Estoque: ${Number(p.stock_qty || 0)} un.</div>` : ''}
          <div class="product-footer"><div class="product-price">${money.format(Number(p.price || 0))}</div><span class="product-badge ${p.status === 'inactive' ? 'badge-off' : p.status === 'promo' ? 'badge-promo' : 'badge-active'}">${p.status === 'inactive' ? 'Pausado' : p.status === 'promo' ? 'Promoção' : 'Ativo'}</span></div>
          <div class="product-actions"><button class="btn-edit" onclick="editProduct(${Number(p.id)})">✏️ Editar</button><button class="btn-toggle ${p.status === 'inactive' ? 'off' : ''}" onclick="toggleProduct(${Number(p.id)})">${p.status === 'inactive' ? '✗ Pausado' : p.status === 'promo' ? '✓ Promoção' : '✓ Ativo'}</button><button class="btn-edit" style="background:var(--red-d);color:var(--red)" onclick="deleteProduct(${Number(p.id)})">🗑 Excluir</button></div>
        </div>
      </div>
    `).join('') : '<div class="empty-state">Sem produtos cadastrados.</div>';
  }

  const coupons = document.getElementById('coupon-grid');
  if (coupons) {
    const rows = data.coupons || [];
    const badgeByColor = {
      orange: 'background:var(--orange-d);color:var(--orange)',
      green: 'background:var(--green-d);color:var(--green)',
      blue: 'background:var(--blue-d);color:var(--blue)',
      purple: 'background:var(--purple-d);color:var(--purple)',
    };
    coupons.innerHTML = rows.length ? rows.map((c) => `
      <div class="coupon-card ${c.color || 'orange'}">
        <div class="coupon-top"><div class="coupon-code">${escapeHtml(c.code)}</div><span class="coupon-type-badge" style="${badgeByColor[c.color] || badgeByColor.orange}">${escapeHtml(c.type_label || 'Cupom')}</span></div>
        <div class="coupon-desc">${escapeHtml(c.description || '')}</div>
        <div class="coupon-stats">
          <div><div class="coupon-stat-val">${c.uses}</div><div class="coupon-stat-label">Usos</div></div>
          <div><div class="coupon-stat-val">${money.format(Number(c.revenue || 0))}</div><div class="coupon-stat-label">Receita</div></div>
          <div><div class="coupon-stat-val">${escapeHtml(c.usage_limit || '∞')}</div><div class="coupon-stat-label">Limite</div></div>
        </div>
        <div class="coupon-footer"><div class="coupon-exp">${escapeHtml(c.expires_text || '--/--/----')}${c.per_customer_limit ? ' · 1 uso/cliente' : ''}</div><div class="coupon-actions"><button class="coupon-action-btn" onclick="editCoupon(${Number(c.id)})">✏️ Editar</button><button class="coupon-action-btn danger" onclick="deleteCoupon(${Number(c.id)})">🗑 Excluir</button><div class="toggle-sw ${c.active ? '' : 'off'}" onclick="toggleCoupon(${Number(c.id)})"></div></div></div>
      </div>
    `).join('') : '<div class="empty-state">Sem cupons cadastrados.</div>';
  }

  const cstats = data.customer_stats || {};
  setText('customers-vip', `VIP: ${Number(cstats.vip || 0)}`);
  setText('customers-recurrent', `Recorrentes: ${Number(cstats.recorrentes || 0)}`);
  setText('customers-inactive', `Inativos: ${Number(cstats.inativos || 0)}`);
  setText('sb-badge-customers', String((data.customers || []).length));

  const customersBody = document.getElementById('customers-tbody');
  if (customersBody) {
    const rows = data.customers || [];
    customersBody.innerHTML = rows.length ? rows.map((c) => `
      <tr style="border-bottom:1px solid var(--border);">
        <td style="padding:14px 20px;font-weight:600;">👤 ${escapeHtml(c.name)}</td>
        <td style="padding:14px 12px;color:var(--t2);">${c.orders}</td>
        <td style="padding:14px 12px;font-weight:700;">${money.format(Number(c.total_spent || 0))}</td>
        <td style="padding:14px 12px;color:var(--yellow);">⭐ ${c.points} pts</td>
        <td style="padding:14px 12px;"><span class="pill" style="background:var(--blue-d);color:var(--blue)">${escapeHtml(c.segment)}</span></td>
        <td style="padding:14px 12px;color:var(--t3);">${c.last_order}</td>
        <td style="padding:14px 12px;">
          <button class="btn-customer-delete" onclick="deleteCustomer(${Number(c.id)})">🗑 Excluir</button>
        </td>
      </tr>
    `).join('') : '<tr><td colspan="7" class="empty-state">Sem clientes cadastrados.</td></tr>';
  }

  const drivers = data.drivers || [];
  const onlineCount = drivers.filter((d) => d.is_online).length;
  const onlineSub = document.getElementById('drivers-online-sub');
  if (onlineSub) onlineSub.textContent = `${onlineCount} online agora`;

  const driversList = document.getElementById('drivers-list');
  if (driversList) {
    driversList.innerHTML = drivers.length ? drivers.map((d) => `
      <div class="entregador-row">
        <div class="ent-avatar">${d.vehicle === 'bike' ? '🚲' : '🛵'}</div>
        <div><div class="ent-name">${escapeHtml(d.name)}</div><div class="ent-status" style="color:${d.is_online ? 'var(--green)' : 'var(--t3)'}">● ${d.is_online ? 'Online' : 'Offline'}${d.is_busy ? ' · Em corrida' : ''}</div></div>
        <div class="ent-stats"><div><div class="ent-stat-val">${d.trips_today}</div><div class="ent-stat-lbl">Corridas hoje</div></div><div><div class="ent-stat-val">⭐${Number(d.rating || 0).toFixed(1)}</div><div class="ent-stat-lbl">Avaliação</div></div></div>
        <span class="ent-badge ${d.is_online ? (d.is_busy ? 'ent-busy' : 'ent-online') : 'ent-offline'}">${d.is_online ? (d.is_busy ? 'Em corrida' : 'Disponível') : 'Offline'}</span>
        <div style="display:flex;gap:6px;"><button class="btn-edit" onclick="editDriver(${Number(d.id)})">✏️</button><button class="btn-edit" style="background:var(--red-d);color:var(--red)" onclick="deleteDriver(${Number(d.id)})">🗑</button></div>
      </div>
    `).join('') : '<div class="empty-state">Sem entregadores cadastrados.</div>';
  }

  const activeRide = document.getElementById('active-rides-box');
  if (activeRide) {
    const rides = data.active_rides || [];
    activeRide.innerHTML = rides.length ? rides.map((ride) => {
      const loc = ride.latest_location;
      const locText = loc ? `${Number(loc.latitude).toFixed(5)}, ${Number(loc.longitude).toFixed(5)}` : 'Sem GPS ainda';
      const etaText = ride.eta_minutes != null ? `ETA ~${ride.eta_minutes} min` : 'ETA indisponível';
      const distText = ride.distance_km != null ? `${ride.distance_km} km` : '-- km';
      const trackingAction = ride.tracking_url ? `<a class="btn btn-ghost" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" href="${ride.tracking_url}" target="_blank" rel="noopener">Abrir rastreio</a>` : '';
      return `<div style="border:1px solid var(--border);border-radius:10px;padding:12px;margin-bottom:10px;background:var(--card2);display:grid;gap:6px;"><div style="font-weight:700;">Pedido #${Number(ride.order_number || 0)} - ${escapeHtml(ride.driver_name || 'Motoboy')}</div><div style="font-size:12px;color:var(--t2)">${escapeHtml(ride.customer_address || 'Endereço não informado')}</div><div style="font-size:12px;color:var(--t3)">Posição: ${locText}</div><div style="font-size:12px;color:var(--t3)">${distText} · ${etaText}</div>${trackingAction}</div>`;
    }).join('') : '<div class="empty-state">Nenhuma corrida em andamento.</div>';
  }

  const reviewSummary = data.review_summary || {};
  const reviewMain = document.getElementById('review-summary-main');
  if (reviewMain) {
    const dist = reviewSummary.dist || {};
    reviewMain.innerHTML = `
      <div style="text-align:center;">
        <div style="font-family:'Bricolage Grotesque',sans-serif;font-size:64px;font-weight:800;line-height:1;color:var(--yellow)">${Number(reviewSummary.average || 0).toFixed(1)}</div>
        <div style="color:var(--yellow);font-size:20px;letter-spacing:3px;margin:6px 0;">★★★★★</div>
        <div style="font-size:12px;color:var(--t3);">${reviewSummary.count || 0} avaliações</div>
      </div>
      <div style="flex:1;display:grid;gap:8px;">
        ${[5,4,3,2,1].map((s) => `<div style="display:flex;align-items:center;gap:8px;font-size:12px;"><span style="color:var(--t3);width:16px;">${s}★</span><div style="flex:1;height:6px;background:var(--card2);border-radius:3px;overflow:hidden;"><div style="width:${Number(dist[String(s)] || 0)}%;height:100%;background:${s >= 3 ? 'var(--yellow)' : 'var(--red)'};border-radius:3px;"></div></div><span style="color:var(--t2);width:24px;">${Number(dist[String(s)] || 0)}%</span></div>`).join('')}
      </div>
    `;
  }

  const reviewCats = document.getElementById('review-summary-categories');
  if (reviewCats) {
    reviewCats.innerHTML = `
      <div class="rstat"><div class="rstat-val" style="color:var(--green)">${Number(reviewSummary.food || 0).toFixed(1)}</div><div class="rstat-label">Comida</div></div>
      <div class="rstat"><div class="rstat-val" style="color:var(--blue)">${Number(reviewSummary.delivery || 0).toFixed(1)}</div><div class="rstat-label">Entrega</div></div>
      <div class="rstat"><div class="rstat-val" style="color:var(--yellow)">${Number(reviewSummary.packaging || 0).toFixed(1)}</div><div class="rstat-label">Embalagem</div></div>
      <div class="rstat"><div class="rstat-val" style="color:var(--orange)">${Number(reviewSummary.service || 0).toFixed(1)}</div><div class="rstat-label">Atendimento</div></div>
    `;
  }

  const reviewsList = document.getElementById('reviews-list');
  if (reviewsList) {
    const reviews = data.reviews || [];
    reviewsList.innerHTML = reviews.length ? reviews.map((r) => `
      <div class="review-card" ${r.urgent ? 'style="border:1px solid rgba(255,69,96,.2);"' : ''}>
        <div class="review-top"><div><div class="rev-stars" ${r.urgent ? 'style="color:var(--red)"' : ''}>${starText(Number(r.rating || 0))}</div><div class="rev-author">${escapeHtml(r.name)}${r.urgent ? ' <span style="font-weight:400;color:var(--t3)">(requer atenção)</span>' : ''}</div></div><div class="rev-time">${escapeHtml(r.time)}</div></div>
        <div class="rev-text">"${escapeHtml(r.comment || 'Sem comentário.')}"</div>
        ${r.reply ? `<div class="rev-text" style="margin-top:0;padding-top:8px;border-top:1px solid var(--border);">Resposta: ${escapeHtml(r.reply)}</div>` : ''}
        <button class="rev-reply-btn" ${r.urgent ? 'style="background:var(--red-d);color:var(--red);"' : ''} onclick="replyReview(${Number(r.id)})">↩ Responder</button>
      </div>
    `).join('') : '<div class="empty-state">Sem avaliações ainda.</div>';
  }

  const report = data.report || {};
  setText('report-revenue', money.format(Number(report.revenue_month || 0)));
  setText('report-orders', String(Number(report.orders_month || 0)));
  setText('report-customers', String(Number(report.customers_month || 0)));
  setText('report-ticket', money.format(Number(report.ticket_month || 0)));
  try {
    renderReportSection(report);
  } catch (_error) {
    const salesChart = document.getElementById('report-sales-chart');
    const hourlyChart = document.getElementById('report-hourly-chart');
    if (salesChart) salesChart.innerHTML = '<div class="empty-state">Falha ao renderizar gráfico de vendas.</div>';
    if (hourlyChart) hourlyChart.innerHTML = '<div class="empty-state">Falha ao renderizar gráfico por hora.</div>';
  }

  const settings = data.settings || {};
  renderStoreStatusButton(settings);
  const setField = (id, value) => {
    const el = document.getElementById(id);
    if (el && typeof value === 'string') el.value = value;
  };
  setField('settings-name', settings.name || '');
  // Popula tipo de pessoa (CPF/CNPJ) e escolhe o documento correto conforme o tipo.
  const personType = (settings.person_type === 'cpf') ? 'cpf' : 'cnpj';
  const personTypeEl = document.getElementById('settings-person-type');
  if (personTypeEl) personTypeEl.value = personType;
  const documentValue = personType === 'cpf' ? (settings.cpf || '') : (settings.cnpj || '');
  setField('settings-cnpj', documentValue);
  applySettingsDocumentType(personType);
  setField('settings-phone', settings.phone || '');
  setField('settings-address', settings.address || '');
  setField('settings-instagram', settings.instagram || '');
  setField('settings-url', settings.url || '');
  setField('settings-category', settings.category || 'Pizza');
  setField('settings-description', settings.description || '');

  // Reflete o tipo de pessoa na aba Fiscal (bloqueia se for CPF).
  applyFiscalAvailability(personType);

  const publicToggle = document.getElementById('settings-public-toggle');
  const acceptingToggle = document.getElementById('settings-accepting-toggle');
  if (publicToggle) publicToggle.classList.toggle('off', !settings.is_public);
  if (acceptingToggle) acceptingToggle.classList.toggle('off', !settings.accepting_orders);

  const hours = settings.hours || {};
  ['mon','tue','wed','thu','fri','sat','sun'].forEach((day) => {
    setField(`hours-${day}-open`, (hours[day] && hours[day].open) || '');
    setField(`hours-${day}-close`, (hours[day] && hours[day].close) || '');
    const toggle = document.getElementById(`hours-${day}-enabled`);
    if (toggle) toggle.classList.toggle('off', !(hours[day]?.enabled ?? true));
  });

  const delivery = settings.delivery || {};
  setField('delivery-radius', String(delivery.radius_km ?? 0));
  setField('delivery-fee', String(delivery.fee ?? 0));
  setField('delivery-free-over', String(delivery.free_over ?? 0));
  setField('delivery-min-order', String(delivery.min_order ?? 0));
  setField('delivery-time', String(delivery.avg_time_min ?? 0));
  setField('delivery-driver-app-url', String(delivery.driver_app_download_url || ''));
  const deliveryPickup = document.getElementById('delivery-pickup');
  const deliveryDinein = document.getElementById('delivery-dinein');
  if (deliveryPickup) deliveryPickup.classList.toggle('off', !(delivery.allow_pickup ?? false));
  if (deliveryDinein) deliveryDinein.classList.toggle('off', !(delivery.allow_dinein ?? false));

  const payments = settings.payments || {};
  const payPix = document.getElementById('payments-pix');
  const payCard = document.getElementById('payments-card');
  const payCash = document.getElementById('payments-cash');
  const payMeal = document.getElementById('payments-meal');
  if (payPix) payPix.classList.toggle('off', !(payments.pix_enabled ?? true));
  if (payCard) payCard.classList.toggle('off', !(payments.card_enabled ?? true));
  if (payCash) payCash.classList.toggle('off', !(payments.cash_enabled ?? true));
  if (payMeal) payMeal.classList.toggle('off', !(payments.meal_enabled ?? false));
  setField('payments-pix-key', payments.pix_key || '');
  const integrations = payments.integrations || {};
  renderPaymentIntegration('mercadopago', integrations.mercadopago || {});
  renderPaymentIntegration('stripe', integrations.stripe || {});

  const notifications = settings.notifications || {};
  const ns = document.getElementById('notifications-sound');
  const nw = document.getElementById('notifications-whatsapp');
  const ne = document.getElementById('notifications-email');
  if (ns) ns.classList.toggle('off', !(notifications.sound ?? true));
  if (nw) nw.classList.toggle('off', !(notifications.whatsapp ?? false));
  if (ne) ne.classList.toggle('off', !(notifications.email ?? true));

  const appearance = settings.appearance || {};
  setField('appearance-primary', appearance.primary_color || '#FF5500');
  setField('appearance-secondary', appearance.secondary_color || '#FFE500');
  setField('appearance-theme', appearance.theme || 'moderno');
  setField('appearance-banner', appearance.banner_url || '');

  const security = settings.security || {};
  const sc = document.getElementById('security-critical');
  const ss = document.getElementById('security-session-toggle');
  const spr = document.getElementById('security-password-reset-toggle');
  if (sc) sc.classList.toggle('off', !(security.critical_confirm ?? true));
  if (ss) ss.classList.toggle('off', !(security.session_auto_expire ?? true));
  if (spr) spr.classList.toggle('off', !(security.allow_password_reset ?? true));
  setField('security-session-min', String(security.session_minutes ?? 120));
  setField('security-customer-auth-mode', security.customer_auth_mode || 'optional');

  const fiscal = settings.fiscal || {};
  setField('fiscal-cnpj', fiscal.cnpj || settings.cnpj || '');
  setField('fiscal-razao-social', fiscal.razao_social || settings.name || '');
  setField('fiscal-nome-fantasia', fiscal.nome_fantasia || settings.name || '');
  setField('fiscal-email', fiscal.email || '');
  setField('fiscal-ie', fiscal.inscricao_estadual || '');
  setField('fiscal-im', fiscal.inscricao_municipal || '');
  setField('fiscal-regime', String(fiscal.regime_tributario || 1));
  setField('fiscal-logradouro', fiscal.fiscal_logradouro || settings.address || '');
  setField('fiscal-numero', fiscal.fiscal_numero || '');
  setField('fiscal-complemento', fiscal.fiscal_complemento || '');
  setField('fiscal-bairro', fiscal.fiscal_bairro || '');
  setField('fiscal-municipio', fiscal.fiscal_municipio || '');
  setField('fiscal-uf', (fiscal.fiscal_uf || '').toUpperCase());
  setField('fiscal-cep', fiscal.fiscal_cep || '');
  setField('fiscal-csc', fiscal.csc || '');
  setField('fiscal-csc-id', fiscal.csc_id_homologacao || '');
  setField('fiscal-cert-path', fiscal.certificado_a1_path || '');
  setField('fiscal-cert-password', '');
  setField('fiscal-cert-password-status', fiscal.certificado_a1_password_set ? 'Senha cadastrada (preencha para alterar)' : 'Senha nao cadastrada');
  const syncStatus = String(fiscal.focus_sync_status || 'nao_sincronizado');
  const syncMessage = String(fiscal.focus_sync_message || '');
  const syncLabels = {
    sincronizado: 'Sincronizado com Focus',
    pendente: 'Sincronizacao pendente',
    erro: 'Erro na sincronizacao',
    nao_sincronizado: 'Nao sincronizado',
  };
  const focusStatusText = syncLabels[syncStatus] || syncStatus;
  setField('fiscal-focus-sync-status', syncMessage ? `${focusStatusText} - ${syncMessage}` : focusStatusText);
  const certFileInput = document.getElementById('fiscal-cert-file');
  if (certFileInput) certFileInput.value = '';

  const nowDay = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'][new Date().getDay()];
  const today = hours[nowDay] || {};
  const sbStatusSub = document.getElementById('sb-status-sub');
  if (sbStatusSub) {
    sbStatusSub.textContent = today.enabled ? `Fecha às ${today.close || '--:--'}` : 'Hoje fechado';
  }

  const notifDot = document.getElementById('topbar-notif-dot');
  if (notifDot) {
    notifDot.style.display = (data.activities || []).length > 0 ? 'block' : 'none';
  }

  loadWhatsappConnectionStatus();
  applySearchFilters(document.getElementById('topbar-search-input')?.value || '');
  setupSessionAutoExpire();

  // Hooks pós-render: detecta pedidos novos (som+toast+pulse) e reaplica filtros.
  try { if (typeof detectNewOrders === 'function') detectNewOrders(data?.kanban); } catch (e) {}
  try { if (typeof applyOrderFilter === 'function') applyOrderFilter(); } catch (e) {}
}

async function loadDashboardMetrics() {
  try {
    const response = await fetch("{{ route('admin.restaurante.metrics', ['slug' => $restaurantSlug]) }}", {
      headers: { 'Accept': 'application/json' },
    });

    if (!response.ok) {
      return;
    }

    const data = await response.json();
    if (!data.configured) {
      return;
    }

    const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

  setText('kpi-revenue', money.format(Number(data.revenue_today || 0)));
  setText('kpi-orders', String(Number(data.orders_today || 0)));
  setText('kpi-ticket', money.format(Number(data.avg_ticket || 0)));
  setText('weekly-total', money.format(Number(data.weekly_total || 0)));
  } catch (_error) {
    // noop
  }
}

const isFreshRestaurant = @json($isFreshRestaurant);
const panelData = @json($panelData);
renderPanelData(panelData);
restorePanelFromUrl();
startPanelAutoRefresh();

// ============ Módulo de Mesas / QR Code / Comanda / Waiter Calls ============
(function initTablesModule() {
  const slug = @json($restaurantSlug);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content
    || document.querySelector('input[name="_token"]')?.value
    || '{{ csrf_token() }}';
  const base = @json(url('/admin/'.$restaurantSlug));
  const routes = {
    list: base + '/tables',
    store: base + '/tables',
    update: (id) => base + '/tables/' + id,
    toggle: (id) => base + '/tables/' + id + '/toggle',
    del: (id) => base + '/tables/' + id,
    regen: (id) => base + '/tables/' + id + '/regen-token',
    print: base + '/tables/print',
    closeBill: (id) => base + '/tables/' + id + '/close-bill',
    waiterCalls: base + '/waiter-calls',
    ackCall: (id) => base + '/waiter-calls/' + id + '/ack',
    waitersList: base + '/waiters',
    waiterStore: base + '/waiters',
    waiterUpdate: (id) => base + '/waiters/' + id,
    waiterDelete: (id) => base + '/waiters/' + id,
  };
  const fetchJson = async (url, method = 'GET', body = null) => {
    const opts = { method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } };
    if (body != null) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || ('HTTP ' + res.status));
    return data;
  };

  // -------- Modal de gerenciamento de mesas --------
  function ensureTablesModal() {
    if (document.getElementById('tables-modal')) return;
    const modal = document.createElement('div');
    modal.id = 'tables-modal';
    modal.style.cssText = 'position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,.55);display:none;align-items:flex-start;justify-content:center;padding:40px 20px;overflow-y:auto';
    modal.innerHTML = `
      <div style="background:#fff;border-radius:16px;max-width:820px;width:100%;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,.5)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap">
          <h2 style="margin:0;font-size:20px;font-weight:800;color:#111827">⚙️ Mesas & Garçons</h2>
          <button id="tm-close" style="padding:8px 14px;border-radius:8px;background:#111827;color:#fff;border:0;font-weight:700;cursor:pointer">Fechar</button>
        </div>
        <div style="display:flex;gap:6px;border-bottom:1px solid #e5e7eb;margin-bottom:16px">
          <button class="tm-tab-btn" data-tab="tables" style="padding:10px 16px;border:0;background:transparent;font-weight:700;font-size:14px;cursor:pointer;border-bottom:3px solid #f97316;color:#f97316">🍽️ Mesas</button>
          <button class="tm-tab-btn" data-tab="waiters" style="padding:10px 16px;border:0;background:transparent;font-weight:700;font-size:14px;cursor:pointer;border-bottom:3px solid transparent;color:#6b7280">👨‍🍳 Garçons</button>
        </div>

        <div class="tm-tab-content" data-tab="tables">
          <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;justify-content:flex-end">
            <a href="${routes.print}" target="_blank" style="padding:8px 14px;border-radius:8px;background:#f3f4f6;color:#111827;text-decoration:none;font-weight:600;font-size:13px;border:1px solid #e5e7eb">🖨️ Imprimir todos QRs</a>
          </div>
          <form id="tm-form" style="display:grid;grid-template-columns:1fr 100px 130px;gap:8px;margin-bottom:16px">
            <input id="tm-label" type="text" placeholder="Nome da mesa (ex: Mesa 4)" required maxlength="60" style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px">
            <input id="tm-capacity" type="number" min="1" max="100" placeholder="Cap." style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px">
            <button type="submit" style="background:#f97316;color:#fff;border:0;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px">➕ Adicionar</button>
          </form>
          <div id="tm-list" style="display:grid;gap:10px"></div>
        </div>

        <div class="tm-tab-content" data-tab="waiters" style="display:none">
          <div style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:12px">
            💡 Garçons acessam o PDV em <strong>/pdv/${slug}/login</strong> com telefone e senha cadastrados aqui.
          </div>
          <form id="wm-form" style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;margin-bottom:16px">
            <input id="wm-name" type="text" placeholder="Nome" required maxlength="120" style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px">
            <input id="wm-phone" type="tel" placeholder="Telefone" required maxlength="20" style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px">
            <input id="wm-password" type="text" placeholder="Senha (>=4)" required minlength="4" maxlength="120" style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px">
            <button type="submit" style="background:#f97316;color:#fff;border:0;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;padding:10px 16px">➕ Cadastrar</button>
          </form>
          <div id="wm-list" style="display:grid;gap:10px"></div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);

    modal.addEventListener('click', (e) => { if (e.target === modal) closeTablesModal(); });
    document.getElementById('tm-close').addEventListener('click', closeTablesModal);
    document.getElementById('tm-form').addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const label = document.getElementById('tm-label').value.trim();
      const capRaw = document.getElementById('tm-capacity').value;
      const capacity = capRaw !== '' ? Number(capRaw) : null;
      if (!label) return;
      try {
        await fetchJson(routes.store, 'POST', { label, capacity });
        document.getElementById('tm-label').value = '';
        document.getElementById('tm-capacity').value = '';
        await refreshTables();
        showToast?.('✅', 'Mesa criada', label + ' foi adicionada.', 'green');
      } catch (e) {
        alert(e.message);
      }
    });

    // Trocar entre abas Mesas / Garçons
    modal.querySelectorAll('.tm-tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        modal.querySelectorAll('.tm-tab-btn').forEach((b) => {
          const active = b === btn;
          b.style.color = active ? '#f97316' : '#6b7280';
          b.style.borderBottomColor = active ? '#f97316' : 'transparent';
        });
        const tab = btn.dataset.tab;
        modal.querySelectorAll('.tm-tab-content').forEach((c) => {
          c.style.display = c.dataset.tab === tab ? '' : 'none';
        });
        if (tab === 'waiters') refreshWaiters();
      });
    });

    // Form Garçons
    document.getElementById('wm-form').addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const name = document.getElementById('wm-name').value.trim();
      const phone = document.getElementById('wm-phone').value.trim();
      const password = document.getElementById('wm-password').value;
      if (!name || !phone || !password) return;
      try {
        await fetchJson(routes.waiterStore, 'POST', { name, phone, password });
        document.getElementById('wm-name').value = '';
        document.getElementById('wm-phone').value = '';
        document.getElementById('wm-password').value = '';
        await refreshWaiters();
        showToast?.('✅', 'Garçom cadastrado', name + ' já pode fazer login no PDV.', 'green');
      } catch (e) { alert(e.message); }
    });
  }
  window.openTablesModal = async function () {
    ensureTablesModal();
    document.getElementById('tables-modal').style.display = 'flex';
    await refreshTables();
  };
  function closeTablesModal() {
    const m = document.getElementById('tables-modal');
    if (m) m.style.display = 'none';
  }

  async function refreshTables() {
    const list = document.getElementById('tm-list');
    if (!list) return;
    list.innerHTML = '<div style="text-align:center;color:#6b7280;padding:20px">Carregando...</div>';
    try {
      const data = await fetchJson(routes.list);
      const tables = data.tables || [];
      if (tables.length === 0) {
        list.innerHTML = '<div style="text-align:center;color:#6b7280;padding:30px;background:#f9fafb;border-radius:12px">Nenhuma mesa cadastrada ainda. Adicione a primeira acima ⬆️</div>';
        return;
      }
      list.innerHTML = tables.map((t) => `
        <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:${t.is_active ? '#fff7ed' : '#f3f4f6'};border:1px solid ${t.is_active ? '#fdba74' : '#e5e7eb'};border-radius:12px">
          <img src="${t.qr_image_url}" alt="QR" style="width:64px;height:64px;background:#fff;border-radius:8px;padding:4px">
          <div style="flex:1;min-width:0">
            <div style="font-weight:800;font-size:16px;color:#111827">${escapeHtml(t.label)}</div>
            <div style="font-size:12px;color:#6b7280">${t.capacity ? t.capacity + ' lugares · ' : ''}${t.is_active ? 'Ativa' : 'Desativada'}</div>
            <div style="font-size:10px;color:#9ca3af;margin-top:4px;word-break:break-all">${escapeHtml(t.qr_url)}</div>
          </div>
          <div style="display:flex;flex-direction:column;gap:6px;flex-shrink:0">
            <a href="${t.qr_image_url}" target="_blank" style="padding:6px 12px;border-radius:6px;background:#111827;color:#fff;text-decoration:none;font-size:11px;font-weight:600;text-align:center">📷 Baixar QR</a>
            <button data-action="toggle" data-id="${t.id}" style="padding:6px 12px;border-radius:6px;background:${t.is_active ? '#fef3c7' : '#dcfce7'};color:${t.is_active ? '#92400e' : '#166534'};border:0;font-size:11px;font-weight:600;cursor:pointer">${t.is_active ? '⏸ Desativar' : '▶ Ativar'}</button>
            <button data-action="del" data-id="${t.id}" data-label="${escapeHtml(t.label)}" style="padding:6px 12px;border-radius:6px;background:#fee2e2;color:#b91c1c;border:0;font-size:11px;font-weight:600;cursor:pointer">🗑 Excluir</button>
          </div>
        </div>
      `).join('');
      list.querySelectorAll('button[data-action]').forEach((btn) => {
        btn.addEventListener('click', async (ev) => {
          const action = ev.currentTarget.dataset.action;
          const id = ev.currentTarget.dataset.id;
          if (action === 'toggle') {
            try { await fetchJson(routes.toggle(id), 'PATCH'); await refreshTables(); } catch (e) { alert(e.message); }
          } else if (action === 'del') {
            if (!confirm('Excluir a mesa "' + ev.currentTarget.dataset.label + '"? Esta ação não pode ser desfeita.')) return;
            try { await fetchJson(routes.del(id), 'DELETE'); await refreshTables(); } catch (e) { alert(e.message); }
          }
        });
      });
    } catch (e) {
      list.innerHTML = '<div style="text-align:center;color:#b91c1c;padding:20px">Erro: ' + e.message + '</div>';
    }
  }

  async function refreshWaiters() {
    const list = document.getElementById('wm-list');
    if (!list) return;
    list.innerHTML = '<div style="text-align:center;color:#6b7280;padding:20px">Carregando...</div>';
    try {
      const data = await fetchJson(routes.waitersList);
      const waiters = data.waiters || [];
      if (waiters.length === 0) {
        list.innerHTML = '<div style="text-align:center;color:#6b7280;padding:30px;background:#f9fafb;border-radius:12px">Nenhum garçom cadastrado ainda. Adicione o primeiro acima ⬆️</div>';
        return;
      }
      list.innerHTML = waiters.map((w) => `
        <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:${w.is_active ? '#fff7ed' : '#f3f4f6'};border:1px solid ${w.is_active ? '#fdba74' : '#e5e7eb'};border-radius:12px">
          <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;display:grid;place-items:center;font-weight:800;font-size:18px;flex-shrink:0">${escapeHtml((w.name[0] || '?').toUpperCase())}</div>
          <div style="flex:1;min-width:0">
            <div style="font-weight:800;font-size:15px;color:#111827">${escapeHtml(w.name)}</div>
            <div style="font-size:12px;color:#6b7280">📱 ${escapeHtml(w.phone)}${w.email ? ' · ✉️ ' + escapeHtml(w.email) : ''}</div>
            <div style="font-size:11px;color:${w.is_active ? '#16a34a' : '#9ca3af'};margin-top:2px;font-weight:600">${w.is_active ? '● Ativo' : '● Inativo'}</div>
          </div>
          <div style="display:flex;flex-direction:column;gap:6px;flex-shrink:0">
            <button data-action="waiter-del" data-id="${w.id}" data-name="${escapeHtml(w.name)}" style="padding:6px 12px;border-radius:6px;background:#fee2e2;color:#b91c1c;border:0;font-size:11px;font-weight:600;cursor:pointer">🗑 Remover</button>
          </div>
        </div>
      `).join('');
      list.querySelectorAll('button[data-action="waiter-del"]').forEach((btn) => {
        btn.addEventListener('click', async (ev) => {
          const id = ev.currentTarget.dataset.id;
          const name = ev.currentTarget.dataset.name;
          if (!confirm('Remover o garçom "' + name + '"?')) return;
          try { await fetchJson(routes.waiterDelete(id), 'DELETE'); await refreshWaiters(); } catch (e) { alert(e.message); }
        });
      });
    } catch (e) {
      list.innerHTML = '<div style="text-align:center;color:#b91c1c;padding:20px">Erro: ' + e.message + '</div>';
    }
  }
  let waiterCallSeen = new Set();
  let waiterAudio = null;
  function playCallSound() {
    try {
      if (!waiterAudio) {
        // Bip sintético via WebAudio (não precisa arquivo)
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) return;
        const ctx = new AC();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = 880;
        gain.gain.setValueAtTime(0.001, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.3, ctx.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
        osc.connect(gain).connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.6);
      }
    } catch (_e) {}
  }

  async function pollWaiterCalls() {
    try {
      const data = await fetchJson(routes.waiterCalls);
      const calls = data.calls || [];
      const newOnes = calls.filter((c) => !waiterCallSeen.has(c.id));
      if (newOnes.length > 0) {
        newOnes.forEach((c) => {
          waiterCallSeen.add(c.id);
          playCallSound();
          showToast?.('🔔', 'Cliente chamou garçom', `${c.table_label} está pedindo atendimento.`, 'orange');
        });
      }
      renderWaiterCallsBadge(calls);
    } catch (_e) {}
  }

  function renderWaiterCallsBadge(calls) {
    let badge = document.getElementById('waiter-calls-badge');
    if (calls.length === 0) {
      if (badge) badge.remove();
      return;
    }
    if (!badge) {
      badge = document.createElement('div');
      badge.id = 'waiter-calls-badge';
      badge.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9997;background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;padding:14px 18px;border-radius:16px;box-shadow:0 12px 30px rgba(249,115,22,.45);cursor:pointer;font-family:system-ui,sans-serif;min-width:220px;animation:wcbPulse 1.5s ease-out infinite';
      const style = document.createElement('style');
      style.textContent = '@keyframes wcbPulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.03); } }';
      document.head.appendChild(style);
      document.body.appendChild(badge);
      badge.addEventListener('click', openWaiterCallsPopup);
    }
    badge.innerHTML = `
      <div style="display:flex;align-items:center;gap:10px">
        <div style="font-size:24px">🔔</div>
        <div style="flex:1">
          <div style="font-size:11px;opacity:.9;text-transform:uppercase;letter-spacing:.05em;font-weight:600">Chamados pendentes</div>
          <div style="font-size:16px;font-weight:800">${calls.length} ${calls.length === 1 ? 'mesa está chamando' : 'mesas chamando'}</div>
        </div>
      </div>
    `;
    badge.__calls = calls;
  }

  function openWaiterCallsPopup() {
    const badge = document.getElementById('waiter-calls-badge');
    if (!badge) return;
    const calls = badge.__calls || [];
    if (calls.length === 0) return;
    // Popup simples com as chamadas
    let popup = document.getElementById('waiter-calls-popup');
    if (popup) popup.remove();
    popup = document.createElement('div');
    popup.id = 'waiter-calls-popup';
    popup.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;padding:20px';
    popup.innerHTML = `
      <div style="background:#fff;border-radius:16px;max-width:480px;width:100%;padding:22px;box-shadow:0 20px 60px rgba(0,0,0,.5)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
          <h2 style="margin:0;font-size:18px;font-weight:800;color:#111827">🔔 Chamados de garçom</h2>
          <button id="wcp-close" style="background:#f3f4f6;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">Fechar</button>
        </div>
        <div style="display:grid;gap:10px">
          ${calls.map((c) => `
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#fff7ed;border:1px solid #fdba74;border-radius:10px">
              <div>
                <div style="font-weight:800;font-size:16px;color:#c2410c">${escapeHtml(c.table_label)}</div>
                <div style="font-size:11px;color:#9a3412">${escapeHtml(c.reason)} · ${new Date(c.created_at).toLocaleTimeString('pt-BR')}</div>
              </div>
              <button data-ack="${c.id}" style="background:#22c55e;color:#fff;border:0;padding:8px 14px;border-radius:8px;font-weight:700;cursor:pointer">✓ Atendi</button>
            </div>
          `).join('')}
        </div>
      </div>
    `;
    document.body.appendChild(popup);
    popup.addEventListener('click', (e) => { if (e.target === popup) popup.remove(); });
    document.getElementById('wcp-close').addEventListener('click', () => popup.remove());
    popup.querySelectorAll('button[data-ack]').forEach((btn) => {
      btn.addEventListener('click', async (ev) => {
        const id = ev.currentTarget.dataset.ack;
        try {
          await fetchJson(routes.ackCall(id), 'POST');
          waiterCallSeen.delete(Number(id));
          ev.currentTarget.closest('div[style*="fff7ed"]').remove();
          await pollWaiterCalls();
        } catch (e) { alert(e.message); }
      });
    });
  }

  // Boot: polling a cada 12s
  pollWaiterCalls();
  setInterval(pollWaiterCalls, 12000);

  // Expõe função global para abrir modal (para vincular a algum botão do painel)
  window.openTablesManager = () => openTablesModal();

  // Cria botão flutuante duplo: "Abrir PDV" + "Configurar Mesas/Garçons"
  document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('tables-fab')) return;
    const wrap = document.createElement('div');
    wrap.id = 'tables-fab';
    wrap.style.cssText = 'position:fixed;bottom:24px;left:24px;z-index:9990;display:flex;flex-direction:column;gap:10px;font-family:inherit';
    const pdvUrl = @json(route('pdv.app', ['slug' => $restaurantSlug]));
    wrap.innerHTML = `
      <a href="${pdvUrl}" target="_blank" style="text-decoration:none;background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;border:0;padding:12px 18px;border-radius:14px;font-weight:800;font-size:14px;box-shadow:0 10px 24px rgba(249,115,22,.4);display:flex;align-items:center;gap:8px;transition:transform .15s ease">
        <span style="font-size:18px">🏪</span> Abrir PDV do salão
      </a>
      <button id="tables-fab-cfg" style="background:#1f2937;color:#e5e7eb;border:1px solid #374151;padding:10px 16px;border-radius:12px;font-weight:700;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:8px;justify-content:center;font-family:inherit">
        <span style="font-size:16px">⚙️</span> Mesas & Garçons
      </button>
    `;
    document.body.appendChild(wrap);
    document.getElementById('tables-fab-cfg').addEventListener('click', () => openTablesModal());
  });
})();
// ============ /Módulo de Mesas ============

(() => {
  const params = new URLSearchParams(window.location.search || '');
  const oauth = (params.get('payment_oauth') || '').trim();
  const provider = (params.get('provider') || '').trim();
  if (!oauth || !provider) return;

  if (oauth === 'ok') {
    showToast('✅', `${paymentProviderLabel(provider)} conectado`, 'Conta conectada com sucesso.', 'green');
  } else if (oauth === 'error') {
    showToast('⚠️', `Falha ao conectar ${paymentProviderLabel(provider)}`, 'Revise credenciais da plataforma e tente novamente.', 'orange');
  }

  params.delete('payment_oauth');
  params.delete('provider');
  const qs = params.toString();
  const cleanUrl = `${window.location.pathname}${qs ? `?${qs}` : ''}${window.location.hash || ''}`;
  window.history.replaceState({}, document.title, cleanUrl);
})();

const cnpjInput = document.getElementById('settings-cnpj');
const fiscalCnpjInput = document.getElementById('fiscal-cnpj');
const fiscalCepInput = document.getElementById('fiscal-cep');
const fiscalUfInput = document.getElementById('fiscal-uf');
const phoneInput = document.getElementById('settings-phone');
const topSearchInput = document.getElementById('topbar-search-input');
const productsSearchInput = document.getElementById('products-search-input');
const customersSearchInput = document.getElementById('customers-search-input');
const productCsvInput = document.getElementById('product-csv-input');
if (cnpjInput) {
  cnpjInput.addEventListener('input', () => {
    const type = document.getElementById('settings-person-type')?.value === 'cpf' ? 'cpf' : 'cnpj';
    cnpjInput.value = type === 'cpf' ? formatCpf(cnpjInput.value) : formatCnpj(cnpjInput.value);
  });
}
const personTypeSelect = document.getElementById('settings-person-type');
if (personTypeSelect) {
  personTypeSelect.addEventListener('change', () => {
    const type = personTypeSelect.value === 'cpf' ? 'cpf' : 'cnpj';
    applySettingsDocumentType(type);
    applyFiscalAvailability(type);
  });
}
if (fiscalCnpjInput) {
  fiscalCnpjInput.addEventListener('input', () => { fiscalCnpjInput.value = formatCnpj(fiscalCnpjInput.value); });
}
if (fiscalCepInput) {
  fiscalCepInput.addEventListener('input', () => {
    const digits = String(fiscalCepInput.value || '').replace(/\D/g, '').slice(0, 8);
    fiscalCepInput.value = digits.replace(/^(\d{5})(\d)/, '$1-$2');
  });
}
if (fiscalUfInput) {
  fiscalUfInput.addEventListener('input', () => {
    fiscalUfInput.value = String(fiscalUfInput.value || '').replace(/[^a-zA-Z]/g, '').slice(0, 2).toUpperCase();
  });
}
if (phoneInput) {
  phoneInput.addEventListener('input', () => { phoneInput.value = formatPhoneBr(phoneInput.value); });
}
if (topSearchInput) {
  topSearchInput.addEventListener('input', () => applySearchFilters(topSearchInput.value || ''));
}
if (productsSearchInput) {
  productsSearchInput.addEventListener('input', () => applySearchFilters(productsSearchInput.value || ''));
}
if (customersSearchInput) {
  customersSearchInput.addEventListener('input', () => applySearchFilters(customersSearchInput.value || ''));
}
if (productCsvInput) {
  productCsvInput.addEventListener('change', async () => {
    const file = productCsvInput.files && productCsvInput.files[0] ? productCsvInput.files[0] : null;
    try {
      await handleProductCsvUpload(file);
    } catch (error) {
      showToast('⚠️', 'Falha ao importar CSV', error.message || 'Erro ao processar arquivo.', 'orange');
    } finally {
      productCsvInput.value = '';
    }
  });
}

setupSessionAutoExpire();

// ══════════════════════════════════════════════
// Cancelamento de pedido / atribuição de motoboy
// ══════════════════════════════════════════════
let cancelOrderContext = null;
let assignDriverContext = null;

function openCancelOrderModal(orderId, orderNumber) {
  cancelOrderContext = { id: orderId, number: orderNumber };
  const modal = document.getElementById('cancel-order-modal');
  const numberEl = document.getElementById('cancel-order-number');
  const presetEl = document.getElementById('cancel-order-reason-preset');
  const customEl = document.getElementById('cancel-order-reason-custom');
  if (numberEl) numberEl.textContent = '#' + orderNumber;
  if (presetEl) presetEl.value = '';
  if (customEl) { customEl.value = ''; customEl.style.display = 'block'; customEl.placeholder = 'Explique com mais detalhes...'; }
  if (modal) modal.classList.add('open');
}

function closeCancelOrderModal() {
  cancelOrderContext = null;
  const modal = document.getElementById('cancel-order-modal');
  if (modal) modal.classList.remove('open');
}

function onCancelReasonPresetChange() {
  const presetEl = document.getElementById('cancel-order-reason-preset');
  const customEl = document.getElementById('cancel-order-reason-custom');
  if (!presetEl || !customEl) return;
  if (presetEl.value === '__custom__') {
    customEl.placeholder = 'Descreva o motivo do cancelamento (obrigatório)';
    customEl.focus();
  }
}

async function confirmCancelOrder() {
  if (!cancelOrderContext) return;
  const presetEl = document.getElementById('cancel-order-reason-preset');
  const customEl = document.getElementById('cancel-order-reason-custom');
  const preset = presetEl?.value || '';
  const custom = (customEl?.value || '').trim();

  let reason = '';
  if (preset === '__custom__') {
    reason = custom;
  } else if (preset) {
    reason = custom ? `${preset} — ${custom}` : preset;
  }

  if (!reason) {
    showToast('⚠️', 'Motivo obrigatório', 'Selecione ou descreva o motivo do cancelamento.', 'orange');
    return;
  }

  const btn = document.getElementById('cancel-order-confirm-btn');
  if (btn) { btn.disabled = true; btn.textContent = 'Cancelando...'; }

  try {
    await apiRequest(withId(routes.orderStatus, '__ORDER__', cancelOrderContext.id), 'PATCH', {
      status: 'cancelado',
      cancel_reason: reason,
    });
    showToast('✅', 'Pedido cancelado', `Pedido #${cancelOrderContext.number} foi cancelado.`, 'green');
    closeCancelOrderModal();
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao cancelar', error.message, 'orange');
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Cancelar pedido'; }
  }
}

function openAssignDriverModal(orderId, orderNumber) {
  assignDriverContext = { id: orderId, number: orderNumber };
  const modal = document.getElementById('assign-driver-modal');
  const numberEl = document.getElementById('assign-driver-order-number');
  const selectEl = document.getElementById('assign-driver-select');
  const emptyEl = document.getElementById('assign-driver-empty');
  const confirmBtn = document.getElementById('assign-driver-confirm-btn');
  if (numberEl) numberEl.textContent = '#' + orderNumber;

  const drivers = (window.__lastPanelData?.drivers) || [];
  const active = drivers.filter(d => d.status !== 'inactive' && d.status !== 'blocked');

  if (selectEl) {
    selectEl.innerHTML = active.length
      ? '<option value="">Selecione...</option>' + active.map(d => {
          const badge = d.is_busy ? ' (ocupado)' : (d.is_online ? ' (online)' : ' (offline)');
          return `<option value="${d.id}">${escapeHtml(d.name)}${badge}</option>`;
        }).join('')
      : '<option value="">Nenhum entregador ativo</option>';
  }

  if (emptyEl) emptyEl.style.display = active.length ? 'none' : 'block';
  if (confirmBtn) confirmBtn.disabled = active.length === 0;

  if (modal) modal.classList.add('open');
}

function closeAssignDriverModal() {
  assignDriverContext = null;
  const modal = document.getElementById('assign-driver-modal');
  if (modal) modal.classList.remove('open');
}

async function confirmAssignDriver() {
  if (!assignDriverContext) return;
  const selectEl = document.getElementById('assign-driver-select');
  const driverId = selectEl?.value ? parseInt(selectEl.value, 10) : null;

  if (!driverId) {
    showToast('⚠️', 'Selecione um entregador', 'Escolha um motoboy da lista.', 'orange');
    return;
  }

  const btn = document.getElementById('assign-driver-confirm-btn');
  if (btn) { btn.disabled = true; btn.textContent = 'Atribuindo...'; }

  try {
    const res = await apiRequest(withId(routes.orderAssignDriver, '__ORDER__', assignDriverContext.id), 'PATCH', {
      driver_id: driverId,
    });
    const driverName = res?.driver?.name || 'Entregador';
    showToast('🛵', 'Motoboy atribuído', `${driverName} vai levar o pedido #${assignDriverContext.number}.`, 'blue');
    closeAssignDriverModal();
    await refreshPanelData();
  } catch (error) {
    showToast('⚠️', 'Falha ao atribuir', error.message, 'orange');
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Atribuir'; }
  }
}

// ══════════════════════════════════════════════
// Modal de detalhes do pedido + reenviar link
// ══════════════════════════════════════════════
let orderDetailsContext = null;

const OD_STATUS_STYLES = {
  novo:       { label: 'Novo',           bg: 'rgba(255,85,0,.18)',  color: 'var(--orange)' },
  preparo:    { label: 'Em preparo',     bg: 'rgba(77,159,255,.18)', color: 'var(--blue)'   },
  saiu:       { label: 'Saiu p/ entrega', bg: 'rgba(139,109,255,.18)', color: '#b39bff'      },
  entregue:   { label: 'Entregue',       bg: 'rgba(0,200,150,.18)',  color: 'var(--green)'  },
  cancelado:  { label: 'Cancelado',      bg: 'rgba(255,68,88,.18)',  color: 'var(--red)'    },
};

function odFmtMoney(v) {
  if (v == null || isNaN(v)) return 'R$ 0,00';
  try { return Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }); }
  catch (_) { return 'R$ ' + Number(v).toFixed(2); }
}
function odFmtDate(v) {
  if (!v) return '—';
  try {
    const d = new Date(v.replace ? v.replace(' ', 'T') : v);
    if (isNaN(d.getTime())) return String(v);
    return d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' });
  } catch (_) { return String(v); }
}

async function openOrderDetailsModal(orderId) {
  if (!orderId) return;
  orderDetailsContext = { id: orderId, number: '', type: '', canResend: false };

  const modal = document.getElementById('order-details-modal');
  const loading = document.getElementById('od-loading');
  const content = document.getElementById('od-content');
  const resendBtn = document.getElementById('od-btn-resend');
  const numberEl = document.getElementById('od-order-number');
  const badgeEl = document.getElementById('od-status-badge');

  if (numberEl) numberEl.textContent = '—';
  if (badgeEl) { badgeEl.textContent = ''; badgeEl.style.background = 'transparent'; badgeEl.style.color = 'inherit'; }
  if (loading) loading.style.display = 'block';
  if (content) { content.style.display = 'none'; content.innerHTML = ''; }
  if (resendBtn) resendBtn.style.display = 'none';
  if (modal) modal.classList.add('open');

  try {
    const res = await apiRequest(withId(routes.orderDetails, '__ORDER__', orderId), 'GET');
    const order = res?.order;
    if (!order) throw new Error('Pedido nao encontrado.');
    orderDetailsContext.number = order.number;
    orderDetailsContext.type = order.order_type;
    orderDetailsContext.canResend = order.order_type === 'delivery'
      && order.status !== 'entregue'
      && order.status !== 'cancelado';
    renderOrderDetails(order);
  } catch (err) {
    if (content) {
      content.style.display = 'block';
      content.innerHTML = `<div style="padding:20px; text-align:center; color:var(--red);">Falha ao carregar: ${escapeHtml(err.message || 'Erro')}</div>`;
    }
  } finally {
    if (loading) loading.style.display = 'none';
  }
}

function closeOrderDetailsModal() {
  orderDetailsContext = null;
  const modal = document.getElementById('order-details-modal');
  if (modal) modal.classList.remove('open');
}

function renderOrderDetails(order) {
  const numberEl = document.getElementById('od-order-number');
  const badgeEl = document.getElementById('od-status-badge');
  const content = document.getElementById('od-content');
  const resendBtn = document.getElementById('od-btn-resend');

  if (numberEl) numberEl.textContent = '#' + (order.number || '—');
  if (badgeEl) {
    const st = OD_STATUS_STYLES[order.status] || { label: order.status, bg: 'var(--panel)', color: 'var(--t2)' };
    badgeEl.textContent = st.label;
    badgeEl.style.background = st.bg;
    badgeEl.style.color = st.color;
  }

  const c = order.customer || {};
  const t = order.totals || {};
  const p = order.payment || {};
  const drv = order.driver;
  const tr = order.tracking || {};

  // Itens
  const itemsHtml = (order.items || []).map(it => {
    const qty = it.qty || 1;
    const priceEach = it.price != null ? odFmtMoney(it.price) : '';
    const priceTotal = it.price != null ? odFmtMoney(it.price * qty) : '';
    const extrasHtml = (it.extras || []).length
      ? '<div class="od-item-extras">+ ' + it.extras.map(e => escapeHtml(e.name) + (e.price ? ' (' + odFmtMoney(e.price) + ')' : '')).join(', ') + '</div>'
      : '';
    const obsHtml = it.notes ? `<div class="od-item-obs">Obs: ${escapeHtml(it.notes)}</div>` : '';
    const sizeHtml = it.size ? `<span style="color:var(--t2); font-weight:400;"> · ${escapeHtml(String(it.size))}</span>` : '';
    return `
      <div class="od-item">
        <div class="od-item-head">
          <div>${qty}× ${escapeHtml(it.name)}${sizeHtml}</div>
          <div>${priceTotal || priceEach}</div>
        </div>
        ${extrasHtml}
        ${obsHtml}
      </div>`;
  }).join('') || '<div style="color:var(--t2); font-size:13px;">Nenhum item.</div>';

  // Timeline
  const timelineHtml = (order.timeline || []).map(tl => `
    <div class="od-tl-row">
      <div class="od-tl-dot ${tl.reached ? '' : 'pending'}"></div>
      <div style="flex:1;">
        <div style="color:${tl.reached ? 'var(--t1)' : 'var(--t2)'}; font-weight:${tl.reached ? '600' : '400'};">${escapeHtml(tl.label)}</div>
        ${tl.at ? `<div style="font-size:11px; color:var(--t2);">${odFmtDate(tl.at)}</div>` : ''}
        ${tl.reason ? `<div style="font-size:11px; color:var(--red);">Motivo: ${escapeHtml(tl.reason)}</div>` : ''}
      </div>
    </div>`).join('');

  // Endereço/Mesa
  const locationRow = (order.order_type === 'delivery')
    ? `<div class="od-row"><div class="k">Endereço</div><div class="v">${escapeHtml(c.address || '—')}</div></div>`
    : (order.table_label
        ? `<div class="od-row"><div class="k">Mesa</div><div class="v">${escapeHtml(order.table_label)}</div></div>`
        : `<div class="od-row"><div class="k">Retirada no balcão</div><div class="v">—</div></div>`);

  // Totais
  const totalsRows = [];
  if (t.subtotal != null) totalsRows.push(`<div class="od-row"><div class="k">Subtotal</div><div class="v">${odFmtMoney(t.subtotal)}</div></div>`);
  if (t.delivery_fee != null && t.delivery_fee > 0) totalsRows.push(`<div class="od-row"><div class="k">Taxa de entrega</div><div class="v">${odFmtMoney(t.delivery_fee)}</div></div>`);
  if (t.coupon_code) totalsRows.push(`<div class="od-row"><div class="k">Cupom (${escapeHtml(t.coupon_code)})</div><div class="v" style="color:var(--green);">− ${odFmtMoney(t.coupon_discount || 0)}</div></div>`);
  totalsRows.push(`<div class="od-row"><div class="k" style="font-weight:700;">Total</div><div class="v" style="font-size:16px; color:var(--orange);">${odFmtMoney(t.total || 0)}</div></div>`);

  // Pagamento
  const payIntent = p.intent;
  const PAY_STATUS_LABELS = {
    pending: 'Pendente',
    paid: 'Pago',
    approved: 'Aprovado',
    processing: 'Processando',
    authorized: 'Autorizado',
    refunded: 'Reembolsado',
    canceled: 'Cancelado',
    cancelled: 'Cancelado',
    failed: 'Falhou',
    rejected: 'Recusado',
    expired: 'Expirado',
    chargeback: 'Chargeback',
  };
  const PAY_METHOD_LABELS = {
    pix: 'Pix',
    pix_manual: 'Pix (manual)',
    credit: 'Cartão de crédito',
    credit_card: 'Cartão de crédito',
    debit: 'Cartão de débito',
    debit_card: 'Cartão de débito',
    cash: 'Dinheiro',
    meal: 'Vale-refeição',
    voucher: 'Vale-refeição',
    stripe: 'Cartão (Stripe)',
    mercadopago: 'Mercado Pago',
    mercado_pago: 'Mercado Pago',
  };
  const payMethodKey = String(p.method || '').toLowerCase();
  const payStatusKey = String(p.status || 'pending').toLowerCase();
  const payMethodLabel = PAY_METHOD_LABELS[payMethodKey] || (p.method || '—');
  const payStatusLabel = PAY_STATUS_LABELS[payStatusKey] || (p.status || 'Pendente');
  const payRows = [
    `<div class="od-row"><div class="k">Método</div><div class="v">${escapeHtml(payMethodLabel)}</div></div>`,
    `<div class="od-row"><div class="k">Status</div><div class="v">${escapeHtml(payStatusLabel)}</div></div>`,
  ];
  if (payIntent) {
    payRows.push(`<div class="od-row"><div class="k">Provider</div><div class="v">${escapeHtml(payIntent.provider || '')}</div></div>`);
    if (payIntent.paid_at) payRows.push(`<div class="od-row"><div class="k">Pago em</div><div class="v">${odFmtDate(payIntent.paid_at)}</div></div>`);
  }

  // Tracking
  let trackingHtml = '';
  if (order.order_type === 'delivery' && tr.url) {
    trackingHtml = `
      <div class="od-section">
        <div class="od-section-title">Link de acompanhamento</div>
        <div class="od-track-box">
          <code>${escapeHtml(tr.url)}</code>
          <button class="btn-secondary" onclick="odCopyTracking()" style="padding:4px 10px; font-size:11px;">Copiar</button>
          <a class="btn-secondary" href="${escapeHtml(tr.url)}" target="_blank" rel="noopener" style="padding:4px 10px; font-size:11px; text-decoration:none;">Abrir</a>
        </div>
        ${tr.expires_at ? `<div style="font-size:11px; color:var(--t2); margin-top:6px;">Expira em ${odFmtDate(tr.expires_at)}</div>` : ''}
      </div>`;
  }

  // Driver
  const driverHtml = drv
    ? `<div class="od-section">
        <div class="od-section-title">Entregador</div>
        <div class="od-row"><div class="k">Nome</div><div class="v">${escapeHtml(drv.name)}</div></div>
        ${drv.phone ? `<div class="od-row"><div class="k">Telefone</div><div class="v">${escapeHtml(drv.phone)}</div></div>` : ''}
      </div>` : '';

  const cancelHtml = order.status === 'cancelado' && order.cancel_reason
    ? `<div class="od-section" style="padding:10px 12px; background:rgba(255,68,88,.08); border:1px solid rgba(255,68,88,.25); border-radius:8px;">
        <div class="od-section-title" style="color:var(--red);">Motivo do cancelamento</div>
        <div style="font-size:13px; color:var(--t1);">${escapeHtml(order.cancel_reason)}</div>
        ${order.cancelled_at ? `<div style="font-size:11px; color:var(--t2); margin-top:4px;">${odFmtDate(order.cancelled_at)}</div>` : ''}
      </div>` : '';

  content.style.display = 'block';
  content.innerHTML = `
    ${cancelHtml}

    <div class="od-section">
      <div class="od-section-title">Cliente</div>
      <div class="od-row"><div class="k">Nome</div><div class="v">${escapeHtml(c.name || '—')}</div></div>
      <div class="od-row"><div class="k">Telefone</div><div class="v">${escapeHtml(c.phone || '—')}</div></div>
      ${locationRow}
      <div class="od-row"><div class="k">Pedido criado em</div><div class="v">${odFmtDate(order.created_at)}</div></div>
    </div>

    <div class="od-section">
      <div class="od-section-title">Itens</div>
      <div class="od-items">${itemsHtml}</div>
      ${order.notes ? `<div style="margin-top:10px; padding:8px 10px; background:rgba(255,177,66,.08); border:1px solid rgba(255,177,66,.25); border-radius:8px; font-size:12px; color:var(--orange);">Obs. do pedido: ${escapeHtml(order.notes)}</div>` : ''}
    </div>

    <div class="od-section">
      <div class="od-section-title">Totais</div>
      ${totalsRows.join('')}
    </div>

    <div class="od-section">
      <div class="od-section-title">Pagamento</div>
      ${payRows.join('')}
    </div>

    ${driverHtml}
    ${trackingHtml}

    <div class="od-section">
      <div class="od-section-title">Timeline</div>
      <div class="od-timeline">${timelineHtml}</div>
    </div>
  `;

  // Botão de reenviar link só aparece se for delivery ativo e tiver link vigente
  if (resendBtn) {
    const showResend = orderDetailsContext?.canResend && !!tr.url;
    resendBtn.style.display = showResend ? 'inline-flex' : 'none';
  }
}

function odCopyTracking() {
  const code = document.querySelector('#od-content .od-track-box code');
  if (!code) return;
  const text = code.textContent || '';
  try {
    navigator.clipboard.writeText(text);
    showToast('📋', 'Link copiado', 'Cole onde precisar.', 'blue');
  } catch (_) {
    showToast('⚠️', 'Falha ao copiar', 'Copie manualmente.', 'orange');
  }
}

async function resendTrackingLinkFromModal() {
  if (!orderDetailsContext) return;
  await resendTrackingLink(orderDetailsContext.id, orderDetailsContext.number);
}

async function resendTrackingLink(orderId, orderNumber) {
  if (!orderId) return;
  const btn = document.getElementById('od-btn-resend');
  const originalText = btn ? btn.textContent : null;
  if (btn) { btn.disabled = true; btn.textContent = 'Enviando...'; }

  try {
    const res = await apiRequest(withId(routes.orderResendTracking, '__ORDER__', orderId), 'POST');
    const to = res?.sent_to || 'cliente';
    showToast('📲', 'Link reenviado', `Enviado para ${to}.`, 'green');
  } catch (error) {
    showToast('⚠️', 'Falha ao reenviar', error.message, 'orange');
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = originalText || '📲 Reenviar link de acompanhamento'; }
  }
}

// ══════════════════════════════════════════════
// Alerta sonoro + destaque quando entra pedido NOVO
// ══════════════════════════════════════════════
let knownNewOrderIds = new Set();
let audioContextInstance = null;
let userInteracted = false;
document.addEventListener('click', () => { userInteracted = true; }, { once: true });

function playNewOrderBeep() {
  if (!userInteracted) return; // browsers bloqueiam áudio sem interação
  try {
    if (!audioContextInstance) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      audioContextInstance = new Ctx();
    }
    const ctx = audioContextInstance;
    const now = ctx.currentTime;
    [880, 1100, 880].forEach((freq, i) => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = freq;
      gain.gain.setValueAtTime(0.0001, now + i * 0.2);
      gain.gain.exponentialRampToValueAtTime(0.28, now + i * 0.2 + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.2 + 0.18);
      osc.connect(gain).connect(ctx.destination);
      osc.start(now + i * 0.2);
      osc.stop(now + i * 0.2 + 0.2);
    });
  } catch (e) {
    console.warn('Beep falhou', e);
  }
}

function detectNewOrders(kanban) {
  if (!kanban || !Array.isArray(kanban.novo)) return;
  const currentIds = new Set(kanban.novo.map(o => o.id));
  // Primeira execução só popula, não alerta.
  if (knownNewOrderIds.size === 0 && currentIds.size > 0) {
    knownNewOrderIds = currentIds;
    return;
  }
  const brandNew = [...currentIds].filter(id => !knownNewOrderIds.has(id));
  if (brandNew.length > 0) {
    const first = kanban.novo.find(o => o.id === brandNew[0]);
    playNewOrderBeep();
    showToast('🔔', `${brandNew.length > 1 ? brandNew.length + ' novos pedidos' : 'Novo pedido #' + (first?.number || '')}`, 'Recebido agora mesmo.', 'orange');
    // Pulse visual no card por 6 segundos.
    setTimeout(() => {
      brandNew.forEach(id => {
        const card = document.querySelector(`[data-order-id="${id}"]`);
        if (card) {
          card.classList.add('new-order-pulse');
          setTimeout(() => card.classList.remove('new-order-pulse'), 6000);
        }
      });
    }, 50);
  }
  knownNewOrderIds = currentIds;
}

// ══════════════════════════════════════════════
// Filtros da aba Pedidos
// ══════════════════════════════════════════════
const orderFilterState = { search: '', type: '', status: '' };

function onOrderFilterChange() {
  orderFilterState.search = (document.getElementById('order-filter-search')?.value || '').toLowerCase().trim();
  orderFilterState.type = document.getElementById('order-filter-type')?.value || '';
  orderFilterState.status = document.getElementById('order-filter-status')?.value || '';
  applyOrderFilter();
}

function clearOrderFilter() {
  const s = document.getElementById('order-filter-search'); if (s) s.value = '';
  const t = document.getElementById('order-filter-type'); if (t) t.value = '';
  const st = document.getElementById('order-filter-status'); if (st) st.value = '';
  orderFilterState.search = ''; orderFilterState.type = ''; orderFilterState.status = '';
  applyOrderFilter();
}

function applyOrderFilter() {
  const { search, type, status } = orderFilterState;
  document.querySelectorAll('[data-order-id]').forEach(card => {
    const num = card.getAttribute('data-order-number') || '';
    const customer = (card.getAttribute('data-order-customer') || '').toLowerCase();
    const cardType = card.getAttribute('data-order-type') || 'delivery';
    const cardStatus = card.getAttribute('data-order-status') || 'novo';
    const matchesSearch = !search || num.includes(search) || customer.includes(search);
    const matchesType = !type || cardType === type;
    const matchesStatus = !status || cardStatus === status;
    card.style.display = (matchesSearch && matchesType && matchesStatus) ? '' : 'none';
  });
}

// Hook: sempre que kanban re-renderizar, re-aplica filtros e detecta novos.
// Ver hooks no fim de renderPanelData (chamados como detectNewOrders/applyOrderFilter).

loadDashboardMetrics();

// ══════════════════ SUPORTE / TICKETS ══════════════════
const SUPPORT_BASE = @json(url('/admin/' . ($restaurantSlug ?? '')));
const CATEGORY_LABEL = { financeiro:'💰 Financeiro', tecnico:'🛠️ Técnico', duvida:'💬 Dúvidas', sugestao:'💡 Sugestões' };
const PRIORITY_LABEL = { baixa:'🟢 Baixa', normal:'🔵 Normal', alta:'🟡 Alta', urgente:'🔴 Urgente' };
const STATUS_LABEL = { open:'Aberto', in_progress:'Em andamento', waiting_customer:'Aguardando você', resolved:'Resolvido', closed:'Fechado' };
const STATUS_COLOR = { open:'#2563EB', in_progress:'#B45309', waiting_customer:'#DC2626', resolved:'#059669', closed:'#64748B' };
let __supportSelectedId = null;

async function loadSupportList() {
  try {
    const r = await fetch(`${SUPPORT_BASE}/support/tickets`, { headers: { Accept:'application/json' }});
    const data = await r.json();
    renderSupportStats(data.stats);
    renderSupportList(data.tickets || []);
    updateSupportBadge(data.unread || 0);
  } catch (e) {
    document.getElementById('support-list').innerHTML = '<div style="padding:20px;color:var(--red);">Erro ao carregar tickets</div>';
  }
}

function renderSupportStats(s) {
  s = s || { open:0, waiting:0, resolved:0, total:0 };
  document.getElementById('support-stats').innerHTML = `
    <div class="kpi-mini"><div class="kpi-mini-val" style="color:#2563EB;">${s.open}</div><div class="kpi-mini-label">Abertos</div></div>
    <div class="kpi-mini"><div class="kpi-mini-val" style="color:#DC2626;">${s.waiting}</div><div class="kpi-mini-label">Aguardando você</div></div>
    <div class="kpi-mini"><div class="kpi-mini-val" style="color:#059669;">${s.resolved}</div><div class="kpi-mini-label">Resolvidos</div></div>
    <div class="kpi-mini"><div class="kpi-mini-val">${s.total}</div><div class="kpi-mini-label">Total</div></div>
  `;
}

function renderSupportList(tickets) {
  const el = document.getElementById('support-list');
  if (!tickets.length) {
    el.innerHTML = '<div style="padding:40px 20px;text-align:center;color:var(--t3);"><div style="font-size:36px;">🎫</div><div style="margin-top:8px;">Nenhum ticket ainda</div><div style="font-size:12px;margin-top:4px;">Clique em "+ Novo ticket" para abrir</div></div>';
    return;
  }
  el.innerHTML = tickets.map(t => {
    const active = t.id === __supportSelectedId ? 'background:var(--card2);' : '';
    const unread = t.unread_by_customer > 0 ? '<span style="width:8px;height:8px;background:var(--red);border-radius:50%;display:inline-block;margin-right:6px;"></span>' : '';
    const date = new Date(t.last_reply_at || t.created_at).toLocaleDateString('pt-BR', { day:'2-digit', month:'short' });
    return `<div onclick="openSupportTicket(${t.id})" style="padding:12px 14px;border-bottom:1px solid var(--border);cursor:pointer;${active}">
      <div style="display:flex;justify-content:space-between;align-items:start;gap:8px;">
        <div style="flex:1;min-width:0;">
          <div style="font-weight:${t.unread_by_customer>0?'700':'600'};font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${unread}${escapeHtmlSup(t.subject)}</div>
          <div style="font-size:11px;color:var(--t3);margin-top:3px;">${CATEGORY_LABEL[t.category] || t.category}</div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
          <div style="font-size:10px;padding:2px 6px;border-radius:999px;background:${STATUS_COLOR[t.status]}22;color:${STATUS_COLOR[t.status]};font-weight:600;">${STATUS_LABEL[t.status]}</div>
          <div style="font-size:10px;color:var(--t3);margin-top:4px;">${date}</div>
        </div>
      </div>
    </div>`;
  }).join('');
}

async function openSupportTicket(id) {
  __supportSelectedId = id;
  await loadSupportList();
  const conv = document.getElementById('support-conversation');
  conv.innerHTML = '<div style="text-align:center;padding:40px;color:var(--t3);">Carregando…</div>';
  try {
    const r = await fetch(`${SUPPORT_BASE}/support/tickets/${id}`, { headers: { Accept:'application/json' }});
    const data = await r.json();
    renderSupportConversation(data.ticket, data.messages || []);
  } catch (e) {
    conv.innerHTML = '<div style="color:var(--red);padding:20px;">Erro ao carregar ticket</div>';
  }
}

function renderSupportConversation(ticket, messages) {
  const canReply = ticket.status !== 'closed';
  const canResolve = ticket.status !== 'resolved' && ticket.status !== 'closed';
  const canReopen = ticket.status === 'resolved';

  const msgsHtml = messages.map(m => {
    const mine = m.from_type === 'customer';
    const align = mine ? 'flex-end' : 'flex-start';
    const bg = mine ? 'var(--orange)' : 'var(--card2)';
    const color = mine ? '#fff' : 'var(--t1)';
    const attsHtml = (m.attachments||[]).map(a => `<a href="${a.url}" target="_blank"><img src="${a.url}" style="max-width:150px;max-height:150px;border-radius:6px;margin:4px 4px 0 0;" /></a>`).join('');
    const time = new Date(m.created_at).toLocaleString('pt-BR', { day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit' });
    return `<div style="display:flex;justify-content:${align};margin-bottom:10px;">
      <div style="max-width:75%;">
        <div style="background:${bg};color:${color};padding:10px 14px;border-radius:12px;white-space:pre-wrap;font-size:13px;">${escapeHtmlSup(m.body)}${attsHtml?'<div style="margin-top:6px;">'+attsHtml+'</div>':''}</div>
        <div style="font-size:10px;color:var(--t3);margin-top:4px;text-align:${mine?'right':'left'};">${mine?'Você':escapeHtmlSup(m.from_name||'Suporte DeliveryOS')} · ${time}</div>
      </div>
    </div>`;
  }).join('');

  const conv = document.getElementById('support-conversation');
  conv.innerHTML = `
    <div style="border-bottom:1px solid var(--border);padding-bottom:10px;margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;align-items:start;gap:10px;">
        <div>
          <div style="font-size:16px;font-weight:700;">${escapeHtmlSup(ticket.subject)}</div>
          <div style="font-size:11px;color:var(--t3);margin-top:3px;">#${ticket.id} · ${CATEGORY_LABEL[ticket.category]} · ${PRIORITY_LABEL[ticket.priority]}</div>
        </div>
        <div style="display:flex;gap:6px;">
          ${canResolve?'<button class="btn btn-secondary" style="padding:4px 10px;font-size:11px;" onclick="changeTicketStatus('+ticket.id+',\'resolved\')">✓ Marcar resolvido</button>':''}
          ${canReopen?'<button class="btn btn-secondary" style="padding:4px 10px;font-size:11px;" onclick="changeTicketStatus('+ticket.id+',\'open\')">↻ Reabrir</button>':''}
        </div>
      </div>
    </div>
    <div id="support-messages" style="max-height:340px;overflow-y:auto;padding-right:4px;">${msgsHtml||'<div style="text-align:center;color:var(--t3);padding:20px;">Sem mensagens</div>'}</div>
    ${canReply?`
      <form onsubmit="submitReply(event, ${ticket.id})" enctype="multipart/form-data" style="margin-top:14px;border-top:1px solid var(--border);padding-top:14px;">
        <textarea name="body" required rows="3" class="input" placeholder="Escreva sua resposta..." style="resize:vertical;"></textarea>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
          <input type="file" name="attachments[]" accept="image/*" multiple style="font-size:12px;">
          <button type="submit" class="btn btn-primary">Enviar resposta</button>
        </div>
      </form>
    `:'<div style="text-align:center;color:var(--t3);padding:14px;border-top:1px solid var(--border);margin-top:14px;">Este ticket foi fechado.</div>'}
  `;

  // scroll bottom
  setTimeout(() => {
    const m = document.getElementById('support-messages');
    if (m) m.scrollTop = m.scrollHeight;
  }, 50);
}

async function submitReply(evt, ticketId) {
  evt.preventDefault();
  const form = evt.target;
  const fd = new FormData(form);
  try {
    const r = await fetch(`${SUPPORT_BASE}/support/tickets/${ticketId}/reply`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
      body: fd,
    });
    if (!r.ok) throw new Error('Falha');
    form.reset();
    await openSupportTicket(ticketId);
  } catch (e) {
    alert('Erro ao enviar resposta.');
  }
}

async function changeTicketStatus(ticketId, status) {
  try {
    await fetch(`${SUPPORT_BASE}/support/tickets/${ticketId}/status`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ status })
    });
    await openSupportTicket(ticketId);
  } catch (e) { alert('Erro ao alterar status.'); }
}

function openNewTicketModal() { document.getElementById('new-ticket-modal').classList.add('open'); }
function closeNewTicketModal() { document.getElementById('new-ticket-modal').classList.remove('open'); document.getElementById('new-ticket-form').reset(); }

async function submitNewTicket(evt) {
  evt.preventDefault();
  const fd = new FormData(document.getElementById('new-ticket-form'));
  try {
    const r = await fetch(`${SUPPORT_BASE}/support/tickets`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
      body: fd,
    });
    const j = await r.json();
    if (!r.ok || !j.ok) throw new Error(j.error || 'Falha');
    closeNewTicketModal();
    await loadSupportList();
    if (j.ticket_id) openSupportTicket(j.ticket_id);
  } catch (e) {
    alert('Erro ao criar ticket.');
  }
}

function updateSupportBadge(n) {
  const el = document.getElementById('sb-badge-support');
  if (!el) return;
  if (n > 0) { el.textContent = n; el.style.display = 'inline-block'; }
  else       { el.style.display = 'none'; }
}

function escapeHtmlSup(s) {
  if (s == null) return '';
  return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

// Dispara loadSupportList sempre que o painel #panel-suporte ficar ativo
(function() {
  const target = document.getElementById('panel-suporte');
  if (!target) return;

  let lastActive = target.classList.contains('active');
  const obs = new MutationObserver(() => {
    const isActive = target.classList.contains('active');
    if (isActive && !lastActive) {
      try { loadSupportList(); } catch (e) { console.error('loadSupportList failed', e); }
    }
    lastActive = isActive;
  });
  obs.observe(target, { attributes: true, attributeFilter: ['class'] });

  // Primeira chamada se já estiver ativo no carregamento (?tab=suporte)
  if (lastActive) {
    setTimeout(() => { try { loadSupportList(); } catch(e){ console.error(e); } }, 100);
  }
})();

// Refresh de badge a cada 60s (bem leve)
setInterval(() => {
  fetch(`${SUPPORT_BASE}/support/tickets`, { headers: { Accept:'application/json' }})
    .then(r => r.json())
    .then(d => updateSupportBadge(d.unread || 0))
    .catch(()=>{});
}, 60000);
// Primeira checagem imediata
setTimeout(() => {
  fetch(`${SUPPORT_BASE}/support/tickets`, { headers: { Accept:'application/json' }})
    .then(r => r.json())
    .then(d => updateSupportBadge(d.unread || 0))
    .catch(()=>{});
}, 2000);
</script>
</body>
</html>
