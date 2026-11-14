<?php
$wrapper = sys_get_temp_dir() . '/test_page_temp.php';
$relPath = 'admin/school-details.php';
$getParams = ['id' => '99999'];
$session = ['admin_id' => 1, 'admin_name' => 'Abhishek Chaudhary', 'admin_role' => 'Platform_Admin'];

$code = '<?php' . PHP_EOL;
$code .= '$_SERVER["REQUEST_METHOD"] = "GET";' . PHP_EOL;
$code .= '$_SERVER["HTTP_HOST"] = "localhost";' . PHP_EOL;
$code .= '$_GET = ' . var_export($getParams, true) . ';' . PHP_EOL;
$code .= 'session_start();' . PHP_EOL;
$code .= '$_SESSION = ' . var_export($session, true) . ';' . PHP_EOL;
$code .= 'chdir(' . var_export(dirname(__DIR__ . '/' . $relPath), true) . ');' . PHP_EOL;
$code .= 'register_shutdown_function(function() { echo "\n___HTTP_STATUS___:" . http_response_code() . "\n"; });' . PHP_EOL;
$code .= 'require ' . var_export(__DIR__ . '/../' . $relPath, true) . ';' . PHP_EOL;
file_put_contents($wrapper, $code);

$cmd = 'php ' . escapeshellarg($wrapper) . ' 2>&1';
$output = shell_exec($cmd);
@unlink($wrapper);

echo "Last 200 chars of output:\n" . substr($output, -200) . "\n";
if (preg_match('/___HTTP_STATUS___:(\d+)/', $output, $m)) {
    echo "Matched Status: " . $m[1] . "\n";
} else {
    echo "No match!\n";
}
