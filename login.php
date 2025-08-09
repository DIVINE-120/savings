<?php
session_start();
$error = isset($_SESSION['login_error']) ? $_SESSION['login_error'] : '';
unset($_SESSION['login_error']);
?>

<?php include 'includes/header.php'; ?>

<style>
  body {
    background: #f8f9fa;
  }
  .login-card {
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    background: white;
    padding: 2rem;
  }
  .login-card h2 {
    font-weight: 700;
    margin-bottom: 1.5rem;
  }
  .form-control:focus {
    box-shadow: none;
    border-color: #198754;
  }
  .input-group-text {
    background: #f1f3f5;
    border: none;
    border-right: 1px solid #dee2e6;
  }
  .btn-success {
    border-radius: 8px;
    font-weight: 600;
    padding: 10px;
  }
</style>

<div class="container d-flex justify-content-center align-items-center mt-5 mb-5">
  <div class="col-md-6 col-lg-5">
    <div class="login-card">
      <h2 class="text-center">Login to Your Account</h2>
      
      <!-- Error on login -->
      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- Success after registration -->
      <?php if (isset($_GET['register']) && $_GET['register'] === 'success'): ?>
        <div class="alert alert-success">Account created! You can now log in.</div>
      <?php endif; ?>

      <!-- Message after logout -->
      <?php if (isset($_GET['logged_out']) && $_GET['logged_out'] == 1): ?>
        <div class="alert alert-info">You have been logged out successfully.</div>
      <?php endif; ?>

      <form action="process_login.php" method="POST">
        
        <!-- Email -->
        <div class="mb-3">
          <label for="email" class="form-label">Email address</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" required>
          </div>
        </div>

        <!-- Password -->
        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="password" class="form-control" placeholder="********" required>
          </div>
        </div>

        <button type="submit" class="btn btn-success w-100">Login</button>

        <div class="text-center mt-3">
          <a href="resend_verification.php">Didn't receive verification email? Resend here</a>
        </div>

        <p class="text-center mt-3">Don't have an account? <a href="register.php">Sign up</a></p>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
