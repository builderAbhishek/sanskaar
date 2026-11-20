<?php
$jsonPath = "C:/Users/kkuma/.gemini/antigravity/brain/b531f4e8-5f9d-431c-a64a-da15bec728c1/scratch/phase5_2_e2e_results.json";
$data = json_decode(file_get_contents($jsonPath), true);

echo "Total: " . $data['summary']['total'] . "\n";
echo "Passed: " . $data['summary']['passed'] . "\n";
echo "Failed: " . $data['summary']['failed'] . "\n";
echo "Console Errors: " . $data['summary']['console_errors'] . "\n";
echo "Network Failures: " . $data['summary']['network_failures'] . "\n\n";

$portals = [];
foreach ($data['tests'] as $t) {
    $p = $t['portal'];
    if (!isset($portals[$p])) {
        $portals[$p] = ['pass' => 0, 'fail' => 0, 'tests' => []];
    }
    if ($t['status'] === 'PASS') {
        $portals[$p]['pass']++;
    } else {
        $portals[$p]['fail']++;
    }
    $portals[$p]['tests'][] = $t;
}

foreach ($portals as $pName => $pData) {
    echo "Portal: $pName | Pass: {$pData['pass']} | Fail: {$pData['fail']}\n";
}

echo "\n--- FAILED TESTS ---\n";
foreach ($data['tests'] as $t) {
    if ($t['status'] !== 'PASS') {
        echo "ID: {$t['id']}\nPortal: {$t['portal']}\nName: {$t['name']}\nDetails: {$t['details']}\n\n";
    }
}
