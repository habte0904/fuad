<?php
include('../database/includes/config.php');
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

$query = "DESCRIBE l_chickendb";
$result = mysqli_query($con, $query);

if ($result) {
    file_put_contents('db_fields.txt', "");
    while ($row = mysqli_fetch_assoc($result)) {
        file_put_contents('db_fields.txt', $row['Field'] . "\n", FILE_APPEND);
    }
}
?>
