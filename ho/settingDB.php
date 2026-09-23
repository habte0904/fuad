<?php
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$printID="";
        if( isset($_POST['updateSettingssss']) && isset($_FILES['logo']) && $_FILES['logo']['error'] == UPLOAD_ERR_OK) {
          $name = $_FILES['logo']['name'];
          $type = $_FILES['logo']['type'];
          $tmp_name = $_FILES['logo']['tmp_name'];
          $upload_dir = "../assets/img/uploadimage/";
          $upload_file = $upload_dir . basename($name);

          // Move the uploaded file to the uploads folder
          if (move_uploaded_file($tmp_name, $upload_file)) {
              $sql = "INSERT INTO settings (logo) VALUES (?)";
              $stmt = $con->prepare($sql);
              $stmt->bind_param($upload_file);

              if ($stmt->execute()) {
                $successMessage="Image uploaded successfully.";
              } else {
                $errorMessage= "Error uploading image: " . $stmt->error;
              }

              $stmt->close();
          } else {
            $errorMessage= "Error moving the uploaded file.";
          }
      }


        if ($_SERVER['REQUEST_METHOD'] === 'POSTsss' && isset($_POST['updateSettings'])) {
            $systemName = $_POST['systemName'];
            $systemName1 = $_POST['systemName1'];

            $currency = $_POST['currency'];

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $logoName = $_FILES['logo']['name'];
                $logoTmpName = $_FILES['logo']['tmp_name'];
                $logoType = $_FILES['logo']['type'];
                $uploadPath = '../assets/img/uploadimage/'; 

                $faviconame = $_FILES['favicon']['name'];
                $faviconTmpName = $_FILES['favicon']['tmp_name'];
                $faviconType = $_FILES['favicon']['type'];
                $uploadPath2 = '../assets/img/uploadimage/'; 

                $targetPath = $uploadPath . $logoName;
                $targetPath2 = $uploadPath2 . $faviconame;
                if (move_uploaded_file($logoTmpName, $targetPath)  || move_uploaded_file($faviconTmpName, $targetPath2)) {
                    $updateSettingsQuery = "UPDATE settings SET system_name = '$systemName',system_fullname='$systemName1', logo = '$targetPath',favicon='$targetPath2' WHERE id = 1";
                    $updateSettingsResult = $con->query($updateSettingsQuery);

                    if ($updateSettingsResult) {
                        $successMessage = 'System settings updated successfully.';
                    } else {
                        $errorMessage = 'Error updating system settings: ' . $con->error;
                    }
                } else {
                    $errorMessage = 'Error moving uploaded file.';
                }
            } else {
                $updateSettingsQuery = "UPDATE settings SET system_name = '$systemName',system_fullname='$systemName1' WHERE id = 1";
                $updateSettingsResult = $con->query($updateSettingsQuery);
                // Visit codeastro.com for more projects
                if ($updateSettingsResult) {
                    $successMessage = 'System settings updated successfully.';
                } else {
                    $errorMessage = 'Error updating system settings: ' . $con->error;
                }
            }
        }

        
        $fetchSettingsQuery = "SELECT * FROM settings WHERE id = 1";
        $fetchSettingsResult = $con->query($fetchSettingsQuery);

        if ($fetchSettingsResult->num_rows > 0) {
            $settings = $fetchSettingsResult->fetch_assoc();
        }


?>
<?php

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the uploaded file
    //$image = $_FILES['file'];
    $systemName = $_POST['systemName'];
    $systemName1 = $_POST['systemName1'];
    
    $logoName = $_FILES['logo'];
    $faviconame = $_FILES['favicon'];
   
    
  if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        if ($logoName['error'] === UPLOAD_ERR_OK) {
            // Construct the file path
            $target_dir = "../assets/img/uploadimage/";
            $target_file = $target_dir . basename($logoName["name"]);
    
            // Move the uploaded file to the target directory
            if (move_uploaded_file($logoName["tmp_name"], $target_file)) {
            $nm =$logoName["name"];
            $update_sql= "UPDATE settings SET system_name = '$systemName',system_fullname='$systemName1',logo = '$nm' WHERE id = 1";
            $con->query($update_sql);
            $successmsg= "The file " . basename($logoName["name"]) . " has been uploaded.";
            } else {
            $errormsg= "There was an error uploading your file.";
            }
        } else {
        $errormsg="Error uploading the file.";
        }
  }
   
  elseif (isset($_FILES['favicon']) && $_FILES['favicon']['error'] === UPLOAD_ERR_OK) {
    if ($faviconame['error'] === UPLOAD_ERR_OK) {
        // Construct the file path
        $target_dir = "../assets/img/uploadimage/";
        $target_file = $target_dir . basename($faviconame["name"]);
  
        // Move the uploaded file to the target directory
        if (move_uploaded_file($faviconame["tmp_name"], $target_file)) {
          $nm =$faviconame["name"];
          $update_sql= "UPDATE settings SET system_name = '$systemName',system_fullname='$systemName1',favicon='$nm'  WHERE id = 1";
          $con->query($update_sql);
          $successmsg= "The file " . basename($faviconame["name"]) . " has been uploaded.";
        } else {
          $errormsg= "There was an error uploading your file.";
        }
    } else {
      $errormsg="Error uploading the file.";
    }
  }
  else {
    $updateSettingsQuery = "UPDATE settings SET system_name = '$systemName',system_fullname='$systemName1' WHERE id = 1";
    $updateSettingsResult = $con->query($updateSettingsQuery);
    // Visit codeastro.com for more projects
    if ($updateSettingsResult) {
        $successMessage = 'System settings updated successfully.';
    } else {
        $errorMessage = 'Error updating system settings: ' . $con->error;
    }
}
    



  }



?>

