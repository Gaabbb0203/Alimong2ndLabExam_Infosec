<?php
/**
 * SECURE Add Student Page
 * 
 * Security Improvements:
 * 1. Session validation and authentication
 * 2. Input validation (email format, length, type)
 * 3. Input sanitization
 * 4. Prepared statements to prevent SQL injection
 * 5. CSRF token protection
 * 6. Output escaping
 * 7. Proper error handling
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

include("db_SECURE.php");

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Input validation and sanitization functions
function sanitizeInput($input) {
    return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
}

function isValidStudentID($student_id) {
    // Example: Student ID should be alphanumeric and 5-20 characters
    return preg_match('/^[a-zA-Z0-9]{5,20}$/', $student_id) === 1;
}

function isValidFullName($fullname) {
    // Allow letters, spaces, hyphens, and apostrophes
    return preg_match('/^[a-zA-Z\s\'-]{2,100}$/', $fullname) === 1;
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 100;
}

function isValidCourse($course) {
    // Allow alphanumeric, spaces, hyphens
    return preg_match('/^[a-zA-Z0-9\s\-]{2,100}$/', $course) === 1;
}

function isValidDescription($description) {
    // Max 255 characters
    return strlen($description) > 0 && strlen($description) <= 255;
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Security token validation failed. Please try again.";
    } else {
        
        // Get and sanitize input
        $student_id = isset($_POST['student_id']) ? sanitizeInput($_POST['student_id']) : '';
        $fullname = isset($_POST['fullname']) ? sanitizeInput($_POST['fullname']) : '';
        $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
        $course = isset($_POST['course']) ? sanitizeInput($_POST['course']) : '';
        $course_description = isset($_POST['course_description']) ? sanitizeInput($_POST['course_description']) : '';
        
        // Validate all inputs
        if (empty($student_id) || empty($fullname) || empty($email) || empty($course) || empty($course_description)) {
            $error_message = "All fields are required.";
        } else if (!isValidStudentID($student_id)) {
            $error_message = "Invalid Student ID format. Must be 5-20 alphanumeric characters.";
        } else if (!isValidFullName($fullname)) {
            $error_message = "Invalid Full Name format. Only letters, spaces, hyphens, and apostrophes allowed.";
        } else if (!isValidEmail($email)) {
            $error_message = "Invalid email address format.";
        } else if (!isValidCourse($course)) {
            $error_message = "Invalid Course format. Only alphanumeric, spaces, and hyphens allowed.";
        } else if (!isValidDescription($course_description)) {
            $error_message = "Course Description must be between 1 and 255 characters.";
        } else {
            
            // Check for duplicate student ID
            $check_stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
            if ($check_stmt === false) {
                error_log("Prepare failed: " . $conn->error);
                $error_message = "An error occurred. Please try again later.";
            } else {
                
                $check_stmt->bind_param("s", $student_id);
                
                if (!$check_stmt->execute()) {
                    error_log("Execute failed: " . $check_stmt->error);
                    $error_message = "An error occurred. Please try again later.";
                } else {
                    
                    if ($check_stmt->get_result()->num_rows > 0) {
                        $error_message = "Student ID already exists. Please use a different ID.";
                    } else {
                        
                        // Prepared statement to insert student record
                        $insert_stmt = $conn->prepare("INSERT INTO students (student_id, fullname, email, course, course_description) VALUES (?, ?, ?, ?, ?)");
                        
                        if ($insert_stmt === false) {
                            error_log("Prepare failed: " . $conn->error);
                            $error_message = "An error occurred. Please try again later.";
                        } else {
                            
                            // Bind parameters (s = string)
                            $insert_stmt->bind_param("sssss", $student_id, $fullname, $email, $course, $course_description);
                            
                            // Execute query
                            if (!$insert_stmt->execute()) {
                                error_log("Execute failed: " . $insert_stmt->error);
                                $error_message = "Failed to add student. Please try again.";
                            } else {
                                $success_message = "Student added successfully!";
                                $student_id = $fullname = $email = $course = $course_description = '';
                            }
                            
                            $insert_stmt->close();
                        }
                    }
                }
                
                $check_stmt->close();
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
    <title>Secure Add Student</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-container {
            width: 500px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
            box-sizing: border-box;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #229954;
        }
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #3498db;
            text-decoration: none;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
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
        .field-info {
            font-size: 12px;
            color: #666;
            margin-top: 3px;
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Add New Student</h2>
    
    <?php if ($error_message): ?>
        <div class="error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <form method="POST" action="add_student_SECURE.php" novalidate>
        
        <div class="form-group">
            <label for="student_id">Student ID:</label>
            <input 
                type="text" 
                id="student_id"
                name="student_id" 
                placeholder="e.g., STU12345" 
                required
                value="<?php echo htmlspecialchars($student_id ?? ''); ?>"
            >
            <div class="field-info">5-20 alphanumeric characters</div>
        </div>
        
        <div class="form-group">
            <label for="fullname">Full Name:</label>
            <input 
                type="text" 
                id="fullname"
                name="fullname" 
                placeholder="e.g., John Doe" 
                required
                value="<?php echo htmlspecialchars($fullname ?? ''); ?>"
            >
            <div class="field-info">Letters, spaces, hyphens, and apostrophes only</div>
        </div>
        
        <div class="form-group">
            <label for="email">Email:</label>
            <input 
                type="email" 
                id="email"
                name="email" 
                placeholder="e.g., student@example.com" 
                required
                value="<?php echo htmlspecialchars($email ?? ''); ?>"
            >
            <div class="field-info">Valid email address required</div>
        </div>
        
        <div class="form-group">
            <label for="course">Course:</label>
            <input 
                type="text" 
                id="course"
                name="course" 
                placeholder="e.g., Computer Science" 
                required
                value="<?php echo htmlspecialchars($course ?? ''); ?>"
            >
            <div class="field-info">Alphanumeric characters and hyphens</div>
        </div>
        
        <div class="form-group">
            <label for="course_description">Course Description:</label>
            <textarea 
                id="course_description"
                name="course_description" 
                placeholder="Brief description of the course..." 
                required
            ><?php echo htmlspecialchars($course_description ?? ''); ?></textarea>
            <div class="field-info">Max 255 characters</div>
        </div>
        
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        
        <button type="submit">Add Student</button>
    </form>
    
    <div class="back-link">
        <a href="dashboard_SECURE.php">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>
