<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'accountant') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';

$user_id = $_SESSION['user_id'];
$success = $error = "";

// Fetch current user info
$stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($fullname, $email, $phone);
$stmt->fetch();
$stmt->close();

// Handle Profile Update
if (isset($_POST['update_profile'])) {
    $new_fullname = trim($_POST['fullname']);
    $new_email = trim($_POST['email']);
    $new_phone = trim($_POST['phone']);

    if (empty($new_fullname) || empty($new_email)) {
        $error = "Full name and email are required.";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("sssi", $new_fullname, $new_email, $new_phone, $user_id);
        if ($stmt->execute()) {
            $success = "Profile updated successfully.";
            $fullname = $new_fullname;
            $email = $new_email;
            $phone = $new_phone;
        } else {
            $error = "Failed to update profile.";
        }
        $stmt->close();
    }
}

// Handle Password Change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($hashed_password);
    $stmt->fetch();
    $stmt->close();

    if (!password_verify($current_password, $hashed_password)) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } else {
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $new_hashed_password, $user_id);
        if ($stmt->execute()) {
            $success = "Password changed successfully.";
        } else {
            $error = "Failed to change password.";
        }
        $stmt->close();
    }
}

include '../includes/header.php';
?>

<style>
    /* Center container and set max width */
    .settings-container {
        max-width: 900px;
        margin: 40px auto;
    }
    .card {
        box-shadow: 0 4px 12px rgb(0 0 0 / 0.1);
        border-radius: 12px;
    }
    h2 {
        font-weight: 700;
        margin-bottom: 30px;
        color: #212529;
        text-align: center;
    }
    .alert {
        max-width: 700px;
        margin: 0 auto 30px;
    }
    @media (min-width: 768px) {
        .settings-row {
            display: flex;
            gap: 30px;
        }
        .settings-row > div {
            flex: 1;
        }
    }
</style>

<div class="settings-container">
    <h2>Accountant Settings</h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="settings-row">
        <!-- Update Profile -->
        <div class="card p-4">
            <h4 class="mb-4 text-center">Update Profile</h4>
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="fullname" class="form-label fw-semibold">Full Name *</label>
                    <input type="text" id="fullname" name="fullname" class="form-control" required value="<?= htmlspecialchars($fullname) ?>" placeholder="Your full name">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email *</label>
                    <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($email) ?>" placeholder="your.email@example.com">
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label fw-semibold">Phone</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>" placeholder="+250 7XX XXX XXX">
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary w-100 fw-semibold">Update Profile</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card p-4">
            <h4 class="mb-4 text-center">Change Password</h4>
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="current_password" class="form-label fw-semibold">Current Password *</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required placeholder="Enter current password">
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label fw-semibold">New Password *</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6" placeholder="At least 6 characters">
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label fw-semibold">Confirm New Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6" placeholder="Confirm new password">
                </div>
                <button type="submit" name="change_password" class="btn btn-warning w-100 fw-semibold">Change Password</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
