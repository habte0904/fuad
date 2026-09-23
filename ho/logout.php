<?php
session_start();
include("../database/includes/config.php");
$_SESSION['hoadmin']=="";
$status=0;
date_default_timezone_set('Asia/Kolkata');
$ldate=date( 'd-m-Y h:i:s A', time () );
mysqli_query($con,"UPDATE userlog  SET status = '$status' WHERE username = '".$_SESSION['hoadmin']."' ORDER BY id DESC LIMIT 1");
session_unset();
session_destroy();

?>
<script language="javascript">
document.location="../index.php";
</script>
