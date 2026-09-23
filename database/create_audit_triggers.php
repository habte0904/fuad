<?php
include('includes/config.php');

echo "Setting up System Audit Monitoring...\n";

// 1. Create the Audit Logs Table
$createTableSQL = "
CREATE TABLE IF NOT EXISTS system_audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(100) NOT NULL,
    record_id INT NOT NULL,
    action_type ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    old_data JSON NULL,
    new_data JSON NULL,
    changed_by INT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
";
if (mysqli_query($con, $createTableSQL)) {
    echo "Table 'system_audit_logs' created or already exists.\n";
} else {
    die("Error creating table: " . mysqli_error($con) . "\n");
}

// Target tables for auditing
$tables = ['farmersdb', 'users', 'farmerfamilydb', 'farmerlandpossessiondb'];

foreach ($tables as $table) {
    echo "Processing table: $table\n";

    // Get primary key name
    $pk_res = mysqli_query($con, "SHOW KEYS FROM $table WHERE Key_name = 'PRIMARY'");
    $pk_row = mysqli_fetch_assoc($pk_res);
    $pk = $pk_row ? $pk_row['Column_name'] : 'id';

    // Get all columns for JSON_OBJECT
    $col_res = mysqli_query($con, "SHOW COLUMNS FROM $table");
    $columns = [];
    while ($col = mysqli_fetch_assoc($col_res)) {
        $columns[] = $col['Field'];
    }

    // Build JSON_OBJECT string
    $old_json = "JSON_OBJECT(";
    $new_json = "JSON_OBJECT(";
    
    $old_parts = [];
    $new_parts = [];
    foreach ($columns as $c) {
        $old_parts[] = "'$c', OLD.`$c`";
        $new_parts[] = "'$c', NEW.`$c`";
    }
    
    $old_json .= implode(", ", $old_parts) . ")";
    $new_json .= implode(", ", $new_parts) . ")";

    // Drop existing triggers if they exist
    mysqli_query($con, "DROP TRIGGER IF EXISTS trg_{$table}_insert");
    mysqli_query($con, "DROP TRIGGER IF EXISTS trg_{$table}_update");
    mysqli_query($con, "DROP TRIGGER IF EXISTS trg_{$table}_delete");

    // AFTER INSERT Trigger
    $sql_insert = "
    CREATE TRIGGER trg_{$table}_insert AFTER INSERT ON $table
    FOR EACH ROW
    BEGIN
        INSERT INTO system_audit_logs (table_name, record_id, action_type, old_data, new_data, changed_by)
        VALUES ('$table', NEW.$pk, 'INSERT', NULL, $new_json, @current_user_id);
    END;
    ";
    
    // AFTER UPDATE Trigger
    $sql_update = "
    CREATE TRIGGER trg_{$table}_update AFTER UPDATE ON $table
    FOR EACH ROW
    BEGIN
        INSERT INTO system_audit_logs (table_name, record_id, action_type, old_data, new_data, changed_by)
        VALUES ('$table', NEW.$pk, 'UPDATE', $old_json, $new_json, @current_user_id);
    END;
    ";
    
    // AFTER DELETE Trigger
    $sql_delete = "
    CREATE TRIGGER trg_{$table}_delete AFTER DELETE ON $table
    FOR EACH ROW
    BEGIN
        INSERT INTO system_audit_logs (table_name, record_id, action_type, old_data, new_data, changed_by)
        VALUES ('$table', OLD.$pk, 'DELETE', $old_json, NULL, @current_user_id);
    END;
    ";

    // Execute
    if (!mysqli_query($con, $sql_insert)) echo "Failed to create INSERT trigger for $table: " . mysqli_error($con) . "\n";
    if (!mysqli_query($con, $sql_update)) echo "Failed to create UPDATE trigger for $table: " . mysqli_error($con) . "\n";
    if (!mysqli_query($con, $sql_delete)) echo "Failed to create DELETE trigger for $table: " . mysqli_error($con) . "\n";
    
    echo "Attached Triggers for $table.\n";
}

echo "Done.\n";
