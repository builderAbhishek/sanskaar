<?php
$cookieFile = __DIR__ . '/test_cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// 1. GET login page to obtain CSRF token
$ch = curl_init('http://localhost/admin/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginPage = curl_exec($ch);
curl_close($ch);

$csrf = '';
if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginPage, $m)) {
    $csrf = $m[1];
}
echo "Obtained CSRF: " . substr($csrf, 0, 10) . "...\n";

// 2. POST login credentials with 'identifier'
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
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

echo "Login Response HTTP Code: $httpCode, Redirect: $redirectUrl\n";

// 3. Test non-existent school ID ?id=99999
$ch = curl_init('http://localhost/admin/school-details.php?id=99999');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$detOutput = curl_exec($ch);
$detHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "School Details ?id=99999 HTTP Code: $detHttpCode\n";
echo "Contains 'School Not Found': " . (strpos($detOutput, 'School Not Found') !== false ? 'YES' : 'NO') . "\n";

// 4. Test non-numeric school ID ?id=abc
$ch = curl_init('http://localhost/admin/school-details.php?id=abc');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$detAbcOutput = curl_exec($ch);
$detAbcHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "School Details ?id=abc HTTP Code: $detAbcHttpCode\n";
echo "Contains 'School Not Found': " . (strpos($detAbcOutput, 'School Not Found') !== false ? 'YES' : 'NO') . "\n";

// 5. Check dashboard over real Apache
$ch = curl_init('http://localhost/admin/index.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$dashOutput = curl_exec($ch);
$dashHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Dashboard HTTP Code: $dashHttpCode\n";
echo "Dashboard contains '0': " . (strpos($dashOutput, '<span class="text-3xl font-black text-slate-900">0</span>') !== false ? 'YES' : 'NO') . "\n";
echo "Dashboard contains 'No Revenue Transactions Yet': " . (strpos($dashOutput, 'No Revenue Transactions Yet') !== false ? 'YES' : 'NO') . "\n";

if (file_exists($cookieFile)) unlink($cookieFile);
