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

// Fetch orders from myorder table
$orders = [];

$check = $conn->query("SHOW TABLES LIKE 'myorder'");
if ($check && $check->num_rows > 0) {

    $stmt = $conn->prepare("
        SELECT * 
        FROM myorder 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $orders = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders - Bhojanam</title>
    <style>
        body {
            font-family: Arial;
            background: #f5f5f5;
            padding: 30px;
        }
        h2 {
            text-align: center;
        }
        table {
            width: 100%;
            background: #fff;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }
        th {
            background: #E8232A;
            color: white;
        }
        .status {
            padding: 5px 10px;
            border-radius: 5px;
            color: white;
            font-size: 12px;
        }
        .Pending { background: orange; }
        .Delivered { background: green; }
        .Cancelled { background: red; }
        .empty {
            text-align: center;
            margin-top: 50px;
            font-size: 18px;
            color: gray;
        }
    </style>
</head>
<body>

<h2>📋 My Order History</h2>

<?php if (count($orders) > 0): ?>

<table>
    <tr>
        <th>ID</th>
        <th>Restaurant</th>
        <th>Items</th>
        <th>Total (₹)</th>
        <th>Status</th>
        <th>Date</th>
    </tr>

    <?php foreach ($orders as $row): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['restaurant_name']) ?></td>
        <td><?= htmlspecialchars($row['items']) ?></td>
        <td>₹<?= $row['total_amount'] ?></td>
        <td>
            <span class="status <?= $row['status'] ?>">
                <?= $row['status'] ?>
            </span>
        </td>
        <td><?= $row['created_at'] ?></td>
    </tr>
    <?php endforeach; ?>

</table>

<?php else: ?>
    <div class="empty">No orders found yet 🍽️</div>
<?php endif; ?>

</body>
</html>