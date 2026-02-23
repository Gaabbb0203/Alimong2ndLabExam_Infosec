<?php
/**
 * SECURE Login Page
 * 
 * Security Improvements:
 * 1. Password hashing with password_hash()
 * 2. Prepared statements to prevent SQL injection
 * 3. Secure session handling
 * 4. Input validation
 * 5. CSRF token protection
 * 6. Rate limiting (basic)
 * 7. Secure error messages
 */

session_start();

// Regenerate session ID to prevent fixation attacks
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

include("db_SECURE.php");

// Function to validate email format
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Function to prevent brute force attacks (basic implementation)
function checkRateLimit($username) {
    $lockout_time = 15 * 60; // 15 minutes
    $max_attempts = 5;
    
    // Use session to track attempts
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = array();
    }
    
    if (!isset($_SESSION['login_attempts'][$username])) {
        $_SESSION['login_attempts'][$username] = array('count' => 0, 'time' => time());
    }
    
    $last_attempt_time = $_SESSION['login_attempts'][$username]['time'];
    $current_time = time();
    $time_diff = $current_time - $last_attempt_time;
    
    if ($time_diff < $lockout_time && $_SESSION['login_attempts'][$username]['count'] >= $max_attempts) {
        return false;
    }
    
    if ($time_diff >= $lockout_time) {
        $_SESSION['login_attempts'][$username] = array('count' => 1, 'time' => $current_time);
    } else {
        $_SESSION['login_attempts'][$username]['count']++;
    }
    
    return true;
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Security token validation failed. Please try again.";
    } else {
        
        // Get and sanitize input
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        
        // Validate input
        if (empty($username) || empty($password)) {
            $error_message = "Username and password are required.";
        } else if (strlen($username) > 100 || strlen($password) > 100) {
            $error_message = "Invalid input format.";
        } else {
            
            // Check rate limiting
            if (!checkRateLimit($username)) {
                $error_message = "Too many login attempts. Please try again in 15 minutes.";
            } else {
                
                // Prepared statement to prevent SQL injection
                $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
                
                if ($stmt === false) {
                    error_log("Prepare failed: " . $conn->error);
                    $error_message = "An error occurred. Please try again later.";
                } else {
                    
                    // Bind parameters
                    $stmt->bind_param("s", $username);
                    
                    // Execute query
                    if (!$stmt->execute()) {
                        error_log("Execute failed: " . $stmt->error);
                        $error_message = "An error occurred. Please try again later.";
                    } else {
                        
                        // Get result
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $user = $result->fetch_assoc();
                            
                            // Verify password using password_verify()
                            if (password_verify($password, $user['password'])) {
                                
                                // Successful login
                                $_SESSION['user_id'] = $user['id'];
                                $_SESSION['username'] = $username;
                                $_SESSION['login_time'] = time();
                                
                                // Clear failed login attempts
                                unset($_SESSION['login_attempts'][$username]);
                                
                                // Redirect to dashboard
                                header("Location: dashboard_SECURE.php");
                                exit();
                            } else {
                                $error_message = "Invalid username or password.";
                            }
                        } else {
                            $error_message = "Invalid username or password.";
                        }
                    }
                    
                    $stmt->close();
                }
            }
        }
    }
}

// Regenerate CSRF token after each request
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Secure Login</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .error {
            color: #d32f2f;
            margin: 10px 0;
            padding: 10px;
            background: #ffebee;
            border: 1px solid #d32f2f;
            border-radius: 3px;
        }
        .success {
            color: #388e3c;
            margin: 10px 0;
            padding: 10px;
            background: #e8f5e9;
            border: 1px solid #388e3c;
            border-radius: 3px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Secure Admin Login</h2>
    
    <?php if ($error_message): ?>
        <div class="error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <p><strong>Default Credentials:</strong> admin / admin123 (will be hashed)</p>

    <form method="POST" action="login_SECURE.php">
        <input type="text" name="username" placeholder="Username" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        
        <button type="submit">Login</button>
    </form>
</div>

</body>
</html>
