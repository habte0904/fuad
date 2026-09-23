<?php 
  // ===== Subcity ========
  if ($subcity=="All" && $ableWork == "All" && $gender=="All" && $disability =="All") {
    $sql = "select * FROM farmersdb";
    $succes ="Report Generated successfully!";
   }
   elseif ($subcity !="All" && $ableWork == "All" && $gender=="All" && $disability =="All") {
    $sql = "select * FROM farmersdb where subcity_id = '$subcity'";
    $succes ="Report Generated successfully!";
   }

   elseif ($subcity !="All" && $ableWork == "All" && $gender !="All" && $disability =="All") {
    $sql = "select * FROM farmersdb where subcity_id = '$subcity' and gender='$gender'";
    $succes ="Report Generated successfully!";
   }
   elseif ($subcity !="All" && $ableWork == "All" && $gender =="All" && $disability !="All") {
    $sql = "select * FROM farmersdb where subcity_id = '$subcity' and disability='$disability'";
    $succes ="Report Generated successfully!";
   }
   elseif ($subcity !="All" && $ableWork == "All" && $gender !="All" && $disability !="All") {
    $sql = "select * FROM farmersdb where subcity_id = '$subcity' and disability='$disability' and gender='$gender'";
    $succes ="Report Generated successfully!";
   }

   elseif ($subcity !="All" && $ableWork != "All" && $gender=="All" && $disability =="All") {
    $sql = "select * FROM farmersdb where subcity_id = '$subcity' and able_to_work ='$ableWork'";
    $succes ="Report Generated successfully!";
   }
   elseif ($subcity !="All" && $ableWork != "All" && $gender !="All"  && $disability !="All") {
    $sql = "select * FROM farmersdb where subcity_id = '$subcity' and able_to_work ='$ableWork' and gender='$gender' and disability='$disability'";
    $succes ="Report Generated successfully!";
   }
   
   else {
    $sql = "select * FROM farmersdb";
   }

?>