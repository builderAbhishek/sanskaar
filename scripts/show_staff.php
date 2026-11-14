<?php
require 'config/database.php';

$st = $pdo->query("SELECT id, school_id, staff_code, name, email, role, designation, status FROM staff_members");
print_r($st->fetchAll(PDO::FETCH_ASSOC));
