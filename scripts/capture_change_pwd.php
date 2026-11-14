<?php
// Capture full HTML of change-password.php
require_once __DIR__ . '/../config/database.php';

// Set School Manager must_change_password = 1
$pdo->exec("UPDATE staff_members SET must_change_password = 1 WHERE email = 'manager@kvss.edu.np'");

$cookieFile = tempnam(sys_get_temp_dir(), 'test_html_');

// 1. Get CSRF
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginHtml = curl_exec($ch);
curl_close($ch);
preg_match('/name="csrf_token" value="([a-f0-9]+)"/i', $loginHtml, $m);
$csrf = $m[1] ?? '';

// 2. Login
$ch = curl_init('http://localhost/school/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $csrf,
    'school_code' => 'KVSS-27014',
    'identifier' => 'manager@kvss.edu.np',
    'password' => 'SanskaarKVSS2083'
]));
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_exec($ch);
curl_close($ch);

// 3. Fetch change-password.php
$ch = curl_init('http://localhost/school/change-password.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$pageHtml = curl_exec($ch);
curl_close($ch);

file_put_contents(__DIR__ . '/change_pwd_output.html', $pageHtml);
echo "Fetched " . strlen($pageHtml) . " bytes.\n";

// Restore
$pdo->exec("UPDATE staff_members SET must_change_password = 0 WHERE email = 'manager@kvss.edu.np'");
@unlink($cookieFile);
