<?php
session_start();
include("../database/includes/config.php");
$_SESSION['wadmin']=="";
$status=0;
date_default_timezone_set('Asia/Kolkata');
mysqli_query($con,"UPDATE userlog  SET status = '$status' WHERE username = '".$_SESSION['wadmin']."' ORDER BY id DESC LIMIT 1");
session_unset();
session_destroy();

?>
<script language="javascript">
document.location="../index.php";
</script>
