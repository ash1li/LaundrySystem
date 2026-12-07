<?php
require_once 'config.php';

$queries = [
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS stamp_count INT DEFAULT 0",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS stamp_redeemed TINYINT(1) DEFAULT 0",
];

foreach ($queries as $q) {
    if ($conn->query($q)) {
        echo "<p style='color:green'>OK: $q</p>";
    } else {
        echo "<p style='color:red'>ERROR: " . $conn->error . " — $q</p>";
    }
}

echo "<p><strong>Done! You can now delete this file.</strong></p>";
