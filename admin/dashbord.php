<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
      body { font-family: Arial, sans-serif; padding: 20px; }
      nav { margin-bottom: 20px; }
      nav a { margin-right: 15px; }
    </style>
</head>
<body>
    <h1>Welcome, Admin!</h1>

    <nav>
        <a href="manage_members.php">Manage Members</a>
        <a href="manage_contributions.php">Manage Contributions</a>
        <a href="manage_loans.php">Manage Loans</a>
        <a href="logout.php">Logout</a>
    </nav>

    <p>Dashboard overview:</p>
    <ul>
        <li>Total Members: <!-- Fetch and display count from database --></li>
        <li>Total Contributions: <!-- Fetch sum from DB --></li>
        <li>Total Loans Given: <!-- Fetch sum from DB --></li>
    </ul>

    <!-- You can add charts, tables, recent activity, notifications, etc. -->

</body>
</html>
