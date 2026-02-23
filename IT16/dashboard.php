<?php
/**
 * SECURE Dashboard Page
 * Modern UI with Stat Cards and Clean Layout
 */

session_start();

// Session timeout (30 minutes)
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

// Get student count
$student_count = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM students");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $student_count = $row['count'];
    $stmt->close();
}

// Get course count
$course_count = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM courses");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $course_count = $row['count'];
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-wrapper">

    <!-- Header -->
    <div class="header">
        <div class="header-content">
            <div class="header-left">
                <div class="logo">📚 Student Portal</div>
                <div class="user-greeting">
                    Welcome, <strong><?php echo htmlspecialchars(ucfirst($_SESSION['username']), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="badge-online">Online</span>
                </div>
            </div>
            <div class="header-right">
                <a href="add_student.php" class="btn btn-add">+ Add Student</a>
                <a href="logout.php" class="btn btn-logout">Logout</a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="page-content">
        <div class="container">
            
            <!-- Stat Cards -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3><?php echo $student_count; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>

                <div class="stat-card purple">
                    <div class="stat-icon">📚</div>
                    <div class="stat-content">
                        <h3><?php echo $course_count; ?></h3>
                        <p>Available Courses</p>
                    </div>
                </div>

                <div class="stat-card green">
                    <div class="stat-icon">👤</div>
                    <div class="stat-content">
                        <h3><?php echo htmlspecialchars(ucfirst($_SESSION['username']), ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p>User</p>
                    </div>
                </div>
            </div>

            <!-- Student List Section -->
            <div class="table-container">
                <div style="padding: var(--space-lg); border-bottom: 1px solid var(--border);">
                    <div class="section-header">
                        <h2 class="section-title">📋 Student List</h2>
                        <div class="search-box">
                            <input type="text" id="searchInput" placeholder="Search students..." onkeyup="filterTable()">
                        </div>
                    </div>
                </div>

                <table id="studentTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>STUDENT ID</th>
                            <th>FULL NAME</th>
                            <th>EMAIL</th>
                            <th>STATUS</th>
                            <th>COURSE DESCRIPTION</th>
                            <th>ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Prepared statement to retrieve student records with course info
                        $stmt = $conn->prepare("
                            SELECT 
                                s.id, 
                                s.student_id, 
                                s.fullname, 
                                s.email, 
                                c.course_name,
                                s.enrollment_date 
                            FROM students s
                            LEFT JOIN courses c ON s.course_id = c.id
                            ORDER BY s.id DESC
                        ");

                        if ($stmt === false) {
                            echo "<tr><td colspan='7'><div class='empty-state'><div class='empty-state-icon'>⚠️</div><p>Unable to load student data</p></div></td></tr>";
                        } else {
                            if (!$stmt->execute()) {
                                error_log("Execute failed: " . $stmt->error);
                                echo "<tr><td colspan='7'><div class='empty-state'><div class='empty-state-icon'>⚠️</div><p>Unable to load student data</p></div></td></tr>";
                            } else {
                                
                                $result = $stmt->get_result();
                                
                                if ($result->num_rows === 0) {
                                    echo "<tr><td colspan='7'><div class='empty-state'><div class='empty-state-icon'>📚</div><p>No students found</p><a href='add_student.php' class='btn' style='margin-top: var(--space-md); display: inline-flex;'>+ Add First Student</a></div></td></tr>";
                                } else {
                                    $counter = 1;
                                    while ($row = $result->fetch_assoc()) {
                                        $date = new DateTime($row['enrollment_date']);
                                        echo "<tr>";
                                        echo "<td>" . $counter . "</td>";
                                        echo "<td><strong>" . htmlspecialchars($row['student_id'], ENT_QUOTES, 'UTF-8') . "</strong></td>";
                                        echo "<td>" . htmlspecialchars($row['fullname'], ENT_QUOTES, 'UTF-8') . "</td>";
                                        echo "<td>" . htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') . "</td>";
                                        echo "<td><span class='status-badge'>EDIT</span></td>";
                                        echo "<td>" . htmlspecialchars($row['course_name'], ENT_QUOTES, 'UTF-8') . "</td>";
                                        echo "<td>";
                                        echo "<form method='POST' action='delete_student.php' style='display:inline;' onsubmit=\"return confirm('Are you sure you want to delete " . htmlspecialchars($row['fullname'], ENT_QUOTES, 'UTF-8') . "?');\">";
                                        echo "<input type='hidden' name='id' value='" . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<button type='submit' class='action-btn action-btn-delete'>Delete</button>";
                                        echo "</form>";
                                        echo "</td>";
                                        echo "</tr>";
                                        $counter++;
                                    }
                                }
                            }
                            
                            $stmt->close();
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; 2026 Student Management System. Secure & Protected.</p>
    </div>

    <!-- Search Filter Script -->
    <script>
        function filterTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toUpperCase();
            const table = document.getElementById('studentTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td');
                let found = false;

                for (let j = 0; j < td.length - 1; j++) {
                    if (td[j].textContent.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }

                tr[i].style.display = found ? '' : 'none';
            }
        }
    </script>

</body>
</html>
