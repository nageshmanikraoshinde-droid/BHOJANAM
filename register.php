
<?php
$conn = new mysqli("localhost","root","","bhojanam");

if($conn->connect_error){
    die("Connection Failed : ".$conn->connect_error);
}

$message = "";

if(isset($_POST['register']))
{
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $city = trim($_POST['city']);
    $password = trim($_POST['password']);

    if(empty($full_name) || empty($email) || empty($phone) || empty($city) || empty($password))
    {
        $message = "All fields are required!";
    }
    else
    {
        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s",$email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0)
        {
            $message = "Email already registered!";
        }
        else
        {
            $stmt = $conn->prepare("INSERT INTO users(full_name,email,phone,city,password) VALUES(?,?,?,?,?)");
            $stmt->bind_param("sssss",$full_name,$email,$phone,$city,$password);

            if($stmt->execute())
            {
                $message = "Registration Successful!";
            }
            else
            {
                $message = "Registration Failed!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>BHOJANAM Register</title>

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
background:#fff;
padding:30px;
border-radius:15px;
box-shadow:0 5px 20px rgba(0,0,0,0.15);
}

.logo{
          font-family: 'Playfair Display', serif;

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
color:green;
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
</style>
</head>

<body>

<div class="container">

<div class="logo">BHOJANAM.</div>

<h2>Create Account</h2>

<div class="message">
<?php echo $message; ?>
</div>

<form method="POST">

<label>Full Name</label>
<input type="text" name="full_name" required>

<label>Email</label>
<input type="email" name="email" required>

<label>Phone</label>
<input type="text" name="phone" required>

<label>City</label>
<input type="text" name="city" required>

<label>Password</label>
<input type="password" name="password" required>

<button type="submit" name="register">
Register
</button>

</form>
  <p>
                    Already have an account?
                    <a href="login.php">Login Here</a>
                </p>
</div>

</body>
</html>

