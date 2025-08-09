<?php
session_start();

$successMessage = '';
$errorMessage = '';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $successMessage = "Registration successful!";
    if (isset($_GET['email'])) {
        if ($_GET['email'] === 'sent') {
            $successMessage .= " Welcome email sent successfully.";
        } else {
            $errorMessage = "Registration completed, but we failed to send the welcome email.";
        }
    }
}

if (isset($_GET['error'])) {
    $errorMessage = htmlspecialchars($_GET['error']);
}
?>

<?php include 'includes/header.php'; ?>

<style>
  body {
    background: #f8f9fa;
  }
  .register-card {
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    background: white;
    padding: 2rem;
  }
  .register-card h2 {
    font-weight: 700;
    margin-bottom: 1.5rem;
  }
  .form-control:focus {
    box-shadow: none;
    border-color: #0d6efd;
  }
  .input-group-text {
    background: #f1f3f5;
    border: none;
    border-right: 1px solid #dee2e6;
  }
  .btn-primary {
    border-radius: 8px;
    font-weight: 600;
    padding: 10px;
  }
  .alert-success {
    background: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
    text-align: center;
  }
  .alert-error {
    background: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
    text-align: center;
  }
</style>

<div class="container d-flex justify-content-center align-items-center mt-5 mb-5">
  <div class="col-md-6 col-lg-5">

    <div class="register-card">
      <h2 class="text-center">Create Your Account</h2>

      <?php if ($successMessage): ?>
        <div class="alert-success"><?= htmlspecialchars($successMessage) ?></div>
      <?php endif; ?>

      <?php if ($errorMessage): ?>
        <div class="alert-error"><?= htmlspecialchars($errorMessage) ?></div>
      <?php endif; ?>

      <form id="registerForm" action="process_register.php" method="POST">
        <div class="mb-3">
          <label for="fullname" class="form-label">Full Name</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="fullname" id="fullname" class="form-control" placeholder="Enter your full name" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="phone" class="form-label">Phone Number</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
            <input
              type="text"
              name="phone"
              id="phone"
              class="form-control"
              placeholder="e.g. 0781234567"
              maxlength="10"
              inputmode="numeric"
              pattern="[0-9]*"
              required
            >
          </div>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label">Email address</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="password" class="form-control" placeholder="********" required>
          </div>
          <small class="form-text text-muted">At least 8 characters, include uppercase, lowercase, number, and symbol.</small>
        </div>

        <input type="hidden" name="role" value="member">
        <button type="submit" class="btn btn-primary w-100">Register</button>
        <p class="text-center mt-3">Already have an account? <a href="login.php">Login</a></p>
      </form>
    </div>
  </div>
</div>

<!-- Client-side validation -->
<script>
  // Allow only digits in phone input
  document.getElementById('phone').addEventListener('input', function () {
    this.value = this.value.replace(/[^0-9]/g, '');
  });

  // Validate form on submit
  document.getElementById('registerForm').addEventListener('submit', function(e) {
    const phone = document.getElementById('phone').value.trim();
    const password = document.getElementById('password').value;

    const phonePattern = /^[0-9]{10}$/;
    const hasUpper = /[A-Z]/.test(password);
    const hasLower = /[a-z]/.test(password);
    const hasDigit = /[0-9]/.test(password);
    const hasSymbol = /[\W_]/.test(password);
    const passwordLength = password.length >= 8;

    let errorMsg = '';

    if (!phonePattern.test(phone)) {
      errorMsg += 'Phone number must be exactly 10 digits.\n';
    }

    if (!(hasUpper && hasLower && hasDigit && hasSymbol && passwordLength)) {
      errorMsg += 'Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.\n';
    }

    if (errorMsg) {
      e.preventDefault();
      alert(errorMsg);
    }
  });
</script>

<?php include 'includes/footer.php'; ?>
