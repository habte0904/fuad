<?php
   
    if (isset($_POST['submit'])) {

      $totalfiles = count($_FILES['file']['name']);
      $association_id = $_GET['cid'];

      function generateUniqueUserID($companyName, $fileID) {
        return $fileID."".$companyName;
      }
        
      // Looping over all files
      for($i=0;$i<$totalfiles;$i++){
         $filename = $_FILES['file']['name'][$i];
              
              // Upload files and store in database
              $insert = "INSERT into associationfile (association_id, filenames) values('$association_id','$filename')";
            if ($con->query($insert) === TRUE) {
                $last_inserted_id = $con->insert_id; 
                $printID = $last_inserted_id;

                $uniqueUserID = generateUniqueUserID($filename,$last_inserted_id); 
                $update_sql = "UPDATE associationfile SET filenames = '$uniqueUserID' WHERE id = $last_inserted_id";
               
                if ($con->query($update_sql) === TRUE) {
                    move_uploaded_file($_FILES["file"]["tmp_name"][$i],'uploadReport/'.$uniqueUserID);
                    $successmsg="Registered successfully. Filename: " . $uniqueUserID;
                } else {
                    $errormsg= "Error updating! file data with Unique ID: " . $con->error;
                }
            } else {
                $errormsg= 'Error in uploading file - '.$_FILES['file']['name'][$i]. $con->error;
            }
      
      }
  
    }
   
    

?>
