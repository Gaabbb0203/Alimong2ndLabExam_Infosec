<?php
include('db_SECURE.php');

echo "Students Table Schema:\n";
echo "=====================\n";

$result = $conn->query('DESCRIBE students');
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . ' - ' . $row['Type'] . "\n";
}

echo "\n\nCurrent Students:\n";
echo "=================\n";

$result = $conn->query('SELECT * FROM students');
while($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Name: {$row['fullname']}\n";
}

$conn->close();
?>
