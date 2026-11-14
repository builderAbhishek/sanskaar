<?php
// Must set session ID before session is started
session_id('testsession123');
session_start();
$_SESSION['admin_id'] = 1;
$_SESSION['admin_name'] = 'Abhishek Chaudhary';
$_SESSION['admin_role'] = 'Platform_Admin';
session_write_close();

$context = stream_context_create([
    'http' => [
        'ignore_errors' => true,
        'header' => "Cookie: PHPSESSID=testsession123\r\n"
    ]
]);

$url = 'http://localhost/admin/school-details.php?id=99999';
$headers = get_headers($url, true, $context);
echo "Headers for $url:\n";
print_r($headers);
