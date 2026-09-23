<?php
// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root@0904');
define('DB_NAME', 'fuadb');

// Error Reporting & Troubleshooting Configuration:
// Set to TRUE during development/debugging to display errors on screen, or FALSE in production.
// You can also force error display on any page by adding ?debug=1 in the URL.
if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', true);
}

if ((defined('DEBUG_MODE') && DEBUG_MODE === true) || (isset($_GET['debug']) && $_GET['debug'] == '1')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

$con = mysqli_connect(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
if (mysqli_connect_errno()) {
    echo "Failed to connect to MySQL: " . mysqli_connect_error();
}
// Set character encoding to handle special characters properly
mysqli_set_charset($con, 'utf8mb4');

// Inject User Context for Audit Triggers & Check Active Status
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['id']) && !empty($_SESSION['id'])) {
    $current_uid = (int)$_SESSION['id'];
    mysqli_query($con, "SET @current_user_id = '$current_uid'");

    // Immediate security check: ensure activeStatus is active (1)
    $curr_page = basename($_SERVER['PHP_SELF'] ?? '');
    if ($curr_page !== 'index.php' && $curr_page !== 'logout.php') {
        $chk_active = mysqli_query($con, "SELECT activeStatus FROM users WHERE id = '$current_uid' LIMIT 1");
        if ($chk_active && $u_row = mysqli_fetch_assoc($chk_active)) {
            if (isset($u_row['activeStatus']) && (int)$u_row['activeStatus'] === 0) {
                session_unset();
                session_destroy();
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                header("Location: http://$host/fuad/index.php?deactivated=1");
                exit();
            }
        }
    }
}
?>