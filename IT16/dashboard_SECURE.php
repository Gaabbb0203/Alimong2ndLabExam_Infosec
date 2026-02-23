<?php
/**
 * SECURE Dashboard Page
 * 
 * Security Improvements:
 * 1. Proper session validation with timeout
 * 2. Output escaping with htmlspecialchars()
 * 3. Prepared statements for data retrieval
 * 4. CSRF token for delete operations
 * 5. Access control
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

// Function to validate email format
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Secure Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-header {
            background: #f5f5f5;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .navigation {
            margin: 10px 0;
        }
        .navigation a {
            display: inline-block;
            margin: 0 10px;
            padding: 8px 15px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 3px;
        }
        .navigation a:hover {
            background: #2980b9;
        }
        table {
            width: 90%;
            margin: 20px auto;
            border-collapse: collapse;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        table th {
            background: #3498db;
            color: white;
        }
        table tr:nth-child(even) {
            background: #f9f9f9;
        }
        .action-btn {
            padding: 6px 12px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 3px;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }
        .action-btn:hover {
            background: #c0392b;
        }
    </style>
</head>
<body>

<div class="dashboard-header">
    <h2>Welcome <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Session expires in 30 minutes of inactivity.</p>
    
    <div class="navigation">
        <a href="add_student_SECURE.php">+ Add Student</a>
        <a href="logout_SECURE.php">Logout</a>
    </div>
</div>

<h3>Student List</h3>

<table>
<thead>
<tr>
    <th>ID</th>
    <th>Student ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Course</th>
    <th>Action</th>
</tr>
</thead>
<tbody>

<?php

// Prepared statement to retrieve student records
$stmt = $conn->prepare("SELECT id, student_id, fullname, email, course FROM students ORDER BY id DESC");

if ($stmt === false) {
    echo "<tr><td colspan='6'>Error loading student data. Please try again.</td></tr>";
} else {
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        echo "<tr><td colspan='6'>Error loading student data. Please try again.</td></tr>";
    } else {
        
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo "<tr><td colspan='6'>No students found. <a href='add_student_SECURE.php'>Add one now</a>.</td></tr>";
        } else {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['student_id'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['fullname'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['course'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>";
                echo "<form method='POST' action='delete_student_SECURE.php' style='display:inline;' onsubmit='return confirm(\"Are you sure you want to delete this student?\");'>";
                echo "<input type='hidden' name='id' value='" . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . "'>";
                echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . "'>";
                echo "<button type='submit' class='action-btn'>Delete</button>";
                echo "</form>";
                echo "</td>";
                echo "</tr>";
            }
        }
    }
    
    $stmt->close();
}

?>

</tbody>
</table>

</body>
</html>
