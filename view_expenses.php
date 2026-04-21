<?php
session_start();
include_once __DIR__ . "/config/db.php";

// DEBUG MODE (shows errors)
error_reporting(E_ALL);
ini_set('display_errors', 1);

//  FIX: if session not set, use test user
$user_id = $_SESSION['user_id'] ?? 1;

$expenses = [];
$total = 0;

// CHECK DB CONNECTION
if (!$conn) {
    die("Database connection failed");
}

// Fetch expenses
$stmt = $conn->prepare("SELECT id, title, amount, category, expense_date 
                        FROM expenses 
                        WHERE user_id=? 
                        ORDER BY expense_date DESC");

if (!$stmt) {
    die("Query error: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $expenses[] = $row;
    $total += $row['amount'];
}
$stmt->close();

// Monthly totals
$monthlyTotals = [];

foreach ($expenses as $row) {
    $month = date("F Y", strtotime($row['expense_date']));
    if (!isset($monthlyTotals[$month])) {
        $monthlyTotals[$month] = 0;
    }
    $monthlyTotals[$month] += $row['amount'];
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Your Expenses | TrackWise</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#556B2F; font-family:Arial; }
.card { border-radius:15px; }
.table thead { background:#3d4f1c; color:white; }
.total-box { font-size:20px; font-weight:bold; text-align:right; }
.month-box {
    background:#f8f9fa;
    padding:15px;
    border-radius:10px;
    margin-bottom:10px;
    display:flex;
    justify-content:space-between;
    font-weight:bold;
}
</style>

</head>
<body>

<div class="container py-5">
<div class="card shadow-lg p-4">

<h3 class="mb-4"> Your Expenses</h3>

<?php if (!empty($expenses)) { ?>

<h5 class="mb-3">Monthly Expenses</h5>

<?php foreach($monthlyTotals as $month => $amt){ ?>
<div class="month-box">
<span><?php echo $month; ?></span>
<span>₹ <?php echo number_format($amt,2); ?></span>
</div>
<?php } ?>

<hr>

<table class="table table-bordered table-hover">
<thead>
<tr>
<th>#</th>
<th>Title</th>
<th>Amount</th>
<th>Category</th>
<th>Date</th>
</tr>
</thead>

<tbody>

<?php $i=1; foreach($expenses as $row){ ?>
<tr>
<td><?php echo $i++; ?></td>
<td><?php echo htmlspecialchars($row['title']); ?></td>
<td>₹ <?php echo number_format($row['amount'],2); ?></td>
<td><?php echo htmlspecialchars($row['category']); ?></td>
<td><?php echo $row['expense_date']; ?></td>
</tr>
<?php } ?>

</tbody>
</table>

<div class="total-box">
Total Spent: ₹ <?php echo number_format($total,2); ?>
</div>

<?php } else { ?>

<p style="color:white;"> No expenses found for this user.</p>

<?php } ?>

<a href="dashboard.php" class="btn btn-dark mt-3">← Back to Dashboard</a>

</div>
</div>

</body>
</html>