<?php
session_start();
require_once 'includes/db_connect.php'; // Ensure this file connects to your database

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "Please fill in both email and password.";
        header("Location: login.php");
        exit();
    }

    $sql = "SELECT id, fullname, password, role FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        $_SESSION['login_error'] = "Database error.";
        header("Location: login.php");
        exit();
    }

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) === 1) {
        mysqli_stmt_bind_result($stmt, $id, $fullname, $hashed_password, $role);
        mysqli_stmt_fetch($stmt);

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['user_name'] = $fullname;
            $_SESSION['fullname'] = $fullname; // ✅ This is what your dashboard was missing
            $_SESSION['role'] = $role;

            // Redirect based on role
            if ($role === 'admin') {
                header("Location: dashboard/admin_dashboard.php");
                exit();
            } elseif ($role === 'accountant') {
                header("Location: dashboard/accountant_dashboard.php");
                exit();
            } else {
                header("Location: dashboard/member_dashboard.php");
                exit();
            }
        } else {
            $_SESSION['login_error'] = "Invalid password.";
            header("Location: login.php");
            exit();
        }
    } else {
        $_SESSION['login_error'] = "User not found.";
        header("Location: login.php");
        exit();
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    $_SESSION['login_error'] = "Invalid request method.";
    header("Location: login.php");
    exit();
}
?>
