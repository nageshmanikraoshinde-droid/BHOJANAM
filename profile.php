<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost","root","","bhojanam");
if($conn->connect_error){ die("Connection Failed: ".$conn->connect_error); }

$user_id = $_SESSION['user_id'];
$msg_type = ""; $msg_text = "";

// ── Fetch user ───────────────────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// ── Handle profile update ────────────────────────────────────────────────────
if(isset($_POST['update_profile'])){
    $full_name = trim($_POST['full_name']);
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);

    if(empty($full_name)){
        $msg_type="error"; $msg_text="Full name cannot be empty.";
    } else {
        // Check if phone & address columns exist; update what we can
        $cols = [];
        $res = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
        if($res && $res->num_rows > 0) $cols[] = 'phone';
        $res = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
        if($res && $res->num_rows > 0) $cols[] = 'address';

        if(count($cols) === 2){
            $upd = $conn->prepare("UPDATE users SET full_name=?,phone=?,address=? WHERE id=?");
            $upd->bind_param("sssi",$full_name,$phone,$address,$user_id);
        } else {
            $upd = $conn->prepare("UPDATE users SET full_name=? WHERE id=?");
            $upd->bind_param("si",$full_name,$user_id);
        }

        if($upd->execute()){
            $_SESSION['full_name'] = $full_name;
            $user['full_name']     = $full_name;
            $user['phone']         = $phone;
            $user['address']       = $address;
            $msg_type="success"; $msg_text="Profile updated successfully!";
        } else {
            $msg_type="error"; $msg_text="Update failed. Please try again.";
        }
    }
}

// ── Handle password change ───────────────────────────────────────────────────
if(isset($_POST['change_password'])){
    $cur  = trim($_POST['current_password']);
    $new  = trim($_POST['new_password']);
    $conf = trim($_POST['confirm_password']);

    if($cur !== $user['password']){
        $msg_type="error"; $msg_text="Current password is incorrect.";
    } elseif(strlen($new) < 6){
        $msg_type="error"; $msg_text="New password must be at least 6 characters.";
    } elseif($new !== $conf){
        $msg_type="error"; $msg_text="New passwords do not match.";
    } else {
        $upd = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $upd->bind_param("si",$new,$user_id);
        if($upd->execute()){
            $user['password']=$new;
            $msg_type="success"; $msg_text="Password changed successfully!";
        } else {
            $msg_type="error"; $msg_text="Password change failed.";
        }
    }
}

// ── Order stats ──────────────────────────────────────────────────────────────
$total_orders   = 0; $total_spent = 0; $fav_rest = "—";
$tbl = $conn->query("SHOW TABLES LIKE 'orders'");
if($tbl && $tbl->num_rows>0){
    $q = $conn->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as spent FROM orders WHERE user_id=?");
    $q->bind_param("i",$user_id); $q->execute();
    $row = $q->get_result()->fetch_assoc();
    $total_orders = $row['cnt']; $total_spent = $row['spent'];

    $q2 = $conn->prepare("SELECT restaurant_name, COUNT(*) as c FROM orders WHERE user_id=? GROUP BY restaurant_name ORDER BY c DESC LIMIT 1");
    $q2->bind_param("i",$user_id); $q2->execute();
    $row2 = $q2->get_result()->fetch_assoc();
    if($row2) $fav_rest = $row2['restaurant_name'];
}

$initials = strtoupper(mb_substr($user['full_name'],0,1));
$fname    = explode(' ',$user['full_name'])[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>BHOJANAM – My Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root {
    --red:#E8232A; --red-dark:#c01a20; --cream:#FFF9F4;
    --charcoal:#1a1a1a; --mid:#555; --light:#f2f2f2; --border:#e0e0e0;
    --radius:14px; --shadow:0 4px 24px rgba(0,0,0,0.09);
  }
  body { font-family:'Inter',sans-serif; background:var(--cream); color:var(--charcoal); }

  /* ── NAV ── */
  nav {
    position:fixed; top:0; left:0; right:0; z-index:100;
    display:flex; align-items:center; justify-content:space-between;
    padding:0 48px; height:64px;
    background:rgba(255,255,255,0.97); backdrop-filter:blur(12px);
    border-bottom:1px solid var(--border);
  }
  .nav-logo-link { display:flex; align-items:center; gap:10px; text-decoration:none; }
  .nav-logo-text {
    font-family:'Playfair Display',serif; font-size:24px; font-weight:900;
    color:var(--red); letter-spacing:-0.5px;
  }
  .nav-logo-text span { color:var(--charcoal); }
  .nav-right { display:flex; align-items:center; gap:12px; }
  .nav-link {
    font-size:14px; font-weight:500; color:var(--mid);
    text-decoration:none; padding:8px 14px; border-radius:8px;
    transition:background .2s;
  }
  .nav-link:hover { background:var(--light); color:var(--charcoal); }

  .profile-btn {
    width:40px; height:40px; border-radius:50%;
    background:var(--red); color:#fff; border:none;
    font-size:16px; font-weight:700; cursor:pointer;
    display:flex; align-items:center; justify-content:center;
    text-decoration:none; box-shadow:0 2px 8px rgba(232,35,42,0.35);
  }
  .profile-dropdown-wrap { position:relative; }
  .profile-dropdown {
    position:absolute; top:calc(100% + 10px); right:0;
    background:#fff; border:1px solid var(--border); border-radius:12px;
    box-shadow:0 8px 32px rgba(0,0,0,0.14);
    min-width:180px; overflow:hidden; display:none; flex-direction:column; z-index:200;
  }
  .profile-dropdown.open { display:flex; }
  .profile-dropdown a {
    display:flex; align-items:center; gap:10px;
    padding:13px 18px; text-decoration:none;
    font-size:14px; font-weight:500; color:var(--charcoal); transition:background .15s;
  }
  .profile-dropdown a:hover { background:var(--light); }
  .profile-dropdown .dd-divider { height:1px; background:var(--border); margin:2px 0; }
  .profile-dropdown .dd-logout { color:var(--red) !important; }

  /* ── PROFILE HERO ── */
  .profile-hero {
    padding: 88px 0 0;
    background:linear-gradient(135deg,#2c0a0b 0%,#5a1010 45%,#2c1a0b 100%);
    position:relative; overflow:hidden;
  }
  .profile-hero::before {
    content:''; position:absolute; inset:0;
    background:radial-gradient(circle at 70% 60%, rgba(232,35,42,0.2), transparent 50%);
  }
  .hero-inner {
    position:relative; z-index:2;
    max-width:1000px; margin:0 auto;
    padding:40px 48px 0;
    display:flex; align-items:flex-end; gap:28px;
  }
  .avatar-circle {
    width:100px; height:100px; border-radius:50%;
    background:var(--red); color:#fff;
    font-family:'Playfair Display',serif;
    font-size:40px; font-weight:900;
    display:flex; align-items:center; justify-content:center;
    border:4px solid rgba(255,255,255,0.3);
    flex-shrink:0; box-shadow:0 8px 32px rgba(0,0,0,0.35);
    margin-bottom:-24px;
  }
  .hero-text { padding-bottom:20px; }
  .hero-text h2 {
    font-family:'Playfair Display',serif;
    font-size:clamp(24px,3.5vw,34px); font-weight:900; color:#fff; margin-bottom:4px;
  }
  .hero-text p { color:rgba(255,255,255,0.65); font-size:14px; }

  /* ── STATS BAR ── */
  .stats-bar {
    background:#fff; border-bottom:1px solid var(--border);
    padding:0 48px;
  }
  .stats-inner {
    max-width:1000px; margin:0 auto;
    display:flex; gap:0; padding-top:28px;
  }
  .stat-item {
    flex:1; padding:20px 0; text-align:center;
    border-right:1px solid var(--border);
  }
  .stat-item:last-child { border-right:none; }
  .stat-val {
    font-family:'Playfair Display',serif; font-size:26px; font-weight:700;
    color:var(--red); display:block; margin-bottom:4px;
  }
  .stat-lbl { font-size:12px; color:var(--mid); font-weight:500; text-transform:uppercase; letter-spacing:.5px; }

  /* ── MAIN ── */
  .main { max-width:1000px; margin:0 auto; padding:40px 48px 80px; }

  /* Alert */
  .alert {
    border-radius:10px; padding:14px 18px;
    font-size:14px; font-weight:500; margin-bottom:28px;
    display:flex; align-items:center; gap:10px;
  }
  .alert.success { background:#e8f9ee; border:1px solid #a8e6bb; color:#1a6b3a; }
  .alert.error   { background:#fff0f0; border:1px solid #ffcccc; color:#c01a20; }

  /* Card */
  .card {
    background:#fff; border-radius:var(--radius);
    border:1.5px solid var(--border); padding:32px;
    box-shadow:var(--shadow); margin-bottom:28px;
  }
  .card-head {
    display:flex; align-items:center; gap:12px; margin-bottom:24px;
    padding-bottom:16px; border-bottom:1px solid var(--border);
  }
  .card-icon {
    width:40px; height:40px; border-radius:10px;
    background:#fff0f0; display:flex; align-items:center;
    justify-content:center; font-size:20px; flex-shrink:0;
  }
  .card-head-text h3 { font-size:17px; font-weight:700; }
  .card-head-text p  { font-size:13px; color:var(--mid); }

  /* Form */
  .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
  .form-group { display:flex; flex-direction:column; gap:6px; }
  .form-group.full { grid-column:1/-1; }
  .form-group label { font-size:13px; font-weight:600; color:var(--charcoal); }
  .form-group input, .form-group textarea {
    padding:12px 14px; border:1.5px solid var(--border); border-radius:10px;
    font-size:15px; outline:none; transition:border-color .2s;
    font-family:'Inter',sans-serif; color:var(--charcoal);
  }
  .form-group input:focus, .form-group textarea:focus { border-color:var(--red); }
  .form-group input[readonly] { background:#fafafa; color:var(--mid); cursor:not-allowed; }
  textarea { resize:vertical; min-height:80px; }
  .field-note { font-size:12px; color:#aaa; margin-top:2px; }

  .btn-save {
    margin-top:20px; padding:13px 32px;
    background:var(--red); color:#fff; border:none;
    border-radius:10px; font-size:15px; font-weight:700;
    cursor:pointer; transition:background .2s; font-family:'Inter',sans-serif;
  }
  .btn-save:hover { background:var(--red-dark); }

  /* Danger zone */
  .danger-zone .card-head .card-icon { background:#fff0f0; }
  .btn-logout {
    display:inline-flex; align-items:center; gap:8px;
    padding:12px 24px; border:1.5px solid var(--red);
    color:var(--red); border-radius:10px; font-size:14px;
    font-weight:600; text-decoration:none; transition:background .2s, color .2s;
  }
  .btn-logout:hover { background:var(--red); color:#fff; }

  /* Footer */
  footer {
    background:var(--charcoal); color:rgba(255,255,255,0.55);
    padding:28px 48px; text-align:center; font-size:13px;
  }

  @media(max-width:768px){
    nav { padding:0 18px; }
    .hero-inner { padding:32px 20px 0; gap:16px; }
    .avatar-circle { width:76px; height:76px; font-size:30px; }
    .stats-bar { padding:0 20px; }
    .stats-inner { flex-wrap:wrap; }
    .stat-item { flex:1 1 45%; border-right:none; border-bottom:1px solid var(--border); }
    .main { padding:28px 20px 60px; }
    .form-grid { grid-template-columns:1fr; }
    footer { padding:20px; }
  }
</style>
</head>
<body>

<!-- ── NAV ── -->
<nav>
  <a href="index.php" class="nav-logo-link">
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

  <div class="nav-right">
    <a href="order.php" class="nav-link">🛒 My Orders</a>
    <div class="profile-dropdown-wrap" id="profileWrap">
      <button class="profile-btn" id="profileBtn"><?php echo $initials; ?></button>
      <div class="profile-dropdown" id="profileDropdown">
        <a href="profile.php">👤 &nbsp;My Profile</a>
        <a href="order.php">🛒 &nbsp;My Orders</a>
        <div class="dd-divider"></div>
        <a href="index.html" class="dd-logout">Logout</a>
      </div>
    </div>
  </div>
</nav>

<!-- ── PROFILE HERO ── -->
<div class="profile-hero">
  <div class="hero-inner">
    <div class="avatar-circle"><?php echo $initials; ?></div>
    <div class="hero-text">
      <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
      <p><?php echo htmlspecialchars($user['email']); ?> &nbsp;·&nbsp; Member since
        <?php
          $col = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
          echo ($col && $col->num_rows>0 && !empty($user['created_at']))
            ? date('F Y', strtotime($user['created_at']))
            : '2025';
        ?>
      </p>
    </div>
  </div>
</div>

<!-- ── STATS BAR ── -->
<div class="stats-bar">
  <div class="stats-inner">
    <div class="stat-item">
      <span class="stat-val"><?php echo $total_orders; ?></span>
      <span class="stat-lbl">Orders Placed</span>
    </div>
    <div class="stat-item">
      <span class="stat-val">₹<?php echo number_format($total_spent,0); ?></span>
      <span class="stat-lbl">Total Spent</span>
    </div>
    <div class="stat-item">
      <span class="stat-val" style="font-size:18px;"><?php echo htmlspecialchars($fav_rest); ?></span>
      <span class="stat-lbl">Favourite Restaurant</span>
    </div>
  </div>
</div>

<!-- ── MAIN ── -->
<div class="main">

  <?php if(!empty($msg_text)): ?>
  <div class="alert <?php echo $msg_type; ?>">
    <?php echo $msg_type==='success' ? '✅' : '❌'; ?>
    <?php echo htmlspecialchars($msg_text); ?>
  </div>
  <?php endif; ?>

  <!-- Personal Info -->
  <div class="card">
    <div class="card-head">
      <div class="card-icon">👤</div>
      <div class="card-head-text">
        <h3>Personal Information</h3>
        <p>Update your name, phone and address</p>
      </div>
    </div>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name"
            value="<?php echo htmlspecialchars($user['full_name']); ?>" required/>
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly/>
          <span class="field-note">Email cannot be changed</span>
        </div>
        <div class="form-group">
          <label>Phone Number</label>
          <input type="tel" name="phone" placeholder="e.g. 9876543210"
            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"/>
        </div>
        <div class="form-group">
          <label>User ID</label>
          <input type="text" value="#<?php echo $user_id; ?>" readonly/>
        </div>
        <div class="form-group full">
          <label>Delivery Address</label>
          <textarea name="address" placeholder="Street, City, State – PIN"><?php
            echo htmlspecialchars($user['address'] ?? '');
          ?></textarea>
        </div>
      </div>
      <button type="submit" name="update_profile" class="btn-save">💾 Save Changes</button>
    </form>
  </div>

  <!-- Change Password -->
  <div class="card">
    <div class="card-head">
      <div class="card-icon">🔒</div>
      <div class="card-head-text">
        <h3>Change Password</h3>
        <p>Update your account password</p>
      </div>
    </div>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group full">
          <label>Current Password</label>
          <input type="password" name="current_password" placeholder="Enter current password" required/>
        </div>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="new_password" placeholder="Min. 6 characters" required/>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" placeholder="Re-enter new password" required/>
        </div>
      </div>
      <button type="submit" name="change_password" class="btn-save">🔑 Update Password</button>
    </form>
  </div>

  <!-- Danger Zone -->
  <div class="card danger-zone">
    <div class="card-head">
      <div class="card-icon">🚪</div>
      <div class="card-head-text">
        <h3>Session</h3>
        <p>Sign out of your account</p>
      </div>
    </div>
    <a href="index.html" class="btn-logout">🚪 &nbsp;Logout from BHOJANAM</a>
  </div>

</div><!-- /main -->

<footer>
  &copy; 2026 BHOJANAM. | T.Y.B.Sc.(CS) Project | Savitribai Phule Pune University |
  Developed by Nagesh Manikrao Shinde
</footer>

<script>
  const btn  = document.getElementById('profileBtn');
  const drop = document.getElementById('profileDropdown');
  btn.addEventListener('click',(e)=>{ e.stopPropagation(); drop.classList.toggle('open'); });
  document.addEventListener('click', ()=> drop.classList.remove('open'));
</script>
</body>
</html>