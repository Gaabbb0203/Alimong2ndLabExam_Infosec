<?php
/**
 * Add Demo Students to Database
 */

include("db_SECURE.php");

// First, check courses
echo "Available Courses:\n";
echo "=================\n";
$courses_result = $conn->query('SELECT * FROM courses');
$courses = [];
while($course = $courses_result->fetch_assoc()) {
    $courses[$course['course_name']] = $course['id'];
    echo "ID: {$course['id']}, Name: {$course['course_name']}\n";
}

echo "\n\nAdding Students:\n";
echo "================\n";

// Student data to insert
$students = [
    [
        'student_id' => 'STU003',
        'fullname' => 'Gab',
        'email' => 'gab@example.com',
        'course_id' => 1  // Computer Science
    ],
    [
        'student_id' => 'STU004',
        'fullname' => 'Erick',
        'email' => 'erick@example.com',
        'course_id' => 2  // Data Structures
    ],
    [
        'student_id' => 'STU005',
        'fullname' => 'Anthony',
        'email' => 'anthony@example.com',
        'course_id' => 3  // Database Systems
    ],
    [
        'student_id' => 'STU006',
        'fullname' => 'Kierl',
        'email' => 'kierl@example.com',
        'course_id' => 1  // Computer Science
    ],
    [
        'student_id' => 'STU007',
        'fullname' => 'Richard',
        'email' => 'richard@example.com',
        'course_id' => 2  // Data Structures
    ]
];

// Insert students
$inserted = 0;
$failed = 0;

foreach ($students as $student) {
    // Check if student already exists
    $check_stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
    $check_stmt->bind_param("s", $student['student_id']);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo "⚠️ {$student['fullname']} (ID: {$student['student_id']}) already exists. Skipping...\n";
        $failed++;
        $check_stmt->close();
        continue;
    }
    
    $check_stmt->close();
    
    // Insert new student
    $stmt = $conn->prepare("INSERT INTO students (student_id, fullname, email, course_id) VALUES (?, ?, ?, ?)");
    
    if ($stmt === false) {
        echo "❌ Error preparing statement for {$student['fullname']}: " . $conn->error . "\n";
        $failed++;
        continue;
    }
    
    $stmt->bind_param(
        "sssi",
        $student['student_id'],
        $student['fullname'],
        $student['email'],
        $student['course_id']
    );
    
    if ($stmt->execute()) {
        echo "✅ Added: {$student['fullname']} (ID: {$student['student_id']})\n";
        $inserted++;
    } else {
        echo "❌ Failed to add {$student['fullname']}: " . $stmt->error . "\n";
        $failed++;
    }
    
    $stmt->close();
}

$conn->close();

echo "\n";
echo "═════════════════════════════════════\n";
echo "📊 Summary:\n";
echo "✅ Successfully added: $inserted students\n";
echo "⚠️ Already existed or failed: $failed\n";
echo "═════════════════════════════════════\n";
echo "\n✨ Students added! Go to http://localhost:8080/dashboard.php\n";
?>
