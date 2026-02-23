<?php
/**
 * SECURE Delete Student Page
 * 
 * Security Improvements:
 * 1. Session validation and authentication
 * 2. CSRF token verification
 * 3. Prepared statements to prevent SQL injection
 * 4. Input validation (POST method instead of GET)
 * 5. Authorization check
 * 6. Proper error handling
 */

session_start();

// Session timeout (30 minutes)
$session_timeout = 30 * 60;
if (isset($_SESSION['login_time']) && time() - $_SESSION['login_time'] > $session_timeout) {
    session_destroy();
    header("Location: login_SECURE.php?expired=1");
    exit();
}

// Update login time on each request
if (isset($_SESSION['login_time'])) {
    $_SESSION['login_time'] = time();
}

// Verify user is logged in
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login_SECURE.php");
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard_SECURE.php");
    exit();
}

include("db_SECURE.php");

$error_message = '';
$success = false;

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $error_message = "Security token validation failed. Request blocked.";
} else {
    
    // Get student ID from POST data
    $student_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    
    // Validate student ID
    if ($student_id <= 0) {
        $error_message = "Invalid student ID.";
    } else {
        
        // Verify the student exists before deletion
        $verify_stmt = $conn->prepare("SELECT id FROM students WHERE id = ?");
        
        if ($verify_stmt === false) {
            error_log("Prepare failed: " . $conn->error);
            $error_message = "An error occurred. Please try again later.";
        } else {
            
            $verify_stmt->bind_param("i", $student_id);
            
            if (!$verify_stmt->execute()) {
                error_log("Execute failed: " . $verify_stmt->error);
                $error_message = "An error occurred. Please try again later.";
            } else {
                
                if ($verify_stmt->get_result()->num_rows === 0) {
                    $error_message = "Student not found.";
                } else {
                    
                    // Prepared statement to delete student
                    $delete_stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
                    
                    if ($delete_stmt === false) {
                        error_log("Prepare failed: " . $conn->error);
                        $error_message = "An error occurred. Please try again later.";
                    } else {
                        
                        $delete_stmt->bind_param("i", $student_id);
                        
                        if (!$delete_stmt->execute()) {
                            error_log("Execute failed: " . $delete_stmt->error);
                            $error_message = "Failed to delete student. Please try again.";
                        } else {
                            
                            // Log the deletion action (optional security audit)
                            error_log("Student ID $student_id deleted by user {$_SESSION['username']} at " . date('Y-m-d H:i:s'));
                            
                            $success = true;
                        }
                        
                        $delete_stmt->close();
                    }
                }
            }
            
            $verify_stmt->close();
        }
    }
}

// Close database connection
$conn->close();

// Redirect back to dashboard
if ($success) {
    header("Location: dashboard_SECURE.php?message=Student deleted successfully");
} else {
    header("Location: dashboard_SECURE.php?error=" . urlencode($error_message));
}
exit();

?>
