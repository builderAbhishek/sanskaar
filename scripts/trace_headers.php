<?php
$_SERVER["REQUEST_METHOD"] = "GET";
$_SERVER["HTTP_HOST"] = "localhost";
$_GET = ["id" => "99999"];
$_SESSION = ["admin_id" => 1, "admin_name" => "Abhishek Chaudhary", "admin_role" => "Platform_Admin"];
chdir("F:/Developer Abhishek/Website/sanskaar/admin");

require_once 'includes/db.php';
$schoolId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, p.name AS plan_name, p.price_npr AS plan_price FROM schools s LEFT JOIN subscription_plans p ON s.plan_id = p.id WHERE s.id = ?");
$stmt->execute([$schoolId]);
$school = $stmt->fetch(PDO::FETCH_ASSOC);

var_dump(headers_sent($file, $line));
echo "Headers sent at: $file:$line\n";
var_dump(http_response_code(404));
var_dump(http_response_code());
