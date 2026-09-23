<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/jquery-ui.css">
    <script type="text/javascript" src="js/jquery-3.6.0.js"></script>
    <script type="text/javascript" src="js/jquery-ui.js"></script>

     <script type="text/javascript" src="js/bootstrap.js"></script>

    <script>
        $( function() {
            $( "#datepicker" ).datepicker();
        } );

        $( function() {
            $( "#datepicker1" ).datepicker();
        } );
    </script>
</head>
<body>
        <nav class="navbar navbar-inverse">
            <div class="container-fluid">
                <h3 style="color:#fff">HOW TO FILTER RECORDS USING PHP</h3>
            </div>
        </nav>
        <div class="container">
                <h3 style="text-align:center; font-weight:bold;">PHP FILTERS</h3>
                <div class="row">
                    <form method="POST" action="index.php" class="form-horizontal">
                        <div class="form-group">
                            <label for="name" class="col-lg-2 control-label">Name</label>
                            <div class="col-lg-4">
                                <input type="text" name="name" id="name" class="form-control" placeholder="Name">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="gender" class="col-lg-2 control-label">Gender</label>
                            <div class="col-lg-4">
                                <input type="radio" name="gender" id="gender"  value="Male">Male
                                <input type="radio" name="gender" id="gender"  value="Female">Female
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="name" class="col-lg-2 control-label">Name</label>
                            <div class="col-lg-4">
                                <input type="text" name="name" id="name" class="form-control" placeholder="Name">
                            </div>
                        </div>
                    </form>
                </div>
        </div>

<p>Date: <input type="text" id="datepicker"></p>
<p>Date: <input type="text" id="datepicker1"></p>
</body>
</html>