<?php
session_start();
require_once __DIR__ . "/config/db.php";

//  Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// DELETE EXPENSE (FIXED)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $stmt = $conn->prepare("DELETE FROM expenses WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ADD EXPENSE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title']);
    $amount = floatval($_POST['amount']);
    $category = $_POST['category'];
    $date = $_POST['date'];

    if ($title && $amount && $date && $category) {

        $stmt = $conn->prepare("INSERT INTO expenses (user_id, title, amount, category, expense_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isdss", $user_id, $title, $amount, $category, $date);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Initialize
$expenses = [];
$total = 0;
$monthlyTotals = [];

//  Fetch data
$stmt = $conn->prepare("SELECT id, title, amount, category, expense_date 
                        FROM expenses 
                        WHERE user_id=? 
                        ORDER BY expense_date DESC");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $expenses[] = $row;
    $total += $row['amount'];

    $month = date("F Y", strtotime($row['expense_date']));
    if (!isset($monthlyTotals[$month])) {
        $monthlyTotals[$month] = 0;
    }
    $monthlyTotals[$month] += $row['amount'];
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
<title>TrackWise Expenses</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#556B2F; font-family:Arial; }
.card { border-radius:15px; }
.table thead { background:#3d4f1c; color:white; }
.total-box { font-size:20px; font-weight:bold; text-align:right; }
.month-box {
    background:#f8f9fa;
    padding:10px;
    border-radius:10px;
    margin-bottom:5px;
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

<!-- ADD FORM -->
<form method="POST" class="row g-3 mb-4">

<div class="col-md-3">
<input type="text" name="title" class="form-control" placeholder="Title" required>
</div>

<div class="col-md-2">
<input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount" required>
</div>

<div class="col-md-3">
<select name="category" class="form-control" required>
    <option value="">Select Category</option>
    <option>Food</option>
    <option>Transportation</option>
    <option>Health</option>
    <option>Entertainment</option>
    <option>Savings</option>
    <option>Education</option>
    <option>Shopping</option>
    <option>Bills</option>
</select>
</div>

<div class="col-md-2">
<input type="date" name="date" class="form-control" required>
</div>

<div class="col-md-2">
<button type="submit" class="btn btn-success w-100">Add</button>
</div>

</form>

<?php if (!empty($expenses)) { ?>

<h5> Monthly Expenses</h5>

<?php foreach ($monthlyTotals as $month => $amt) { ?>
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
<th>Action</th>
</tr>
</thead>

<tbody>

<?php $i=1; foreach ($expenses as $row) { ?>
<tr>
<td><?php echo $i++; ?></td>
<td><?php echo htmlspecialchars($row['title']); ?></td>
<td>₹ <?php echo number_format($row['amount'],2); ?></td>
<td><?php echo $row['category']; ?></td>
<td><?php echo $row['expense_date']; ?></td>
<td>
<a href="?delete=<?php echo $row['id']; ?>" 
class="btn btn-danger btn-sm"
onclick="return confirm('Delete this expense?')">
Delete
</a>
</td>
</tr>
<?php } ?>

</tbody>
</table>

<div class="total-box">
Total Spent: ₹ <?php echo number_format($total,2); ?>
</div>

<?php } else { ?>
<p>No expenses added yet.</p>
<?php } ?>

<a href="dashboard.php" class="btn btn-dark mt-3">← Back</a>

</div>
</div>

</body>
</html>