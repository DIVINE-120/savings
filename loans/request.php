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
  <h3>Request a Loan</h3>

  <form method="POST" action="request.php">
    <div class="mb-3">
      <label for="amount" class="form-label">Loan Amount (RWF)</label>
      <input type="number" class="form-control" id="amount" name="amount" required>
    </div>
    <div class="mb-3">
      <label for="purpose" class="form-label">Purpose</label>
      <textarea class="form-control" id="purpose" name="purpose" rows="3" required></textarea>
    </div>
    <button type="submit" class="btn btn-success">Submit Loan Request</button>
  </form>

  <?php
  if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userId = $_SESSION['user_id'];
    $amount = $_POST['amount'];
    $purpose = $_POST['purpose'];

    $stmt = $conn->prepare("INSERT INTO loans (user_id, amount, purpose, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("ids", $userId, $amount, $purpose);

    if ($stmt->execute()) {
      echo "<div class='alert alert-success mt-3'>Your loan request has been submitted and is awaiting approval.</div>";
    } else {
      echo "<div class='alert alert-danger mt-3'>Submission failed. Please try again.</div>";
    }
  }
  ?>

</div>

<?php include '../includes/footer.php'; ?>
