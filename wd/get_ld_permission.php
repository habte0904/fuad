<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

// Only allow logged-in admins to call this
if (empty($_SESSION['wadmin'])) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

$uid = (int)($_GET['uid'] ?? 0);
if ($uid <= 0) {
    echo json_encode([]);
    exit;
}

$q = mysqli_query($con, "SELECT userinfo,assoc,assmember,institution,hen,kebiti,sheep,beens,asema,fish,meno,insemination,resources,health,can_edit,can_delete FROM permissions WHERE users_id = '$uid' LIMIT 1");
if ($q && mysqli_num_rows($q) > 0) {
    $row = mysqli_fetch_assoc($q);
    header('Content-Type: application/json');
    echo json_encode($row);
} else {
    header('Content-Type: application/json');
    echo json_encode([]);
}
