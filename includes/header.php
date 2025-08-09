<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contributionand and loan Management System</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />

  <!-- Custom CSS -->
  <link href="/Online_contribution_savings/assets/css/style.css" rel="stylesheet" />

  <!-- Custom Nav Style -->
  <style>
    .navbar .nav-link {
      color: #ffffff !important;
      transition: color 0.3s ease, transform 0.2s ease;
    }
    .navbar .nav-link:hover,
    .navbar .nav-link:focus {
      color: #f8f9fa !important;
      transform: scale(1.05);
    }
    .navbar .nav-link.active {
      color: #ffcc00 !important;
      font-weight: bold;
      transform: scale(1.1);
    }
    .dropdown-toggle::after {
      margin-left: 0.5rem;
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="/Online_contribution_savings/index.php">
      <i class="bi bi-bank2 me-2"></i>Contribution and loan Management System
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav align-items-center">
        <li class="nav-item">
          <a class="nav-link" href="/Online_contribution_savings/index.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/Online_contribution_savings/about.php">About</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/Online_contribution_savings/contact.php">Chats</a>
        </li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <?php
            $role = $_SESSION['role'] ?? 'member';
            if ($role === 'admin') {
              $dashboardLink = '/Online_contribution_savings/dashboard/admin_dashboard.php';
            } elseif ($role === 'accountant') {
              $dashboardLink = '/Online_contribution_savings/dashboard/accountant_dashboard.php';
            } else {
              $dashboardLink = '/Online_contribution_savings/dashboard/member_dashboard.php';
            }
          ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= $dashboardLink ?>">Dashboard</a>
          </li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle text-white" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
              <li><span class="dropdown-item-text">Role: <?= ucfirst($role); ?></span></li>
              <li><a class="dropdown-item" href="/Online_contribution_savings/dashboard/profile.php"><i class="bi bi-person"></i> My Profile</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="/Online_contribution_savings/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="/Online_contribution_savings/login.php">Login</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-outline-light ms-2" href="/Online_contribution_savings/register.php">Sign Up</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Highlight Active Link -->
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const currentPath = window.location.pathname;
    document.querySelectorAll('.navbar .nav-link').forEach(link => {
      if (link.getAttribute('href') === currentPath) {
        link.classList.add('active');
      }
    });
  });
</script>
