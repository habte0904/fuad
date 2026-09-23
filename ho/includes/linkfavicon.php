<link href="../assets/img/uploadimage/<?php echo getFaviconUrl();?>" rel="icon">
<link href="../assets/img/uploadimage/<?php echo getFaviconUrl();?>" rel="apple-touch-icon">

<?php
function getFaviconUrl()
{
    global $con;

    $logoQuery = "SELECT favicon FROM settings";
    $logoResult = $con->query($logoQuery);

    if ($logoResult->num_rows > 0) {
        $logoRow = $logoResult->fetch_assoc();
        return $logoRow['favicon'];
    } else {
        return '../assets/img/uploadimage/';
    }
}
?>