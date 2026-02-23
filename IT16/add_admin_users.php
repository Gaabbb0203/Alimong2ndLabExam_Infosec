<?php
/**
 * Add Admin Users to Database
 */

include("db_SECURE.php");

echo "Adding Admin Users:\n";
echo "==================\n";

// Admin users to add
$admins = [
    [
        'username' => 'kevin',
        'password' => 'kevin123',
        'email' => 'kevin@example.com'
    ],
    [
        'username' => 'gab',
        'password' => 'gab123',
        'email' => 'gab@example.com'
    ]
];

$added = 0;
$failed = 0;

foreach ($admins as $admin) {
    // Check if admin already exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $admin['username']);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo "⚠️ User '{$admin['username']}' already exists. Skipping...\n";
        $failed++;
        $check_stmt->close();
        continue;
    }
    
    $check_stmt->close();
    
    // Hash the password
    $hashed_password = password_hash($admin['password'], PASSWORD_BCRYPT, ['cost' => 10]);
    
    // Insert new admin user
    $stmt = $conn->prepare("INSERT INTO users (username, password, email, is_active) VALUES (?, ?, ?, 1)");
    
    if ($stmt === false) {
        echo "❌ Error preparing statement for {$admin['username']}: " . $conn->error . "\n";
        $failed++;
        continue;
    }
    
    $stmt->bind_param(
        "sss",
        $admin['username'],
        $hashed_password,
        $admin['email']
    );
    
    if ($stmt->execute()) {
        echo "✅ Added admin: {$admin['username']} (Email: {$admin['email']})\n";
        echo "   Password: {$admin['password']}\n";
        $added++;
    } else {
        echo "❌ Failed to add {$admin['username']}: " . $stmt->error . "\n";
        $failed++;
    }
    
    $stmt->close();
}

$conn->close();

echo "\n";
echo "═════════════════════════════════════\n";
echo "📊 Summary:\n";
echo "✅ Admin users added: $added\n";
echo "⚠️ Already existed or failed: $failed\n";
echo "═════════════════════════════════════\n";
echo "\n";
echo "📋 All Admin Users:\n";
echo "==================\n";
echo "1. admin / admin123\n";
echo "2. kevin / kevin123\n";
echo "3. gab / gab123\n";
echo "\n✨ Login at: http://localhost:8080/login.php\n";
?>
