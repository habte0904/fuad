<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

if (isset($_GET['id'])) {
    $id = $con->real_escape_string($_GET['id']);
    $query = "SELECT sub_name FROM lsubsubsector WHERE id='$id'";
    $result = mysqli_query($con, $query);

    if ($row = mysqli_fetch_assoc($result)) {
        echo htmlentities($row['sub_name']); // Return the name
    } else {
        echo 'Not found';
    }
}
?>