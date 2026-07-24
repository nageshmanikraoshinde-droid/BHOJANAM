<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost","root","","bhojanam");
if($conn->connect_error){ die("Connection Failed: ".$conn->connect_error); }

$user_id   = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$email     = $_SESSION['email'];
$initials  = strtoupper(mb_substr($full_name, 0, 1));
$fname     = htmlspecialchars(explode(' ', $full_name)[0]);

// ── Fetch order history ──────────────────────────────────────────────────────
$orders = [];
$tbl = $conn->query("SHOW TABLES LIKE 'orders'");
if($tbl && $tbl->num_rows > 0){
    $q = $conn->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
    $q->bind_param("i", $user_id);
    $q->execute();
    $orders = $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ── Order stats ──────────────────────────────────────────────────────────────
$total_orders = 0; $total_spent = 0;
if($tbl && $tbl->num_rows > 0){
    $sq = $conn->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as spent FROM orders WHERE user_id=?");
    $sq->bind_param("i",$user_id); $sq->execute();
    $srow = $sq->get_result()->fetch_assoc();
    $total_orders = $srow['cnt']; $total_spent = $srow['spent'];
}

// ── Handle quick order ───────────────────────────────────────────────────────
$order_msg = "";
if(isset($_POST['place_order'])){
    $rest  = trim($_POST['restaurant']);
    $items = trim($_POST['items']);
    $total = (float)$_POST['total'];
    $tbl2  = $conn->query("SHOW TABLES LIKE 'orders'");
    if($tbl2 && $tbl2->num_rows > 0){
        $ins = $conn->prepare("INSERT INTO orders(user_id,restaurant_name,items,total_amount,status,created_at) VALUES(?,?,?,?,'Pending',NOW())");
        $ins->bind_param("issd",$user_id,$rest,$items,$total);
        if($ins->execute()){ header("Location: order.php?placed=1"); exit(); }
        else { $order_msg = "error"; }
    } else { $order_msg = "notbl"; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>BHOJANAM – Discover Food & Drinks</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
:root {
  --red:#E8232A; --red-dark:#c01a20; --red-glow:rgba(232,35,42,0.18);
  --cream:#FFF9F4; --charcoal:#1a1a1a; --mid:#666; --light:#f4f4f4;
  --border:#e8e8e8; --radius:16px; --shadow:0 4px 28px rgba(0,0,0,0.09);
  --shadow-lg:0 12px 48px rgba(0,0,0,0.14);
}
body { font-family:'Inter',sans-serif; background:var(--cream); color:var(--charcoal); overflow-x:hidden; }

/* ══ NAV ══════════════════════════════════════════════════════════════════ */
nav {
  position:fixed; top:0; left:0; right:0; z-index:200;
  height:66px; display:flex; align-items:center; justify-content:space-between;
  padding:0 52px;
  background:rgba(255,255,255,0.96); backdrop-filter:blur(16px);
  border-bottom:1px solid var(--border);
}
.nav-logo { display:flex; align-items:center; gap:10px; text-decoration:none; }
.nav-logo-text {
  font-family:'Playfair Display',serif; font-size:24px; font-weight:900;
  color:var(--red); letter-spacing:-0.5px; line-height:1;
}
.nav-logo-text span { color:var(--charcoal); }
.nav-center { display:flex; align-items:center; gap:4px; }
.nav-center a {
  text-decoration:none; color:var(--mid); font-size:14px; font-weight:500;
  padding:8px 14px; border-radius:8px; transition:background .2s, color .2s;
}
.nav-center a:hover, .nav-center a.active { background:var(--light); color:var(--charcoal); }
.nav-right { display:flex; align-items:center; gap:14px; }
.nav-greet { font-size:14px; color:var(--mid); font-weight:500; }
.nav-greet strong { color:var(--charcoal); }
.profile-wrap { position:relative; }
.profile-avatar {
  width:40px; height:40px; border-radius:50%;
  background:var(--red); color:#fff; border:none;
  font-size:15px; font-weight:800; cursor:pointer;
  display:flex; align-items:center; justify-content:center;
  box-shadow:0 2px 10px rgba(232,35,42,0.4);
  transition:transform .2s, box-shadow .2s;
}
.profile-avatar:hover { transform:scale(1.08); box-shadow:0 4px 18px rgba(232,35,42,0.5); }
.profile-drop {
  position:absolute; top:calc(100% + 12px); right:0;
  background:#fff; border:1px solid var(--border); border-radius:14px;
  box-shadow:var(--shadow-lg); min-width:200px;
  display:none; flex-direction:column; z-index:300; overflow:hidden;
}
.profile-drop.open { display:flex; }
.profile-drop-head {
  padding:16px 18px 12px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; gap:12px;
}
.drop-avatar {
  width:36px; height:36px; border-radius:50%;
  background:var(--red); color:#fff; font-weight:800; font-size:14px;
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.drop-name { font-size:14px; font-weight:700; color:var(--charcoal); line-height:1.3; }
.drop-email { font-size:11px; color:var(--mid); }
.profile-drop a {
  display:flex; align-items:center; gap:10px; padding:12px 18px;
  text-decoration:none; font-size:14px; font-weight:500; color:var(--charcoal);
  transition:background .15s;
}
.profile-drop a:hover { background:var(--light); }
.drop-divider { height:1px; background:var(--border); }
.drop-logout { color:var(--red) !important; }

/* ══ HERO ═════════════════════════════════════════════════════════════════ */
.hero {
  min-height:560px; padding:100px 52px 72px;
  display:flex; align-items:center;
  position:relative; overflow:hidden;
}
.hero-bg {
  position:absolute; inset:0;
  background:linear-gradient(135deg, #1e0607 0%, #4a0d0d 35%, #2a1208 70%, #1a0e04 100%);
}
.hero-bg::before {
  content:''; position:absolute; inset:0;
  background:
    radial-gradient(ellipse 60% 50% at 75% 40%, rgba(232,35,42,0.22) 0%, transparent 60%),
    radial-gradient(ellipse 40% 60% at 15% 75%, rgba(255,120,30,0.10) 0%, transparent 50%);
}
/* Floating orbs */
.hero-orb {
  position:absolute; border-radius:50%;
  background:rgba(232,35,42,0.08);
  animation:orb-drift 8s ease-in-out infinite;
}
.hero-orb:nth-child(1){ width:320px; height:320px; top:-80px; right:20%; animation-delay:0s; }
.hero-orb:nth-child(2){ width:200px; height:200px; bottom:40px; right:8%; animation-delay:3s; }
.hero-orb:nth-child(3){ width:140px; height:140px; top:100px; right:40%; animation-delay:5s; }
@keyframes orb-drift { 0%,100%{transform:translateY(0) scale(1)} 50%{transform:translateY(-18px) scale(1.04)} }

.hero-content { position:relative; z-index:2; max-width:680px; }
.hero-eyebrow {
  display:inline-flex; align-items:center; gap:8px;
  font-size:12px; font-weight:600; letter-spacing:2.5px; text-transform:uppercase;
  color:rgba(255,255,255,0.5); margin-bottom:20px;
}
.eyebrow-dot { width:6px; height:6px; border-radius:50%; background:var(--red); }
.hero h1 {
  font-family:'Playfair Display',serif;
  font-size:clamp(46px,6.5vw,78px); font-weight:900; line-height:1.0;
  color:#fff; margin-bottom:6px;
}
.hero h1 em { color:var(--red); font-style:italic; }
.hero-city {
  font-family:'Playfair Display',serif;
  font-size:clamp(20px,3vw,32px); font-weight:700;
  color:rgba(255,255,255,0.45); margin-bottom:28px; line-height:1.3;
}
.hero-city span { color:rgba(255,255,255,0.75); }

/* Search bar */
.search-wrap {
  display:flex; align-items:center;
  background:#fff; border-radius:50px; overflow:hidden;
  box-shadow:0 10px 40px rgba(0,0,0,0.28); max-width:620px;
}
.search-loc {
  display:flex; align-items:center; gap:8px;
  padding:0 18px; border-right:1.5px solid var(--border);
  min-width:155px; flex-shrink:0;
}
.search-loc svg { color:var(--red); flex-shrink:0; }
.search-loc select {
  border:none; outline:none; font-size:13px; font-weight:600;
  color:var(--charcoal); background:transparent; cursor:pointer; width:100%;
  font-family:'Inter',sans-serif;
}
.search-input-wrap { display:flex; align-items:center; gap:10px; flex:1; padding:0 20px; }
.search-input-wrap svg { color:#bbb; flex-shrink:0; }
.search-input-wrap input {
  border:none; outline:none; font-size:15px; color:var(--charcoal);
  background:transparent; width:100%; padding:18px 0;
  font-family:'Inter',sans-serif;
}
.search-input-wrap input::placeholder { color:#bbb; }
.search-wrap button {
  background:var(--red); color:#fff; border:none; cursor:pointer;
  padding:18px 28px; font-size:14px; font-weight:700;
  transition:background .2s; white-space:nowrap;
  font-family:'Inter',sans-serif;
}
.search-wrap button:hover { background:var(--red-dark); }

/* Hero food bubbles */
.hero-bubbles {
  position:absolute; right:5%; top:50%; transform:translateY(-50%);
  display:grid; grid-template-columns:1fr 1fr; gap:16px;
  z-index:2;
}
.bubble {
  width:108px; height:108px; border-radius:50%; overflow:hidden;
  display:flex; align-items:center; justify-content:center; font-size:52px;
  background:rgba(255,255,255,0.06); border:2px solid rgba(255,255,255,0.12);
  box-shadow:0 8px 32px rgba(0,0,0,0.3);
  animation:bubble-float 4s ease-in-out infinite;
}
.bubble:nth-child(2){ animation-delay:.7s; margin-top:32px; }
.bubble:nth-child(3){ animation-delay:1.4s; }
.bubble:nth-child(4){ animation-delay:2.1s; margin-top:32px; }
@keyframes bubble-float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }

/* ══ USER STAT STRIP ══════════════════════════════════════════════════════ */
.stat-strip {
  background:#fff; border-bottom:1px solid var(--border);
  padding:0 52px;
}
.stat-strip-inner {
  display:flex; align-items:stretch; max-width:1200px; margin:0 auto;
}
.stat-item {
  flex:1; padding:20px 0; text-align:center;
  border-right:1px solid var(--border);
  display:flex; align-items:center; justify-content:center; gap:14px;
}
.stat-item:last-child { border-right:none; }
.stat-icon { font-size:28px; }
.stat-val { font-family:'Playfair Display',serif; font-size:22px; font-weight:700; color:var(--red); }
.stat-lbl { font-size:12px; color:var(--mid); font-weight:500; text-transform:uppercase; letter-spacing:.5px; }

/* ══ GENERIC SECTION ══════════════════════════════════════════════════════ */
.section { padding:72px 52px; }
.section.alt { background:#fff; }
.sec-eyebrow { font-size:11px; font-weight:700; letter-spacing:3px; text-transform:uppercase; color:var(--red); margin-bottom:8px; }
.sec-title { font-family:'Playfair Display',serif; font-size:clamp(26px,3.5vw,38px); font-weight:700; line-height:1.15; margin-bottom:6px; }
.sec-sub { font-size:14px; color:var(--mid); margin-bottom:36px; }

/* ══ ORDER MODES ══════════════════════════════════════════════════════════ */
.modes-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; }
.mode-card {
  border-radius:var(--radius); overflow:hidden; cursor:pointer;
  aspect-ratio:4/3; position:relative;
  box-shadow:var(--shadow); transition:transform .3s, box-shadow .3s;
}
.mode-card:hover { transform:translateY(-8px); box-shadow:var(--shadow-lg); }
.mode-bg { width:100%; height:100%; display:flex; align-items:center; justify-content:center; font-size:88px; }
.mode-overlay { position:absolute; inset:0; background:linear-gradient(180deg,transparent 35%,rgba(0,0,0,0.72) 100%); }
.mode-badge {
  position:absolute; top:14px; right:14px;
  background:var(--red); color:#fff; font-size:10px; font-weight:700;
  padding:4px 10px; border-radius:20px; text-transform:uppercase; letter-spacing:.5px;
}
.mode-label {
  position:absolute; bottom:20px; left:20px;
  font-family:'Playfair Display',serif; font-size:21px; font-weight:700; color:#fff;
}
.mode-sub { position:absolute; bottom:6px; left:20px; font-size:11px; color:rgba(255,255,255,0.65); }

/* ══ CUISINES ═════════════════════════════════════════════════════════════ */
.cuisine-row { display:flex; gap:12px; flex-wrap:wrap; }
.cuisine-chip {
  display:flex; flex-direction:column; align-items:center; gap:8px;
  background:#fff; border-radius:14px; padding:16px 18px; cursor:pointer;
  border:1.5px solid var(--border); min-width:88px;
  transition:border-color .2s, transform .2s, box-shadow .2s;
}
.cuisine-chip:hover { border-color:var(--red); transform:translateY(-4px); box-shadow:0 6px 20px rgba(232,35,42,0.12); }
.cuisine-chip.active { border-color:var(--red); background:#FFF0F0; }
.cuisine-chip .c-emoji { font-size:30px; }
.cuisine-chip .c-name { font-size:12px; font-weight:600; color:var(--charcoal); }

/* ══ RESTAURANT CARDS ═════════════════════════════════════════════════════ */
.rest-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(270px,1fr)); gap:22px; }
.rest-card {
  border-radius:var(--radius); overflow:hidden; cursor:pointer;
  background:#fff; border:1.5px solid var(--border);
  transition:transform .25s, box-shadow .25s;
}
.rest-card:hover { transform:translateY(-6px); box-shadow:var(--shadow-lg); }
.rest-thumb {
  width:100%; height:170px; position:relative;
  display:flex; align-items:center; justify-content:center; font-size:76px;
}
.rest-badge-tag {
  position:absolute; top:12px; left:12px;
  background:#fff; color:var(--red); font-size:10px; font-weight:700;
  padding:4px 10px; border-radius:20px; border:1.5px solid var(--red);
}
.rest-heart {
  position:absolute; top:12px; right:12px;
  background:#fff; border-radius:50%; width:32px; height:32px;
  display:flex; align-items:center; justify-content:center;
  font-size:16px; cursor:pointer; box-shadow:0 2px 8px rgba(0,0,0,0.10);
  transition:transform .2s;
}
.rest-heart:hover { transform:scale(1.2); }
.rest-body { padding:15px 17px; }
.rest-name { font-size:16px; font-weight:700; margin-bottom:3px; }
.rest-cuisine { font-size:12px; color:var(--mid); margin-bottom:10px; }
.rest-foot { display:flex; align-items:center; gap:10px; font-size:13px; }
.rating-pill { background:#28a745; color:#fff; padding:3px 9px; border-radius:6px; font-weight:700; font-size:12px; }
.rest-meta-item { color:var(--mid); }
.rest-cta {
  margin-top:12px; width:100%; padding:10px;
  background:transparent; border:1.5px solid var(--border);
  border-radius:10px; font-size:13px; font-weight:600;
  color:var(--charcoal); cursor:pointer; transition:all .2s;
  font-family:'Inter',sans-serif;
}
.rest-cta:hover { background:var(--red); color:#fff; border-color:var(--red); }

/* ══ OFFERS ═══════════════════════════════════════════════════════════════ */
.offers-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:20px; }
.offer-card {
  border-radius:var(--radius); padding:28px 26px;
  position:relative; overflow:hidden; cursor:pointer;
  transition:transform .25s, box-shadow .25s;
}
.offer-card:hover { transform:translateY(-5px); box-shadow:var(--shadow-lg); }
.offer-card::before {
  content:''; position:absolute; top:-28px; right:-28px;
  width:110px; height:110px; border-radius:50%;
  background:rgba(255,255,255,0.10);
}
.offer-pct {
  font-family:'Playfair Display',serif; font-size:38px; font-weight:900;
  color:#fff; line-height:1; margin-bottom:8px;
}
.offer-desc { font-size:14px; color:rgba(255,255,255,0.80); margin-bottom:14px; line-height:1.5; }
.offer-code {
  display:inline-block; background:rgba(255,255,255,0.18);
  color:#fff; font-size:12px; font-weight:700; letter-spacing:1.5px;
  padding:6px 14px; border-radius:8px; border:1.5px dashed rgba(255,255,255,0.45);
}

/* ══ ORDER FORM ═══════════════════════════════════════════════════════════ */
.order-form-card {
  background:#fff; border-radius:var(--radius);
  border:1.5px solid var(--border); padding:32px 36px;
  box-shadow:var(--shadow);
}
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group.full { grid-column:1/-1; }
.form-group label { font-size:13px; font-weight:600; color:var(--charcoal); }
.form-group input, .form-group select {
  padding:13px 15px; border:1.5px solid var(--border);
  border-radius:10px; font-size:15px; outline:none;
  transition:border-color .2s; font-family:'Inter',sans-serif;
  color:var(--charcoal);
}
.form-group input:focus, .form-group select:focus { border-color:var(--red); }
.btn-place {
  margin-top:20px; padding:14px 36px;
  background:var(--red); color:#fff; border:none;
  border-radius:10px; font-size:15px; font-weight:700;
  cursor:pointer; transition:background .2s;
  font-family:'Inter',sans-serif;
}
.btn-place:hover { background:var(--red-dark); }

/* ══ ORDER HISTORY TABLE ══════════════════════════════════════════════════ */
.history-wrap { border-radius:var(--radius); border:1.5px solid var(--border); overflow:hidden; }
table { width:100%; border-collapse:collapse; background:#fff; }
thead th {
  background:var(--charcoal); color:#fff; padding:14px 18px;
  text-align:left; font-size:12px; font-weight:600; letter-spacing:.5px;
  text-transform:uppercase;
}
tbody tr { border-bottom:1px solid var(--border); transition:background .15s; }
tbody tr:hover { background:#fafafa; }
tbody td { padding:14px 18px; font-size:14px; vertical-align:middle; }
.s-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:700; }
.s-pending   { background:#fff8e1; color:#e65100; }
.s-delivered { background:#e8f9ee; color:#1a6b3a; }
.s-cancelled { background:#fff0f0; color:var(--red); }
.s-confirmed { background:#e3f2fd; color:#0d47a1; }
.empty-state { text-align:center; padding:64px 24px; background:#fff; }
.empty-state .e-icon { font-size:60px; margin-bottom:16px; display:block; }
.empty-state h4 { font-size:17px; font-weight:700; margin-bottom:6px; }
.empty-state p { font-size:14px; color:var(--mid); }

/* ══ NOTICES ══════════════════════════════════════════════════════════════ */
.notice {
  border-radius:10px; padding:14px 18px; font-size:14px; font-weight:500;
  margin-bottom:28px; display:flex; align-items:center; gap:10px;
}
.notice.success { background:#e8f9ee; border:1px solid #a8e6bb; color:#1a6b3a; }
.notice.warn    { background:#fff8e1; border:1px solid #ffe082; color:#7b5200; }

/* ══ FOOTER ═══════════════════════════════════════════════════════════════ */
footer {
  background:var(--charcoal); color:rgba(255,255,255,0.55);
  padding:52px 52px 28px;
}
.footer-grid { display:grid; grid-template-columns:2fr 1fr 1fr 1fr; gap:48px; margin-bottom:40px; }
.footer-brand .f-logo {
  font-family:'Playfair Display',serif; font-size:26px; font-weight:900;
  color:#fff; margin-bottom:14px; display:block;
}
.footer-brand .f-logo span { color:var(--red); }
.footer-brand p { font-size:14px; line-height:1.8; max-width:260px; }
.footer-col h5 {
  font-size:11px; font-weight:700; letter-spacing:2px; text-transform:uppercase;
  color:#fff; margin-bottom:16px;
}
.footer-col a {
  display:block; color:rgba(255,255,255,0.5); text-decoration:none;
  font-size:14px; margin-bottom:10px; transition:color .2s;
}
.footer-col a:hover { color:#fff; }
.footer-bottom {
  border-top:1px solid rgba(255,255,255,0.1); padding-top:24px;
  display:flex; justify-content:space-between; align-items:center; font-size:13px;
}

/* ══ CART FAB ═════════════════════════════════════════════════════════════ */
.cart-fab {
  position:fixed; bottom:28px; right:28px; z-index:300;
  background:var(--charcoal); color:#fff; border:none; border-radius:50px;
  padding:14px 24px; display:none; align-items:center; gap:10px;
  font-size:15px; font-weight:600; cursor:pointer;
  box-shadow:0 8px 32px rgba(0,0,0,0.28); transition:background .2s, transform .2s;
  font-family:'Inter',sans-serif;
}
.cart-fab.visible { display:flex; }
.cart-fab:hover { background:var(--red); transform:scale(1.05); }
.cart-count {
  background:var(--red); color:#fff; border-radius:50%;
  width:22px; height:22px; display:flex; align-items:center; justify-content:center;
  font-size:11px; font-weight:800;
}

/* ══ RESPONSIVE ═══════════════════════════════════════════════════════════ */
@media(max-width:900px){
  nav { padding:0 20px; }
  .nav-center, .nav-greet { display:none; }
  .hero { padding:90px 22px 56px; }
  .hero-bubbles { display:none; }
  .section { padding:52px 22px; }
  .modes-grid { grid-template-columns:1fr 1fr; }
  .footer-grid { grid-template-columns:1fr 1fr; }
  .stat-strip { padding:0 22px; }
  footer { padding:40px 22px 24px; }
  .footer-bottom { flex-direction:column; gap:8px; text-align:center; }
}
@media(max-width:540px){
  .modes-grid { grid-template-columns:1fr 1fr; gap:12px; }
  .form-grid { grid-template-columns:1fr; }
}
</style>
</head>
<body>

<!-- ══ NAV ═══════════════════════════════════════════════════════════════════ -->
<nav>
  <a href="index.php" class="nav-logo">
    <svg width="36" height="36" viewBox="0 0 52 52" fill="none">
      <ellipse cx="26" cy="32" rx="20" ry="10" fill="#E8232A"/>
      <ellipse cx="26" cy="29" rx="20" ry="10" fill="#c01a20"/>
      <path d="M18 22 Q16 17 18 13 Q20 9 18 5" stroke="#E8232A" stroke-width="2" stroke-linecap="round" fill="none"/>
      <path d="M26 20 Q24 15 26 11 Q28 7 26 3" stroke="#E8232A" stroke-width="2" stroke-linecap="round" fill="none"/>
      <path d="M34 22 Q32 17 34 13 Q36 9 34 5" stroke="#E8232A" stroke-width="2" stroke-linecap="round" fill="none"/>
      <ellipse cx="26" cy="29" rx="16" ry="7" fill="#fff5ee"/>
      <circle cx="20" cy="28" r="2.5" fill="#E8232A" opacity="0.7"/>
      <circle cx="26" cy="27" r="2" fill="#c01a20" opacity="0.6"/>
      <circle cx="32" cy="29" r="2.5" fill="#E8232A" opacity="0.7"/>
    </svg>
    <div class="nav-logo-text">BHOJANAM<span>.</span></div>
  </a>

  <div class="nav-center">
    <a href="order.php" class="active">🍽️ Order</a>
    <a href="#cuisines-sec">🍜 Cuisines</a>
    <a href="#offers-sec">🎁 Offers</a>
    <!-- <a href="#history-sec">📋 History</a> -->
  </div>

  <div class="nav-right">
    <span class="nav-greet">Hello, <strong><?php echo $fname; ?></strong> 👋</span>
    <div class="profile-wrap" id="profileWrap">
      <button class="profile-avatar" id="profileBtn" onclick="toggleProfile()"><?php echo $initials; ?></button>
      <div class="profile-drop" id="profileDrop">
        <div class="profile-drop-head">
          <div class="drop-avatar"><?php echo $initials; ?></div>
          <div>
            <div class="drop-name"><?php echo htmlspecialchars($full_name); ?></div>
            <div class="drop-email"><?php echo htmlspecialchars($email); ?></div>
          </div>
        </div>
        <a href="profile.php">👤 &nbsp; My Profile</a>
        <a href="myorder.php">🛒 &nbsp; My Orders</a>
        <div class="drop-divider"></div>
        <a href="index.html" class="drop-logout">🚪 &nbsp; Logout</a>
      </div>
    </div>
  </div>
</nav>

<!-- ══ HERO ═══════════════════════════════════════════════════════════════════ -->
<section class="hero">
  <div class="hero-bg">
    <div class="hero-orb"></div>
    <div class="hero-orb"></div>
    <div class="hero-orb"></div>
  </div>
  <div class="hero-content">
    <div class="hero-eyebrow">
      <div class="eyebrow-dot"></div>
      India's favourite food guide
    </div>
    <h1>What are you<br><em>hungry</em> for?</h1>
    <p class="hero-city">Best food & drinks in <span>Maharashtra</span></p>
    <div class="search-wrap">
      <div class="search-loc">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
          <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/>
          <circle cx="12" cy="9" r="2.5"/>
        </svg>
        <select>
          <option>PARBHANI</option><option>NASHIK</option><option>MUMBAI</option>
          <option>NANDED</option><option selected>PUNE</option><option>GOA</option>
        </select>
      </div>
      <div class="search-input-wrap">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
          <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
        </svg>
        <input type="text" placeholder="Search restaurant, dish or cuisine…" id="searchInput"/>
      </div>
      <button onclick="doSearch()">Search</button>
    </div>
  </div>
  <div class="hero-bubbles">
    <div class="bubble">🍛</div>
    <div class="bubble">🍕</div>
    <div class="bubble">🍜</div>
    <div class="bubble">🍣</div>
  </div>
</section>

<!-- ══ STAT STRIP ══════════════════════════════════════════════════════════════ -->
<div class="stat-strip">
  <div class="stat-strip-inner">
    <div class="stat-item">
      <span class="stat-icon">🛒</span>
      <div>
        <div class="stat-val"><?php echo $total_orders; ?></div>
        <div class="stat-lbl">Orders Placed</div>
      </div>
    </div>
    <div class="stat-item">
      <span class="stat-icon">💰</span>
      <div>
        <div class="stat-val">₹<?php echo number_format($total_spent,0); ?></div>
        <div class="stat-lbl">Total Spent</div>
      </div>
    </div>
    <div class="stat-item">
      <span class="stat-icon">🍽️</span>
      <div>
        <div class="stat-val">8+</div>
        <div class="stat-lbl">Restaurants Available</div>
      </div>
    </div>
    <div class="stat-item">
      <span class="stat-icon">⚡</span>
      <div>
        <div class="stat-val">20 min</div>
        <div class="stat-lbl">Avg. Delivery Time</div>
      </div>
    </div>
  </div>
</div>

<!-- ══ ORDER MODES ════════════════════════════════════════════════════════════ -->
<section class="section alt">
  <div class="sec-eyebrow">What are you looking for?</div>
  <div class="sec-title">How would you like to eat?</div>
  <p class="sec-sub">Choose your experience and we'll find the best options near you.</p>
  <div class="modes-grid">
    <div class="mode-card" onclick="showToast('Browsing: Order Online 🛵')">
      <div class="mode-bg" style="background:linear-gradient(135deg,#1a1a2e,#16213e)">🛵</div>
      <div class="mode-overlay"></div>
      <div class="mode-badge">Fast</div>
      <div class="mode-label">Order Online</div>
      <div class="mode-sub">Delivered to your door</div>
    </div>
    <div class="mode-card" onclick="showToast('Browsing: Dining Out 🍽️')">
      <div class="mode-bg" style="background:linear-gradient(135deg,#2d1b00,#5c3a00)">🍽️</div>
      <div class="mode-overlay"></div>
      <div class="mode-label">Dining Out</div>
      <div class="mode-sub">Reserve a table</div>
    </div>
    <div class="mode-card" onclick="showToast('Browsing: Nightlife 🍸')">
      <div class="mode-bg" style="background:linear-gradient(135deg,#0d0023,#220050)">🍸</div>
      <div class="mode-overlay"></div>
      <div class="mode-label">Nightlife</div>
      <div class="mode-sub">Bars, pubs & more</div>
    </div>
    <div class="mode-card" onclick="showToast('Browsing: Takeaway 🥡')">
      <div class="mode-bg" style="background:linear-gradient(135deg,#001a00,#003300)">🥡</div>
      <div class="mode-overlay"></div>
      <div class="mode-label">Takeaway</div>
      <div class="mode-sub">Pick up your order</div>
    </div>
  </div>
</section>

<!-- ══ CUISINES ═══════════════════════════════════════════════════════════════ -->
<section class="section" id="cuisines-sec">
  <div class="sec-eyebrow">Browse by taste</div>
  <div class="sec-title">What's your craving?</div>
  <p class="sec-sub">Tap a cuisine to filter restaurants below.</p>
  <div class="cuisine-row" id="cuisineRow"></div>
</section>

<!-- ══ OFFERS ═════════════════════════════════════════════════════════════════ -->
<section class="section alt" id="offers-sec">
  <div class="sec-eyebrow">Limited time</div>
  <div class="sec-title">Deals just for you</div>
  <p class="sec-sub">Exclusive discounts on your next order.</p>
  <div class="offers-grid">
    <div class="offer-card" style="background:linear-gradient(135deg,#E8232A,#c01a20)" onclick="copyCode('BHOJANAM50')">
      <div class="offer-pct">50% OFF</div>
      <div class="offer-desc">On your first order above ₹299. New users only.</div>
      <div class="offer-code">USE: BHOJANAM50</div>
    </div>
    <div class="offer-card" style="background:linear-gradient(135deg,#1a6b3a,#0e4524)" onclick="copyCode('FREEDEL')">
      <div class="offer-pct">Free Delivery</div>
      <div class="offer-desc">On all orders above ₹199. Valid till Sunday.</div>
      <div class="offer-code">USE: FREEDEL</div>
    </div>
    <div class="offer-card" style="background:linear-gradient(135deg,#7b3f00,#5c2d00)" onclick="copyCode('BIRYANI100')">
      <div class="offer-pct">₹100 OFF</div>
      <div class="offer-desc">On biryani orders from partner restaurants.</div>
      <div class="offer-code">USE: BIRYANI100</div>
    </div>
    <div class="offer-card" style="background:linear-gradient(135deg,#1a1a5e,#0d0d3a)" onclick="copyCode('DINEOUT30')">
      <div class="offer-pct">30% OFF</div>
      <div class="offer-desc">Dining out this weekend. Book in advance.</div>
      <div class="offer-code">USE: DINEOUT30</div>
    </div>
  </div>
</section>

<!-- ══ RESTAURANTS ════════════════════════════════════════════════════════════ -->
<section class="section">
  <div class="sec-eyebrow">Popular near you</div>
  <div class="sec-title">Top-rated restaurants</div>
  <p class="sec-sub">Loved by your neighbours. Click a card to order in seconds.</p>
  <div class="rest-grid" id="restGrid"></div>
</section>

<!-- ══ PLACE ORDER ════════════════════════════════════════════════════════════ -->


<!-- ══ ORDER HISTORY ══════════════════════════════════════════════════════════ -->


<!-- ══ FOOTER ═════════════════════════════════════════════════════════════════ -->
<footer>
  <div class="footer-grid">
    <div class="footer-brand">
      <span class="f-logo">BHOJANAM<span>.</span></span>
      <p>Connecting food lovers with the best restaurants, cafés, and street food across Maharashtra since 2010.</p>
    </div>
    <div class="footer-col">
      <h5>Company</h5>
      <a href="#">About Us</a><a href="#">Careers</a><a href="#">Blog</a><a href="#">Press Kit</a>
    </div>
    <div class="footer-col">
      <h5>For Restaurants</h5>
      <a href="#">Add Restaurant</a><a href="#">Partner Benefits</a><a href="#">Advertise</a>
    </div>
    <div class="footer-col">
      <h5>Help</h5>
      <a href="#">Support</a><a href="#">Privacy Policy</a><a href="#">Terms of Service</a>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; 2026 BHOJANAM. &nbsp;|&nbsp; T.Y.B.Sc.(CS) Project &nbsp;|&nbsp; Savitribai Phule Pune University &nbsp;|&nbsp; Developed by Nagesh Manikrao Shinde</span>
    <span>Made with ❤️ in India</span>
  </div>
</footer>

<!-- Cart FAB -->
<button class="cart-fab" id="cartFab">
  🛒 View Cart <div class="cart-count" id="cartCount">0</div>
</button>

<script>
// ── Data ─────────────────────────────────────────────────────────────
const CUISINES = [
  {e:'🍛',n:'Biryani'},{e:'🍕',n:'Pizza'},{e:'🍔',n:'Burgers'},
  {e:'🍜',n:'Noodles'},{e:'🥗',n:'Salads'},{e:'🍣',n:'Sushi'},
  {e:'🍗',n:'Chicken'},{e:'🥘',n:'Curry'},{e:'🧆',n:'Snacks'},
  {e:'🍦',n:'Desserts'},{e:'☕',n:'Cafe'},{e:'🥤',n:'Drinks'},
];

const RESTS = [
  {e:'🍛',bg:'#1a0a00',name:'Paradise Biryani',tags:'Biryani, Mughlai',r:4.6,t:'30 min',badge:'Popular'},
  {e:'🍕',bg:'#1a0010',name:'Crust & Co.',tags:'Pizza, Italian',r:4.3,t:'25 min',badge:null},
  {e:'🍔',bg:'#001a0a',name:'Burger Bros',tags:'Burgers, Shakes',r:4.1,t:'20 min',badge:'Fast Delivery'},
  {e:'🍣',bg:'#00001a',name:'Sushi Studio',tags:'Japanese, Sushi',r:4.7,t:'40 min',badge:null},
  {e:'🥗',bg:'#0a1a00',name:'Green Bowl',tags:'Healthy, Salads',r:4.4,t:'22 min',badge:null},
  {e:'🍗',bg:'#1a0a0a',name:'Chick N Grill',tags:'Chicken, BBQ',r:4.2,t:'28 min',badge:'Bestseller'},
  {e:'🥘',bg:'#100a1a',name:'Spice Garden',tags:'North Indian, Curry',r:4.5,t:'35 min',badge:null},
  {e:'🍦',bg:'#0a001a',name:'Sweet Escape',tags:'Desserts, Ice Cream',r:4.8,t:'18 min',badge:'⭐ Top Rated'},
];

let cartCount = 0;

// ── PROFILE DROPDOWN TOGGLE ────────────────────────────────────────
function toggleProfile() {
  const drop = document.getElementById('profileDrop');
  drop.classList.toggle('open');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
  const wrap = document.getElementById('profileWrap');
  const btn = document.getElementById('profileBtn');
  const drop = document.getElementById('profileDrop');
  
  // Check if click is outside the profile wrap
  if (!wrap.contains(event.target)) {
    drop.classList.remove('open');
  }
});

// ── RENDER RESTAURANTS ──────────────────────────────────────────────
function renderRests(data){
  const grid = document.getElementById('restGrid');
  grid.innerHTML = '';

  data.forEach(r=>{
    const card = document.createElement('div');
    card.className = 'rest-card';

    card.innerHTML = `
      <div class="rest-thumb" style="background:linear-gradient(135deg,${r.bg},#0a0a0a)">
        <span>${r.e}</span>
        ${r.badge?`<div class="rest-badge-tag">${r.badge}</div>`:''}
        <div class="rest-heart" onclick="event.stopPropagation();toggleHeart(this)">🤍</div>
      </div>
      <div class="rest-body">
        <div class="rest-name">${r.name}</div>
        <div class="rest-cuisine">${r.tags}</div>
        <div class="rest-foot">
          <div class="rating-pill">★ ${r.r}</div>
          <span class="rest-meta-item">⏱ ${r.t}</span>
        </div>
        <button class="rest-cta" onclick="event.stopPropagation();pickRest('${r.name.replace(/'/g,"\\'")}')">
          Order Now →
        </button>
      </div>
    `;

    card.onclick = () => pickRest(r.name);
    grid.appendChild(card);
  });
}

renderRests(RESTS);

// ── ORDER NOW CLICK → REDIRECT TO ORDERH.PHP ───────────────────────
function pickRest(name){
  // store selected restaurant (for next page use)
  localStorage.setItem("selectedRestaurant", name);

  // add cart effect
  cartCount++;
  document.getElementById('cartCount').textContent = cartCount;
  document.getElementById('cartFab').classList.add('visible');

  showToast(name + " selected → redirecting...");

  // redirect to order history page
  setTimeout(()=>{
    window.location.href = "orderh.php";
  }, 800);
}

// ── CART ────────────────────────────────────────────────────────────
document.getElementById('cartFab').onclick = () => {
  showToast(`You have ${cartCount} item(s) in cart!`);
};

// ── HEART ───────────────────────────────────────────────────────────
function toggleHeart(btn){
  btn.textContent = btn.textContent === '🤍' ? '❤️' : '🤍';
}

// ── TOAST ───────────────────────────────────────────────────────────
function showToast(msg){
  const t = document.createElement('div');
  t.style.cssText =
    'position:fixed;bottom:90px;left:50%;transform:translateX(-50%);' +
    'background:#1a1a1a;color:#fff;padding:12px 22px;border-radius:50px;' +
    'font-size:14px;font-weight:500;z-index:9999;white-space:nowrap;';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(()=>t.remove(),2000);
}
</script>
</body>
</html>