<?php
// Bemak Real Estate Agency — Beautiful Landing Homepage
// Place this file at: bemak/index.php (replaces the old redirect)
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bemak Real Estate Agency — Smart Property Management</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ============================================================
   ROOT & RESET
============================================================ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; font-size: 16px; }

:root {
  --night:      #0D0F14;
  --deep:       #141820;
  --panel:      #1C2130;
  --border:     rgba(255,255,255,.07);
  --gold:       #D4A853;
  --gold-glow:  rgba(212,168,83,.15);
  --gold-soft:  rgba(212,168,83,.08);
  --white:      #F5F0E8;
  --muted:      rgba(245,240,232,.45);
  --sage:       #4E8B6F;
  --rust:       #C0512F;
  --ff-display: 'Playfair Display', Georgia, serif;
  --ff-body:    'Outfit', sans-serif;
  --ease:       cubic-bezier(.25,.46,.45,.94);
}

body {
  background: var(--night);
  color: var(--white);
  font-family: var(--ff-body);
  font-weight: 300;
  line-height: 1.65;
  overflow-x: hidden;
}

a { text-decoration: none; color: inherit; }

/* ============================================================
   CUSTOM CURSOR
============================================================ */
.cur-dot, .cur-ring {
  position: fixed;
  border-radius: 50%;
  pointer-events: none;
  z-index: 9999;
  transform: translate(-50%,-50%);
  transition: width .2s var(--ease), height .2s var(--ease);
}
.cur-dot  { width:8px; height:8px; background:var(--gold); transition: left .05s, top .05s, width .2s, height .2s; }
.cur-ring { width:38px; height:38px; border:1.5px solid rgba(212,168,83,.4); transition: left .12s, top .12s, width .25s, height .25s; }

/* ============================================================
   NAVIGATION
============================================================ */
.nav {
  position: fixed; inset: 0 0 auto 0; z-index: 100;
  display: flex; align-items: center; justify-content: space-between;
  padding: 0 56px;
  height: 72px;
  background: rgba(13,15,20,.85);
  backdrop-filter: blur(20px) saturate(1.4);
  border-bottom: 1px solid var(--border);
  animation: slideDown .7s var(--ease) both;
}

@keyframes slideDown { from { opacity:0; transform:translateY(-100%) } to { opacity:1; transform:none } }

.nav-logo {
  display: flex; align-items: center; gap: 12px;
  font-family: var(--ff-display); font-size: 20px; font-weight: 700;
  letter-spacing: .03em;
}
.nav-logo-icon {
  width: 36px; height: 36px; border-radius: 8px;
  background: linear-gradient(135deg, var(--gold) 0%, #B8902A 100%);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; flex-shrink: 0;
  box-shadow: 0 4px 16px rgba(212,168,83,.3);
}

.nav-links {
  display: flex; gap: 32px; list-style: none;
}
.nav-links a {
  font-size: 13px; font-weight: 400;
  letter-spacing: .1em; text-transform: uppercase;
  color: var(--muted); transition: color .25s;
  position: relative; padding-bottom: 4px;
}
.nav-links a::after {
  content: ''; position: absolute; bottom: 0; left: 0;
  width: 0; height: 1px; background: var(--gold);
  transition: width .3s var(--ease);
}
.nav-links a:hover { color: var(--white); }
.nav-links a:hover::after { width: 100%; }

.nav-btn {
  display: flex; align-items: center; gap: 8px;
  background: var(--gold); color: var(--night);
  padding: 10px 28px; border-radius: 4px;
  font-family: var(--ff-body); font-size: 13px; font-weight: 600;
  letter-spacing: .08em; text-transform: uppercase;
  transition: background .25s, transform .2s, box-shadow .25s;
  box-shadow: 0 4px 20px rgba(212,168,83,.25);
}
.nav-btn:hover {
  background: #E6BA6A;
  transform: translateY(-2px);
  box-shadow: 0 8px 28px rgba(212,168,83,.4);
}

/* ============================================================
   HERO
============================================================ */
.hero {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 55% 45%;
  position: relative;
  overflow: hidden;
}

/* Animated background mesh */
.hero-bg {
  position: absolute; inset: 0; z-index: 0;
  background:
    radial-gradient(ellipse 80% 60% at 70% 40%, rgba(212,168,83,.07) 0%, transparent 60%),
    radial-gradient(ellipse 50% 50% at 20% 80%, rgba(78,139,111,.06) 0%, transparent 50%),
    var(--night);
}
.hero-grid {
  position: absolute; inset: 0; z-index: 0;
  background-image:
    linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px);
  background-size: 72px 72px;
  mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, black, transparent);
}

/* LEFT CONTENT */
.hero-left {
  position: relative; z-index: 2;
  display: flex; flex-direction: column; justify-content: center;
  padding: 120px 64px 80px 56px;
}

.hero-eyebrow {
  display: inline-flex; align-items: center; gap: 10px;
  font-size: 11px; font-weight: 500; letter-spacing: .22em; text-transform: uppercase;
  color: var(--gold); margin-bottom: 28px;
  animation: fadeUp .8s .1s var(--ease) both;
}
.hero-eyebrow::before {
  content: ''; width: 36px; height: 1px; background: var(--gold); opacity: .7;
}

.hero-h1 {
  font-family: var(--ff-display);
  font-size: clamp(48px, 5.5vw, 82px);
  font-weight: 400; line-height: 1.08; letter-spacing: -.02em;
  margin-bottom: 28px;
  animation: fadeUp .8s .2s var(--ease) both;
}
.hero-h1 em { font-style: italic; color: var(--gold); font-weight: 400; }

.hero-sub {
  font-size: 16px; font-weight: 300; color: var(--muted);
  max-width: 420px; line-height: 1.75; margin-bottom: 52px;
  animation: fadeUp .8s .3s var(--ease) both;
}

.hero-cta {
  display: flex; align-items: center; gap: 20px; flex-wrap: wrap;
  animation: fadeUp .8s .4s var(--ease) both;
}

.btn-lg {
  display: inline-flex; align-items: center; gap: 10px;
  background: var(--gold); color: var(--night);
  padding: 16px 40px; border-radius: 4px;
  font-size: 14px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase;
  box-shadow: 0 6px 28px rgba(212,168,83,.3);
  transition: all .25s var(--ease);
}
.btn-lg:hover { background: #E6BA6A; transform: translateY(-3px); box-shadow: 0 12px 36px rgba(212,168,83,.45); }
.btn-lg .arrow { font-size: 18px; transition: transform .25s; }
.btn-lg:hover .arrow { transform: translateX(4px); }

.btn-ghost-lg {
  display: inline-flex; align-items: center; gap: 10px;
  color: var(--muted); font-size: 14px; font-weight: 400;
  letter-spacing: .06em; transition: color .25s;
}
.btn-ghost-lg:hover { color: var(--white); }
.btn-ghost-lg .play {
  width: 44px; height: 44px; border-radius: 50%;
  border: 1px solid rgba(255,255,255,.15);
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; transition: border-color .25s, background .25s;
}
.btn-ghost-lg:hover .play { border-color: var(--gold); background: rgba(212,168,83,.1); }

/* HERO STATS BAR */
.hero-stats {
  display: flex; gap: 0; margin-top: 64px;
  border-top: 1px solid var(--border);
  padding-top: 40px;
  animation: fadeUp .8s .55s var(--ease) both;
}
.hstat {
  flex: 1; padding-right: 32px; margin-right: 32px;
  border-right: 1px solid var(--border);
}
.hstat:last-child { border-right: none; padding-right: 0; margin-right: 0; }
.hstat-num {
  font-family: var(--ff-display); font-size: 40px; font-weight: 600;
  color: var(--white); line-height: 1; margin-bottom: 6px;
}
.hstat-num span { font-size: 22px; color: var(--gold); }
.hstat-lbl { font-size: 11px; color: var(--muted); letter-spacing: .12em; text-transform: uppercase; }

/* RIGHT VISUAL */
.hero-right {
  position: relative; z-index: 2;
  display: flex; align-items: center; justify-content: center;
  padding: 100px 40px 80px 20px;
}

.hero-visual-wrap {
  position: relative; width: 100%; max-width: 420px;
}

/* Main dashboard mockup card */
.dash-card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  animation: fadeUp .9s .3s var(--ease) both;
  box-shadow: 0 32px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(255,255,255,.04);
}
.dash-header {
  display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;
}
.dash-title { font-family: var(--ff-display); font-size: 15px; font-weight: 600; }
.dash-date { font-size: 11px; color: var(--muted); }

/* Mini stat row */
.dash-stats { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 20px; }
.dstat {
  background: rgba(255,255,255,.04);
  border: 1px solid var(--border);
  border-radius: 10px; padding: 14px 12px;
}
.dstat-icon { font-size: 18px; margin-bottom: 8px; }
.dstat-val { font-family: var(--ff-display); font-size: 22px; font-weight: 600; line-height: 1; }
.dstat-lbl { font-size: 10px; color: var(--muted); margin-top: 3px; }

/* Mini chart */
.dash-chart-label {
  font-size: 11px; color: var(--muted); letter-spacing: .1em; text-transform: uppercase; margin-bottom: 12px;
}
.chart-bars {
  display: flex; align-items: flex-end; gap: 6px; height: 80px;
}
.cb {
  flex: 1; border-radius: 4px 4px 0 0;
  background: rgba(212,168,83,.2);
  position: relative; overflow: hidden;
  animation: growUp .8s var(--ease) both;
}
.cb::after {
  content: ''; position: absolute; bottom: 0; left: 0; right: 0;
  background: linear-gradient(180deg, var(--gold) 0%, #B8902A 100%);
  border-radius: 4px 4px 0 0;
  animation: fillUp 1.2s .6s var(--ease) both;
}
.cb:nth-child(1) { height: 35%; animation-delay: .1s; } .cb:nth-child(1)::after { animation-delay: .7s; }
.cb:nth-child(2) { height: 55%; animation-delay: .15s;} .cb:nth-child(2)::after { animation-delay: .75s; }
.cb:nth-child(3) { height: 40%; animation-delay: .2s; } .cb:nth-child(3)::after { animation-delay: .8s; }
.cb:nth-child(4) { height: 70%; animation-delay: .25s;} .cb:nth-child(4)::after { animation-delay: .85s; }
.cb:nth-child(5) { height: 50%; animation-delay: .3s; } .cb:nth-child(5)::after { animation-delay: .9s; }
.cb:nth-child(6) { height: 85%; animation-delay: .35s;} .cb:nth-child(6)::after { animation-delay: .95s; }
.cb:nth-child(7) { height: 65%; animation-delay: .4s; } .cb:nth-child(7)::after { animation-delay: 1s; }
@keyframes growUp  { from { transform:scaleY(0); transform-origin:bottom } to { transform:scaleY(1) } }
@keyframes fillUp  { from { height: 0 } to { height: 100% } }

.chart-bottom {
  display: flex; justify-content: space-between; margin-top: 8px;
  font-size: 10px; color: var(--muted);
}

/* Floating mini-cards */
.float-pill {
  position: absolute;
  background: var(--deep);
  border: 1px solid var(--border);
  border-radius: 12px; padding: 12px 16px;
  backdrop-filter: blur(16px);
  box-shadow: 0 16px 40px rgba(0,0,0,.5);
  animation: float1 6s ease-in-out infinite;
}
.float-pill.fp-tl { top: -24px; left: -32px; animation-name: float2; animation-delay: 0s; }
.float-pill.fp-br { bottom: -20px; right: -28px; animation-delay: 1.8s; }
.float-pill.fp-mr { top: 40%; right: -44px; transform: translateY(-50%); animation-delay: 1s; }

@keyframes float1 { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
@keyframes float2 { 0%,100%{transform:translateY(0)} 50%{transform:translateY(8px)} }

.pill-icon { font-size: 20px; margin-bottom: 4px; }
.pill-val { font-family: var(--ff-display); font-size: 18px; font-weight: 600; }
.pill-lbl { font-size: 10px; color: var(--muted); margin-top: 2px; }
.pill-dot {
  display: inline-block; width:7px; height:7px; border-radius:50%;
  background: var(--sage); margin-right: 5px;
  animation: blink 2s ease-in-out infinite;
}
@keyframes blink { 0%,100%{opacity:1}50%{opacity:.3} }

/* ============================================================
   MARQUEE STRIP
============================================================ */
.strip {
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  background: var(--deep); overflow: hidden; padding: 13px 0;
}
.strip-inner {
  display: flex; gap: 64px; white-space: nowrap;
  animation: marquee 30s linear infinite;
}
.strip-item {
  display: flex; align-items: center; gap: 10px; flex-shrink: 0;
  font-size: 12px; letter-spacing: .12em; text-transform: uppercase; color: var(--muted);
}
.strip-item strong { color: var(--gold); font-weight: 500; }
.strip-sep { color: var(--gold); opacity: .25; font-size: 16px; }
@keyframes marquee { from { transform: translateX(0) } to { transform: translateX(-50%) } }

/* ============================================================
   SECTION SHARED
============================================================ */
.section { padding: 110px 56px; }
.section-inner { max-width: 1200px; margin: 0 auto; }

.s-eyebrow {
  display: flex; align-items: center; gap: 10px;
  font-size: 11px; font-weight: 500; letter-spacing: .22em; text-transform: uppercase;
  color: var(--gold); margin-bottom: 18px;
}
.s-eyebrow::before { content:''; width:28px; height:1px; background:var(--gold); }
.s-title {
  font-family: var(--ff-display);
  font-size: clamp(34px, 3.5vw, 52px); font-weight: 400; line-height: 1.12;
}
.s-title em { font-style: italic; color: var(--gold); }

/* ============================================================
   MODULES SECTION
============================================================ */
.modules-section { background: var(--deep); }
.modules-grid {
  display: grid; grid-template-columns: repeat(3, 1fr); gap: 2px;
  margin-top: 64px;
}
.mod-card {
  background: var(--panel);
  border: 1px solid var(--border);
  padding: 44px 36px;
  transition: all .3s var(--ease);
  position: relative; overflow: hidden;
  cursor: default;
}
.mod-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
  background: linear-gradient(90deg, var(--gold), transparent);
  transform: scaleX(0); transform-origin: left;
  transition: transform .4s var(--ease);
}
.mod-card:hover { background: rgba(212,168,83,.04); transform: translateY(-6px); border-color: rgba(212,168,83,.2); }
.mod-card:hover::before { transform: scaleX(1); }
.mod-num {
  position: absolute; top: 20px; right: 24px;
  font-family: var(--ff-display); font-size: 56px; font-weight: 700;
  color: rgba(212,168,83,.05); line-height: 1;
}
.mod-icon {
  width: 54px; height: 54px; border-radius: 12px;
  background: rgba(212,168,83,.06); border: 1px solid rgba(212,168,83,.15);
  display: flex; align-items: center; justify-content: center; font-size: 22px;
  margin-bottom: 24px; transition: all .3s;
}
.mod-card:hover .mod-icon { background: rgba(212,168,83,.12); border-color: rgba(212,168,83,.35); }
.mod-title {
  font-family: var(--ff-display); font-size: 22px; font-weight: 600;
  color: var(--white); margin-bottom: 12px;
}
.mod-desc { font-size: 13.5px; color: var(--muted); line-height: 1.7; }
.mod-link {
  display: inline-flex; align-items: center; gap: 6px; margin-top: 20px;
  font-size: 12px; letter-spacing: .1em; text-transform: uppercase;
  color: var(--gold); opacity: 0; transform: translateY(6px);
  transition: opacity .3s, transform .3s;
}
.mod-card:hover .mod-link { opacity: 1; transform: none; }

/* ============================================================
   ROLES SECTION
============================================================ */
.roles-section { background: var(--night); }
.roles-wrap {
  display: grid; grid-template-columns: 1fr 1fr;
  gap: 72px; align-items: center; margin-top: 64px;
}
.roles-list { display: flex; flex-direction: column; gap: 4px; }
.role-row {
  display: flex; align-items: center; gap: 20px;
  padding: 20px 24px; border-radius: 10px;
  border: 1px solid transparent;
  cursor: default; transition: all .3s var(--ease);
  position: relative;
}
.role-row:hover { background: rgba(212,168,83,.05); border-color: rgba(212,168,83,.15); }
.role-row.active { background: rgba(212,168,83,.07); border-color: rgba(212,168,83,.25); }
.role-em { font-size: 26px; flex-shrink: 0; }
.role-name {
  font-family: var(--ff-display); font-size: 18px; font-weight: 600;
  color: var(--white); margin-bottom: 3px;
}
.role-tag {
  display: inline-block; font-size: 10px; letter-spacing: .12em;
  text-transform: uppercase; color: var(--gold);
  background: rgba(212,168,83,.1); border: 1px solid rgba(212,168,83,.2);
  border-radius: 20px; padding: 2px 10px; margin-top: 2px;
}
.role-desc-text { font-size: 13px; color: var(--muted); line-height: 1.6; }
.role-arrow {
  margin-left: auto; font-size: 18px; color: var(--gold);
  opacity: 0; transform: translateX(-6px);
  transition: opacity .25s, transform .25s;
}
.role-row:hover .role-arrow, .role-row.active .role-arrow { opacity: 1; transform: none; }

/* Roles right visual */
.roles-visual {
  display: flex; flex-direction: column; gap: 16px;
}
.rv-card {
  background: var(--panel); border: 1px solid var(--border);
  border-radius: 12px; padding: 24px;
}
.rv-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.rv-title { font-family: var(--ff-display); font-size: 15px; }
.rv-badge {
  font-size: 10px; font-weight: 500; letter-spacing: .1em; text-transform: uppercase;
  padding: 3px 10px; border-radius: 20px;
}
.rv-badge.green { background: rgba(78,139,111,.15); color: var(--sage); border: 1px solid rgba(78,139,111,.3); }
.rv-badge.amber { background: rgba(212,168,83,.12); color: var(--gold); border: 1px solid rgba(212,168,83,.3); }
.progress-bar { height: 5px; background: rgba(255,255,255,.06); border-radius: 3px; overflow: hidden; margin-bottom: 8px; }
.progress-fill { height: 100%; border-radius: 3px; background: linear-gradient(90deg, var(--gold), #B8902A); animation: fillBar 1.5s var(--ease) both; }
@keyframes fillBar { from { width: 0 } }
.rv-lbl { font-size: 11px; color: var(--muted); }
.rv-access-row { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
.access-chip {
  font-size: 10px; padding: 4px 10px; border-radius: 4px;
  background: rgba(255,255,255,.04); border: 1px solid var(--border);
  color: var(--muted);
}
.access-chip.on { background: rgba(212,168,83,.1); border-color: rgba(212,168,83,.25); color: var(--gold); }

/* ============================================================
   PROCESS SECTION
============================================================ */
.process-section { background: var(--deep); }
.process-grid {
  display: grid; grid-template-columns: repeat(5, 1fr);
  gap: 0; margin-top: 72px; position: relative;
}
.process-grid::before {
  content: ''; position: absolute;
  top: 40px; left: 40px; right: 40px; height: 1px;
  background: linear-gradient(90deg, transparent, rgba(212,168,83,.3) 20%, rgba(212,168,83,.3) 80%, transparent);
  z-index: 0;
}
.proc-step { padding: 0 24px; position: relative; z-index: 1; }
.proc-num {
  width: 80px; height: 80px; border-radius: 50%;
  background: var(--deep);
  border: 1px solid rgba(212,168,83,.3);
  display: flex; align-items: center; justify-content: center;
  font-family: var(--ff-display); font-size: 26px; font-weight: 600;
  color: var(--gold); margin-bottom: 24px;
  transition: all .3s; position: relative;
}
.proc-step:hover .proc-num { background: rgba(212,168,83,.1); border-color: var(--gold); transform: scale(1.08); }
.proc-num::after {
  content: attr(data-icon);
  position: absolute; top: -8px; right: -8px;
  font-size: 18px; line-height: 1;
}
.proc-title {
  font-family: var(--ff-display); font-size: 17px; font-weight: 600;
  color: var(--white); margin-bottom: 10px;
}
.proc-text { font-size: 12.5px; color: var(--muted); line-height: 1.7; }

/* ============================================================
   CREDENTIALS SECTION
============================================================ */
.creds-section { background: var(--night); }
.creds-wrap {
  display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: start;
}
.creds-table-wrap {
  background: var(--panel);
  border: 1px solid var(--border); border-radius: 14px; overflow: hidden;
  box-shadow: 0 24px 60px rgba(0,0,0,.4);
}
.creds-table-head {
  background: rgba(212,168,83,.08); border-bottom: 1px solid var(--border);
  padding: 14px 24px;
  font-size: 11px; letter-spacing: .16em; text-transform: uppercase; color: var(--gold);
  display: flex; align-items: center; gap: 8px;
}
table.creds { width: 100%; border-collapse: collapse; }
table.creds th {
  padding: 12px 20px; font-size: 10px; font-weight: 500;
  letter-spacing: .14em; text-transform: uppercase; color: var(--muted);
  border-bottom: 1px solid var(--border); text-align: left;
}
table.creds td { padding: 14px 20px; border-bottom: 1px solid rgba(255,255,255,.04); }
table.creds tr:last-child td { border-bottom: none; }
table.creds tr:hover td { background: rgba(212,168,83,.03); }
.cred-user { font-family: monospace; font-size: 13px; color: var(--gold); }
.cred-pass { font-family: monospace; font-size: 13px; color: var(--muted); }
.cred-role { font-size: 12px; color: var(--white); }
.cred-badge {
  display: inline-block; font-size: 10px; padding: 2px 8px; border-radius: 20px;
  margin-left: 6px;
}
.cred-badge.admin { background: rgba(192,81,47,.15); color: var(--rust); border: 1px solid rgba(192,81,47,.3); }
.cred-badge.finance { background: rgba(212,168,83,.1); color: var(--gold); border: 1px solid rgba(212,168,83,.25); }
.cred-badge.super { background: rgba(78,139,111,.1); color: var(--sage); border: 1px solid rgba(78,139,111,.25); }
.cred-badge.def { background: rgba(255,255,255,.05); color: var(--muted); border: 1px solid var(--border); }

.creds-info { padding-top: 12px; }
.creds-info .s-title { margin-bottom: 20px; }
.creds-info p { font-size: 15px; color: var(--muted); line-height: 1.75; margin-bottom: 28px; }
.creds-steps { display: flex; flex-direction: column; gap: 16px; margin-top: 32px; }
.cred-step {
  display: flex; align-items: flex-start; gap: 16px;
  padding: 16px 20px; border-radius: 10px;
  background: rgba(255,255,255,.02); border: 1px solid var(--border);
}
.cred-step-num {
  width: 28px; height: 28px; border-radius: 50%;
  background: rgba(212,168,83,.1); border: 1px solid rgba(212,168,83,.3);
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 600; color: var(--gold); flex-shrink: 0;
}
.cred-step-text { font-size: 13px; color: var(--muted); line-height: 1.6; }
.cred-step-text strong { color: var(--white); font-weight: 500; }
code {
  font-family: monospace; font-size: 12px; color: var(--gold);
  background: rgba(212,168,83,.08); border: 1px solid rgba(212,168,83,.15);
  border-radius: 4px; padding: 1px 6px;
}

/* ============================================================
   CTA BANNER
============================================================ */
.cta-section {
  background: var(--deep); text-align: center; padding: 120px 56px;
  position: relative; overflow: hidden;
}
.cta-section::before {
  content: ''; position: absolute; inset: 0;
  background:
    radial-gradient(ellipse 60% 60% at 50% 0%, rgba(212,168,83,.1) 0%, transparent 60%),
    radial-gradient(ellipse 40% 40% at 50% 100%, rgba(78,139,111,.06) 0%, transparent 55%);
}
.cta-section > * { position: relative; z-index: 1; }
.cta-title {
  font-family: var(--ff-display);
  font-size: clamp(40px, 5vw, 68px); font-weight: 400; line-height: 1.1;
  margin-bottom: 20px;
}
.cta-title em { font-style: italic; color: var(--gold); }
.cta-sub { font-size: 16px; color: var(--muted); max-width: 500px; margin: 0 auto 48px; }
.cta-btns { display: flex; gap: 16px; justify-content: center; }

/* ============================================================
   FOOTER
============================================================ */
footer {
  background: var(--night);
  border-top: 1px solid var(--border);
  padding: 64px 56px 36px;
}
.footer-top {
  display: grid; grid-template-columns: 1.6fr 1fr 1fr 1fr; gap: 56px; margin-bottom: 56px;
}
.footer-brand { font-family: var(--ff-display); font-size: 24px; font-weight: 700; margin-bottom: 14px; }
.footer-brand-desc { font-size: 13px; color: var(--muted); line-height: 1.7; max-width: 240px; }
.footer-col-title {
  font-size: 10px; letter-spacing: .2em; text-transform: uppercase;
  color: var(--gold); margin-bottom: 20px; font-weight: 500;
}
.footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 11px; }
.footer-col li a {
  font-size: 13px; color: var(--muted); transition: color .2s;
  display: flex; align-items: center; gap: 6px;
}
.footer-col li a:hover { color: var(--white); }
.footer-col li a::before { content:'›'; color: var(--gold); font-size: 14px; opacity: 0; transition: opacity .2s; }
.footer-col li a:hover::before { opacity: 1; }
.footer-bottom {
  border-top: 1px solid var(--border); padding-top: 28px;
  display: flex; justify-content: space-between; align-items: center;
}
.footer-copy { font-size: 12px; color: rgba(245,240,232,.25); }
.footer-candidate { font-family: var(--ff-display); font-style: italic; font-size: 13px; color: rgba(212,168,83,.6); }

/* ============================================================
   ANIMATIONS & REVEALS
============================================================ */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(28px); }
  to   { opacity: 1; transform: none; }
}
.reveal {
  opacity: 0; transform: translateY(32px);
  transition: opacity .7s var(--ease), transform .7s var(--ease);
}
.reveal.in { opacity: 1; transform: none; }

/* ============================================================
   RESPONSIVE
============================================================ */
@media (max-width: 960px) {
  .nav { padding: 0 24px; }
  .nav-links { display: none; }
  .hero { grid-template-columns: 1fr; }
  .hero-right { display: none; }
  .hero-left { padding: 120px 24px 72px; }
  .section { padding: 72px 24px; }
  .modules-grid { grid-template-columns: 1fr 1fr; }
  .process-grid { grid-template-columns: 1fr 1fr; }
  .process-grid::before { display: none; }
  .roles-wrap, .creds-wrap, .footer-top { grid-template-columns: 1fr; }
  .roles-visual { display: none; }
  footer { padding: 48px 24px 28px; }
}
</style>
</head>
<body>

<!-- CURSOR -->
<div class="cur-dot" id="curDot"></div>
<div class="cur-ring" id="curRing"></div>

<!-- ============================================================
     NAVIGATION
============================================================ -->
<nav class="nav">
  <div class="nav-logo">
    <div class="nav-logo-icon">🏢</div>
    Bemak
  </div>
  <ul class="nav-links">
    <li><a href="#modules">Modules</a></li>
    <li><a href="#roles">Roles</a></li>
    <li><a href="#setup">Setup</a></li>
    <li><a href="#access">Login</a></li>
  </ul>
  <a href="login.php" class="nav-btn">
    🔑 Sign In
  </a>
</nav>

<!-- ============================================================
     HERO
============================================================ -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>

  <!-- LEFT -->
  <div class="hero-left">
    <div class="hero-eyebrow">Bemak Real Estate Agency</div>

    <h1 class="hero-h1">
      Manage Every<br>
      Property <em>Smarter.</em>
    </h1>

    <p class="hero-sub">
      A complete, offline-ready agency management system — properties, tenants, payments, maintenance, and reports — all unified in one elegant platform.
    </p>

    <div class="hero-cta">
      <a href="login.php" class="btn-lg">
        Access Dashboard <span class="arrow">→</span>
      </a>
      <a href="#modules" class="btn-ghost-lg">
        <div class="play">▷</div>
        Explore Features
      </a>
    </div>

    <div class="hero-stats">
      <div class="hstat">
        <div class="hstat-num">5<span>+</span></div>
        <div class="hstat-lbl">User Roles</div>
      </div>
      <div class="hstat">
        <div class="hstat-num">8</div>
        <div class="hstat-lbl">Core Modules</div>
      </div>
      <div class="hstat">
        <div class="hstat-num">100<span>%</span></div>
        <div class="hstat-lbl">Offline</div>
      </div>
      <div class="hstat">
        <div class="hstat-num">0</div>
        <div class="hstat-lbl">Subscriptions</div>
      </div>
    </div>
  </div>

  <!-- RIGHT visual mockup -->
  <div class="hero-right">
    <div class="hero-visual-wrap">

      <!-- Floating pill top-left -->
      <div class="float-pill fp-tl">
        <div class="pill-icon">🏠</div>
        <div class="pill-val">24</div>
        <div class="pill-lbl">Active Properties</div>
      </div>

      <!-- Main dashboard card -->
      <div class="dash-card">
        <div class="dash-header">
          <div class="dash-title">📊 Revenue Overview</div>
          <div class="dash-date"><?php echo date('M Y'); ?></div>
        </div>
        <div class="dash-stats">
          <div class="dstat">
            <div class="dstat-icon">💰</div>
            <div class="dstat-val">84K</div>
            <div class="dstat-lbl">This Month</div>
          </div>
          <div class="dstat">
            <div class="dstat-icon">👥</div>
            <div class="dstat-val">18</div>
            <div class="dstat-lbl">Tenants</div>
          </div>
          <div class="dstat">
            <div class="dstat-icon">🔧</div>
            <div class="dstat-val">3</div>
            <div class="dstat-lbl">Pending</div>
          </div>
        </div>
        <div class="dash-chart-label">Monthly Rent Collection</div>
        <div class="chart-bars">
          <div class="cb"></div><div class="cb"></div><div class="cb"></div>
          <div class="cb"></div><div class="cb"></div><div class="cb"></div><div class="cb"></div>
        </div>
        <div class="chart-bottom">
          <span>Aug</span><span>Sep</span><span>Oct</span>
          <span>Nov</span><span>Dec</span><span>Jan</span><span>Feb</span>
        </div>
      </div>

      <!-- Floating pill right -->
      <div class="float-pill fp-mr">
        <div class="pill-icon">✅</div>
        <div class="pill-val">87%</div>
        <div class="pill-lbl">Occupancy</div>
      </div>

      <!-- Floating pill bottom-right -->
      <div class="float-pill fp-br">
        <div class="pill-lbl"><span class="pill-dot"></span>System Online</div>
        <div class="pill-val" style="font-size:14px;margin-top:4px;color:var(--gold)">Fully Local</div>
      </div>

    </div>
  </div>
</section>

<!-- MARQUEE STRIP -->
<div class="strip">
  <div class="strip-inner">
    <div class="strip-item">🏠 <strong>Property Management</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">💰 <strong>Rent Payments</strong> — Mpesa · Bank · Cash <span class="strip-sep">✦</span></div>
    <div class="strip-item">👥 <strong>Tenant Portal</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">📊 <strong>Revenue Analytics</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">🔧 <strong>Maintenance Tracking</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">❓ <strong>Inquiries Management</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">🔒 <strong>Role-Based Access Control</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">🖨️ <strong>Print-Ready Receipts</strong> <span class="strip-sep">✦</span></div>
    <!-- duplicate for seamless loop -->
    <div class="strip-item">🏠 <strong>Property Management</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">💰 <strong>Rent Payments</strong> — Mpesa · Bank · Cash <span class="strip-sep">✦</span></div>
    <div class="strip-item">👥 <strong>Tenant Portal</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">📊 <strong>Revenue Analytics</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">🔧 <strong>Maintenance Tracking</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">❓ <strong>Inquiries Management</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">🔒 <strong>Role-Based Access Control</strong> <span class="strip-sep">✦</span></div>
    <div class="strip-item">🖨️ <strong>Print-Ready Receipts</strong> <span class="strip-sep">✦</span></div>
  </div>
</div>

<!-- ============================================================
     MODULES
============================================================ -->
<section id="modules" class="section modules-section">
  <div class="section-inner">
    <div class="reveal">
      <div class="s-eyebrow">Core Modules</div>
      <h2 class="s-title">Everything Your Agency <em>Needs</em></h2>
    </div>
    <div class="modules-grid">

      <div class="mod-card reveal">
        <div class="mod-num">01</div>
        <div class="mod-icon">🏠</div>
        <div class="mod-title">Property Management</div>
        <div class="mod-desc">Register, track, and update property status in real-time — Occupied, Available, or Under Maintenance. Assign to owners with ease.</div>
        <a href="login.php" class="mod-link">Manage Properties →</a>
      </div>

      <div class="mod-card reveal">
        <div class="mod-num">02</div>
        <div class="mod-icon">🏘️</div>
        <div class="mod-title">Tenant Management</div>
        <div class="mod-desc">Full tenant lifecycle: registration, property assignment, move-in date, active tracking, and smooth checkout with complete history.</div>
        <a href="login.php" class="mod-link">Manage Tenants →</a>
      </div>

      <div class="mod-card reveal">
        <div class="mod-num">03</div>
        <div class="mod-icon">💰</div>
        <div class="mod-title">Rent Payments</div>
        <div class="mod-desc">Record payments via Cash, Mpesa, Bank Transfer, or Cheque. Approval workflow, instant receipt printing, and full payment history.</div>
        <a href="login.php" class="mod-link">View Payments →</a>
      </div>

      <div class="mod-card reveal">
        <div class="mod-num">04</div>
        <div class="mod-icon">🔧</div>
        <div class="mod-title">Maintenance Requests</div>
        <div class="mod-desc">Tenants log issues, staff track progress from Pending → In Progress → Resolved. Full audit trail on every request.</div>
        <a href="login.php" class="mod-link">Track Maintenance →</a>
      </div>

      <div class="mod-card reveal">
        <div class="mod-num">05</div>
        <div class="mod-icon">📈</div>
        <div class="mod-title">Reports & Analytics</div>
        <div class="mod-desc">Generate Revenue, Occupancy, Tenant, Maintenance, and Payment reports — all printable and formatted for management review.</div>
        <a href="login.php" class="mod-link">View Reports →</a>
      </div>

      <div class="mod-card reveal">
        <div class="mod-num">06</div>
        <div class="mod-icon">❓</div>
        <div class="mod-title">Customer Inquiries</div>
        <div class="mod-desc">Capture and resolve customer inquiries with structured status tracking. Never miss a potential tenant's message again.</div>
        <a href="login.php" class="mod-link">View Inquiries →</a>
      </div>

    </div>
  </div>
</section>

<!-- ============================================================
     ROLES
============================================================ -->
<section id="roles" class="section roles-section">
  <div class="section-inner">
    <div class="reveal">
      <div class="s-eyebrow">Who Uses Bemak</div>
      <h2 class="s-title">Five Roles, One <em>Unified</em> System</h2>
    </div>

    <div class="roles-wrap">
      <!-- Left: role list -->
      <div class="roles-list reveal">
        <div class="role-row active">
          <div class="role-em">⚙️</div>
          <div>
            <div class="role-name">Administrator</div>
            <div class="role-tag">Full Access</div>
            <div class="role-desc-text">Full system control — users, roles, settings, and all data.</div>
          </div>
          <div class="role-arrow">›</div>
        </div>

        <div class="role-row">
          <div class="role-em">📝</div>
          <div>
            <div class="role-name">Clerk</div>
            <div class="role-tag">Operations</div>
            <div class="role-desc-text">Register properties, owners, tenants, and handle inquiries.</div>
          </div>
          <div class="role-arrow">›</div>
        </div>

        <div class="role-row">
          <div class="role-em">💵</div>
          <div>
            <div class="role-name">Finance Officer</div>
            <div class="role-tag">Finance</div>
            <div class="role-desc-text">Record & approve rent payments, generate revenue reports.</div>
          </div>
          <div class="role-arrow">›</div>
        </div>

        <div class="role-row">
          <div class="role-em">👁️</div>
          <div>
            <div class="role-name">Supervisor</div>
            <div class="role-tag">Oversight</div>
            <div class="role-desc-text">Read & review across all modules without editing rights.</div>
          </div>
          <div class="role-arrow">›</div>
        </div>

        <div class="role-row">
          <div class="role-em">🏡</div>
          <div>
            <div class="role-name">Tenant</div>
            <div class="role-tag">Self-Service</div>
            <div class="role-desc-text">View property info, payment history, and log maintenance.</div>
          </div>
          <div class="role-arrow">›</div>
        </div>
      </div>

      <!-- Right: visual cards -->
      <div class="roles-visual reveal">
        <div class="rv-card">
          <div class="rv-row">
            <div class="rv-title">📊 Dashboard Access</div>
            <div class="rv-badge green">Live</div>
          </div>
          <div class="progress-bar"><div class="progress-fill" style="width:96%"></div></div>
          <div class="rv-lbl">Admin — Full dashboard</div>
        </div>

        <div class="rv-card">
          <div class="rv-row">
            <div class="rv-title">💰 Revenue This Month</div>
            <div class="rv-badge amber">Pending: 4</div>
          </div>
          <div class="progress-bar"><div class="progress-fill" style="width:72%;animation-delay:.3s"></div></div>
          <div class="rv-lbl">KSh 84,500 collected of KSh 118,000</div>
        </div>

        <div class="rv-card">
          <div class="rv-row">
            <div class="rv-title">🔒 Module Permissions</div>
          </div>
          <div class="rv-access-row">
            <span class="access-chip on">Properties</span>
            <span class="access-chip on">Tenants</span>
            <span class="access-chip on">Payments</span>
            <span class="access-chip on">Reports</span>
            <span class="access-chip on">Maintenance</span>
            <span class="access-chip on">Inquiries</span>
            <span class="access-chip on">Users</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SETUP STEPS
============================================================ -->
<section id="setup" class="section process-section">
  <div class="section-inner">
    <div class="reveal">
      <div class="s-eyebrow">Getting Started</div>
      <h2 class="s-title">Running in <em>Five Steps</em></h2>
    </div>

    <div class="process-grid">
      <div class="proc-step reveal" style="transition-delay:.05s">
        <div class="proc-num" data-icon="💻">1</div>
        <div class="proc-title">Install XAMPP</div>
        <div class="proc-text">Download XAMPP or WAMP. Start <strong style="color:var(--white)">Apache</strong> and <strong style="color:var(--white)">MySQL</strong> from the control panel.</div>
      </div>

      <div class="proc-step reveal" style="transition-delay:.12s">
        <div class="proc-num" data-icon="📂">2</div>
        <div class="proc-title">Copy Files</div>
        <div class="proc-text">Place the <code>bemak/</code> folder into your <code>htdocs</code> directory for instant local access.</div>
      </div>

      <div class="proc-step reveal" style="transition-delay:.19s">
        <div class="proc-num" data-icon="🗄️">3</div>
        <div class="proc-title">Import Database</div>
        <div class="proc-text">Open phpMyAdmin and import <code>database.sql</code>. All tables and sample data are created automatically.</div>
      </div>

      <div class="proc-step reveal" style="transition-delay:.26s">
        <div class="proc-num" data-icon="🔑">4</div>
        <div class="proc-title">Set Passwords</div>
        <div class="proc-text">Visit <code>setup_passwords.php</code> once to set all passwords to <code>admin123</code>. Then delete that file.</div>
      </div>

      <div class="proc-step reveal" style="transition-delay:.33s">
        <div class="proc-num" data-icon="🚀">5</div>
        <div class="proc-title">Login & Go</div>
        <div class="proc-text">Navigate to <code>login.php</code>. Your full dashboard with live sample data is ready to explore.</div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     CREDENTIALS
============================================================ -->
<section id="access" class="section creds-section">
  <div class="section-inner">
    <div class="creds-wrap">

      <!-- Table -->
      <div class="reveal">
        <div class="creds-table-wrap">
          <div class="creds-table-head">🔑 &nbsp;Default Login Credentials</div>
          <table class="creds">
            <thead>
              <tr>
                <th>Username</th>
                <th>Password</th>
                <th>Role</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><span class="cred-user">admin</span></td>
                <td><span class="cred-pass">admin123</span></td>
                <td><span class="cred-role">Administrator</span> <span class="cred-badge admin">Admin</span></td>
              </tr>
              <tr>
                <td><span class="cred-user">clerk1</span></td>
                <td><span class="cred-pass">admin123</span></td>
                <td><span class="cred-role">Clerk</span> <span class="cred-badge def">Ops</span></td>
              </tr>
              <tr>
                <td><span class="cred-user">finance1</span></td>
                <td><span class="cred-pass">admin123</span></td>
                <td><span class="cred-role">Finance Officer</span> <span class="cred-badge finance">Finance</span></td>
              </tr>
              <tr>
                <td><span class="cred-user">super1</span></td>
                <td><span class="cred-pass">admin123</span></td>
                <td><span class="cred-role">Supervisor</span> <span class="cred-badge super">Super</span></td>
              </tr>
              <tr>
                <td><span class="cred-user">tenant1</span></td>
                <td><span class="cred-pass">admin123</span></td>
                <td><span class="cred-role">Tenant</span> <span class="cred-badge def">Self</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Info -->
      <div class="creds-info reveal">
        <div class="s-eyebrow">Quick Access</div>
        <h2 class="s-title" style="font-size:38px">Ready to <em>Sign In?</em></h2>
        <p>Use any credential from the table to explore the full system. Each role unlocks a different view of the platform.</p>

        <div class="creds-steps">
          <div class="cred-step">
            <div class="cred-step-num">1</div>
            <div class="cred-step-text">Run <code>setup_passwords.php</code> first if this is a fresh installation.</div>
          </div>
          <div class="cred-step">
            <div class="cred-step-num">2</div>
            <div class="cred-step-text">Choose a role, enter the username &amp; password <code>admin123</code>.</div>
          </div>
          <div class="cred-step">
            <div class="cred-step-num">3</div>
            <div class="cred-step-text"><strong>Change default passwords</strong> after first login for security.</div>
          </div>
        </div>

        <a href="login.php" class="btn-lg" style="margin-top:36px;display:inline-flex">
          Go to Login <span class="arrow">→</span>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- ============================================================
     CTA
============================================================ -->
<section class="cta-section">
  <div class="reveal">
    <div class="s-eyebrow" style="justify-content:center;margin-bottom:20px">Bemak Real Estate Agency</div>
    <h2 class="cta-title">Your Agency, <em>Fully<br>in Control</em></h2>
    <p class="cta-sub">No cloud. No subscriptions. A complete management platform that lives on your machine and works offline, always.</p>
    <div class="cta-btns">
      <a href="login.php" class="btn-lg">Access the System →</a>
    </div>
  </div>
</section>

<!-- ============================================================
     FOOTER
============================================================ -->
<footer>
  <div class="footer-top">
    <div>
      <div class="footer-brand">🏢 Bemak</div>
      <div class="footer-brand-desc">A complete real estate agency management system. Built for Meru National Polytechnic — IT Level 6.</div>
    </div>
    <div class="footer-col">
      <div class="footer-col-title">Modules</div>
      <ul>
        <li><a href="pages/dashboard.php">Dashboard</a></li>
        <li><a href="pages/properties.php">Properties</a></li>
        <li><a href="pages/tenants.php">Tenants</a></li>
        <li><a href="pages/payments.php">Payments</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <div class="footer-col-title">More</div>
      <ul>
        <li><a href="pages/maintenance.php">Maintenance</a></li>
        <li><a href="pages/inquiries.php">Inquiries</a></li>
        <li><a href="pages/reports.php">Reports</a></li>
        <li><a href="pages/users.php">Users</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <div class="footer-col-title">System</div>
      <ul>
        <li><a href="login.php">Login</a></li>
        <li><a href="setup_passwords.php">Setup</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="footer-copy">© <?php echo date('Y'); ?> Bemak Real Estate Agency Management System</div>
    <div class="footer-candidate">Mitchel Wanjiku Taiti · Reg: 1131 · MNP IT Level 6</div>
  </div>
</footer>

<!-- ============================================================
     JAVASCRIPT
============================================================ -->
<script>
/* Custom Cursor */
const dot  = document.getElementById('curDot');
const ring = document.getElementById('curRing');
document.addEventListener('mousemove', e => {
  dot.style.left  = e.clientX + 'px';
  dot.style.top   = e.clientY + 'px';
  setTimeout(() => {
    ring.style.left = e.clientX + 'px';
    ring.style.top  = e.clientY + 'px';
  }, 60);
});
document.querySelectorAll('a, button, .mod-card, .role-row').forEach(el => {
  el.addEventListener('mouseenter', () => {
    dot.style.width  = '18px'; dot.style.height  = '18px';
    ring.style.width = '54px'; ring.style.height = '54px';
  });
  el.addEventListener('mouseleave', () => {
    dot.style.width  = '8px'; dot.style.height  = '8px';
    ring.style.width = '38px'; ring.style.height = '38px';
  });
});

/* Scroll Reveal */
const io = new IntersectionObserver((entries) => {
  entries.forEach((e, i) => {
    if (e.isIntersecting) {
      e.target.style.transitionDelay = (i * 0.07) + 's';
      e.target.classList.add('in');
      io.unobserve(e.target);
    }
  });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => io.observe(el));

/* Active nav highlight on scroll */
const secs = document.querySelectorAll('section[id]');
const navAs = document.querySelectorAll('.nav-links a');
window.addEventListener('scroll', () => {
  let cur = '';
  secs.forEach(s => { if (window.scrollY >= s.offsetTop - 100) cur = s.id; });
  navAs.forEach(a => {
    const active = a.getAttribute('href') === '#' + cur;
    a.style.color = active ? 'var(--white)' : '';
  });
});

/* Role row interaction */
document.querySelectorAll('.role-row').forEach(row => {
  row.addEventListener('click', () => {
    document.querySelectorAll('.role-row').forEach(r => r.classList.remove('active'));
    row.classList.add('active');
  });
});
</script>
</body>
</html>
