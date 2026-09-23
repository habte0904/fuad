<?php
include('../database/includes/config.php');
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

$query = "DESCRIBE l_chickendb";
$result = mysqli_query($con, $query);

if ($result) {
    echo "Table: l_chickendb fields: ";
    $fields = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $fields[] = $row['Field'];
    }
    echo implode(", ", $fields) . "\n";
} else {
    echo "Error describing table l_chickendb: " . mysqli_error($con) . "\n";
}

$tables = ['users', 'farmerfamilydb', 'farmersdb', 'l_userinformation', 'l_association', 'l_institution', 'sub_sector', 'lsubsubsector'];
foreach ($tables as $table) {
    $res = mysqli_query($con, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($res) == 0) {
        echo "WARNING: Table '$table' does NOT exist.\n";
    } else {
        echo "Table '$table' exists.\n";
    }
}
?>
