<?php
// Hash plaintext passwords in user_info table
// Usage: php scripts/hash_user_passwords.php

require_once __DIR__ . '/../config/database.php';

if (!$conn) {
    echo "No DB connection\n";
    exit(1);
}

$sql = "SELECT USER_ID, PASSWORD FROM user_info";
$res = $conn->query($sql);
if (!$res) {
    echo "Query failed: " . $conn->error . "\n";
    exit(1);
}

$updated = 0;
while ($row = $res->fetch_assoc()) {
    $userId = $row['USER_ID'];
    $pw = $row['PASSWORD'];

    // If already bcrypt (starts with $2y$ or $2b$), skip
    if (strpos($pw, '$2y$') === 0 || strpos($pw, '$2b$') === 0) continue;

    // Hash and update
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE user_info SET PASSWORD = ? WHERE USER_ID = ?");
    $stmt->bind_param('ss', $hash, $userId);
    if ($stmt->execute()) $updated++;
}

echo "Updated $updated user password(s) to hashed form.\n";

$conn->close();
?>