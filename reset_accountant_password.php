<?php
require 'includes/db_connect.php';

$passwords = [
    'accountant1@example.com' => 'acc123',
    'acc@example.com' => 'acc123'
];

foreach ($passwords as $email => $plainPassword) {
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $hashedPassword, $email);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo "Password updated successfully for $email<br>";
    } else {
        echo "Failed or no change for $email<br>";
    }

    $stmt->close();
}

$conn->close();
echo "✅ Done. Please delete this file after use.";
?>
