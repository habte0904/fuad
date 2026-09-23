<?php 
include('../database/includes/config.php');
$db=$con; // Enter your Connection variable;
$tableName='files'; // Enter your table Name;
$fID = $_GET['cid'];

// fetching files from database
$fetchFiles=fetch_files($tableName);
// uploading files on submit
if(isset($_POST['submit'])){ 
    //  uploading files
    $succes = upload_files($tableName); 
}



  function upload_files($tableName){
   
    $uploadTo = "FramerFiles/"; 
    $allowFileExt = array('jpg','png','jpeg','gif','pdf','doc','csv','zip');
    $fileName = array_filter($_FILES['file_name']['name']);
    $fileTempName=$_FILES["file_name"]["tmp_name"];
    $tableName= trim($tableName);
    if(empty($fileName)){ 
       $error="Please Select files..";
       return $error;
     }else if(empty($tableName)){
       $error="You must declare table name";
       return $error;
     }else{
    
     $error=$storeFilesBasename='';

    foreach($fileName as $index=>$file){
         
    $fileBasename = basename($fileName[$index]);
    $filePath = $uploadTo.$fileBasename; 
    $fileExt = pathinfo($filePath, PATHINFO_EXTENSION); 

    if(in_array($fileExt, $allowFileExt)){ 
        // Upload file to server 
        $succes = "File Extensions is correct!";
        if(move_uploaded_file($fileTempName[$index],$filePath)){        
         // Store Files into database table
         $storeFilesBasename .= "('".$fileBasename."'),"; 
         $succes ="File is Uploaded: Successfuly" ;  
         }else{ 
         $error = 'File Not uploaded ! try again';
         } 
     }else{
       $error .= $_FILES['file_name']['name'][$index].' - file extensions not allowed';
     }
    }

    store_files($storeFilesBasename, $tableName, $fID);
  }

    return $error;
}
    // File upload configuration 
    function store_files($storeFilesBasename, $tableName, $fID){
      global $db;
      if(!empty($storeFilesBasename))
      {
      $value = trim($storeFilesBasename);
      $framerID = $fID;


       $store="INSERT INTO ".$tableName." (file_name, farmer_id) VALUES(".$value." ".$_GET['cid'].")";

      
      $exec= $db->query($store);
       if($exec){
       
        $succes ="files are uploaded successfully";
         
       }else{
         $error =  "Error: " .  $store . "<br>" . $db->error;
       }
      }
    }
   
      
      // fetching padination data
function fetch_files($tableName){
   global $db;
   $tableName= trim($tableName);
   if(!empty($tableName)){
  $query = "SELECT * FROM ".$tableName."WHERE farmer_id=".$_GET['cid']."  ORDER BY id DESC";
  $result = $db->query($query);

if ($result->num_rows > 0) {
    $row= $result->fetch_all(MYSQLI_ASSOC);
    return $row;       
  }else{
    
    echo "No files are stored in database";
  }
}else{
  echo "you must declare table name to fetch files";
}
}   
    
?>