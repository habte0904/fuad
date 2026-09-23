<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $inputValue = $_POST['inputValue'];

    // Establish a database connection
    session_start();
    include('../../database/includes/config.php');

    // Prepare a SQL query to fetch the dropdown options based on the input value
    $query = "SELECT DISTINCT firstname FROM users WHERE firstname LIKE '%$inputValue%'";
    $result = mysqli_query($con, $query);

    // Generate the dropdown options dynamically
    $options = '';
    while ($row = mysqli_fetch_assoc($result)) {
        $option = $row['firstname'];
        $options .= "<option value='$option'>$option</option>";
    }

    echo $options;
}
?>