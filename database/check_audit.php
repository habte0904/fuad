<?php
error_reporting(E_ERROR);
include('includes/config.php');
$r = mysqli_query($con, 'SELECT COUNT(*) as cnt FROM system_audit_logs');
$row = mysqli_fetch_assoc($r);
echo 'Audit log entries: ' . $row['cnt'] . PHP_EOL;

// Also do a test update to trigger the audit
echo 'Testing trigger by doing a benign self-update...' . PHP_EOL;
$test = mysqli_query($con, "UPDATE users SET updated_at = NOW() WHERE id = (SELECT id FROM (SELECT id FROM users LIMIT 1) tmp) LIMIT 1");
if (!$test) {
    // Try without updated_at
    $cols = mysqli_query($con, "SHOW COLUMNS FROM users");
    $col_names = [];
    while($c = mysqli_fetch_assoc($cols)) $col_names[] = $c['Field'];
    echo 'Users columns: ' . implode(', ', $col_names) . PHP_EOL;
}

$r2 = mysqli_query($con, 'SELECT COUNT(*) as cnt FROM system_audit_logs');
$row2 = mysqli_fetch_assoc($r2);
echo 'Audit log entries after test: ' . $row2['cnt'] . PHP_EOL;
