<?php
require 'database/includes/config.php';
$r = mysqli_query($con, "DESCRIBE association_recieved_support");
echo "=== association_recieved_support columns ===\n";
while ($row = mysqli_fetch_assoc($r)) {
    echo "{$row['Field']} ({$row['Type']})\n";
}

$sample = mysqli_query($con, "SELECT t.*, fa.association_name FROM association_recieved_support t LEFT JOIN farmer_association fa ON t.assoc_id=fa.id LIMIT 3");
echo "\n=== sample rows ===\n";
while ($row = mysqli_fetch_assoc($sample)) {
    print_r($row);
}

