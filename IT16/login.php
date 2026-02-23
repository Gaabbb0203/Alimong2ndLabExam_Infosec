<?php
/**
 * SECURE Login Page
 */

session_start();

if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

include("db_SECURE.php");

function checkRateLimit($username) {
    $lockout_time = 15 * 60;
    $max_attempts = 5;
    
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

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Security token validation failed. Please try again.";
    } else {
        
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        
        if (empty($username) || empty($password)) {
            $error_message = "Username and password are required.";
        } else if (strlen($username) > 100 || strlen($password) > 100) {
            $error_message = "Invalid input format.";
        } else {
            
            if (!checkRateLimit($username)) {
                $error_message = "Too many login attempts. Please try again in 15 minutes.";
            } else {
                
                $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
                
                if ($stmt === false) {
                    error_log("Prepare failed: " . $conn->error);
                    $error_message = "An error occurred. Please try again later.";
                } else {
                    
                    $stmt->bind_param("s", $username);
                    
                    if (!$stmt->execute()) {
                        error_log("Execute failed: " . $stmt->error);
                        $error_message = "An error occurred. Please try again later.";
                    } else {
                        
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $user = $result->fetch_assoc();
                            
                            if (password_verify($password, $user['password'])) {
                                
                                $_SESSION['user_id'] = $user['id'];
                                $_SESSION['username'] = $username;
                                $_SESSION['login_time'] = time();
                                
                                unset($_SESSION['login_attempts'][$username]);
                                
                                header("Location: dashboard.php");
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

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <h2 class="card-title">🔐 Admin Login</h2>
            
            <?php if ($error_message): ?>
                <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username"
                        name="username" 
                        placeholder="Enter your username" 
                        required
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        placeholder="Enter your password" 
                        required
                    >
                </div>
                
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                
                <button type="submit" class="btn" style="width: 100%; justify-content: center;">Sign In</button>
            </form>
            

        </div>
    </div>
</body>
</html>
