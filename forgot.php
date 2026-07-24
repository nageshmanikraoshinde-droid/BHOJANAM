<?php
session_start();

$conn = new mysqli("localhost","root","","bhojanam");

if($conn->connect_error){
    die("Connection Failed : ".$conn->connect_error);
}

$message = "";
$message_type = "";
$show_reset_form = false;
$email = "";

// Check if email is passed from login page
if(isset($_SESSION['forgot_email']) && !empty($_SESSION['forgot_email'])){
    $email = $_SESSION['forgot_email'];
    unset($_SESSION['forgot_email']);
}

// Check if email is passed via GET
if(isset($_GET['email']) && !empty($_GET['email'])){
    $email = $_GET['email'];
}

// Handle password reset request
if(isset($_POST['send_reset'])){
    $email = trim($_POST['email']);
    
    if(empty($email)){
        $message = "Please enter your email address!";
        $message_type = "error";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            // Generate a unique reset token
            $reset_token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database (you need to add reset_token and reset_expiry columns)
            $update = $conn->prepare("UPDATE users SET reset_token=?, reset_expiry=? WHERE email=?");
            $update->bind_param("sss", $reset_token, $expiry, $email);
            
            if($update->execute()){
                $message = "✅ Password reset link has been sent to your email!";
                $message_type = "success";
                $show_reset_form = true;
            } else {
                $message = "❌ Failed to process request. Please try again.";
                $message_type = "error";
            }
        } else {
            $message = "❌ Email not found in our system!";
            $message_type = "error";
        }
    }
}

// Handle password update
if(isset($_POST['reset_password'])){
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $token = trim($_POST['token']);
    
    if(empty($new_password) || empty($confirm_password)){
        $message = "Please fill all fields!";
        $message_type = "error";
    } elseif($new_password !== $confirm_password){
        $message = "Passwords do not match!";
        $message_type = "error";
    } elseif(strlen($new_password) < 6){
        $message = "Password must be at least 6 characters long!";
        $message_type = "error";
    } else {
        // Verify token and update password
        $verify = $conn->prepare("SELECT email FROM users WHERE reset_token=? AND reset_expiry > NOW()");
        $verify->bind_param("s", $token);
        $verify->execute();
        $result = $verify->get_result();
        
        if($result->num_rows > 0){
            $row = $result->fetch_assoc();
            $email = $row['email'];
            
            // Update password (in a real app, you would hash the password)
            $update = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expiry=NULL WHERE email=?");
            $update->bind_param("ss", $new_password, $email);
            
            if($update->execute()){
                $message = "✅ Password reset successfully! You can now login.";
                $message_type = "success";
                $show_reset_form = false;
            } else {
                $message = "❌ Failed to reset password. Please try again.";
                $message_type = "error";
            }
        } else {
            $message = "❌ Invalid or expired reset link!";
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Forgot Password - BHOJANAM</title>
<style>
*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Arial,sans-serif;
}

body{
background:#FFF9F4;
display:flex;
justify-content:center;
align-items:center;
min-height:100vh;
}

.container{
width:420px;
background:white;
padding:30px;
border-radius:15px;
box-shadow:0 5px 20px rgba(0,0,0,0.15);
}

.logo{
text-align:center;
font-size:32px;
font-weight:bold;
color:#E8232A;
margin-bottom:10px;
}

h2{
text-align:center;
color:#E8232A;
margin-bottom:20px;
}

.subtitle{
text-align:center;
color:#666;
font-size:14px;
margin-bottom:20px;
line-height:1.6;
}

.message{
text-align:center;
margin-bottom:15px;
font-weight:bold;
padding:10px;
border-radius:8px;
}

.message.success{
color:#155724;
background-color:#d4edda;
border:1px solid #c3e6cb;
}

.message.error{
color:#721c24;
background-color:#f8d7da;
border:1px solid #f5c6cb;
}

.message.info{
color:#0c5460;
background-color:#d1ecf1;
border:1px solid #bee5eb;
}

label{
display:block;
margin-bottom:5px;
font-weight:bold;
color:#333;
}

input{
width:100%;
padding:12px;
margin-bottom:15px;
border:1px solid #ddd;
border-radius:8px;
transition:border-color 0.3s;
font-size:14px;
}

input:focus{
outline:none;
border-color:#E8232A;
box-shadow:0 0 0 3px rgba(232,35,42,0.1);
}

button{
width:100%;
padding:12px;
background:#E8232A;
color:white;
border:none;
border-radius:8px;
font-size:16px;
font-weight:bold;
cursor:pointer;
transition:background 0.3s;
}

button:hover{
background:#c01a20;
}

button:disabled{
opacity:0.6;
cursor:not-allowed;
}

p{
margin-top:15px;
text-align:center;
color:#666;
}

a{
text-decoration:none;
color:#E8232A;
font-weight:bold;
transition:color 0.3s;
}

a:hover{
color:#c01a20;
text-decoration:underline;
}

.back-link{
display:block;
text-align:center;
margin-top:15px;
}

.requirements{
font-size:12px;
color:#666;
margin-top:-10px;
margin-bottom:15px;
padding-left:5px;
}

.hidden{
display:none;
}

/* Responsive */
@media(max-width:480px){
    .container{
        width:90%;
        padding:20px;
    }
    
    .logo{
        font-size:28px;
    }
}
</style>
</head>
<body>

<div class="container">

<div class="logo">BHOJANAM.</div>

<h2>🔑 Forgot Password</h2>

<?php if(!$show_reset_form && !isset($_GET['token'])): ?>
    <p class="subtitle">
        Enter your registered email address and we'll send you<br>
        a link to reset your password.
    </p>
<?php endif; ?>

<?php if(!empty($message)): ?>
    <div class="message <?php echo $message_type; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<?php if(isset($_GET['token']) && !empty($_GET['token'])): ?>
    <!-- Reset Password Form -->
    <form method="POST">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
        
        <label>New Password</label>
        <input type="password" name="new_password" required minlength="6">
        <div class="requirements">Password must be at least 6 characters</div>
        
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required>
        
        <button type="submit" name="reset_password">
            🔄 Reset Password
        </button>
    </form>
    
    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>

<?php elseif($show_reset_form && $message_type == 'success'): ?>
    <!-- Success message after sending reset link -->
    <div style="text-align:center;padding:20px 0;">
        <span style="font-size:60px;display:block;margin-bottom:16px;">📧</span>
        <p style="font-size:16px;color:#333;font-weight:bold;margin-bottom:10px;">
            Check your email!
        </p>
        <p style="font-size:14px;color:#666;line-height:1.6;">
            We've sent a password reset link to<br>
            <strong><?php echo htmlspecialchars($email); ?></strong>
        </p>
        <div style="margin-top:20px;">
            <a href="login.php" style="display:inline-block;padding:10px 30px;background:#E8232A;color:#fff;border-radius:8px;text-decoration:none;font-weight:bold;">
                Back to Login
            </a>
        </div>
    </div>

<?php elseif($message_type == 'success' && strpos($message, 'reset successfully') !== false): ?>
    <!-- Success message after password reset -->
    <div style="text-align:center;padding:20px 0;">
        <span style="font-size:60px;display:block;margin-bottom:16px;">✅</span>
        <p style="font-size:16px;color:#333;font-weight:bold;margin-bottom:10px;">
            Password Reset Successful!
        </p>
        <p style="font-size:14px;color:#666;line-height:1.6;">
            You can now login with your new password.
        </p>
        <div style="margin-top:20px;">
            <a href="login.php" style="display:inline-block;padding:10px 30px;background:#E8232A;color:#fff;border-radius:8px;text-decoration:none;font-weight:bold;">
                Login Now
            </a>
        </div>
    </div>

<?php else: ?>
    <!-- Send Reset Link Form -->
    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email" required 
               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
               placeholder="Enter your registered email">
        
        <button type="submit" name="send_reset">
            📧 Send Reset Link
        </button>
    </form>
    
    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
    
    <p style="margin-top:15px;font-size:13px;color:#999;">
        Remember your password? <a href="login.php">Login here</a>
    </p>
<?php endif; ?>

</div>

<script>
// ── Password validation ──────────────────────────────────────────────────
document.querySelectorAll('input[type="password"]').forEach(input => {
    input.addEventListener('input', function() {
        if(this.name === 'new_password' || this.id === 'new_password') {
            const confirmInput = document.querySelector('input[name="confirm_password"]');
            if(confirmInput && confirmInput.value) {
                if(this.value !== confirmInput.value) {
                    confirmInput.style.borderColor = 'red';
                } else {
                    confirmInput.style.borderColor = 'green';
                }
            }
        }
        
        if(this.name === 'confirm_password') {
            const newPass = document.querySelector('input[name="new_password"]');
            if(newPass && this.value) {
                if(this.value !== newPass.value) {
                    this.style.borderColor = 'red';
                } else {
                    this.style.borderColor = 'green';
                }
            }
        }
    });
});

// ── Auto-focus email field ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const emailInput = document.querySelector('input[name="email"]');
    if(emailInput) {
        emailInput.focus();
    }
});

// ── Disable submit button after click to prevent double submission ──────
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        const buttons = this.querySelectorAll('button[type="submit"]');
        buttons.forEach(btn => {
            btn.disabled = true;
            btn.textContent = '⏳ Please wait...';
        });
    });
});
</script>

</body>
</html>