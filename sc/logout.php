<?php
session_start();
include("../database/includes/config.php");
$_SESSION['scadmin']=="";
$status=0;
mysqli_query($con,"UPDATE userlog  SET status = '$status' WHERE username = '".$_SESSION['scadmin']."' ORDER BY id DESC LIMIT 1");
session_unset();
session_destroy();

?>
<script language="javascript">
document.location="../index.php";
</script>
