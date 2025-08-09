<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: ../login.php");
  exit();
}
include '../config/db.php';
include '../includes/header.php';
?>

<div class="container mt-5 mb-5">
  <h3>Declare a Contribution</h3>
  <p class="text-muted">Use this form to notify the accountant after paying via mobile money or bank.</p>

  <form method="POST" action="submit.php">
    <div class="mb-3">
      <label for="amount" class="form-label">Amount (RWF)</label>
      <input type="number" class="form-control" id="amount" name="amount" required>
    </div>
    <div class="mb-3">
      <label for="date" class="form-label">Date Paid</label>
      <input type="date" class="form-control" id="date" name="date" required>
    </div>
    <button type="submit" class="btn btn-primary">Submit Declaration</button>
  </form>

  <?php
  if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userId = $_SESSION['user_id'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];

    $stmt = $conn->prepare("INSERT INTO contributions (user_id, amount, date_contributed, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("ids", $userId, $amount, $date);

    if ($stmt->execute()) {
      echo "<div class='alert alert-success mt-3'>Your contribution has been submitted and is awaiting approval.</div>";
    } else {
      echo "<div class='alert alert-danger mt-3'>Submission failed. Please try again.</div>";
    }
  }
  ?>

</div>

<?php include '../includes/footer.php'; ?>
