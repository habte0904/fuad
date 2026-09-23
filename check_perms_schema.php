<?php
include('c:/xampp/htdocs/fuad/database/includes/config.php');
 = mysqli_query(, 'SHOW TABLES');
while( = mysqli_fetch_row()){
    if(strpos([0], 'perm') !== false){
        echo 'Table: ' . [0] . PHP_EOL;
         = mysqli_query(, 'DESCRIBE ' . [0]);
        while( = mysqli_fetch_assoc()){
            echo '  ' . ['Field'] . ' (' . ['Type'] . ')' . PHP_EOL;
        }
    }
}
