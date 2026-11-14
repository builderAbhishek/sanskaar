<?php
$cookieFile = __DIR__ . '/test_cookie_dump.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// 1. GET login page for CSRF
$ch = curl_init('http://localhost/admin/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginPage = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginPage, $m);
$csrf = $m[1] ?? '';

// 2. Login
$ch = curl_init('http://localhost/admin/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'identifier' => 'admin@sanskaar.io',
    'password' => 'SanskaarAdmin2083#',
    'csrf_token' => $csrf
]));
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_exec($ch);
curl_close($ch);

// 3. GET index.php
$ch = curl_init('http://localhost/admin/index.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);

file_put_contents(__DIR__ . '/admin_index_rendered.html', $html);
echo "Dumped " . strlen($html) . " bytes to admin_index_rendered.html\n";

if (file_exists($cookieFile)) unlink($cookieFile);
