<?php
require_once __DIR__ . '/includes/config.php';
try {
    $db = getDB();
    $db->exec("ALTER TABLE pointage ADD COLUMN IF NOT EXISTS motif_retard TEXT AFTER matricule");
    echo "OK";
} catch (Exception $e) {
    echo $e->getMessage();
}
