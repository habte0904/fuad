<?php

include('../includes/config.php');
$errors="";
$succes = "";
$fillmessage="";

//$uid=$_SESSION['id'];

  if(isset($_POST['submit']))
  {
            $companyName = "AAFUAMIS00";
                // Insert a new user into the database
            
            $firstname =$_POST['firstname'];
            $lastname =$_POST['lastname'];
            $gender =$_POST['gender'];
            $email= $_POST['email'];
            $password= $_POST['password'];
            $ad= $_POST['ad'];
            $ld= $_POST['ld'];
            $dfr= $_POST['dfr'];
            $phone= $_POST['phone'];
            $city= $_POST['city'];
            $status= $_POST['status'];
            $workplace= $_POST['workplaces'];
            $compfile=$_FILES["image"]["name"];
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Function to generate a unique user ID combining company name and user ID
         function generateUniqueUserID($companyName, $userID) {
          return $companyName . "_" . $userID;
      }


      $sql="INSERT INTO users (firstname,lastname,email,passwords,phone,images,genders,userStatus,workplace,adModule,ldModule,fdrModule) 
      values('$firstname','$lastname','$email','$hashedPassword','$phone','$compfile','$gender','$status',' $workplace','$ad','$ld','$dfr')";
     
     if ($con->query($sql) === TRUE) {
      $last_inserted_id = $con->insert_id; // Glastidet the user's auto-incremented ID
      //$lastid = mysqli_query($con,"SELECT id FROM users ORDER BY id DESC");
      $uniqueUserID = generateUniqueUserID($companyName, $last_inserted_id); // Generate the unique user ID

      // Update the user's record with the unique user ID
      $update_sql = "UPDATE users SET userid = '$uniqueUserID' WHERE id = $last_inserted_id";
      if ($con->query($update_sql) === TRUE) {
          $successmsg="New user inserted successfully. Unique User ID: " . $uniqueUserID;
      } else {
          $errormsg= "Error updating user with Unique User ID: " . $con->error;
      }
  } else {
      $errormsg= "Error inserting new user: " . $con->error;
  }

             
  
    }
    else{
      $fillmessage="Welcome to AAFUAMIS: Please fill form and submit to create account";
    }

?>