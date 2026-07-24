<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "bhojanam");
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

$message = "";

/* ================= INSERT ORDER ================= */
if (isset($_POST['place_order'])) {

    $restaurant = $_POST['restaurant']; // optional now
    $itemsArr   = $_POST['items'] ?? [];

    $items = implode(", ", $itemsArr);
    $total = floatval($_POST['total']);

    $stmt = $conn->prepare("
        INSERT INTO myorder (user_id, restaurant_name, items, total_amount, status, created_at)
        VALUES (?, ?, ?, ?, 'Pending', NOW())
    ");

    $stmt->bind_param("issd", $user_id, $restaurant, $items, $total);

    if ($stmt->execute()) {
        $message = "success";
    } else {
        $message = "error";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Place Order</title>

    <style>
        body{
            font-family:Arial;
            background:#f5f5f5;
            padding:30px;
        }

        .box{
            background:#fff;
            padding:25px;
            width:450px;
            margin:auto;
            border-radius:10px;
            box-shadow:0 5px 20px rgba(0,0,0,0.1);
        }

        label{
            font-weight:bold;
            display:block;
            margin-top:10px;
        }

        select,input{
            width:100%;
            padding:10px;
            margin-top:5px;
            border:1px solid #ccc;
            border-radius:6px;
        }

        button{
            width:100%;
            margin-top:15px;
            padding:12px;
            background:#E8232A;
            color:#fff;
            border:none;
            border-radius:6px;
            cursor:pointer;
        }

        button:hover{
            background:#c01a20;
        }

        .item-box{
            max-height:220px;
            overflow:auto;
            border:1px solid #ddd;
            padding:10px;
            border-radius:6px;
            margin-top:5px;
            background:#fafafa;
        }

        .total-box{
            font-size:18px;
            font-weight:bold;
            margin-top:10px;
            color:green;
        }

        .msg{
            text-align:center;
            font-weight:bold;
            margin-bottom:10px;
        }

        .success{color:green;}
        .error{color:red;}
    </style>
</head>

<body>

<h2 style="text-align:center;">🍽️ Place Your Order</h2>

<div class="box">

<?php if($message=="success") echo "<div class='msg success'>Order Placed 🎉</div>"; ?>
<?php if($message=="error") echo "<div class='msg error'>Failed ❌</div>"; ?>

<form method="POST">

    <!-- Restaurant optional -->
  <label>Restaurant</label>
    <select name="restaurant" id="restaurant" onchange="loadMenu()" required>
        <option value="">Select Restaurant</option>
        <option value="Paradise Biryani">Paradise Biryani</option>
        <option value="Crust & Co.">Crust & Co.</option>
        <option value="Burger Bros">Burger Bros</option>
        <option value="Sushi Studio">Sushi Studio</option>
    </select>

    <!-- ALL ITEMS -->
    <label>Select Items</label>

    <div class="item-box" id="itemsBox">

        <!-- ALL ITEMS (NOT DEPEND ON RESTAURANT) -->
        <label><input type="checkbox" value="Chicken Biryani" data-price="220" onclick="calcTotal()"> Chicken Biryani (₹220)</label><br>
        <label><input type="checkbox" value="Veg Biryani" data-price="180" onclick="calcTotal()"> Veg Biryani (₹180)</label><br>
        <label><input type="checkbox" value="Veg Pizza" data-price="200" onclick="calcTotal()"> Veg Pizza (₹200)</label><br>
        <label><input type="checkbox" value="Chicken Pizza" data-price="260" onclick="calcTotal()"> Chicken Pizza (₹260)</label><br>
        <label><input type="checkbox" value="Burger" data-price="120" onclick="calcTotal()"> Burger (₹120)</label><br>
        <label><input type="checkbox" value="Chicken Burger" data-price="150" onclick="calcTotal()"> Chicken Burger (₹150)</label><br>
        <label><input type="checkbox" value="Sushi" data-price="300" onclick="calcTotal()"> Sushi (₹300)</label><br>
        <label><input type="checkbox" value="Veg Sushi" data-price="250" onclick="calcTotal()"> Veg Sushi (₹250)</label><br>

    </div>

    <!-- TOTAL -->
    <label>Total Amount</label>
    <input type="text" name="total" id="total" readonly>
    <div class="total-box" id="totalText">₹0</div>

    <!-- hidden items -->
    <input type="hidden" name="items[]" id="itemsHidden">

    <button type="submit" name="place_order">Place Order</button>

</form>

</div>

<script>

function calcTotal(){
    let checkboxes = document.querySelectorAll("#itemsBox input[type=checkbox]");
    let total = 0;
    let selectedItems = [];

    checkboxes.forEach(cb=>{
        if(cb.checked){
            total += Number(cb.dataset.price);
            selectedItems.push(cb.value);
        }
    });

    document.getElementById("total").value = total;
    document.getElementById("totalText").innerText = "₹" + total;

    // store items
    document.getElementById("itemsHidden").value = selectedItems.join(",");
}

</script>

</body>
</html>