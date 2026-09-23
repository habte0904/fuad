<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $selectedOptions = $_POST['selectedOptions'];

    // Establish a database connection
    session_start();
    include('../../database/includes/config.php');


    // Prepare a SQL query to fetch the checkboxes based on the selected dropdown options
    $query = "SELECT * FROM users WHERE firstname IN ('" . implode("','", $selectedOptions) . "')";
    $result = mysqli_query($con, $query);

    // Generate the checkboxes dynamically
    $checkboxes = '';
    while ($row = mysqli_fetch_assoc($result)) {
        $name = $row['firstname'];
        $checkboxes .= "<input type='checkbox' name='checkbox[]' value='$name'> $name<br>";
    }

    echo $checkboxes;
}
?>