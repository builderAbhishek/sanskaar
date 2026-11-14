<?php
$files = [
    'admin/login.php',
    'school/login.php',
    'principal/login.php',
    'accountant/login.php',
    'teacher/login.php',
    'student/login.php',
    'admin/includes/header.php',
    'admin/includes/db.php',
    'school/includes/db.php',
    'principal/includes/db.php',
    'accountant/includes/db.php',
    'teacher/includes/db.php',
    'student/includes/db.php',
];

foreach ($files as $f) {
    if (file_exists($f)) {
        $content = file_get_contents($f);
        file_put_contents($f, str_replace("\r\n", "\n", $content));
    }
}
echo "Normalized line endings to LF\n";
