<?php
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="users.xls"');

$servername = "localhost";
$username = "your_username";
$password = "your_password";
$dbname = "my_database";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT id, name, email FROM users";
$result = $conn->query($sql);

echo "ID\tName\tEmail\n"; // Headers for Excel
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "{$row['id']}\t{$row['name']}\t{$row['email']}\n";
    }
}
$conn->close();
?>