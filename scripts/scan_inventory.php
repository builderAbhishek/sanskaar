<?php
/**
 * Page & Route Inventory Scanner
 * Sanskaar ERP - Full System Audit
 */

$roles = [
    'Super Admin'    => 'admin',
    'School Manager' => 'school',
    'Principal'      => 'principal',
    'Accountant'     => 'accountant',
    'Teacher'        => 'teacher',
    'Student'        => 'student'
];

$inventory = [];

foreach ($roles as $roleName => $dir) {
    $path = __DIR__ . '/../' . $dir;
    $files = glob($path . '/*.php');
    foreach ($files as $f) {
        $filename = basename($f);
        $content = file_get_contents($f);

        // Check auth check
        $hasAuth = preg_match('/(?:admin_require_login|school_require_login|principal_require_login|accountant_require_login|teacher_require_login|student_require_login|SESSION)/i', $content);
        
        // Forms and POST actions
        $hasPost = (strpos($content, '$_POST') !== false || strpos($content, 'REQUEST_METHOD') !== false);
        $hasCsrf = (strpos($content, 'verify_csrf') !== false || strpos($content, 'csrf_token') !== false);
        
        // Modals
        $modalCount = preg_match_all('/(?:modal|dialog|x-show|id=["\'][^"\']*modal)/i', $content);
        
        // Links
        preg_match_all('/href=["\']([^"\']+\.php[^"\']*)["\']/i', $content, $hrefMatches);
        $links = array_unique($hrefMatches[1] ?? []);

        $inventory[$roleName][] = [
            'file' => $filename,
            'has_auth' => $hasAuth,
            'has_post' => $hasPost,
            'has_csrf' => $hasCsrf,
            'modals' => $modalCount,
            'links_count' => count($links)
        ];
    }
}

file_put_contents(__DIR__ . '/inventory_report.json', json_encode($inventory, JSON_PRETTY_PRINT));
echo "Discovered pages across all 6 portals:\n";
foreach ($inventory as $role => $pages) {
    echo "- $role: " . count($pages) . " pages\n";
}
