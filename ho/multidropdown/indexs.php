<?php 
session_start();
include('../../database/includes/config.php');

?>

<!DOCTYPE html>
<html>
<head>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <form method="post" action="process.php">
        <input type="text" id="inputValue" name="inputValue" onkeyup="fetchDropdownOptions()">
        <br>
        <select id="dropdown" name="dropdown[]" multiple></select>
        <br>
        <div id="checkboxes"></div>
        <br>
        <input type="submit" value="Submit">
    </form>

    <script>
        function fetchDropdownOptions() {
            var inputValue = $('#inputValue').val();
            $.ajax({
                url: 'fetch_dropdown.php',
                method: 'POST',
                data: { inputValue: inputValue },
                success: function(response) {
                    $('#dropdown').html(response);
                    $('#checkboxes').html('');
                }
            });
        }

        $(document).on('change', '#dropdown', function() {
            var selectedOptions = $(this).val();
            $.ajax({
                url: 'fetch_checkboxes.php',
                method: 'POST',
                data: { selectedOptions: selectedOptions },
                success: function(response) {
                    $('#checkboxes').html(response);
                }
            });
        });
    </script>
</body>
</html>