<?php
// registration_success.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registration Successful</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" />

  <style>
    body {
      background: #f8f9fa;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
      font-family: Arial, sans-serif;
    }
    .success-message {
      background: linear-gradient(90deg, #4caf50, #388e3c);
      color: white;
      padding: 2rem 3rem;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
      max-width: 480px;
      text-align: center;
    }
    .success-message i {
      font-size: 3rem;
      margin-bottom: 1rem;
      display: block;
    }
    .success-message a {
      color: #dff0d8;
      font-weight: 700;
      text-decoration: underline;
    }
    .success-message a:hover {
      color: #bbd8bb;
      text-decoration: none;
    }
  </style>
</head>
<body>

  <div class="success-message">
    <i class="bi bi-check-circle-fill"></i>
    <h2>Registration Successful!</h2>
    <p>You may now <a href="login.php">log in</a> to your account.</p>
  </div>

  <!-- Bootstrap JS Bundle (Popper + Bootstrap JS) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
