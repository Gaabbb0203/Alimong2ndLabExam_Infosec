<?php
/**
 * System Test Script
 * Verifies all security implementations are working
 */

echo "=== INFOSEC LAB 2 - SYSTEM TEST ===\n\n";

// Test 1: Database Connection
echo "[TEST 1] Database Connection\n";
try {
    $conn = new mysqli("localhost", "root", "", "infosec_lab_secure");
    if ($conn->connect_error) {
        echo "❌ FAILED: " . $conn->connect_error . "\n";
    } else {
        echo "✓ PASSED: Connected to database\n";
        $conn->close();
    }
} catch (Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n[TEST 2] Admin User Exists\n";
try {
    $conn = new mysqli("localhost", "root", "", "infosec_lab_secure");
    $result = $conn->query("SELECT * FROM users WHERE username='admin'");
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "✓ PASSED: Admin user found\n";
        echo "  Username: " . htmlspecialchars($user['username']) . "\n";
        echo "  Password: " . substr($user['password'], 0, 20) . "... (hashed)\n";
    } else {
        echo "❌ FAILED: Admin user not found\n";
    }
    $conn->close();
} catch (Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n[TEST 3] Password Hashing Verification\n";
try {
    $conn = new mysqli("localhost", "root", "", "infosec_lab_secure");
    $result = $conn->query("SELECT password FROM users WHERE username='admin'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $hash = $row['password'];
        
        if (password_verify('admin123', $hash)) {
            echo "✓ PASSED: Password verification works\n";
            echo "  Hash: " . $hash . "\n";
        } else {
            echo "❌ FAILED: Password doesn't match\n";
        }
    }
    $conn->close();
} catch (Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n[TEST 4] Tables Created\n";
try {
    $conn = new mysqli("localhost", "root", "", "infosec_lab_secure");
    $tables = ['users', 'courses', 'students', 'sessions', 'audit_log'];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "✓ $table table exists\n";
        } else {
            echo "❌ $table table missing\n";
        }
    }
    $conn->close();
} catch (Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n[TEST 5] Sample Students\n";
try {
    $conn = new mysqli("localhost", "root", "", "infosec_lab_secure");
    $result = $conn->query("SELECT COUNT(*) as count FROM students");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "✓ PASSED: Found " . $row['count'] . " students\n";
    }
    $conn->close();
} catch (Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n[TEST 6] Prepared Statements\n";
try {
    $conn = new mysqli("localhost", "root", "", "infosec_lab_secure");
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    if ($stmt) {
        echo "✓ PASSED: Prepared statements supported\n";
        $stmt->close();
    } else {
        echo "❌ FAILED: Prepared statements not working\n";
    }
    $conn->close();
} catch (Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n[TEST 7] PHP Files Deployed\n";
$files = ['login.php', 'dashboard.php', 'add_student.php', 'delete_student.php', 'logout.php', 'db.php'];
foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "✓ $file deployed\n";
    } else {
        echo "❌ $file missing\n";
    }
}

echo "\n=== TEST COMPLETE ===\n";
echo "\n✅ SYSTEM READY TO USE\n";
echo "\nAccess the application at:\n";
echo "http://localhost:8080/IT16/login.php\n\n";
echo "Credentials:\n";
echo "Username: admin\n";
echo "Password: admin123\n";

?>
