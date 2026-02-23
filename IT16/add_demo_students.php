<?php
/**
 * Add Demo Students to Database
 */

include("db_SECURE.php");

// Student data to insert
$students = [
    [
        'student_id' => 'STU001',
        'fullname' => 'Gab',
        'email' => 'gab@example.com',
        'course' => 'Computer Science',
        'course_description' => 'Bachelor of Science in Computer Science'
    ],
    [
        'student_id' => 'STU002',
        'fullname' => 'Erick',
        'email' => 'erick@example.com',
        'course' => 'Information Technology',
        'course_description' => 'Bachelor of Science in Information Technology'
    ],
    [
        'student_id' => 'STU003',
        'fullname' => 'Anthony',
        'email' => 'anthony@example.com',
        'course' => 'Software Engineering',
        'course_description' => 'Bachelor of Science in Software Engineering'
    ],
    [
        'student_id' => 'STU004',
        'fullname' => 'Kierl',
        'email' => 'kierl@example.com',
        'course' => 'Data Science',
        'course_description' => 'Bachelor of Science in Data Science'
    ],
    [
        'student_id' => 'STU005',
        'fullname' => 'Richard',
        'email' => 'richard@example.com',
        'course' => 'Cybersecurity',
        'course_description' => 'Bachelor of Science in Cybersecurity'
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
        echo "⚠️ Student {$student['fullname']} (ID: {$student['student_id']}) already exists. Skipping...<br>";
        $failed++;
        $check_stmt->close();
        continue;
    }
    
    $check_stmt->close();
    
    // Insert new student
    $stmt = $conn->prepare("INSERT INTO students (student_id, fullname, email, course, course_description) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt === false) {
        echo "❌ Error preparing statement for {$student['fullname']}: " . $conn->error . "<br>";
        $failed++;
        continue;
    }
    
    $stmt->bind_param(
        "sssss",
        $student['student_id'],
        $student['fullname'],
        $student['email'],
        $student['course'],
        $student['course_description']
    );
    
    if ($stmt->execute()) {
        echo "✅ Added: {$student['fullname']} (ID: {$student['student_id']})<br>";
        $inserted++;
    } else {
        echo "❌ Failed to add {$student['fullname']}: " . $stmt->error . "<br>";
        $failed++;
    }
    
    $stmt->close();
}

$conn->close();

echo "<br>";
echo "═════════════════════════════════════<br>";
echo "📊 Summary:<br>";
echo "✅ Successfully added: $inserted students<br>";
echo "⚠️ Already existed or failed: $failed<br>";
echo "═════════════════════════════════════<br>";
echo "<br>";
echo "<a href='dashboard.php' style='padding: 10px 20px; background: #0ea5e9; color: white; text-decoration: none; border-radius: 8px; display: inline-block;'>Go to Dashboard →</a>";
?>
