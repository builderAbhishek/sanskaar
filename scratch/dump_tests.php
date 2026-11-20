<?php
$jsonPath = "C:/Users/kkuma/.gemini/antigravity/brain/b531f4e8-5f9d-431c-a64a-da15bec728c1/scratch/phase5_2_e2e_results.json";
$data = json_decode(file_get_contents($jsonPath), true);

$fp = fopen("scratch/all_tests_dump.txt", "w");
foreach ($data['tests'] as $i => $t) {
    fwrite($fp, sprintf("[%02d] %s | %s | %s | %s | %s\n", $i+1, $t['id'], $t['portal'], $t['category'], $t['status'], $t['name']));
}
fclose($fp);
echo "Dumped " . count($data['tests']) . " tests.\n";
