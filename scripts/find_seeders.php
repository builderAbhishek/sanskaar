<?php
$dir = new RecursiveDirectoryIterator(__DIR__ . '/..');
$ite = new RecursiveIteratorIterator($dir);
$files = new RegexIterator($ite, '/\.php$/');
$matches = [];

foreach ($files as $file) {
    $path = $file->getPathname();
    if (strpos($path, 'vendor') !== false || strpos($path, '.git') !== false || strpos($path, 'backups') !== false || strpos($path, 'scripts') !== false) {
        continue;
    }
    $content = file_get_contents($path);
    if (stripos($content, 'INSERT INTO') !== false) {
        // Check if there is an INSERT outside of POST / cli / function
        // Or if it's in includes or db setup files
        if (strpos($path, 'includes') !== false || strpos($path, 'config') !== false || strpos($path, 'setup') !== false) {
            $matches[$path] = substr_count(strtoupper($content), 'INSERT INTO');
        }
    }
}

echo json_encode($matches, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
