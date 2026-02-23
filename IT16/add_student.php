<?php
session_start();

$session_timeout = 30 * 60;
if (isset($_SESSION['login_time']) && time() - $_SESSION['login_time'] > $session_timeout) {
    session_destroy();
    header("Location: login.php?expired=1");
    exit();
}

if (isset($_SESSION['login_time'])) {
    $_SESSION['login_time'] = time();
}

if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("db_SECURE.php");

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function sanitizeInput($input) {
    return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
}

function isValidStudentID($student_id) {
    return preg_match('/^[a-zA-Z0-9]{5,20}$/', $student_id) === 1;
}

function isValidFullName($fullname) {
    return preg_match('/^[a-zA-Z\s\'-]{2,100}$/', $fullname) === 1;
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 100;
}

function isValidCourse($course) {
    return preg_match('/^[a-zA-Z0-9\s\-]{2,100}$/', $course) === 1;
}

function isValidDescription($description) {
    return strlen($description) > 0 && strlen($description) <= 255;
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Security token validation failed. Please try again.";
    } else {
        
        $student_id = isset($_POST['student_id']) ? sanitizeInput($_POST['student_id']) : '';
        $fullname = isset($_POST['fullname']) ? sanitizeInput($_POST['fullname']) : '';
        $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
        $course = isset($_POST['course']) ? sanitizeInput($_POST['course']) : '';
        $course_description = isset($_POST['course_description']) ? sanitizeInput($_POST['course_description']) : '';
        
        if (empty($student_id) || empty($fullname) || empty($email) || empty($course) || empty($course_description)) {
            $error_message = "All fields are required.";
        } else if (!isValidStudentID($student_id)) {
            $error_message = "Invalid Student ID (5-20 alphanumeric characters).";
        } else if (!isValidFullName($fullname)) {
            $error_message = "Invalid Full Name format.";
        } else if (!isValidEmail($email)) {
            $error_message = "Invalid email address.";
        } else if (!isValidCourse($course)) {
            $error_message = "Invalid Course format.";
        } else if (!isValidDescription($course_description)) {
            $error_message = "Course Description must be 1-255 characters.";
        } else {
            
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
                        $error_message = "Student ID already exists.";
                    } else {
                        
                        $insert_stmt = $conn->prepare("INSERT INTO students (student_id, fullname, email, course, course_description) VALUES (?, ?, ?, ?, ?)");
                        
                        if ($insert_stmt === false) {
                            error_log("Prepare failed: " . $conn->error);
                            $error_message = "An error occurred. Please try again later.";
                        } else {
                            
                            $insert_stmt->bind_param("sssss", $student_id, $fullname, $email, $course, $course_description);
                            
                            if (!$insert_stmt->execute()) {
                                error_log("Execute failed: " . $insert_stmt->error);
                                $error_message = "Failed to add student. Please try again.";
                            } else {
                                $success_message = "Student added successfully! ✓";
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

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-wrapper">

    <!-- Header -->
    <div class="header">
        <div class="header-content">
            <div class="header-left">
                <a href="dashboard.php" class="logo">📚 Student Portal</a>
            </div>
            <div class="header-right">
                <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
                <a href="logout.php" class="btn btn-logout">Logout</a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="page-content">
        <div class="container">
            <div style="max-width: 600px; margin: 0 auto;">
                
                <div class="card">
                    <h2 class="card-title">➕ Add New Student</h2>
                    
                    <?php if ($error_message): ?>
                        <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success_message): ?>
                        <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="add_student.php" novalidate>
                        
                        <div class="form-group">
                            <label for="student_id">Student ID</label>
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
                            <label for="fullname">Full Name</label>
                            <input 
                                type="text" 
                                id="fullname"
                                name="fullname" 
                                placeholder="e.g., John Doe" 
                                required
                                value="<?php echo htmlspecialchars($fullname ?? ''); ?>"
                            >
                            <div class="field-info">Letters, spaces, hyphens, and apostrophes</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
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
                            <label for="course">Course</label>
                            <input 
                                type="text" 
                                id="course"
                                name="course" 
                                placeholder="e.g., Computer Science" 
                                required
                                value="<?php echo htmlspecialchars($course ?? ''); ?>"
                            >
                            <div class="field-info">Alphanumeric and hyphens only</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="course_description">Course Description</label>
                            <textarea 
                                id="course_description"
                                name="course_description" 
                                placeholder="Describe the course..." 
                                required
                            ><?php echo htmlspecialchars($course_description ?? ''); ?></textarea>
                            <div class="field-info">Maximum 255 characters</div>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        
                        <button type="submit" class="btn btn-add" style="width: 100%; justify-content: center;">Add Student</button>
                    </form>
                    
                    <div class="back-link">
                        <a href="dashboard.php">Back to Dashboard</a>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; 2026 Student Management System. Secure & Protected.</p>
    </div>

</body>
</html>
