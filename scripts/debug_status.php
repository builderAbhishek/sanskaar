<?php
$wrapper = sys_get_temp_dir() . '/test_status.php';
$code = '<?php
$_SERVER["REQUEST_METHOD"] = "GET";
$_SERVER["HTTP_HOST"] = "localhost";
$_GET = ["id" => "99999"];
session_start();
$_SESSION = ["admin_id" => 1, "admin_name" => "Abhishek Chaudhary", "admin_role" => "Platform_Admin"];
chdir("F:/Developer Abhishek/Website/sanskaar/admin");
register_shutdown_function(function() {
    echo "\nSHUTDOWN_CODE:" . http_response_code() . "\n";
});
require "F:/Developer Abhishek/Website/sanskaar/admin/school-details.php";
';
file_put_contents($wrapper, $code);
$out = shell_exec("php " . escapeshellarg($wrapper) . " 2>&1");
echo $out;
