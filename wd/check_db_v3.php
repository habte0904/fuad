<?php
include('../database/includes/config.php');
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

$query = "DESCRIBE l_chickendb";
$result = mysqli_query($con, $query);

if ($result) {
    $out = "";
    while ($row = mysqli_fetch_assoc($result)) {
        $out .= $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . " | " . $row['Key'] . " | " . $row['Default'] . " | " . $row['Extra'] . "\n";
    }
    file_put_contents('db_full_desc.txt', $out);
}
?>
