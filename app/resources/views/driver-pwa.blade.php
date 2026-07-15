<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="theme-color" content="#1A1C23">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="{{ $manifestUrl }}">
<title>DeliveryOS Motoboy</title>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@if(!empty($mapboxToken))
<link href="https://api.mapbox.com/mapbox-gl-js/v3.6.0/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v3.6.0/mapbox-gl.js"></script>
@endif
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#0b1220;--surface:#161c2a;--surface2:#1e2536;--surface3:#2a3244;--border:rgba(148,163,184,.09);--border2:rgba(148,163,184,.16);--green:#22c55e;--green-d:rgba(34,197,94,.12);--green-b:rgba(34,197,94,.28);--red:#ef4444;--red-d:rgba(239,68,68,.14);--red-b:rgba(239,68,68,.28);--orange:#f97316;--orange-d:rgba(249,115,22,.15);--blue:#38bdf8;--blue-d:rgba(56,189,248,.15);--t1:rgba(255,255,255,.95);--t2:rgba(255,255,255,.6);--t3:rgba(255,255,255,.35);--t4:rgba(255,255,255,.12)}
html,body{height:100%;overflow:hidden;font-family:'Nunito Sans',sans-serif;background:var(--bg);color:var(--t1);-webkit-font-smoothing:antialiased}
.app{width:100%;height:100%;position:relative;overflow:hidden}
.status-bar{height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 16px 6px;position:absolute;top:0;left:0;right:0;z-index:40;pointer-events:none}
.sb-brand,.sb-time{pointer-events:auto}
.sb-brand{display:flex;align-items:center;gap:10px;min-width:0;flex:1;background:rgba(11,18,32,.75);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);padding:6px 12px 6px 6px;border-radius:14px;border:1px solid var(--border);box-shadow:0 4px 14px rgba(0,0,0,.25);max-width:calc(100% - 84px)}
.sb-logo{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--orange),#fb923c);display:grid;place-items:center;color:#fff;font-weight:800;font-size:16px;box-shadow:0 4px 12px rgba(249,115,22,.4);flex-shrink:0}
.sb-brand-txt{min-width:0}
.sb-brand-name{font-size:13px;font-weight:700;color:#fff;line-height:1.1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.sb-brand-sub{font-size:10px;color:var(--t3);margin-top:2px;font-weight:500}
.sb-time{font-size:14px;font-weight:700;color:#fff;font-variant-numeric:tabular-nums;flex-shrink:0;background:rgba(11,18,32,.75);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);padding:8px 12px;border-radius:12px;border:1px solid var(--border);box-shadow:0 4px 14px rgba(0,0,0,.25)}
.map-area{position:absolute;inset:0;overflow:hidden;background:#1e2130}
.map-area::before{content:'';position:absolute;inset:-50%;background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:40px 40px;transform:rotate(-8deg) scale(1.5)}
.live-map{position:absolute;inset:0;z-index:1}
.live-map .mapboxgl-ctrl-bottom-right{right:12px;bottom:94px}
.map-world{position:absolute;inset:0;transition:transform .75s ease;transform-origin:0 0;will-change:transform}
.map-svg{position:absolute;inset:0;width:100%;height:100%}
.route-path{fill:none;stroke:var(--blue);stroke-width:4;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:600;stroke-dashoffset:600;transition:stroke-dashoffset 1.8s ease}
.route-path.drawn{stroke-dashoffset:0}
.road-main{fill:none;stroke:#2d3348;stroke-width:14;stroke-linecap:round}
.road-sec{fill:none;stroke:#272b3a;stroke-width:8;stroke-linecap:round}
.moto-pin{position:absolute;transform:translate(-50%,-50%);z-index:10;transition:top .9s ease,left .9s ease}
.moto-ring{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:48px;height:48px;border-radius:50%;border:2px solid var(--green);animation:ring 2.5s ease-in-out infinite}
@keyframes ring{0%{transform:translate(-50%,-50%) scale(.8);opacity:.8}70%{transform:translate(-50%,-50%) scale(1.8);opacity:0}100%{transform:translate(-50%,-50%) scale(.8);opacity:0}}
.moto-dot{width:24px;height:24px;border-radius:50%;background:var(--green);border:3px solid #fff;display:flex;align-items:center;justify-content:center;font-size:12px;box-shadow:0 0 16px rgba(0,230,118,.6);position:relative;z-index:1}
.map-marker{position:absolute;transform:translate(-50%,-100%);display:none;flex-direction:column;align-items:center;z-index:5}
.marker-bubble{padding:6px 10px;border-radius:10px;font-size:11px;font-weight:700;white-space:nowrap;box-shadow:0 4px 12px rgba(0,0,0,.4);display:flex;align-items:center;gap:5px;position:relative}
.marker-bubble::after{content:'';position:absolute;bottom:-6px;left:50%;transform:translateX(-50%);width:0;height:0;border-left:5px solid transparent;border-right:5px solid transparent}
.marker-rest{background:var(--orange);color:#fff}.marker-rest::after{border-top:6px solid var(--orange)}
.marker-client{background:var(--green);color:#000}.marker-client::after{border-top:6px solid var(--green)}
.top-hud{position:absolute;top:66px;left:14px;right:14px;z-index:30;display:flex;gap:8px;align-items:center}
.hud-pill,.hud-earn{background:var(--surface);border:1px solid var(--border2);border-radius:12px;padding:8px 12px;box-shadow:0 4px 16px rgba(0,0,0,.4)}
.hud-pill{display:flex;align-items:center;gap:7px;font-size:12px;font-weight:600}
.hud-pill .dot{width:8px;height:8px;border-radius:50%}
.online-pill{background:rgba(0,230,118,.92);border-color:rgba(0,230,118,.95);color:#06240f}
.online-pill .dot{background:var(--green)}
.offline-pill{background:rgba(255,77,79,.9);border-color:rgba(255,77,79,.95);color:#2c0506}
.offline-pill .dot{background:var(--red)}
.hud-spacer{flex:1}
.hud-earn{font-size:11px;color:var(--t2)}
.hud-earn strong{display:block;font-size:14px;font-weight:700;color:var(--green)}
.bottom-card{position:absolute;left:0;right:0;bottom:0;z-index:30;background:linear-gradient(180deg,var(--surface),#131826);border-radius:24px 24px 0 0;border-top:1px solid var(--border2);box-shadow:0 -20px 60px rgba(0,0,0,.6);overflow:visible}
.bottom-card{transition:transform .28s ease}
.bottom-card.collapsed{transform:translateY(100%)}
.bottom-card.collapsed .state{display:none!important}
.bc-handle{display:flex;justify-content:center;padding:12px 0 4px}.bc-handle-bar{width:36px;height:4px;border-radius:2px;background:var(--border2)}
.state{display:none}.state.active{display:block}
.idle-body,.new-ride-card,.collecting-body,.done-body{padding:4px 20px 96px}
.idle-status{display:flex;align-items:center;gap:12px;margin-bottom:20px}
.idle-avatar{width:48px;height:48px;border-radius:14px;background:var(--surface2);display:flex;align-items:center;justify-content:center;font-size:24px;border:1px solid var(--border2)}
.idle-avatar{position:relative;overflow:hidden}
.idle-avatar img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:none}
.idle-photo-btn{margin-top:5px;background:transparent;border:none;padding:0;font-size:11px;color:var(--blue);cursor:pointer}
.idle-name{font-size:16px;font-weight:700}.idle-sub{font-size:12px;color:var(--t3);margin-top:2px}
.idle-toggle{margin-left:auto;width:52px;height:28px;border-radius:14px;background:var(--green);position:relative;cursor:pointer}
.idle-toggle::after{content:'';position:absolute;top:3px;left:3px;width:22px;height:22px;border-radius:50%;background:#fff;transition:left .2s}
.idle-toggle.off{background:var(--surface3)}.idle-toggle.off::after{left:27px}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:20px}
.stat-box{background:var(--surface2);border-radius:12px;padding:12px;border:1px solid var(--border);text-align:center}
.stat-val{font-family:'Nunito Sans',sans-serif;font-size:20px;font-weight:800;line-height:1}.stat-label{font-size:10px;color:var(--t3);margin-top:4px}
.stat-green{color:var(--green)}.stat-blue{color:var(--blue)}
.idle-waiting{display:flex;gap:10px;background:var(--green-d);border:1px solid rgba(0,230,118,.2);border-radius:14px;padding:14px 16px}
.wait-spinner{width:20px;height:20px;border-radius:50%;border:2.5px solid rgba(0,230,118,.2);border-top-color:var(--green);animation:spin 1s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.wait-text{font-size:13px;font-weight:600;color:var(--green)}.wait-sub{font-size:11px;color:rgba(0,230,118,.6);margin-top:2px}
.idle-waiting.offline{background:var(--red-d);border-color:rgba(255,77,79,.28)}
.idle-waiting.offline .wait-text{color:var(--red)}
.idle-waiting.offline .wait-sub{color:rgba(255,77,79,.78)}
.idle-waiting.offline .wait-spinner{border-color:rgba(255,77,79,.28);border-top-color:var(--red);animation:none}
.new-ride-alert{display:flex;align-items:center;gap:10px;background:var(--orange-d);border:1px solid rgba(255,107,0,.3);border-radius:12px;padding:10px 14px;margin-bottom:16px}
.alert-icon{font-size:20px}.alert-text{font-size:13px;font-weight:700;color:var(--orange)}.alert-sub{font-size:11px;color:rgba(255,107,0,.7);margin-top:1px}.alert-timer{margin-left:auto;font-family:'Nunito Sans',sans-serif;font-size:22px;font-weight:800;color:var(--orange)}
.ride-summary{background:var(--surface2);border-radius:14px;border:1px solid var(--border);overflow:hidden;margin-bottom:16px}
.ride-route{padding:14px 16px}.route-point{display:flex;align-items:flex-start;gap:12px}.route-icon-col{display:flex;flex-direction:column;align-items:center;width:20px}.route-dot{width:10px;height:10px;border-radius:50%;margin-top:4px}.route-dot-rest{background:var(--orange)}.route-dot-client{background:var(--green)}.route-line{width:2px;height:28px;background:var(--border2);margin:3px 0}
.route-point-type{font-size:10px;font-weight:700;color:var(--t3);text-transform:uppercase;letter-spacing:.06em}.route-point-name{font-size:13px;font-weight:700}.route-point-addr{font-size:11px;color:var(--t2)}
.ride-meta{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid var(--border)}.ride-meta-item{padding:12px 14px;text-align:center;border-right:1px solid var(--border)}.ride-meta-item:last-child{border-right:none}
.rmi-val{font-family:'Nunito Sans',sans-serif;font-size:18px;font-weight:800}.rmi-label{font-size:10px;color:var(--t3);margin-top:4px}
.ride-payment{display:flex;align-items:center;gap:8px;padding:12px 16px;border-top:1px solid var(--border);font-size:12px;color:var(--t2)}.ride-payment strong{color:var(--green);font-size:14px}
.ride-actions{display:grid;grid-template-columns:1fr 2fr;gap:10px}
.btn-decline,.btn-accept,.btn-big{border-radius:14px;font-family:'Nunito Sans',sans-serif;font-weight:800;cursor:pointer;border:none;letter-spacing:.01em;transition:transform .12s ease,box-shadow .2s ease}
.btn-decline:active,.btn-accept:active,.btn-big:active{transform:translateY(1px)}
.btn-decline{padding:15px;background:var(--surface2);border:1px solid var(--border2);font-size:14px;color:var(--t2)}
.btn-decline:hover{background:var(--surface3);color:var(--t1)}
.btn-accept{padding:15px;background:linear-gradient(180deg,var(--green),#16a34a);font-size:15px;color:#052e16;box-shadow:0 8px 24px rgba(34,197,94,.35),inset 0 1px 0 rgba(255,255,255,.15)}
.btn-accept:hover{box-shadow:0 12px 32px rgba(34,197,94,.5),inset 0 1px 0 rgba(255,255,255,.2)}
.step-header{display:flex;align-items:center;gap:12px;margin-bottom:16px}.step-badge{font-size:10px;font-weight:700;padding:4px 10px;border-radius:100px;text-transform:uppercase;letter-spacing:.06em}
.step-badge-collect{background:var(--orange-d);color:var(--orange);border:1px solid rgba(255,107,0,.3)}
.step-badge-deliver{background:var(--green-d);color:var(--green);border:1px solid rgba(0,230,118,.3)}
.step-title{font-family:'Nunito Sans',sans-serif;font-size:20px;font-weight:800;line-height:1.1}
.dest-card{background:var(--surface2);border-radius:14px;border:1px solid var(--border);padding:14px 16px;margin-bottom:14px;display:flex;gap:12px}.dest-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px}.dest-icon-orange{background:var(--orange-d)}.dest-icon-green{background:var(--green-d)}
.dest-name{font-size:15px;font-weight:700}.dest-addr{font-size:12px;color:var(--t2);line-height:1.5}.dest-dist{font-size:11px;color:var(--t3);margin-top:4px}
.nav-strip{display:flex;gap:8px;margin-bottom:14px}.nav-step{flex:1;display:flex;align-items:center;gap:6px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:10px 10px;font-size:12px;color:var(--t2)}.nav-step.active{border-color:var(--blue);background:var(--blue-d);color:var(--blue)}
.btn-big{width:100%;padding:16px;font-size:16px;display:flex;align-items:center;justify-content:center;gap:10px}
.btn-orange{background:linear-gradient(180deg,var(--orange),#ea580c);color:#fff;box-shadow:0 8px 24px rgba(249,115,22,.4),inset 0 1px 0 rgba(255,255,255,.2)}
.btn-green{background:linear-gradient(180deg,var(--green),#16a34a);color:#052e16;box-shadow:0 8px 24px rgba(34,197,94,.4),inset 0 1px 0 rgba(255,255,255,.2)}
.done-body{text-align:center}.done-icon{width:72px;height:72px;border-radius:50%;background:var(--green-d);border:2px solid var(--green);display:flex;align-items:center;justify-content:center;font-size:36px;margin:4px auto 16px}.done-title{font-family:'Nunito Sans',sans-serif;font-size:22px;font-weight:800;margin-bottom:6px}.done-sub{font-size:13px;color:var(--t2);line-height:1.6;margin-bottom:20px}
.done-earn-card{background:var(--green-d);border:1px solid rgba(0,230,118,.25);border-radius:16px;padding:20px;margin-bottom:16px}.done-earn-label{font-size:12px;color:var(--green);margin-bottom:6px;font-weight:600;text-transform:uppercase;letter-spacing:.06em}.done-earn-val{font-family:'Nunito Sans',sans-serif;font-size:40px;font-weight:800;color:var(--green);line-height:1}.done-earn-sub{font-size:12px;color:rgba(0,230,118,.6);margin-top:6px}
.done-stats{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}.done-stat{background:var(--surface2);border-radius:12px;padding:14px;border:1px solid var(--border)}.ds-val{font-family:'Nunito Sans',sans-serif;font-size:20px;font-weight:800}.ds-label{font-size:11px;color:var(--t3);margin-top:4px}
.stars-row{display:flex;gap:8px;justify-content:center}.star-btn{font-size:32px;cursor:pointer;filter:grayscale(1) brightness(.4)}.star-btn.active{filter:none}
.bottom-nav{position:absolute;bottom:0;left:0;right:0;z-index:35;height:80px;background:linear-gradient(180deg,rgba(22,28,42,.95),rgba(11,18,32,.98));backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-around;padding:0 8px 16px}
.nav-item{display:flex;flex-direction:column;align-items:center;gap:4px;font-size:10px;font-weight:600;color:var(--t3);padding:8px 20px;border-radius:12px;transition:color .2s ease,background .2s ease;cursor:pointer}
.nav-item:hover{color:var(--t2);background:rgba(148,163,184,.06)}
.nav-item.active{color:var(--orange)}
.nav-icon{font-size:20px}
.app.state-collecting .collecting-body,.app.state-delivering .collecting-body{padding:4px 16px 22px}
.app.state-collecting .step-header,.app.state-delivering .step-header{margin-bottom:10px}
.app.state-collecting .dest-card,.app.state-delivering .dest-card{margin-bottom:10px;padding:12px 14px}
.app.state-collecting .nav-strip,.app.state-delivering .nav-strip{margin-bottom:10px}
.app.state-collecting .nav-strip .nav-step:last-child,.app.state-delivering .nav-strip .nav-step:last-child{display:none}
.app.state-collecting .bottom-nav,.app.state-delivering .bottom-nav{display:none}
.app.state-collecting .live-map .mapboxgl-ctrl-bottom-right,.app.state-delivering .live-map .mapboxgl-ctrl-bottom-right{bottom:20px}
.sheet-toggle{position:absolute;left:50%;transform:translateX(-50%);z-index:60;padding:8px 12px;border-radius:999px;border:1px solid rgba(77,156,255,.45);background:rgba(17,27,45,.95);color:#8fc2ff;font-family:'Nunito Sans',sans-serif;font-size:12px;font-weight:700;display:none;box-shadow:0 6px 18px rgba(0,0,0,.45)}
.sheet-toggle.show{display:inline-flex;align-items:center;gap:6px}
.map-recenter{position:absolute;left:14px;bottom:96px;z-index:60;padding:8px 11px;border-radius:999px;border:1px solid rgba(255,255,255,.2);background:rgba(17,23,34,.9);color:#dbe6f5;font-family:'Nunito Sans',sans-serif;font-size:12px;font-weight:700;display:none;box-shadow:0 6px 18px rgba(0,0,0,.45)}
.map-recenter.show{display:inline-flex;align-items:center;gap:6px}

/* Banner de navegação no topo (mostra destino + ETA) */
.nav-banner{position:absolute;top:66px;left:14px;right:14px;z-index:35;display:none;align-items:center;gap:12px;background:linear-gradient(180deg,rgba(22,28,42,.95),rgba(15,23,42,.92));backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid var(--border2);border-radius:16px;padding:12px 14px;box-shadow:0 12px 30px rgba(0,0,0,.5)}
.nav-banner.show{display:flex}
.nav-banner-icon{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--green),#16a34a);display:grid;place-items:center;flex-shrink:0;box-shadow:0 4px 12px rgba(34,197,94,.35)}
.nav-banner-txt{flex:1;min-width:0}
.nav-banner-eta{font-size:20px;font-weight:800;color:#fff;line-height:1;letter-spacing:-.01em;font-variant-numeric:tabular-nums}
.nav-banner-dest{font-size:11px;color:var(--t2);margin-top:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:500}
.nav-banner-sub{font-size:10px;color:var(--t3);margin-top:2px;font-weight:600;text-transform:uppercase;letter-spacing:.06em}

/* Marker customizado do motoboy — seta com halo pulsante */
.live-driver-marker{position:relative;width:52px;height:52px;display:grid;place-items:center;pointer-events:none}
.ldm-ring{position:absolute;inset:0;border-radius:50%;background:rgba(34,197,94,.25);animation:ldmPulse 2s ease-out infinite}
@keyframes ldmPulse{0%{transform:scale(.5);opacity:.85}70%{transform:scale(1.6);opacity:0}100%{transform:scale(1.6);opacity:0}}
.ldm-arrow{position:relative;z-index:2;width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);border:3px solid #fff;box-shadow:0 4px 14px rgba(34,197,94,.5),0 0 0 3px rgba(34,197,94,.2);display:grid;place-items:center;transform-origin:center center;transition:transform .3s ease}

/* Marker customizado do cliente — casa laranja */
.live-customer-marker{position:relative;width:40px;height:52px;display:flex;flex-direction:column;align-items:center;pointer-events:none}
.lcm-icon{width:36px;height:36px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:linear-gradient(135deg,#f97316,#ea580c);border:3px solid #fff;box-shadow:0 6px 16px rgba(249,115,22,.5);display:grid;place-items:center}
.lcm-icon svg{transform:rotate(45deg)}
.lcm-pin{width:6px;height:6px;border-radius:50%;background:#f97316;margin-top:-2px;box-shadow:0 2px 6px rgba(0,0,0,.4)}
.screen{position:absolute;inset:0;z-index:45;background:var(--bg);transform:translateX(100%);transition:transform .3s ease;overflow-y:auto}.screen.open{transform:translateX(0)}
.screen-header{padding:52px 20px 16px;display:flex;align-items:center;gap:12px;background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:1}.screen-back{width:36px;height:36px;border-radius:10px;background:var(--surface2);border:1px solid var(--border2);display:flex;align-items:center;justify-content:center;font-size:18px;cursor:pointer}.screen-title{font-family:'Nunito Sans',sans-serif;font-size:20px;font-weight:800}.screen-body{padding:16px}
.history-item{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:14px;margin-bottom:10px}.hi-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}.hi-num{font-size:13px;font-weight:700}.hi-time{font-size:11px;color:var(--t3)}.hi-earn{font-family:'Nunito Sans',sans-serif;font-size:18px;font-weight:800;color:var(--green)}.hi-route{display:flex;gap:8px;font-size:12px;color:var(--t2);margin-bottom:8px}.hi-foot{display:flex;gap:10px;flex-wrap:wrap}.hi-tag{font-size:11px;font-weight:600;padding:3px 8px;border-radius:100px}.hi-tag-done{background:var(--green-d);color:var(--green)}.hi-tag-mid{background:var(--surface2);color:var(--t3)}
.earnings-header-card{background:linear-gradient(135deg,#0d2b1a,#0a1f13);border:1px solid rgba(0,230,118,.15);border-radius:16px;padding:20px;margin-bottom:16px}.earnings-today-label{font-size:11px;color:rgba(0,230,118,.6);font-weight:600;text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px}.earnings-today-val{font-family:'Nunito Sans',sans-serif;font-size:44px;font-weight:800;color:var(--green);line-height:1;margin-bottom:12px}.earnings-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.eg-item{text-align:center}.eg-val{font-size:16px;font-weight:700}.eg-label{font-size:10px;color:var(--t3);margin-top:2px}
.week-bars{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;align-items:flex-end;height:80px;margin-bottom:6px}.wbar-col{display:flex;flex-direction:column;align-items:center;gap:4px}.wbar{width:100%;border-radius:4px 4px 0 0;background:var(--surface3)}.wbar.today{background:var(--green)}.wbar-day{font-size:9px;color:var(--t3);font-weight:600}
.withdraw-btn{width:100%;padding:14px;border-radius:12px;background:var(--green);border:none;font-family:'Nunito Sans',sans-serif;font-size:15px;font-weight:700;color:#000}
.notif-toast{position:absolute;top:60px;left:12px;right:12px;z-index:100;background:var(--surface2);border:1px solid var(--border2);border-radius:16px;padding:12px 14px;display:flex;align-items:center;gap:10px;box-shadow:0 8px 32px rgba(0,0,0,.6);transform:translateY(-100px);opacity:0;transition:all .35s}.notif-toast.show{transform:translateY(0);opacity:1}
.notif-app-icon{width:36px;height:36px;border-radius:10px;background:var(--orange);display:flex;align-items:center;justify-content:center;font-size:18px}.notif-title{font-size:13px;font-weight:700}.notif-body{font-size:11px;color:var(--t2);margin-top:2px}.notif-time{margin-left:auto;font-size:11px;color:var(--t3)}
.login-overlay{position:absolute;inset:0;z-index:120;background:radial-gradient(800px 400px at 50% 0%,rgba(249,115,22,.15),transparent 70%),rgba(11,18,32,.98);display:none;align-items:center;justify-content:center;padding:20px}
.login-card{width:min(420px,100%);background:linear-gradient(180deg,var(--surface),#1a1e28);border:1px solid var(--border2);border-radius:20px;padding:24px;display:grid;gap:12px;box-shadow:0 20px 60px rgba(0,0,0,.6)}
.login-brand{display:flex;align-items:center;gap:12px;padding-bottom:14px;border-bottom:1px solid var(--border);margin-bottom:6px}
.login-logo{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,var(--orange),#fb923c);display:grid;place-items:center;color:#fff;font-weight:800;font-size:22px;box-shadow:0 6px 18px rgba(249,115,22,.4);flex-shrink:0}
.login-restaurant{font-size:15px;font-weight:700;color:#fff;line-height:1.1;overflow:hidden;text-overflow:ellipsis}
.login-subtitle{font-size:11px;color:var(--t3);margin-top:3px;text-transform:uppercase;letter-spacing:.08em;font-weight:600}
.login-card h3{font-family:'Nunito Sans',sans-serif;font-size:22px;font-weight:800;color:#fff;margin:0}
.login-lead{font-size:13px;color:var(--t2);line-height:1.5;margin:-4px 0 4px}
.login-label{font-size:11px;font-weight:600;color:var(--t2);margin:2px 0 -6px;text-transform:uppercase;letter-spacing:.06em}
.input{width:100%;padding:13px 14px;border-radius:12px;background:var(--surface2);border:1px solid var(--border2);color:var(--t1);font-family:'Nunito Sans',sans-serif;font-size:14px;transition:border-color .15s,box-shadow .15s}
.input:focus{outline:none;border-color:var(--orange);box-shadow:0 0 0 3px rgba(249,115,22,.15)}
.login-btn{margin-top:6px;padding:14px;font-size:15px}
.login-msg{font-size:11px;color:var(--t3);text-align:center;line-height:1.5;margin-top:2px}
</style>
</head>
<body>
<div class="app state-idle" id="appRoot">
  <div class="notif-toast" id="notifToast">
    <div class="notif-app-icon">🍕</div>
    <div>
      <div class="notif-title" id="notifTitle">Nova corrida disponível!</div>
      <div class="notif-body" id="notifBody">Aguardando pedido...</div>
    </div>
    <div class="notif-time">agora</div>
  </div>

  <div class="status-bar">
    <div class="sb-brand">
      <div class="sb-logo">{{ strtoupper(mb_substr($restaurantName ?? 'D', 0, 1)) }}</div>
      <div class="sb-brand-txt">
        <div class="sb-brand-name">{{ $restaurantName }}</div>
        <div class="sb-brand-sub">Motoboy · <span id="driverShort">offline</span></div>
      </div>
    </div>
    <div class="sb-time" id="clock">00:00</div>
  </div>

  <div class="map-area">
    <div class="live-map" id="liveMap"></div>
    <div class="map-world" id="mapWorld">
      <svg class="map-svg" viewBox="0 0 390 844" preserveAspectRatio="xMidYMid slice">
        <path class="road-main" d="M0,420 Q120,380 200,350 Q280,320 390,300"/>
        <path class="road-main" d="M0,300 Q80,290 150,320 Q250,360 390,420"/>
        <path class="road-main" d="M200,0 Q190,150 200,350 Q210,550 200,844"/>
        <path class="road-main" d="M0,500 Q200,490 390,510"/>
        <path class="road-sec" d="M80,0 Q85,200 80,844"/>
        <path class="road-sec" d="M300,0 Q295,200 300,844"/>
        <path class="route-path" id="routePath" d="M200,480 Q190,430 195,390 Q200,350 220,320 Q240,290 260,270"/>
      </svg>
      <div class="moto-pin" id="motoPin" style="top:480px;left:200px"><div class="moto-ring"></div><div class="moto-dot">🛵</div></div>
      <div class="map-marker" id="markerRest" style="top:280px;left:260px"><div class="marker-bubble marker-rest" id="markerRestText">🍕 Restaurante</div></div>
      <div class="map-marker" id="markerClient" style="top:200px;left:310px"><div class="marker-bubble marker-client" id="markerClientText">🏠 Cliente</div></div>
    </div>
  </div>

  <div class="top-hud">
    <div class="hud-pill online-pill" id="onlinePill"><div class="dot"></div><span id="onlineLabel">Online</span></div>
    <div class="hud-spacer"></div>
    <div class="hud-earn">Hoje<strong id="hudEarning">R$ 0,00</strong></div>
  </div>

  <div class="bottom-card">
    <div class="bc-handle"><div class="bc-handle-bar"></div></div>

    <div class="state active" id="state-idle">
      <div class="idle-body">
        <div class="idle-status">
          <div class="idle-avatar" id="profileAvatar"><img id="profileAvatarImg" alt="Foto do entregador"><span id="profileAvatarFallback">👨‍🦱</span></div>
          <div>
            <div class="idle-name" id="driverName">Motoboy</div>
            <div class="idle-sub" id="driverMeta">ID</div>
            <button class="idle-photo-btn" id="changePhotoBtn" type="button">Trocar foto</button>
            <input type="file" id="profilePhotoInput" accept="image/jpeg,image/png,image/webp" style="display:none">
          </div>
          <div class="idle-toggle" id="onlineToggle"></div>
        </div>
        <div class="stats-row">
          <div class="stat-box"><div class="stat-val stat-green" id="statToday">R$0</div><div class="stat-label">Ganhos hoje</div></div>
          <div class="stat-box"><div class="stat-val" id="statRides">0</div><div class="stat-label">Corridas</div></div>
          <div class="stat-box"><div class="stat-val stat-blue" id="statStatus">--</div><div class="stat-label">Status</div></div>
        </div>
        <div class="idle-waiting" id="waitBox"><div class="wait-spinner"></div><div><div class="wait-text" id="waitTitle">Aguardando novas corridas</div><div class="wait-sub" id="waitSub">Você está online.</div></div></div>
      </div>
    </div>

    <div class="state" id="state-newride">
      <div class="new-ride-card">
        <div class="new-ride-alert"><div class="alert-icon">🔔</div><div><div class="alert-text">Nova corrida disponível!</div><div class="alert-sub">Aceite antes que outro entregador pegue</div></div><div class="alert-timer" id="countdownTimer">15</div></div>
        <div class="ride-summary">
          <div class="ride-route">
            <div class="route-point"><div class="route-icon-col"><div class="route-dot route-dot-rest"></div><div class="route-line"></div></div><div><div class="route-point-type">Buscar em</div><div class="route-point-name" id="newRideRestaurant">Restaurante</div><div class="route-point-addr" id="newRideRestaurantAddr">--</div></div></div>
            <div class="route-point"><div class="route-icon-col"><div class="route-dot route-dot-client"></div></div><div><div class="route-point-type">Entregar em</div><div class="route-point-name" id="newRideClient">Cliente</div><div class="route-point-addr" id="newRideClientAddr">--</div></div></div>
          </div>
          <div class="ride-meta">
            <div class="ride-meta-item"><div class="rmi-val" style="color:var(--green)" id="newRideGain">R$0,00</div><div class="rmi-label">Você ganha</div></div>
            <div class="ride-meta-item"><div class="rmi-val" id="newRideDistance">-- km</div><div class="rmi-label">Distância total</div></div>
            <div class="ride-meta-item"><div class="rmi-val" id="newRideEta">-- min</div><div class="rmi-label">Estimativa</div></div>
          </div>
          <div class="ride-payment">💳 Pedido no app&nbsp;<strong id="newRideTotal">R$ 0,00</strong></div>
        </div>
        <div class="ride-actions">
          <button class="btn-decline" id="declineBtn">Recusar</button>
          <button class="btn-accept" id="acceptBtn">✓ Aceitar corrida</button>
        </div>
      </div>
    </div>

    <div class="state" id="state-collecting">
      <div class="collecting-body">
        <div class="step-header"><div><div class="step-badge step-badge-collect">Passo 1 de 2</div><div class="step-title">Buscar no<br>restaurante</div></div></div>
        <div class="dest-card"><div class="dest-icon dest-icon-orange">🍕</div><div><div class="dest-name" id="collectRestaurant">Restaurante</div><div class="dest-addr" id="collectRestaurantAddr">--</div><div class="dest-dist" id="collectRestaurantDist">--</div></div></div>
        <div class="nav-strip">
          <div class="nav-step active"><div>↑</div><div><div style="font-size:13px;font-weight:700;" id="collectStepA">--</div><div style="font-size:10px;opacity:.7" id="collectStepASub">Tempo</div></div></div>
          <div class="nav-step"><div>⬆</div><div><div style="font-size:12px;" id="collectStepB">Rota</div><div style="font-size:10px;opacity:.7" id="collectStepBSub">Siga</div></div></div>
          <div class="nav-step"><div>📍</div><div><div style="font-size:12px;">Destino</div><div style="font-size:10px;opacity:.7">Restaurante</div></div></div>
        </div>
        <button class="btn-big btn-orange" id="startRunBtn">📦 Confirmar coleta no restaurante</button>
      </div>
    </div>

    <div class="state" id="state-delivering">
      <div class="collecting-body">
        <div class="step-header"><div><div class="step-badge step-badge-deliver">Passo 2 de 2</div><div class="step-title">Entregar ao<br>cliente</div></div></div>
        <div class="dest-card"><div class="dest-icon dest-icon-green">🏠</div><div><div class="dest-name" id="deliverClientName">Cliente</div><div class="dest-addr" id="deliverClientAddr">--</div><div class="dest-dist" id="deliverClientDist">--</div></div></div>
        <div class="nav-strip">
          <div class="nav-step active"><div>⬆</div><div><div style="font-size:13px;font-weight:700;" id="deliverStepA">--</div><div style="font-size:10px;opacity:.7" id="deliverStepASub">Rota</div></div></div>
          <div class="nav-step"><div>→</div><div><div style="font-size:12px;" id="deliverStepB">Rota</div><div style="font-size:10px;opacity:.7" id="deliverStepBSub">seguir</div></div></div>
          <div class="nav-step"><div>📍</div><div><div style="font-size:12px;">Destino</div><div style="font-size:10px;opacity:.7">Cliente</div></div></div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:10px;">
          <button style="padding:12px;border-radius:12px;background:var(--surface2);border:1px solid var(--border2);color:var(--t2);font-family:'Nunito Sans',sans-serif" id="callBtn">📞 Ligar</button>
          <button style="padding:12px;border-radius:12px;background:var(--surface2);border:1px solid var(--border2);color:var(--t2);font-family:'Nunito Sans',sans-serif" id="msgBtn">💬 Mensagem</button>
          <button style="padding:12px;border-radius:12px;background:var(--blue-d);border:1px solid rgba(77,156,255,.3);color:var(--blue);font-family:'Nunito Sans',sans-serif" id="wazeBtn">🗺️ Waze</button>
          <button style="padding:12px;border-radius:12px;background:rgba(52,168,83,.15);border:1px solid rgba(52,168,83,.35);color:#6ee787;font-family:'Nunito Sans',sans-serif" id="googleMapsBtn">📍 Google Maps</button>
        </div>
        <button class="btn-big btn-green" id="completeRunBtn">✓ Confirmar entrega</button>
      </div>
    </div>

    <div class="state" id="state-done">
      <div class="done-body">
        <div class="done-icon">✓</div>
        <div class="done-title">Entrega concluída!</div>
        <div class="done-sub" id="doneSub">Pedido entregue com sucesso.</div>
        <div class="done-earn-card"><div class="done-earn-label">Você ganhou</div><div class="done-earn-val" id="doneGain">R$0,00</div><div class="done-earn-sub">Crédito disponível para saque.</div></div>
        <div class="done-stats"><div class="done-stat"><div class="ds-val" id="doneDist">--</div><div class="ds-label">Distância</div></div><div class="done-stat"><div class="ds-val" id="doneTime">--</div><div class="ds-label">Tempo total</div></div></div>
        <div class="stars-row" id="starsRow"><div class="star-btn">⭐</div><div class="star-btn">⭐</div><div class="star-btn">⭐</div><div class="star-btn">⭐</div><div class="star-btn">⭐</div></div>
        <button class="btn-big btn-green" id="nextRideBtn" style="font-size:14px;margin-top:12px;">Buscar próxima corrida →</button>
      </div>
    </div>
  </div>

  <div class="screen" id="screen-history">
    <div class="screen-header"><div class="screen-back" onclick="closeScreen('history')">←</div><div class="screen-title">Histórico</div></div>
    <div class="screen-body">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;"><div class="stat-box"><div class="stat-val stat-green" id="historyTodayEarn">R$0,00</div><div class="stat-label">Hoje</div></div><div class="stat-box"><div class="stat-val" id="historyTodayRides">0</div><div class="stat-label">Corridas hoje</div></div></div>
      <div id="historyList"><div class="wait-sub">Carregando histórico...</div></div>
    </div>
  </div>

  <div class="screen" id="screen-earnings">
    <div class="screen-header"><div class="screen-back" onclick="closeScreen('earnings')">←</div><div class="screen-title">Meus ganhos</div></div>
    <div class="screen-body">
      <div class="earnings-header-card">
        <div class="earnings-today-label">Hoje</div>
        <div class="earnings-today-val" id="earnTodayValue">R$0,00</div>
        <div class="earnings-grid"><div class="eg-item"><div class="eg-val" id="earnTodayRides">0</div><div class="eg-label">Corridas</div></div><div class="eg-item"><div class="eg-val" id="earnTodayKm">--</div><div class="eg-label">Percorridos</div></div><div class="eg-item"><div class="eg-val" id="earnTodayTime">--</div><div class="eg-label">Online</div></div></div>
      </div>
      <div style="background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:16px;margin-bottom:12px;"><div style="font-size:12px;font-weight:700;color:var(--t3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:12px;">Últimos 7 dias</div><div class="week-bars" id="weekBars"></div><div style="display:flex;justify-content:space-between;margin-top:10px;font-size:13px;color:var(--t2);"><span>Total semana</span><span style="font-weight:700;color:var(--white)" id="weekTotal">R$0,00</span></div></div>
      <div style="background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:16px;margin-bottom:12px;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;"><div style="font-size:13px;font-weight:700;">Saldo disponível</div><div style="font-family:'Nunito Sans',sans-serif;font-size:22px;font-weight:800;color:var(--green);" id="availableBalance">R$0,00</div></div><div style="font-size:12px;color:var(--t3);line-height:1.6;">Disponível para saque via PIX.</div></div>
      <button class="withdraw-btn" id="withdrawBtn" disabled>💸 Saque PIX em breve</button>
    </div>
  </div>

  <button id="sheetToggleBtn" class="sheet-toggle" type="button">⬆ Subir painel</button>
  <button id="mapRecenterBtn" class="map-recenter" type="button">🎯 Seguir motoboy</button>

  <div id="navBanner" class="nav-banner">
    <div class="nav-banner-icon">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s-8-4.5-8-12a8 8 0 1 1 16 0c0 7.5-8 12-8 12z"/>
        <circle cx="12" cy="10" r="3"/>
      </svg>
    </div>
    <div class="nav-banner-txt">
      <div class="nav-banner-sub" id="navBannerSub">Entregando</div>
      <div class="nav-banner-eta" id="navBannerEta">Calculando...</div>
      <div class="nav-banner-dest" id="navBannerDest">—</div>
    </div>
  </div>

  <div class="bottom-nav">
    <div class="nav-item active"><div class="nav-icon">🗺️</div>Mapa</div>
    <div class="nav-item" onclick="openScreen('history')"><div class="nav-icon">📋</div>Corridas</div>
    <div class="nav-item" onclick="openScreen('earnings')"><div class="nav-icon">💰</div>Ganhos</div>
    <div class="nav-item" id="logoutNav"><div class="nav-icon">👤</div>Sair</div>
  </div>

  <div class="login-overlay" id="loginOverlay">
    <div class="login-card">
      <div class="login-brand">
        <div class="login-logo">{{ strtoupper(mb_substr($restaurantName ?? 'D', 0, 1)) }}</div>
        <div>
          <div class="login-restaurant">{{ $restaurantName }}</div>
          <div class="login-subtitle">Área do entregador</div>
        </div>
      </div>
      <h3>Bem-vindo(a) de volta 👋</h3>
      <p class="login-lead">Entre com o telefone cadastrado e a senha que você recebeu do restaurante.</p>
      <label class="login-label" for="loginPhone">Telefone</label>
      <input class="input" id="loginPhone" type="tel" inputmode="numeric" placeholder="(11) 99999-9999" autocomplete="username">
      <label class="login-label" for="loginPassword">Senha</label>
      <input class="input" id="loginPassword" type="password" placeholder="Sua senha" autocomplete="current-password">
      <button class="btn-accept login-btn" id="loginBtn">Entrar no app</button>
      <div class="login-msg" id="loginMsg">Apenas motoboys cadastrados neste restaurante podem entrar.</div>
    </div>
  </div>
</div>

<script>
const routes = {
  login: @json(route('driver.api.login', ['slug' => $restaurantSlug])),
  logout: @json(route('driver.api.logout', ['slug' => $restaurantSlug])),
  me: @json(route('driver.api.me', ['slug' => $restaurantSlug])),
  profilePhoto: @json(route('driver.api.profile-photo', ['slug' => $restaurantSlug])),
  availability: @json(route('driver.api.availability', ['slug' => $restaurantSlug])),
  available: @json(route('driver.api.runs.available', ['slug' => $restaurantSlug])),
  current: @json(route('driver.api.runs.current', ['slug' => $restaurantSlug])),
  history: @json(route('driver.api.history', ['slug' => $restaurantSlug])),
  earnings: @json(route('driver.api.earnings', ['slug' => $restaurantSlug])),
  acceptTpl: @json(route('driver.api.runs.accept', ['slug' => $restaurantSlug, 'runId' => '__RUN__'])),
  startTpl: @json(route('driver.api.runs.start', ['slug' => $restaurantSlug, 'runId' => '__RUN__'])),
  completeTpl: @json(route('driver.api.runs.complete', ['slug' => $restaurantSlug, 'runId' => '__RUN__'])),
  locationTpl: @json(route('driver.api.runs.location', ['slug' => $restaurantSlug, 'runId' => '__RUN__'])),
};
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const mapboxToken = @json($mapboxToken);
const key = `driver_token_{{ $restaurantSlug }}`;
const money = (v) => `R$ ${Number(v || 0).toFixed(2).replace('.', ',')}`;
const withRun = (tpl, id) => tpl.replace('__RUN__', encodeURIComponent(String(id || '')));

let token = '';
let isAuthenticated = false;
let currentRun = null;
let pendingRun = null;
let isOnline = true;
let countdownInterval = null;
let geoWatch = null;
let lastLocation = null;
let doneSnapshot = null;
let bootInProgress = false;
let lastLocationMetrics = { distanceKm: null, etaMinutes: null };
let pendingOfferExpiryMs = null;
let activeStateName = 'idle';
let sheetCollapsed = false;
let worldMotoPoint = { x: 200, y: 480 };
let worldRestPoint = { x: 260, y: 280 };
let worldClientPoint = { x: 310, y: 200 };
let followDriver = true;
let manualCamera = { tx: 0, ty: 0, zoom: 1 };
let isPanningMap = false;
let panStart = { x: 0, y: 0, tx: 0, ty: 0 };
let pinchStartDistance = null;
let pinchStartZoom = 1;
let lastGeoIssueKey = '';
let lastGeoIssueAt = 0;
let liveMap = null;
let liveMapReady = false;
let liveDriverMarker = null;
let liveClientMarker = null;
let liveRouteReady = false;
let lastRouteRequestAt = 0;
let lastRouteOrigin = null;
let lastRouteDestination = null;
let routeFetchInFlight = false;

function tick(){document.getElementById('clock').textContent=new Date().toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'});}tick();setInterval(tick,10000);

function openScreen(id){document.getElementById('screen-'+id).classList.add('open');}
function closeScreen(id){document.getElementById('screen-'+id).classList.remove('open');}
window.openScreen=openScreen;window.closeScreen=closeScreen;

function setState(name){
  activeStateName = String(name || 'idle');
  document.querySelectorAll('.state').forEach((el)=>el.classList.remove('active'));
  const state = document.getElementById(`state-${name}`);
  if (state) state.classList.add('active');
  const appRoot = document.getElementById('appRoot');
  if (appRoot) {
    appRoot.classList.remove('state-idle','state-newride','state-collecting','state-delivering','state-done');
    appRoot.classList.add(`state-${name}`);
  }
  // Mostra/oculta o banner de navegação conforme o estado
  const nb = document.getElementById('navBanner');
  if (nb) {
    if (name === 'collecting' || name === 'delivering') {
      nb.classList.add('show');
      const sub = document.getElementById('navBannerSub');
      if (sub) sub.textContent = name === 'collecting' ? 'Aguardando saída' : 'Entregando ao cliente';
    } else {
      nb.classList.remove('show');
    }
  }
  const route = document.getElementById('routePath');
  const rest = document.getElementById('markerRest');
  const client = document.getElementById('markerClient');
  route.classList.remove('drawn');
  rest.style.display = 'none';
  client.style.display = 'none';
  if (name === 'newride') {
    rest.style.display='flex'; client.style.display='flex';
    setTimeout(()=>route.classList.add('drawn'),60);
  }
  if (name === 'collecting') { rest.style.display='flex'; setTimeout(()=>route.classList.add('drawn'),60); }
  if (name === 'delivering') { client.style.display='flex'; setTimeout(()=>route.classList.add('drawn'),60); }
  if (name !== 'collecting' && name !== 'delivering') {
    setFollowDriver(true);
  } else {
    setFollowDriver(followDriver);
  }
  syncSheetUi();
}

function canCollapseSheet(){
  return activeStateName === 'collecting' || activeStateName === 'delivering';
}

function applySheetCollapsed(){
  const card = document.querySelector('.bottom-card');
  const toggle = document.getElementById('sheetToggleBtn');
  if (!card || !toggle) return;

  const allowed = canCollapseSheet();
  if (!allowed) {
    sheetCollapsed = false;
    card.classList.remove('collapsed');
    toggle.classList.remove('show');
    return;
  }

  card.classList.toggle('collapsed', sheetCollapsed);
  toggle.classList.add('show');
  toggle.textContent = sheetCollapsed ? '⬆ Subir painel' : '⬇ Fechar painel';
  updateSheetTogglePosition();
}

function updateSheetTogglePosition(){
  const card = document.querySelector('.bottom-card');
  const toggle = document.getElementById('sheetToggleBtn');
  if (!card || !toggle || !toggle.classList.contains('show')) return;

  if (sheetCollapsed) {
    toggle.style.top = '';
    toggle.style.bottom = '96px';
    return;
  }

  const rect = card.getBoundingClientRect();
  const top = Math.max(8, Math.round(rect.top + 8));
  toggle.style.bottom = '';
  toggle.style.top = `${top}px`;
}

function setSheetCollapsed(next){
  sheetCollapsed = !!next;
  applySheetCollapsed();
  requestAnimationFrame(updateSheetTogglePosition);
  setTimeout(updateSheetTogglePosition, 220);
  // Após colapsar/expandir, recentraliza a moto no mapa com o novo offset da câmera
  // (com card colapsada, a motinha pode ficar no meio; com card expandida, na parte superior).
  setTimeout(() => {
    if (!liveMapReady || !liveMap) return;
    if (activeStateName === 'idle' && idleDriverMarker && lastLocation) {
      const offset = getIdleCameraOffset();
      liveMap.easeTo({ center: [Number(lastLocation.longitude), Number(lastLocation.latitude)], offset, duration: 600, essential: true });
    }
  }, 320);
}

function syncSheetUi(){
  applySheetCollapsed();
  requestAnimationFrame(updateSheetTogglePosition);
}

function setFollowDriver(next){
  followDriver = !!next;
  const recenterBtn = document.getElementById('mapRecenterBtn');
  const shouldShow = !followDriver && (activeStateName === 'collecting' || activeStateName === 'delivering');
  if (recenterBtn) {
    recenterBtn.classList.toggle('show', shouldShow);
  }
}

function applyWorldTransform(tx, ty, zoom){
  const mapArea = document.querySelector('.map-area');
  const mapWorld = document.getElementById('mapWorld');
  if (!mapWorld || !mapArea) return;
  const safeZoom = Math.max(1, Math.min(2.3, Number(zoom || 1)));
  const rect = mapArea.getBoundingClientRect();
  const minTx = rect.width - (rect.width * safeZoom);
  const maxTx = 0;
  const minTy = rect.height - (rect.height * safeZoom);
  const maxTy = 0;
  const clampedTx = Math.max(minTx, Math.min(maxTx, Number(tx || 0)));
  const clampedTy = Math.max(minTy, Math.min(maxTy, Number(ty || 0)));
  mapWorld.style.transform = `translate3d(${Math.round(clampedTx)}px, ${Math.round(clampedTy)}px, 0) scale(${safeZoom})`;
  manualCamera = { tx: clampedTx, ty: clampedTy, zoom: safeZoom };
}

function initLiveMap(){
  const liveMapEl = document.getElementById('liveMap');
  const fallbackWorld = document.getElementById('mapWorld');
  if (!liveMapEl) return;

  if (!mapboxToken || !window.mapboxgl) {
    liveMapEl.style.display = 'none';
    if (fallbackWorld) fallbackWorld.style.display = 'block';
    liveMapReady = false;
    return;
  }

  mapboxgl.accessToken = mapboxToken;
  liveMap = new mapboxgl.Map({
    container: 'liveMap',
    style: 'mapbox://styles/mapbox/streets-v12',
    center: [-63.905, -8.761],
    zoom: 15,
    pitch: 45,           // inclinação estilo Waze/GMaps
    bearing: 0,
    attributionControl: false,
    antialias: true,
  });

  liveMap.addControl(new mapboxgl.NavigationControl({ showCompass: false, visualizePitch: false }), 'bottom-right');

  liveMap.on('load', () => {
    // Fonte da rota completa (do motoboy ao cliente)
    liveMap.addSource('driverRoute', {
      type: 'geojson',
      data: { type: 'FeatureCollection', features: [] },
    });

    // Fonte da rota já percorrida (rastro)
    liveMap.addSource('driverRouteTrail', {
      type: 'geojson',
      data: { type: 'FeatureCollection', features: [] },
    });

    // Layer inferior — rastro cinza (o caminho que já foi percorrido)
    liveMap.addLayer({
      id: 'driverRouteTrail',
      type: 'line',
      source: 'driverRouteTrail',
      paint: {
        'line-color': '#64748b',
        'line-width': 6,
        'line-opacity': 0.55,
      },
      layout: { 'line-cap': 'round', 'line-join': 'round' },
    });

    // Layer glow — halo azul brilhante
    liveMap.addLayer({
      id: 'driverRouteGlow',
      type: 'line',
      source: 'driverRoute',
      paint: {
        'line-color': '#38bdf8',
        'line-width': 14,
        'line-opacity': 0.35,
        'line-blur': 4,
      },
      layout: { 'line-cap': 'round', 'line-join': 'round' },
    });

    // Layer principal — linha azul viva
    liveMap.addLayer({
      id: 'driverRouteLine',
      type: 'line',
      source: 'driverRoute',
      paint: {
        'line-color': '#22c55e',
        'line-width': 7,
        'line-opacity': 1,
      },
      layout: { 'line-cap': 'round', 'line-join': 'round' },
    });

    liveRouteReady = true;
    liveMapReady = true;
    if (fallbackWorld) fallbackWorld.style.display = 'none';
    if (currentRun) setMarkerPositions(currentRun);
    // Se o motoboy já está online (sem corrida) quando o mapa termina de carregar,
    // desenha imediatamente a motinha (se já temos a última posição) e inicia o watch.
    if (isOnline && !currentRun) {
      if (lastLocation && lastLocation.latitude != null && lastLocation.longitude != null) {
        updateIdleMapPosition({ latitude: lastLocation.latitude, longitude: lastLocation.longitude, heading: lastLocation.heading });
      }
      startIdleLocationWatch();
    }
  });

  const onManualMove = (e) => {
    // Ignora movimentos programáticos (originatedByScript)
    if (e && e.originalEvent === undefined) return;
    if (!(activeStateName === 'collecting' || activeStateName === 'delivering')) return;
    setFollowDriver(false);
  };

  liveMap.on('dragstart', onManualMove);
  liveMap.on('zoomstart', onManualMove);
  liveMap.on('rotatestart', onManualMove);
  liveMap.on('pitchstart', onManualMove);
}

function geoDistanceMeters(a, b){
  if (!a || !b) return Infinity;
  const lat1 = Number(a.lat);
  const lng1 = Number(a.lng);
  const lat2 = Number(b.lat);
  const lng2 = Number(b.lng);
  if (!Number.isFinite(lat1) || !Number.isFinite(lng1) || !Number.isFinite(lat2) || !Number.isFinite(lng2)) {
    return Infinity;
  }
  const toRad = (d) => d * Math.PI / 180;
  const dLat = toRad(lat2 - lat1);
  const dLng = toRad(lng2 - lng1);
  const rLat1 = toRad(lat1);
  const rLat2 = toRad(lat2);
  const aVal = Math.sin(dLat / 2) ** 2 + Math.cos(rLat1) * Math.cos(rLat2) * Math.sin(dLng / 2) ** 2;
  const c = 2 * Math.atan2(Math.sqrt(aVal), Math.sqrt(1 - aVal));
  return 6371000 * c;
}

function clearLiveRoute(){
  if (!liveMap || !liveRouteReady) return;
  const src = liveMap.getSource('driverRoute');
  if (src) src.setData({ type: 'FeatureCollection', features: [] });
  const trail = liveMap.getSource('driverRouteTrail');
  if (trail) trail.setData({ type: 'FeatureCollection', features: [] });
  currentRouteGeometry = null;
}

// Guarda a última rota completa para permitir "consumir" atrás do motoboy.
let currentRouteGeometry = null;

async function updateLiveRoute(driver, customer){
  if (!liveMapReady || !liveRouteReady || !mapboxToken) return;
  if (!driver || !customer) {
    clearLiveRoute();
    return;
  }

  const origin = { lat: Number(driver.latitude), lng: Number(driver.longitude) };
  const destination = { lat: Number(customer.latitude), lng: Number(customer.longitude) };
  if (!Number.isFinite(origin.lat) || !Number.isFinite(origin.lng) || !Number.isFinite(destination.lat) || !Number.isFinite(destination.lng)) {
    clearLiveRoute();
    return;
  }

  const now = Date.now();
  const movedEnough = geoDistanceMeters(origin, lastRouteOrigin) > 30;
  const destinationChanged = geoDistanceMeters(destination, lastRouteDestination) > 8;
  const throttlePassed = (now - lastRouteRequestAt) > 12000;
  if (!destinationChanged && !movedEnough && !throttlePassed) {
    // Não recalcula, mas atualiza o "consumir atrás do motoboy".
    consumeRouteBehindDriver(origin);
    return;
  }
  if (routeFetchInFlight) return;

  routeFetchInFlight = true;
  lastRouteRequestAt = now;
  lastRouteOrigin = origin;
  lastRouteDestination = destination;

  try {
    const coords = `${origin.lng},${origin.lat};${destination.lng},${destination.lat}`;
    // driving-traffic: rota + ETA considerando trânsito ao vivo (Waze-like)
    const url = `https://api.mapbox.com/directions/v5/mapbox/driving-traffic/${coords}?alternatives=false&geometries=geojson&overview=full&steps=false&access_token=${encodeURIComponent(mapboxToken)}`;
    const response = await fetch(url, { cache: 'no-store' });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) return;

    const geometry = body?.routes?.[0]?.geometry;
    if (!geometry || !Array.isArray(geometry.coordinates) || geometry.coordinates.length < 2) {
      clearLiveRoute();
      return;
    }

    currentRouteGeometry = geometry;
    const source = liveMap.getSource('driverRoute');
    if (!source) return;
    source.setData({
      type: 'FeatureCollection',
      features: [{ type: 'Feature', geometry, properties: {} }],
    });
    consumeRouteBehindDriver(origin);
  } catch (_e) {
  } finally {
    routeFetchInFlight = false;
  }
}

// Divide a rota em duas partes: já percorrida (trail cinza) e ainda a percorrer (verde vívida).
function consumeRouteBehindDriver(origin){
  if (!liveMap || !liveRouteReady || !currentRouteGeometry) return;
  const coords = currentRouteGeometry.coordinates;
  if (!Array.isArray(coords) || coords.length < 2) return;

  // Encontra o índice do ponto da rota mais próximo do motoboy.
  let bestIdx = 0;
  let bestDist = Infinity;
  for (let i = 0; i < coords.length; i++) {
    const d = geoDistanceMeters({ lat: origin.lat, lng: origin.lng }, { lat: coords[i][1], lng: coords[i][0] });
    if (d < bestDist) { bestDist = d; bestIdx = i; }
  }
  // Só divide se o motoboy está razoavelmente perto da rota (< 60m).
  if (bestDist > 60) bestIdx = 0;

  const trailCoords = coords.slice(0, bestIdx + 1);
  const aheadCoords = coords.slice(bestIdx);
  // Inclui a posição real do motoboy como primeiro ponto da parte à frente (visual fluido).
  if (aheadCoords.length && (Math.abs(aheadCoords[0][0] - origin.lng) > 0.00001 || Math.abs(aheadCoords[0][1] - origin.lat) > 0.00001)) {
    aheadCoords[0] = [origin.lng, origin.lat];
  }

  const trailSrc = liveMap.getSource('driverRouteTrail');
  const aheadSrc = liveMap.getSource('driverRoute');
  if (trailSrc && trailCoords.length >= 2) {
    trailSrc.setData({ type: 'FeatureCollection', features: [{ type: 'Feature', geometry: { type: 'LineString', coordinates: trailCoords }, properties: {} }] });
  }
  if (aheadSrc && aheadCoords.length >= 2) {
    aheadSrc.setData({ type: 'FeatureCollection', features: [{ type: 'Feature', geometry: { type: 'LineString', coordinates: aheadCoords }, properties: {} }] });
  }
}

// Cria o marker customizado do motoboy: MOTO com halo pulsante que gira conforme o heading.
function buildDriverMarkerElement(){
  const wrap = document.createElement('div');
  wrap.className = 'live-driver-marker';
  wrap.innerHTML = `
    <div class="ldm-ring"></div>
    <div class="ldm-arrow" id="ldmArrow">
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="5.5" cy="17.5" r="3.2" fill="#052e16" stroke="#fff" stroke-width="1.4"/>
        <circle cx="18.5" cy="17.5" r="3.2" fill="#052e16" stroke="#fff" stroke-width="1.4"/>
        <path d="M8 17.5 L13 17.5 L15.5 11.5 L18 11.5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        <path d="M12 6.5 L15 6.5 L17 11.5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        <circle cx="16" cy="8" r="1.4" fill="#fff"/>
      </svg>
    </div>`;
  return wrap;
}

// Cria marker do cliente (casa laranja).
function buildCustomerMarkerElement(){
  const wrap = document.createElement('div');
  wrap.className = 'live-customer-marker';
  wrap.innerHTML = `
    <div class="lcm-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 10.5V21h18V10.5"/><path d="M2 10.5 12 3l10 7.5"/><path d="M9 21v-6h6v6"/>
      </svg>
    </div>
    <div class="lcm-pin"></div>`;
  return wrap;
}

// Interpolação linear entre duas coords ao longo de um tempo.
let interpAnimId = null;
let interpFrom = null;
function animateDriverTo(target){
  if (!liveDriverMarker || !target) return;
  const from = interpFrom || (liveDriverMarker.getLngLat && { lng: liveDriverMarker.getLngLat().lng, lat: liveDriverMarker.getLngLat().lat }) || target;
  interpFrom = from;
  const to = { lng: target.lng, lat: target.lat };
  const start = performance.now();
  const duration = 900;
  if (interpAnimId) cancelAnimationFrame(interpAnimId);

  const step = (t) => {
    const p = Math.min(1, (t - start) / duration);
    const eased = p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
    const lng = from.lng + (to.lng - from.lng) * eased;
    const lat = from.lat + (to.lat - from.lat) * eased;
    if (liveDriverMarker) liveDriverMarker.setLngLat([lng, lat]);
    if (p < 1) {
      interpAnimId = requestAnimationFrame(step);
    } else {
      interpFrom = to;
      interpAnimId = null;
    }
  };
  interpAnimId = requestAnimationFrame(step);
}

// Calcula bearing (0-360°) entre dois pontos, em graus a partir do norte.
function bearingBetween(from, to){
  const φ1 = from.lat * Math.PI / 180;
  const φ2 = to.lat * Math.PI / 180;
  const λ1 = from.lng * Math.PI / 180;
  const λ2 = to.lng * Math.PI / 180;
  const y = Math.sin(λ2 - λ1) * Math.cos(φ2);
  const x = Math.cos(φ1) * Math.sin(φ2) - Math.sin(φ1) * Math.cos(φ2) * Math.cos(λ2 - λ1);
  return (Math.atan2(y, x) * 180 / Math.PI + 360) % 360;
}

let lastBearing = 0;
let lastDriverLngLat = null;

function updateLiveMap(run){
  if (!liveMapReady || !liveMap || !run) return;

  const hasCustomer = Number.isFinite(Number(run.customer_longitude)) && Number.isFinite(Number(run.customer_latitude));
  const hasDriver = lastLocation && Number.isFinite(Number(lastLocation.longitude)) && Number.isFinite(Number(lastLocation.latitude));
  const customer = hasCustomer ? { latitude: Number(run.customer_latitude), longitude: Number(run.customer_longitude) } : null;
  const driver = hasDriver ? { latitude: Number(lastLocation.latitude), longitude: Number(lastLocation.longitude) } : null;

  // Marker do cliente (casa laranja)
  if (hasCustomer) {
    const lngLat = [Number(run.customer_longitude), Number(run.customer_latitude)];
    if (!liveClientMarker) {
      liveClientMarker = new mapboxgl.Marker({ element: buildCustomerMarkerElement(), anchor: 'bottom' })
        .setLngLat(lngLat).addTo(liveMap);
    } else {
      liveClientMarker.setLngLat(lngLat);
    }
  }

  // Marker do motoboy — seta que gira conforme o heading
  if (hasDriver) {
    const target = { lng: Number(lastLocation.longitude), lat: Number(lastLocation.latitude) };
    if (!liveDriverMarker) {
      liveDriverMarker = new mapboxgl.Marker({ element: buildDriverMarkerElement(), anchor: 'center', rotationAlignment: 'map' })
        .setLngLat([target.lng, target.lat]).addTo(liveMap);
      lastDriverLngLat = target;
    } else {
      // Interpola suavemente entre a posição atual e a nova (900ms).
      animateDriverTo(target);
    }

    // Calcula bearing pelo GPS (preferencial) ou por posições sucessivas
    let bearing = null;
    const gpsHeading = Number(lastLocation.heading);
    if (Number.isFinite(gpsHeading) && gpsHeading >= 0) {
      bearing = gpsHeading;
    } else if (lastDriverLngLat && geoDistanceMeters({ lat: lastDriverLngLat.lat, lng: lastDriverLngLat.lng }, target) > 3) {
      bearing = bearingBetween(lastDriverLngLat, target);
    }
    if (bearing != null) {
      // Suaviza rotação (evita flick)
      const diff = ((bearing - lastBearing + 540) % 360) - 180;
      const smoothed = (lastBearing + diff * 0.55 + 360) % 360;
      lastBearing = smoothed;
      const arrow = document.getElementById('ldmArrow');
      if (arrow) arrow.style.transform = `rotate(${smoothed}deg)`;
      // Marker do Mapbox também suporta setRotation
      try { liveDriverMarker.setRotation(smoothed); } catch (_e) {}
    }
    lastDriverLngLat = target;
  }

  updateLiveRoute(driver, customer);

  if (!followDriver) return;

  // Modo "seguindo" estilo Waze: câmera acompanha o motoboy, gira com o heading, zoom fechado
  if (hasDriver) {
    const bearingUse = lastBearing;
    liveMap.easeTo({
      center: [Number(lastLocation.longitude), Number(lastLocation.latitude)],
      zoom: 17,
      pitch: 55,
      bearing: bearingUse,
      duration: 900,
      essential: true,
    });
    return;
  }

  if (hasCustomer) {
    liveMap.easeTo({ center: [Number(run.customer_longitude), Number(run.customer_latitude)], zoom: 15, duration: 900 });
  }
}

// Modo "vista geral": mostra motoboy + cliente + rota inteira (para o motoboy ver o percurso completo)
function fitOverview(){
  if (!liveMap || !currentRun) return;
  const hasCustomer = Number.isFinite(Number(currentRun.customer_longitude)) && Number.isFinite(Number(currentRun.customer_latitude));
  const hasDriver = lastLocation && Number.isFinite(Number(lastLocation.longitude)) && Number.isFinite(Number(lastLocation.latitude));
  if (!hasCustomer || !hasDriver) return;
  const bounds = new mapboxgl.LngLatBounds();
  bounds.extend([Number(lastLocation.longitude), Number(lastLocation.latitude)]);
  bounds.extend([Number(currentRun.customer_longitude), Number(currentRun.customer_latitude)]);
  liveMap.fitBounds(bounds, { padding: { top: 140, right: 40, bottom: 280, left: 40 }, duration: 1000, maxZoom: 16, pitch: 0, bearing: 0 });
}

function notifyGeoIssue(key, title, body, cooldownMs = 45000){
  const now = Date.now();
  if (lastGeoIssueKey === key && (now - lastGeoIssueAt) < cooldownMs) {
    return;
  }
  lastGeoIssueKey = key;
  lastGeoIssueAt = now;
  showNotif(title, body);
}

function showNotif(title, body){
  document.getElementById('notifTitle').textContent = title;
  document.getElementById('notifBody').textContent = body;
  const t = document.getElementById('notifToast');
  t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'), 3500);
}

function firstName(value){
  const text = String(value || '').trim();
  if (!text) return 'Entregador';
  return text.split(/\s+/)[0] || text;
}

function formatDistanceKm(value){
  const num = Number(value);
  if (!Number.isFinite(num) || num <= 0) return '--';
  return `${num.toFixed(1)} km`;
}

function formatMinutes(value){
  const num = Number(value);
  if (!Number.isFinite(num) || num <= 0) return '--';
  return `${Math.max(1, Math.round(num))} min`;
}

function estimateEtaMinutesFromDistance(distanceKm){
  const num = Number(distanceKm);
  if (!Number.isFinite(num) || num <= 0) return null;
  return Math.max(1, Math.round((num / 25) * 60));
}

function formatTodayDateKey(dateValue){
  const d = dateValue instanceof Date ? dateValue : new Date(dateValue);
  if (Number.isNaN(d.getTime())) return '';
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function parseOfferExpiryMs(value){
  if (!value) return null;
  const parsed = new Date(value).getTime();
  return Number.isFinite(parsed) ? parsed : null;
}

function initialsFromName(name){
  const text = String(name || '').trim();
  if (!text) return '🛵';
  const parts = text.split(/\s+/).filter(Boolean);
  if (!parts.length) return '🛵';
  const first = (parts[0][0] || '').toUpperCase();
  const second = parts.length > 1 ? (parts[parts.length - 1][0] || '').toUpperCase() : '';
  const initials = `${first}${second}`.trim();
  return initials || '🛵';
}

function renderProfilePhoto(photoUrl, name){
  const img = document.getElementById('profileAvatarImg');
  const fallback = document.getElementById('profileAvatarFallback');
  if (!img || !fallback) return;

  if (photoUrl) {
    img.src = photoUrl;
    img.style.display = 'block';
    fallback.style.display = 'none';
    return;
  }

  img.removeAttribute('src');
  img.style.display = 'none';
  fallback.style.display = 'inline';
  fallback.textContent = initialsFromName(name);
}

function applyOnlineState(online){
  isOnline = !!online;
  const onlineLabel = document.getElementById('onlineLabel');
  const onlineToggle = document.getElementById('onlineToggle');
  const onlinePill = document.getElementById('onlinePill');
  const waitBox = document.getElementById('waitBox');
  const waitTitle = document.getElementById('waitTitle');
  const waitSub = document.getElementById('waitSub');
  const driverShort = document.getElementById('driverShort');

  if (onlineLabel) onlineLabel.textContent = isOnline ? 'Online' : 'Offline';
  if (onlineToggle) onlineToggle.classList.toggle('off', !isOnline);
  if (onlinePill) {
    onlinePill.classList.toggle('online-pill', isOnline);
    onlinePill.classList.toggle('offline-pill', !isOnline);
  }
  if (waitBox) waitBox.classList.toggle('offline', !isOnline);
  if (waitTitle) waitTitle.textContent = isOnline ? 'Aguardando novas corridas' : 'Modo offline ativado';
  if (waitSub) waitSub.textContent = isOnline ? 'Voce esta na area de cobertura.' : 'Voce esta offline e nao recebe novas corridas.';
  if (driverShort) driverShort.textContent = isOnline ? 'online' : 'offline';

  // Quando fica online sem corrida, começa a rastrear GPS localmente para mostrar
  // a motinha no mapa da tela inicial. Quando desliga, para de rastrear.
  if (isOnline && !currentRun) {
    startIdleLocationWatch();
  } else if (!isOnline && !currentRun) {
    stopIdleLocationWatch();
    removeIdleDriverMarker();
  }
}

// ============ GPS-watch da tela inicial (idle) ============
let idleGeoWatch = null;
let idleDriverMarker = null;
let idleFirstCentered = false;
let idleLastLngLat = null;
let idleLastBearing = 0;

function ensureIdleDriverMarker(lng, lat){
  if (!liveMapReady || !liveMap || !mapboxgl) return null;
  if (idleDriverMarker) return idleDriverMarker;
  idleDriverMarker = new mapboxgl.Marker({ element: buildDriverMarkerElement(), anchor: 'center', rotationAlignment: 'map' })
    .setLngLat([lng, lat])
    .addTo(liveMap);
  return idleDriverMarker;
}

function removeIdleDriverMarker(){
  if (idleDriverMarker) {
    try { idleDriverMarker.remove(); } catch (_e) {}
    idleDriverMarker = null;
  }
  idleFirstCentered = false;
  idleLastLngLat = null;
}

function updateIdleMapPosition(coords){
  if (!liveMapReady || !liveMap) return;
  const lng = Number(coords.longitude);
  const lat = Number(coords.latitude);
  if (!Number.isFinite(lng) || !Number.isFinite(lat)) return;

  ensureIdleDriverMarker(lng, lat);
  if (!idleDriverMarker) return;

  // Interpola suavemente entre posições sucessivas (motoboy anda "deslizando")
  const from = idleLastLngLat || { lng, lat };
  const to = { lng, lat };
  const start = performance.now();
  const duration = 900;
  const step = (t) => {
    const p = Math.min(1, (t - start) / duration);
    const eased = p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
    const clng = from.lng + (to.lng - from.lng) * eased;
    const clat = from.lat + (to.lat - from.lat) * eased;
    if (idleDriverMarker) idleDriverMarker.setLngLat([clng, clat]);
    if (p < 1) requestAnimationFrame(step);
    else idleLastLngLat = to;
  };
  requestAnimationFrame(step);

  // Bearing: usa GPS heading quando disponível, senão calcula pelo deslocamento
  let bearing = null;
  const gpsHeading = Number(coords.heading);
  if (Number.isFinite(gpsHeading) && gpsHeading >= 0) {
    bearing = gpsHeading;
  } else if (idleLastLngLat && geoDistanceMeters({ lat: idleLastLngLat.lat, lng: idleLastLngLat.lng }, to) > 3) {
    bearing = bearingBetween(idleLastLngLat, to);
  }
  if (bearing != null) {
    const diff = ((bearing - idleLastBearing + 540) % 360) - 180;
    const smoothed = (idleLastBearing + diff * 0.55 + 360) % 360;
    idleLastBearing = smoothed;
    const arrow = document.getElementById('ldmArrow');
    if (arrow) arrow.style.transform = `rotate(${smoothed}deg)`;
    try { idleDriverMarker.setRotation(smoothed); } catch (_e) {}
  }

  // Na primeira posição, dá um "voo" para o motoboy (câmera centraliza).
  // Usa offset vertical negativo para levantar o ponto — assim a motinha aparece
  // na metade SUPERIOR do mapa, acima da bottom card (que cobre a metade inferior).
  const cameraOffset = getIdleCameraOffset();
  if (!idleFirstCentered) {
    idleFirstCentered = true;
    liveMap.flyTo({ center: [lng, lat], zoom: 15.5, pitch: 40, duration: 1200, offset: cameraOffset, essential: true });
  } else if (followDriver) {
    liveMap.easeTo({ center: [lng, lat], duration: 900, offset: cameraOffset, essential: true });
  }
}

// Calcula quanto a câmera deve deslocar para cima (em pixels) para que a motinha
// não fique escondida atrás da bottom card. Baseia-se na altura visível da bottom card.
function getIdleCameraOffset(){
  const bc = document.querySelector('.bottom-card');
  if (!bc) return [0, 0];
  const rect = bc.getBoundingClientRect();
  const viewportH = window.innerHeight || document.documentElement.clientHeight || 800;
  // A altura da bottom card acima do fundo é (viewportH - rect.top).
  const cardVisible = Math.max(0, viewportH - rect.top);
  // Sobe o centro do mapa em ~metade da altura da card, para que o ponto centralizado
  // fique na parte visível (acima da card). Mapbox aceita offset [x, y] em pixels
  // — y negativo empurra o mapa para BAIXO (o ponto para cima).
  return [0, -cardVisible / 2];
}

function startIdleLocationWatch(){
  if (!navigator.geolocation) {
    console.warn('[GPS] navigator.geolocation indisponivel — usando fallback por IP');
    fallbackByIp();
    return;
  }
  if (idleGeoWatch) return;

  // Navegadores bloqueiam GPS em conexão não-segura (http). Detecta e cai direto no fallback.
  const isSecure = window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
  if (!isSecure) {
    console.warn('[GPS] Contexto inseguro (http). GPS bloqueado. Usando fallback IP.');
    notifyGeoIssue('http-insecure', 'GPS requer HTTPS', 'Este site precisa de HTTPS para usar o GPS do celular. Usando localizacao aproximada por IP.', 180000);
    fallbackByIp();
    return;
  }

  // Primeiro tenta uma leitura rápida (getCurrentPosition) para dar feedback imediato.
  navigator.geolocation.getCurrentPosition((pos) => {
    handleIdlePosition(pos);
  }, (err) => {
    console.warn('[GPS] getCurrentPosition falhou:', err && err.code, err && err.message);
    if (err && err.code === 1) {
      notifyGeoIssue('idle-denied', 'GPS negado', 'Voce negou o acesso ao GPS. Habilite nas configuracoes do navegador para aparecer no mapa.', 120000);
    } else if (err && err.code === 2) {
      // POSITION_UNAVAILABLE — típico em servidores sem GPS. Cai para IP.
      notifyGeoIssue('idle-unavailable', 'GPS indisponivel', 'Sem sinal de GPS neste dispositivo. Usando localizacao aproximada por IP.', 60000);
      fallbackByIp();
    } else if (err && err.code === 3) {
      notifyGeoIssue('idle-timeout', 'GPS demorou', 'Sinal fraco. Usando localizacao aproximada por IP.', 60000);
      fallbackByIp();
    }
  }, { enableHighAccuracy: true, maximumAge: 30000, timeout: 8000 });

  idleGeoWatch = navigator.geolocation.watchPosition(handleIdlePosition, (err) => {
    console.warn('[GPS] watchPosition erro:', err && err.code, err && err.message);
    if (err && err.code === 1) {
      notifyGeoIssue('idle-denied', 'GPS negado', 'Habilite o GPS para ver sua posicao no mapa.', 120000);
      stopIdleLocationWatch();
    } else if (err && err.code === 2) {
      fallbackByIp();
    }
  }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 12000 });
}

function handleIdlePosition(pos){
  const coords = {
    latitude: pos.coords.latitude,
    longitude: pos.coords.longitude,
    heading: pos.coords.heading,
    speed_kmh: pos.coords.speed != null ? Number(pos.coords.speed) * 3.6 : null,
    accuracy_m: pos.coords.accuracy != null ? Number(pos.coords.accuracy) : null,
  };
  lastLocation = { latitude: coords.latitude, longitude: coords.longitude, heading: coords.heading };
  updateIdleMapPosition(coords);
}

// Fallback: quando o GPS não está disponível (ex.: servidor sem hardware de localização),
// usa geolocalização por IP como estimativa aproximada. Bom para mostrar SOMETHING no mapa
// enquanto o motoboy real (com celular) usa o GPS de verdade.
let ipFallbackTried = false;
async function fallbackByIp(){
  if (ipFallbackTried) return;
  ipFallbackTried = true;
  try {
    // ipwho.is é gratuito, sem chave, retorna { latitude, longitude, city, ... }
    const res = await fetch('https://ipwho.is/', { cache: 'no-store' });
    const data = await res.json().catch(() => ({}));
    const lat = Number(data.latitude);
    const lng = Number(data.longitude);
    if (Number.isFinite(lat) && Number.isFinite(lng)) {
      console.info('[GPS] Fallback IP:', data.city, data.region, '->', lat, lng);
      lastLocation = { latitude: lat, longitude: lng, heading: null };
      updateIdleMapPosition({ latitude: lat, longitude: lng, heading: null });
      notifyGeoIssue('ip-ok', 'Localizacao aproximada', `Sem GPS. Usando localizacao por IP (${data.city || 'aprox.'}). No celular com GPS a posicao sera precisa.`, 90000);
    } else {
      console.warn('[GPS] Fallback IP retornou dados invalidos', data);
    }
  } catch (e) {
    console.warn('[GPS] Fallback IP falhou:', e && e.message);
  }
}

function stopIdleLocationWatch(){
  if (idleGeoWatch) {
    try { navigator.geolocation.clearWatch(idleGeoWatch); } catch (_e) {}
    idleGeoWatch = null;
  }
}

function updateRunMetrics(run){
  if (!run) return;
  const distanceText = formatDistanceKm(run.distance_km ?? lastLocationMetrics.distanceKm);
  const etaValue = run.eta_minutes ?? lastLocationMetrics.etaMinutes ?? estimateEtaMinutesFromDistance(run.distance_km);
  const etaText = formatMinutes(etaValue);

  const deliverClientDist = document.getElementById('deliverClientDist');
  const deliverStepA = document.getElementById('deliverStepA');
  const deliverStepASub = document.getElementById('deliverStepASub');
  const deliverStepB = document.getElementById('deliverStepB');
  const collectStepA = document.getElementById('collectStepA');
  const collectStepASub = document.getElementById('collectStepASub');
  const collectStepB = document.getElementById('collectStepB');
  const collectStepBSub = document.getElementById('collectStepBSub');

  if (deliverClientDist) {
    if (distanceText !== '--' || etaText !== '--') {
      deliverClientDist.textContent = `${distanceText !== '--' ? distanceText : 'Distancia nao informada'}${etaText !== '--' ? ` · ${etaText}` : ''}`;
    } else {
      deliverClientDist.textContent = run.latest_location ? 'Rastreamento ativo' : 'Aguardando GPS';
    }
  }
  if (deliverStepA) deliverStepA.textContent = distanceText;
  if (deliverStepASub) deliverStepASub.textContent = etaText !== '--' ? `ETA ${etaText}` : 'Distancia ate cliente';
  if (deliverStepB) deliverStepB.textContent = etaText !== '--' ? etaText : 'Rota';
  if (collectStepA) collectStepA.textContent = etaText;
  if (collectStepASub) collectStepASub.textContent = 'Previsao ate cliente';
  if (collectStepB) collectStepB.textContent = distanceText;
  if (collectStepBSub) collectStepBSub.textContent = 'Distancia restante';

  // Atualiza o banner de navegação no topo do mapa (ETA + endereço do cliente)
  const bannerEta = document.getElementById('navBannerEta');
  const bannerDest = document.getElementById('navBannerDest');
  if (bannerEta) {
    if (etaText !== '--') {
      bannerEta.textContent = `${etaText}${distanceText !== '--' ? ' · ' + distanceText : ''}`;
    } else if (distanceText !== '--') {
      bannerEta.textContent = distanceText;
    } else {
      bannerEta.textContent = 'Calculando...';
    }
  }
  if (bannerDest) {
    const addr = String(run.customer_address || run.customer_name || '').trim();
    bannerDest.textContent = addr || 'Aguardando dados do pedido';
  }
}

async function ensureGeoPermission(){
  if (!navigator.geolocation) {
    showNotif('GPS indisponivel', 'Seu navegador nao suporta geolocalizacao.');
    return false;
  }

  if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
    showNotif('GPS bloqueado', 'Abra o app em HTTPS para liberar localizacao.');
    return false;
  }

  try {
    if (navigator.permissions && navigator.permissions.query) {
      const result = await navigator.permissions.query({ name: 'geolocation' });
      if (result.state === 'granted') return true;
      if (result.state === 'denied') {
        showNotif('GPS bloqueado', 'Ative a permissao de localizacao no navegador.');
        return false;
      }
    }
  } catch (_e) {}

  return new Promise((resolve) => {
    navigator.geolocation.getCurrentPosition(
      () => resolve(true),
      () => {
        showNotif('Permissao de localizacao', 'Permita o GPS para calculo de ETA e rastreamento.');
        resolve(false);
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
  });
}

function setMarkerPositions(run){
  if (liveMapReady) {
    updateLiveMap(run);
    return;
  }

  const mapWorld = document.getElementById('mapWorld');
  if (!run || !mapWorld) {
    if (mapWorld) mapWorld.style.transform = 'translate3d(0,0,0) scale(1)';
    return;
  }
  const client = document.getElementById('markerClient');
  const rest = document.getElementById('markerRest');
  const moto = document.getElementById('motoPin');

  const place = (el, point) => {
    if (!el || !point) return;
    el.style.left = `${Math.round(point.x)}px`;
    el.style.top = `${Math.round(point.y)}px`;
  };

  const fromGeoToPoint = (latitude, longitude) => {
    const lat = Number(latitude || 0);
    const lng = Number(longitude || 0);
    const y = 240 + ((-lat % 1) * 200);
    const x = 120 + ((Math.abs(lng) % 1) * 180);
    return {
      x: Math.max(40, Math.min(350, x)),
      y: Math.max(120, Math.min(640, y)),
    };
  };

  if (run.customer_latitude != null && run.customer_longitude != null) {
    worldClientPoint = fromGeoToPoint(run.customer_latitude, run.customer_longitude);
  } else if (run.status === 'accepted') {
    worldClientPoint = { x: 310, y: 200 };
  }

  if (run.status === 'accepted') {
    worldRestPoint = { x: 260, y: 280 };
    worldMotoPoint = { x: 200, y: 480 };
  }

  if (lastLocation) {
    worldMotoPoint = fromGeoToPoint(lastLocation.latitude, lastLocation.longitude);
  }

  if (run.status === 'accepted') {
    place(rest, worldRestPoint);
    place(client, worldClientPoint);
    place(moto, worldMotoPoint);
  } else if (run.status === 'in_transit') {
    place(client, worldClientPoint);
    place(moto, worldMotoPoint);
  }

  const mapArea = document.querySelector('.map-area');
  if (!mapArea) return;

  if (!followDriver) {
    applyWorldTransform(manualCamera.tx, manualCamera.ty, manualCamera.zoom);
    return;
  }

  const rect = mapArea.getBoundingClientRect();
  const focusX = Number(worldMotoPoint.x || 200);
  const focusY = Number(worldMotoPoint.y || 480);
  const distance = Number(run.distance_km ?? lastLocationMetrics.distanceKm ?? 0);
  let zoom = 1;
  if (run.status === 'accepted') {
    zoom = 1.04;
  } else if (distance > 2) {
    zoom = 1.08;
  } else if (distance > 0.8) {
    zoom = 1.15;
  } else if (distance > 0.3) {
    zoom = 1.22;
  } else {
    zoom = 1.3;
  }

  const targetX = rect.width * 0.5;
  const targetY = rect.height * 0.58;
  const tx = targetX - (focusX * zoom);
  const ty = targetY - (focusY * zoom);
  manualCamera = { tx, ty, zoom };
  applyWorldTransform(tx, ty, zoom);
}

async function api(url, method='GET', payload=null){
  let finalUrl = url;
  let finalPayload = payload;

  if (token) {
    try {
      const parsed = new URL(url, window.location.origin);
      parsed.searchParams.set('driver_token', token);
      finalUrl = parsed.toString();
    } catch (_e) {
      finalUrl = url;
    }

    if (finalPayload && typeof finalPayload === 'object' && !Array.isArray(finalPayload)) {
      finalPayload = { ...finalPayload, driver_token: token };
    }
  }

  const headers = {'Accept':'application/json','X-CSRF-TOKEN':csrf};
  if (token) {
    headers.Authorization = `Bearer ${token}`;
    headers['X-Driver-Token'] = token;
  }
  if (payload) headers['Content-Type']='application/json';
  const response = await fetch(finalUrl,{method,headers,cache:'no-store',body:finalPayload?JSON.stringify(finalPayload):undefined});
  const body = await response.json().catch(()=>({}));
  if (response.status === 401) {
    handleUnauthorized();
    throw new Error('Sessão expirada. Faça login novamente.');
  }
  if (!response.ok) throw new Error(body.message || 'Falha na requisicao');
  return body;
}

async function apiMultipart(url, formData){
  let finalUrl = url;
  if (token) {
    try {
      const parsed = new URL(url, window.location.origin);
      parsed.searchParams.set('driver_token', token);
      finalUrl = parsed.toString();
    } catch (_e) {
      finalUrl = url;
    }
  }

  const headers = {'Accept':'application/json','X-CSRF-TOKEN':csrf};
  if (token) {
    headers.Authorization = `Bearer ${token}`;
    headers['X-Driver-Token'] = token;
  }

  const response = await fetch(finalUrl, { method:'POST', headers, cache:'no-store', body:formData });
  const body = await response.json().catch(()=>({}));
  if (response.status === 401) {
    handleUnauthorized();
    throw new Error('Sessao expirada. Faca login novamente.');
  }
  if (!response.ok) throw new Error(body.message || 'Falha no upload da foto');
  return body;
}

function handleUnauthorized(){
  localStorage.removeItem(key);
  token = '';
  isAuthenticated = false;
  currentRun = null;
  pendingRun = null;
  stopLocationWatch();
  setState('idle');
  const overlay = document.getElementById('loginOverlay');
  if (overlay) overlay.style.display = 'flex';
  const msg = document.getElementById('loginMsg');
  if (msg) msg.textContent = 'Sua sessão expirou. Entre novamente.';
}

function updateStars(n){document.querySelectorAll('.star-btn').forEach((s,i)=>s.classList.toggle('active',i<n));}
document.querySelectorAll('.star-btn').forEach((s,i)=>s.addEventListener('click',()=>updateStars(i+1)));

async function loadMe(){
  const body = await api(routes.me);
  document.getElementById('driverName').textContent = body.driver.name;
  document.getElementById('driverMeta').textContent = `${String(body.driver.vehicle || 'moto').toUpperCase()} · ${body.driver.phone || ''}`;
  document.getElementById('driverShort').textContent = firstName(body.driver.name);
  document.getElementById('statStatus').textContent = body.driver.is_busy ? 'Em rota' : (body.driver.is_online ? 'Livre' : 'Offline');
  renderProfilePhoto(body.driver.profile_photo_url || '', body.driver.name || '');
  applyOnlineState(!!body.driver.is_online);
}

async function loadEarnings(){
  const body = await api(routes.earnings);
  document.getElementById('hudEarning').textContent = money(body.today.earning);
  document.getElementById('statToday').textContent = money(body.today.earning);
  document.getElementById('statRides').textContent = String(body.today.rides || 0);
  document.getElementById('historyTodayEarn').textContent = money(body.today.earning);
  document.getElementById('historyTodayRides').textContent = String(body.today.rides || 0);
  document.getElementById('earnTodayValue').textContent = money(body.today.earning);
  document.getElementById('earnTodayRides').textContent = String(body.today.rides || 0);
  document.getElementById('weekTotal').textContent = money(body.week.total);
  document.getElementById('availableBalance').textContent = money(body.available_balance);
  const withdrawBtn = document.getElementById('withdrawBtn');
  if (withdrawBtn) {
    const hasBalance = Number(body.available_balance || 0) > 0;
    withdrawBtn.disabled = !hasBalance;
    withdrawBtn.textContent = hasBalance ? `💸 Saque PIX em breve (${money(body.available_balance)})` : '💸 Saque PIX em breve';
    withdrawBtn.style.opacity = hasBalance ? '1' : '.55';
    withdrawBtn.style.cursor = hasBalance ? 'pointer' : 'not-allowed';
  }
  const values = Array.isArray(body.week.values) ? body.week.values : [];
  const labels = Array.isArray(body.week.labels) ? body.week.labels : [];
  const max = Math.max(1, ...values.map(v => Number(v || 0)));
  document.getElementById('weekBars').innerHTML = values.map((v,i)=>`<div class="wbar-col"><div class="wbar ${i===values.length-1?'today':''}" style="height:${Math.max(6,Math.round((Number(v||0)/max)*100))}%"></div><div class="wbar-day">${labels[i] || ''}</div></div>`).join('');
}

async function loadHistory(){
  const body = await api(routes.history);
  const items = Array.isArray(body.items) ? body.items : [];
  const list = document.getElementById('historyList');
  if (!items.length) {
    list.innerHTML = '<div class="wait-sub">Sem corridas concluídas ainda.</div>';
    document.getElementById('earnTodayKm').textContent = '0km';
    document.getElementById('earnTodayTime').textContent = '0m';
    return;
  }
  const todayKey = formatTodayDateKey(new Date());
  const today = items.filter((it) => formatTodayDateKey(it.completed_at) === todayKey);
  const todayKm = today.reduce((s,it)=>s+Number(it.distance_km||0),0);
  const todayMin = today.reduce((s,it)=>s+Number(it.duration_min||0),0);
  document.getElementById('earnTodayKm').textContent = `${todayKm.toFixed(1)}km`;
  document.getElementById('earnTodayTime').textContent = `${todayMin}m`;
  list.innerHTML = items.map((it)=>`<div class="history-item"><div class="hi-top"><div><div class="hi-num">#${it.order_number}</div><div class="hi-time">${it.time_human}</div></div><div class="hi-earn">+${money(it.earning)}</div></div><div class="hi-route"><span>🍕 ${it.restaurant_name}</span><span>→</span><span>🏠 ${it.customer_name}</span></div><div class="hi-foot"><span class="hi-tag hi-tag-done">✓ Entregue</span><span class="hi-tag hi-tag-mid">${Number(it.distance_km||0).toFixed(1)}km</span><span class="hi-tag hi-tag-mid">${Number(it.duration_min||0)} min</span></div></div>`).join('');
}

function renderPendingRun(run){
  const currentPendingId = pendingRun ? String(pendingRun.id || '') : '';
  const incomingId = String(run?.id || '');
  const sameRun = currentPendingId !== '' && incomingId !== '' && currentPendingId === incomingId;

  pendingRun = run;
  if (!run) return;
  document.getElementById('newRideRestaurant').textContent = run.restaurant_name || 'Restaurante';
  document.getElementById('newRideRestaurantAddr').textContent = `Pedido #${run.order_number || '--'} - coleta no balcao`;
  document.getElementById('newRideClient').textContent = run.customer_name || 'Cliente';
  document.getElementById('newRideClientAddr').textContent = run.customer_address || '--';
  document.getElementById('newRideGain').textContent = money(run.estimated_earning || 0);
  document.getElementById('newRideTotal').textContent = money(run.total || 0);
  document.getElementById('newRideDistance').textContent = formatDistanceKm(run.distance_km || run.route_distance_km || null);
  document.getElementById('newRideEta').textContent = formatMinutes(run.eta_minutes || null);
  document.getElementById('markerRestText').textContent = `🍕 ${run.restaurant_name || 'Restaurante'}`;
  document.getElementById('markerClientText').textContent = `🏠 ${run.customer_name || 'Cliente'}`;
  setState('newride');

  const now = Date.now();
  const expiryMs = parseOfferExpiryMs(run.offer_expires_at);
  if (expiryMs) {
    pendingOfferExpiryMs = expiryMs;
  }

  if (!sameRun) {
    showNotif('Nova corrida disponível!', `${run.restaurant_name || 'Restaurante'} -> ${run.customer_address || 'Cliente'}`);
  }

  if (countdownInterval) {
    clearInterval(countdownInterval);
    countdownInterval = null;
  }

  if (!pendingOfferExpiryMs) {
    document.getElementById('countdownTimer').textContent = '--';
    return;
  }

  let sec = Math.max(0, Math.ceil((pendingOfferExpiryMs - now) / 1000));
  document.getElementById('countdownTimer').textContent = String(sec);
  countdownInterval = setInterval(async () => {
    sec = Math.max(0, Math.ceil((pendingOfferExpiryMs - Date.now()) / 1000));
    document.getElementById('countdownTimer').textContent = String(sec);
    if (sec <= 0) {
      clearInterval(countdownInterval);
      countdownInterval = null;
      pendingOfferExpiryMs = null;
      await refreshRuns();
    }
  }, 1000);
}

function renderCurrentRun(run){
  currentRun = run;
  lastLocation = run?.latest_location || null;
  if (!run) {
    lastLocationMetrics = { distanceKm: null, etaMinutes: null };
    document.getElementById('statStatus').textContent = isOnline ? 'Livre' : 'Offline';
    manualCamera = { tx: 0, ty: 0, zoom: 1 };
    applyWorldTransform(0, 0, 1);
    clearLiveRoute();
    setFollowDriver(true);
    stopLocationWatch();
    // Ao voltar para idle, se estiver online, retoma o rastreamento leve para
    // manter a motinha visível no mapa da tela inicial.
    if (isOnline) startIdleLocationWatch();
    if (pendingRun) { setState('newride'); } else { setState('idle'); }
    return;
  }

  lastLocationMetrics = {
    distanceKm: run.distance_km ?? null,
    etaMinutes: run.eta_minutes ?? null,
  };
  setFollowDriver(true);

  document.getElementById('collectRestaurant').textContent = run.restaurant_name || 'Restaurante';
  document.getElementById('statStatus').textContent = 'Em rota';
  document.getElementById('collectRestaurantAddr').textContent = 'Local de coleta da loja';
  document.getElementById('collectRestaurantDist').textContent = `Pedido #${run.order_number}`;
  document.getElementById('deliverClientName').textContent = run.customer_name || 'Cliente';
  document.getElementById('deliverClientAddr').textContent = run.customer_address || '--';
  updateRunMetrics(run);

  setMarkerPositions(run);

  if (run.status === 'accepted') {
    setState('collecting');
  } else {
    setState('delivering');
  }

  setSheetCollapsed(true);

  // Ao iniciar uma corrida, remove a moto de "idle" (a de corrida vai desenhar por cima).
  stopIdleLocationWatch();
  removeIdleDriverMarker();

  startLocationWatch();
}

async function refreshRuns(){
  if (!isOnline && !currentRun) {
    pendingRun = null;
    pendingOfferExpiryMs = null;
    if (countdownInterval) {
      clearInterval(countdownInterval);
      countdownInterval = null;
    }
    setState('idle');
    return;
  }

  const [available, current] = await Promise.all([api(routes.available), api(routes.current)]);
  if (current.run) {
    pendingRun = null;
    pendingOfferExpiryMs = null;
    if (countdownInterval) {
      clearInterval(countdownInterval);
      countdownInterval = null;
    }
    renderCurrentRun(current.run);
    return;
  }
  const now = Date.now();
  const runs = (Array.isArray(available.runs) ? available.runs : []).filter((run) => {
    const expiryMs = parseOfferExpiryMs(run.offer_expires_at);
    return !expiryMs || expiryMs > now;
  });
  if (runs.length > 0) {
    renderPendingRun(runs[0]);
  } else {
    pendingRun = null;
    pendingOfferExpiryMs = null;
    if (countdownInterval) {
      clearInterval(countdownInterval);
      countdownInterval = null;
    }
    setState('idle');
  }
}

function startLocationWatch(){
  if (!navigator.geolocation || !currentRun || geoWatch) return;
  geoWatch = navigator.geolocation.watchPosition(async (pos) => {
    if (!currentRun) return;
    const payload = {
      latitude: pos.coords.latitude,
      longitude: pos.coords.longitude,
      speed_kmh: pos.coords.speed != null ? Number(pos.coords.speed) * 3.6 : null,
      heading: pos.coords.heading != null ? Math.round(pos.coords.heading) : null,
      accuracy_m: pos.coords.accuracy != null ? Number(pos.coords.accuracy) : null,
    };
    lastLocation = { latitude: payload.latitude, longitude: payload.longitude };
    try {
      const locationRes = await api(withRun(routes.locationTpl, currentRun.id), 'POST', payload);
      lastLocationMetrics = {
        distanceKm: locationRes.distance_km ?? null,
        etaMinutes: locationRes.eta_minutes ?? null,
      };
      if (currentRun) {
        currentRun.distance_km = locationRes.distance_km ?? currentRun.distance_km ?? null;
        currentRun.eta_minutes = locationRes.eta_minutes ?? currentRun.eta_minutes ?? null;
        updateRunMetrics(currentRun);
      }
    } catch (_e) {}
    setMarkerPositions(currentRun);
  }, (err) => {
    if (err && err.code === 1) {
      notifyGeoIssue('denied', 'GPS negado', 'Permita localizacao para enviar sua posicao.', 120000);
      stopLocationWatch();
      return;
    }
    if (err && err.code === 3) {
      return;
    }
    notifyGeoIssue('unavailable', 'Falha de GPS', 'Nao foi possivel obter sua localizacao.');
  }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 12000 });
}

function stopLocationWatch(){ if (geoWatch){ navigator.geolocation.clearWatch(geoWatch); geoWatch = null; } }

function normalizePhoneInput(value){
  const raw = String(value || '').trim();
  if (!raw) return '';
  let digits = raw.replace(/\D/g, '');
  if (digits.startsWith('55') && digits.length >= 12) {
    digits = digits.slice(2);
  }
  if (digits.length === 10) {
    digits = `${digits.slice(0,2)}9${digits.slice(2)}`;
  }
  return digits;
}

async function doLogin(){
  const phoneInput = document.getElementById('loginPhone').value.trim();
  const password = document.getElementById('loginPassword').value;
  const msg = document.getElementById('loginMsg');
  if (!phoneInput) {
    msg.textContent = 'Informe seu telefone para entrar.';
    return;
  }
  if (phoneInput.includes('@')) {
    msg.textContent = 'Use o numero de telefone (com DDD), nao e-mail.';
    return;
  }
  const phone = normalizePhoneInput(phoneInput);
  if (phone.length < 10 || phone.length > 11) {
    msg.textContent = 'Telefone invalido. Informe um numero com DDD.';
    return;
  }
  if (!password) {
    msg.textContent = 'Informe sua senha para entrar.';
    return;
  }
  msg.textContent = 'Entrando...';
  try {
    const body = await api(routes.login, 'POST', { phone, password });
    token = body.token;
    isAuthenticated = true;
    localStorage.setItem(key, token);
    document.getElementById('loginOverlay').style.display = 'none';
    document.getElementById('loginPassword').value = '';
    await bootstrapApp();
  } catch (e) {
    token = '';
    isAuthenticated = false;
    msg.textContent = e.message || 'Falha no login';
  }
}

async function doLogout(){
  try { await api(routes.logout, 'POST', {}); } catch (_e) {}
  localStorage.removeItem(key);
  token = '';
  isAuthenticated = false;
  stopLocationWatch();
  document.getElementById('loginOverlay').style.display = 'flex';
}

async function bootstrapApp(){
  if (bootInProgress) return;
  bootInProgress = true;
  try {
    await Promise.all([loadMe(), loadEarnings(), loadHistory(), refreshRuns()]);
    if (isOnline || currentRun) {
      await ensureGeoPermission();
    }
  } finally {
    bootInProgress = false;
  }
}

document.getElementById('acceptBtn').addEventListener('click', async () => {
  if (!pendingRun) return;
  await api(withRun(routes.acceptTpl, pendingRun.id), 'POST', {});
  await refreshRuns();
});

document.getElementById('declineBtn').addEventListener('click', async () => {
  pendingRun = null;
  setState('idle');
  await refreshRuns();
});

document.getElementById('startRunBtn').addEventListener('click', async () => {
  if (!currentRun) return;
  await api(withRun(routes.startTpl, currentRun.id), 'POST', {});
  await refreshRuns();
});

document.getElementById('completeRunBtn').addEventListener('click', async () => {
  if (!currentRun) return;
  const startedAt = currentRun.started_at ? new Date(currentRun.started_at) : null;
  const acceptedAt = currentRun.accepted_at ? new Date(currentRun.accepted_at) : null;
  const startedReference = startedAt && !Number.isNaN(startedAt.getTime()) ? startedAt : acceptedAt;
  let durationLabel = '--';
  if (startedReference && !Number.isNaN(startedReference.getTime())) {
    const durationMin = Math.max(1, Math.round((Date.now() - startedReference.getTime()) / 60000));
    durationLabel = `${durationMin} min`;
  }

  await api(withRun(routes.completeTpl, currentRun.id), 'POST', {});
  doneSnapshot = {
    order_number: currentRun.order_number,
    customer_name: currentRun.customer_name,
    earning: currentRun.estimated_earning || 0,
    distance: formatDistanceKm(currentRun.distance_km ?? lastLocationMetrics.distanceKm),
    duration: durationLabel,
  };
  document.getElementById('doneSub').textContent = `Pedido #${currentRun.order_number} entregue para ${currentRun.customer_name || 'cliente'} com sucesso.`;
  document.getElementById('doneGain').textContent = money(doneSnapshot.earning);
  document.getElementById('doneDist').textContent = doneSnapshot.distance;
  document.getElementById('doneTime').textContent = doneSnapshot.duration;
  setState('done');
  await Promise.all([loadEarnings(), loadHistory()]);
});

document.getElementById('nextRideBtn').addEventListener('click', async () => {
  setState('idle');
  await refreshRuns();
});

document.getElementById('sheetToggleBtn').addEventListener('click', () => {
  if (!canCollapseSheet()) return;
  setSheetCollapsed(!sheetCollapsed);
});

document.getElementById('onlineToggle').addEventListener('click', async () => {
  const next = !isOnline;
  try {
    if (next) {
      const allowed = await ensureGeoPermission();
      if (!allowed) {
        showNotif('Fique offline por enquanto', 'Sem GPS ativo nao da para rastrear as corridas.');
        return;
      }
    }
    const result = await api(routes.availability, 'PATCH', { is_online: next });
    applyOnlineState(!!result.is_online);
    document.getElementById('statStatus').textContent = isOnline ? (currentRun ? 'Em rota' : 'Livre') : 'Offline';
    if (!isOnline && !currentRun) {
      pendingRun = null;
      setState('idle');
    }
  } catch (e) {
    showNotif('Status não alterado', e.message || 'Não foi possível mudar seu status.');
  }
});

document.getElementById('loginBtn').addEventListener('click', doLogin);
document.getElementById('logoutNav').addEventListener('click', doLogout);

function currentNavigationTarget(){
  if (!currentRun) return null;
  const lat = currentRun.customer_latitude != null ? Number(currentRun.customer_latitude) : null;
  const lng = currentRun.customer_longitude != null ? Number(currentRun.customer_longitude) : null;
  const address = String(currentRun.customer_address || '').trim();
  const hasCoords = Number.isFinite(lat) && Number.isFinite(lng);
  if (!hasCoords && !address) return null;
  return { lat, lng, hasCoords, address };
}

document.getElementById('wazeBtn').addEventListener('click', () => {
  const target = currentNavigationTarget();
  if (!target) {
    showNotif('Destino indisponivel', 'Nao ha endereco valido para navegar.');
    return;
  }

  const url = target.hasCoords
    ? `https://waze.com/ul?ll=${target.lat},${target.lng}&navigate=yes`
    : `https://waze.com/ul?q=${encodeURIComponent(target.address)}&navigate=yes`;
  window.open(url, '_blank');
});

document.getElementById('googleMapsBtn').addEventListener('click', () => {
  const target = currentNavigationTarget();
  if (!target) {
    showNotif('Destino indisponivel', 'Nao ha endereco valido para navegar.');
    return;
  }

  const destination = target.hasCoords
    ? `${target.lat},${target.lng}`
    : target.address;
  const url = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}&travelmode=driving`;
  window.open(url, '_blank');
});

document.getElementById('callBtn').addEventListener('click', () => {
  if (!currentRun) return;
  const digits = String(currentRun.customer_phone || '').replace(/\D/g, '');
  if (!digits) return;
  window.location.href = `tel:${digits}`;
});

document.getElementById('msgBtn').addEventListener('click', () => {
  if (!currentRun) return;
  const txt = encodeURIComponent(`Ola, estou chegando com seu pedido #${currentRun.order_number}.`);
  const digits = String(currentRun.customer_phone || '').replace(/\D/g, '');
  if (!digits) return;
  window.open(`https://wa.me/55${digits}?text=${txt}`, '_blank');
});

document.getElementById('mapRecenterBtn').addEventListener('click', () => {
  setFollowDriver(true);
  if (currentRun) {
    if (liveMapReady) {
      updateLiveMap(currentRun);
    } else {
      setMarkerPositions(currentRun);
    }
  } else {
    manualCamera = { tx: 0, ty: 0, zoom: 1 };
    applyWorldTransform(0, 0, 1);
  }
});

const mapAreaEl = document.querySelector('.map-area');
if (mapAreaEl) {
  mapAreaEl.addEventListener('mousedown', (event) => {
    if (liveMapReady) return;
    if (!(activeStateName === 'collecting' || activeStateName === 'delivering')) return;
    if (event.button !== 0) return;
    isPanningMap = true;
    setFollowDriver(false);
    panStart = { x: event.clientX, y: event.clientY, tx: manualCamera.tx, ty: manualCamera.ty };
  });

  window.addEventListener('mousemove', (event) => {
    if (liveMapReady) return;
    if (!isPanningMap) return;
    const dx = event.clientX - panStart.x;
    const dy = event.clientY - panStart.y;
    manualCamera.tx = panStart.tx + dx;
    manualCamera.ty = panStart.ty + dy;
    applyWorldTransform(manualCamera.tx, manualCamera.ty, manualCamera.zoom);
  });

  window.addEventListener('mouseup', () => {
    isPanningMap = false;
  });

  mapAreaEl.addEventListener('wheel', (event) => {
    if (liveMapReady) return;
    if (!(activeStateName === 'collecting' || activeStateName === 'delivering')) return;
    event.preventDefault();
    setFollowDriver(false);
    const delta = event.deltaY > 0 ? -0.08 : 0.08;
    manualCamera.zoom = Math.max(1, Math.min(2.3, manualCamera.zoom + delta));
    applyWorldTransform(manualCamera.tx, manualCamera.ty, manualCamera.zoom);
  }, { passive: false });

  mapAreaEl.addEventListener('touchstart', (event) => {
    if (liveMapReady) return;
    if (!(activeStateName === 'collecting' || activeStateName === 'delivering')) return;
    if (event.touches.length === 2) {
      const [a, b] = event.touches;
      pinchStartDistance = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
      pinchStartZoom = manualCamera.zoom;
      setFollowDriver(false);
      return;
    }
    if (event.touches.length === 1) {
      const t = event.touches[0];
      isPanningMap = true;
      setFollowDriver(false);
      panStart = { x: t.clientX, y: t.clientY, tx: manualCamera.tx, ty: manualCamera.ty };
    }
  }, { passive: true });

  mapAreaEl.addEventListener('touchmove', (event) => {
    if (liveMapReady) return;
    if (event.touches.length === 2 && pinchStartDistance) {
      const [a, b] = event.touches;
      const currentDistance = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
      const ratio = currentDistance / pinchStartDistance;
      manualCamera.zoom = Math.max(1, Math.min(2.3, pinchStartZoom * ratio));
      applyWorldTransform(manualCamera.tx, manualCamera.ty, manualCamera.zoom);
      return;
    }
    if (!isPanningMap || event.touches.length !== 1) return;
    const t = event.touches[0];
    const dx = t.clientX - panStart.x;
    const dy = t.clientY - panStart.y;
    manualCamera.tx = panStart.tx + dx;
    manualCamera.ty = panStart.ty + dy;
    applyWorldTransform(manualCamera.tx, manualCamera.ty, manualCamera.zoom);
  }, { passive: true });

  mapAreaEl.addEventListener('touchend', () => {
    if (liveMapReady) return;
    isPanningMap = false;
    pinchStartDistance = null;
  });
}

document.getElementById('changePhotoBtn').addEventListener('click', () => {
  if (!isAuthenticated) return;
  const input = document.getElementById('profilePhotoInput');
  if (input) input.click();
});

document.getElementById('profilePhotoInput').addEventListener('change', async (event) => {
  const input = event.target;
  const file = input && input.files ? input.files[0] : null;
  if (!file) return;

  if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
    showNotif('Formato invalido', 'Use JPG, PNG ou WEBP.');
    input.value = '';
    return;
  }

  if (file.size > (4 * 1024 * 1024)) {
    showNotif('Arquivo muito grande', 'A foto deve ter ate 4MB.');
    input.value = '';
    return;
  }

  const formData = new FormData();
  formData.append('photo', file);

  try {
    const body = await apiMultipart(routes.profilePhoto, formData);
    const name = document.getElementById('driverName').textContent || 'Entregador';
    renderProfilePhoto(body.profile_photo_url || '', name);
    showNotif('Foto atualizada', 'Sua foto de perfil foi salva.');
  } catch (e) {
    showNotif('Falha no upload', e.message || 'Nao foi possivel enviar a foto.');
  } finally {
    input.value = '';
  }
});

if ('serviceWorker' in navigator) {
  const enableSw = @json($enableServiceWorker);
  if (enableSw) {
    navigator.serviceWorker.register(@json($swUrl)).catch(() => {});
  } else {
    navigator.serviceWorker.getRegistrations().then((regs) => {
      regs.forEach((reg) => reg.unregister());
    }).catch(() => {});
  }
}

async function initSession(){
  const overlay = document.getElementById('loginOverlay');
  const loginMsg = document.getElementById('loginMsg');
  const savedToken = localStorage.getItem(key);

  if (!savedToken) {
    token = '';
    isAuthenticated = false;
    overlay.style.display = 'flex';
    return;
  }

  token = savedToken;
  isAuthenticated = true;
  overlay.style.display = 'none';

  try {
    await loadMe();
    overlay.style.display = 'none';
    loginMsg.textContent = 'Use as credenciais cadastradas no painel.';
    Promise.all([loadEarnings(), loadHistory(), refreshRuns()]).catch(() => {});
    if (isOnline || currentRun) {
      ensureGeoPermission().catch(() => {});
    }
  } catch (_e) {
    if (!isAuthenticated || !token) {
      return;
    }
    overlay.style.display = 'none';
    showNotif('Conexao instavel', 'Entrou com sessao salva, mas alguns dados nao carregaram agora.');
  }
}

initLiveMap();
initSession();

window.addEventListener('resize', () => {
  updateSheetTogglePosition();
});

setInterval(() => {
  if (!isAuthenticated || !token || document.getElementById('loginOverlay').style.display !== 'none') return;
  Promise.all([loadMe(), loadEarnings(), refreshRuns()]).catch(() => {});
}, 9000);
</script>
</body>
</html>
