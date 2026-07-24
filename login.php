
<?php
session_start();

$conn = new mysqli("localhost","root","","bhojanam");

if($conn->connect_error){
    die("Connection Failed : ".$conn->connect_error);
}

$message = "";

if(isset($_POST['login']))
{
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($email) || empty($password))
    {
        $message = "Please fill all fields!";
    }
    else
    {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0)
        {
            $row = $result->fetch_assoc();

            // Check password
            if($password == $row['password'])
            {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['email'] = $row['email'];

                // Redirect to order page
                header("Location: order.php");
                exit();
            }
            else
            {
                $message = "Incorrect Password!";
            }
        }
        else
        {
            $message = "Email not registered!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>BHOJANAM Login</title>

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
height:100vh;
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

.message{
text-align:center;
margin-bottom:15px;
font-weight:bold;
color:red;
}

label{
display:block;
margin-bottom:5px;
font-weight:bold;
}

input{
width:100%;
padding:12px;
margin-bottom:15px;
border:1px solid #ddd;
border-radius:8px;
}

input:focus{
outline:none;
border-color:#E8232A;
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
}

button:hover{
background:#c01a20;
}

p{
margin-top:15px;
text-align:center;
}

a{
text-decoration:none;
color:#E8232A;
font-weight:bold;
}
</style>

</head>
<body>

<div class="container">

<div class="logo">BHOJANAM.</div>

<h2>Login</h2>

<div class="message">
<?php echo $message; ?>
</div>

<form method="POST">

<label>Email</label>
<input type="email" name="email" required>

<label>Password</label>
<input type="password" name="password" required>

<button type="submit" name="login">
Login
</button>
<hr>
<hr>
<button style="background:#E8232A; border:none; padding:8px 16px; border-radius:5px; cursor:pointer;">
    <a href="forgot.php" style="color:white; text-decoration:none;">Forgot Password</a>
</button>

</form>

<p>
Don't have an account?
<a href="register.php">Register Here</a>
</p>

</div>

</body>
</html>

