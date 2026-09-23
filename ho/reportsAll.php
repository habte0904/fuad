<?php 
include('../database/includes/config.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Report</title>
    <style>
        /* CSS Styles */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        h1 {
            text-align: center;
            color: #333;
        }

        form {
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="date"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            margin-bottom: 15px;
        }

        input[type="submit"] {
            background-color: #4CAF50;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #45a049;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Farmer Report</h1>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>">
            <label for="subcity">Select Subcity:</label>
            <select id="subcity" name="subcity">
                <option value="">Select a subcity</option>
                <?php
                    // Populate subcity options from the database
                    $subcity_sql = "SELECT * FROM subcity";
                    $subcity_result = $con->query($subcity_sql);
                    while ($row = $subcity_result->fetch_assoc()) {
                        echo "<option value='" . $row["subcity_id"] . "'>" . $row["subcityname"] . "</option>";
                    }
                ?>
            </select>

            <label for="woreda">Select Woreda:</label>
            <select id="woreda" name="woreda">
                <option value="">Select a woreda</option>
                <?php
                    // Populate woreda options from the database
                    $woreda_sql = "SELECT * FROM woreda";
                    $woreda_result = $con->query($woreda_sql);
                    while ($row = $woreda_result->fetch_assoc()) {
                        echo "<option value='" . $row["woreda_id"] . "'>" . $row["woredaname"] . "</option>";
                    }
                ?>
            </select>

            <label for="gender">Select Gender:</label>
            <select id="gender" name="gender">
                <option value="">Select a gender</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
            </select>

            <label for="able_to_work">Able to Work:</label>
            <select id="able_to_work" name="able_to_work">
                <option value="">Select an option</option>
                <option value="Yes">Yes</option>
                <option value="No">No</option>
            </select>

            <label for="disability">Disability:</label>
            <select id="disability" name="disability">
                <option value="">Select an option</option>
                <option value="1">Yes</option>
                <option value="0">No</option>
            </select>

            <input type="submit" name="submit" value="Generate Report">
        </form>

        <?php
        // Check if form is submitted
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            // Get the selected subcity, woreda, gender, able to work, and disability from the form
            $selected_subcity = $_POST["subcity"];
            $selected_woreda = $_POST["woreda"];
            $selected_gender = $_POST["gender"];
            $selected_able_to_work = $_POST["able_to_work"];
            $selected_disability = $_POST["disability"];

            // SQL query to retrieve farmer data based on selected criteria
            $sql = "
                SELECT f.farmer_id, f.full_name, f.birth_date, f.gender, f.able_to_work, f.disability, s.subcity_name, w.woreda_name
                FROM farmersdb f
                JOIN subcity s ON f.subcity_id = s.subcity_id
                JOIN woreda w ON f.woreda_id = w.woreda_id
                WHERE s.subcity_id = '$selected_subcity' AND w.woreda_id = '$selected_woreda'
                  AND (f.gender = '$selected_gender' OR '$selected_gender' = '')
                  AND (f.able_to_work = '$selected_able_to_work' OR '$selected_able_to_work' = '')
                  AND (f.disability = '$selected_disability' OR '$selected_disability' = '')
            ";

            // Execute the query
            $result = mysqli_query($con, $sql);

            // Check if the query was successful
            if (mysqli_num_rows($result) > 0) {
                // Display the farmer data
                echo "<table>";
                echo "<tr><th>Farmer ID</th><th>Full Name</th><th>Birth Date</th><th>Gender</th><th>Able to Work</th><th>Disability</th><th>Subcity</th><th>Woreda</th></tr>";

                // Loop through the results and display the data
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>";
                    
                    echo "<td>" . $row["fullname"] . "</td>";
                    echo "<td>" . $row["birth_date"] . "</td>";
                    echo "<td>" . $row["gender"] . "</td>";
                    echo "<td>" . ($row["able_to_work"] == 1 ? "Yes" : "No") . "</td>";
                    echo "<td>" . ($row["disability"] == 1 ? "Yes" : "No") . "</td>";
                    echo "<td>" . $row["subcity_name"] . "</td>";
                    echo "<td>" . $row["woreda_name"] . "</td>";
                    echo "</tr>";
                }

                echo "</table>";
            } else {
                echo "No data found.";
            }
        }

        // Close the database conection
        $con->close();
        ?>
    </div