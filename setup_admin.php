<?php
require_once __DIR__ . "/../database.php";

$name = "System Administrator";
$email = "admin@carrental.com";
$password = "Admin12345";

$check = $conn->prepare(
    "SELECT admin_id FROM admins WHERE email = ?"
);

$check->bind_param("s", $email);
$check->execute();

$result = $check->get_result();

if ($result->num_rows > 0) {
    die("Admin account already exists.");
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO admins (full_name, email, password_hash)
     VALUES (?, ?, ?)"
);

$stmt->bind_param("sss", $name, $email, $password_hash);

if ($stmt->execute()) {
    echo "Admin account created successfully!";
} else {
    echo "Error creating admin account.";
}

$stmt->close();
$check->close();
?>