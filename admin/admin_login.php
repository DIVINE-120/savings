<?php
session_start();
include_once '../includes/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (empty($email) || empty($password)) {
        echo "Please fill in both email and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, role, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();

            // Plain text password check - NOT SECURE but for testing only
            if ($row['password'] === $password) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = $row['role'];
                header("Location: ../dashboard/admin_dashboard.php");
                exit();
            } else {
                echo "Invalid credentials.";
            }
        } else {
            echo "Invalid credentials.";
        }
    }
}
?>

<!-- Login Form -->
<form method="POST" action="">
    <input type="text" name="email" placeholder="Enter Email" required>
    <input type="password" name="password" placeholder="Enter Password" required>
    <button type="submit" name="login">Login</button>
</form>
