<?php
$host = 'localhost';
$user = 'root';
$password = ''; // or your XAMPP MySQL password
$database = 'onlinesavingsdb';

// Create connection
$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Users to insert
$users = [
    [
        'name' => 'Admin',
        'fullname' => 'System Admin',
        'phone' => '0788000000',
        'email' => 'admin@example.com',
        'password' => 'admin123',
        'role' => 'admin'
    ],
    [
        'name' => 'Accountant',
        'fullname' => 'John Accountant',
        'phone' => '0788111222',
        'email' => 'accountant@example.com',
        'password' => 'account123',
        'role' => 'accountant'
    ]
];

foreach ($users as $user) {
    $name = $user['name'];
    $fullname = $user['fullname'];
    $phone = $user['phone'];
    $email = $user['email'];
    $password = password_hash($user['password'], PASSWORD_DEFAULT); // Hash password
    $role = $user['role'];

    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "$role with email $email already exists.<br>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, fullname, phone, email, password, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $fullname, $phone, $email, $password, $role);

        if ($stmt->execute()) {
            echo "$role inserted successfully.<br>";
        } else {
            echo "Error inserting $role: " . $stmt->error . "<br>";
        }

        $stmt->close();
    }

    $check->close();
}

$conn->close();
?>
