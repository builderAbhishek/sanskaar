<?php
/**
 * UI, Usability & Navigation Audit
 * Sanskaar ERP - Full System Audit
 */

echo "====================================================\n";
echo "       SANSKAAR ERP - UI & NAVIGATION AUDIT         \n";
echo "====================================================\n\n";

$portals = ['admin', 'school', 'principal', 'accountant', 'teacher', 'student'];

$brokenLinks = [];
$totalLinksChecked = 0;
$navigationMap = [];

foreach ($portals as $portal) {
    $dir = __DIR__ . '/../' . $portal;
    $sidebarFile = $dir . '/includes/sidebar.php';
    $topbarFile = $dir . '/includes/topbar.php';

    $navLinks = [];
    foreach ([$sidebarFile, $topbarFile] as $navComponent) {
        if (!file_exists($navComponent)) continue;
        $content = file_get_contents($navComponent);
        if (preg_match_all('/href=["\']([^"\'#?]+)(?:\?[^"\']*)?["\']/i', $content, $matches)) {
            foreach ($matches[1] as $target) {
                // Ignore external links, javascript:, tel:, mailto:
                if (preg_match('/^(?:https?:|\/\/|javascript:|tel:|mailto:)/i', $target)) continue;
                $targetFile = basename($target);
                if (substr($targetFile, -4) !== '.php') continue;
                $navLinks[] = $targetFile;
            }
        }
    }

    $navLinks = array_unique($navLinks);
    $navigationMap[$portal] = $navLinks;

    // Check each target file existence
    foreach ($navLinks as $targetFile) {
        $totalLinksChecked++;
        $fullPath = $dir . '/' . $targetFile;
        if (!file_exists($fullPath)) {
            $brokenLinks[] = [
                'portal' => $portal,
                'source' => 'sidebar/topbar',
                'broken_target' => "$portal/$targetFile"
            ];
        }
    }

    // Now check all page files in this portal for internal links
    $pages = glob($dir . '/*.php');
    foreach ($pages as $p) {
        $pageName = basename($p);
        $pageContent = file_get_contents($p);
        if (preg_match_all('/href=["\']([a-zA-Z0-9_\-]+\.php)(?:\?[^"\']*)?["\']/i', $pageContent, $pMatches)) {
            foreach (array_unique($pMatches[1]) as $internalTarget) {
                $totalLinksChecked++;
                if (!file_exists($dir . '/' . $internalTarget)) {
                    $brokenLinks[] = [
                        'portal' => $portal,
                        'source' => "$portal/$pageName",
                        'broken_target' => "$portal/$internalTarget"
                    ];
                }
            }
        }
    }
}

echo "Total internal navigation links verified: $totalLinksChecked\n";
if (empty($brokenLinks)) {
    echo "Navigation Audit Result: PASS (0 broken links found in menus or internal references).\n";
} else {
    echo "Navigation Audit Result: " . count($brokenLinks) . " BROKEN LINKS DETECTED:\n";
    foreach ($brokenLinks as $bl) {
        echo "  - In {$bl['portal']} ({$bl['source']}): Target '{$bl['broken_target']}' NOT FOUND!\n";
    }
}

// 2. CHECK RESPONSIVE LAYOUT & VIEWPORT META
echo "\n--- 2. RESPONSIVENESS & MOBILE LAYOUT AUDIT ---\n";
$viewportIssues = [];
foreach ($portals as $portal) {
    $headerFile = __DIR__ . '/../' . $portal . '/includes/header.php';
    if (!file_exists($headerFile)) {
        $viewportIssues[] = "$portal/includes/header.php missing!";
        continue;
    }
    $hContent = file_get_contents($headerFile);
    if (strpos($hContent, 'viewport') === false) {
        $viewportIssues[] = "$portal/includes/header.php lacks <meta name=\"viewport\">";
    }
}

if (empty($viewportIssues)) {
    echo "Viewport Meta Check: PASS (All 6 portals contain mobile viewport meta tags).\n";
} else {
    echo "Viewport Meta Check: FAIL:\n";
    foreach ($viewportIssues as $vi) {
        echo "  - $vi\n";
    }
}

// 3. CHECK LOCALIZATION & LANGUAGE SUPPORT
echo "\n--- 3. LOCALIZATION / LANGUAGE SWITCHING AUDIT ---\n";
$i18nSupport = [];
foreach ($portals as $portal) {
    $i18nFile = __DIR__ . '/../' . $portal . '/includes/i18n.php';
    if (file_exists($i18nFile)) {
        $i18nSupport[$portal] = 'SUPPORTED';
    } else {
        $i18nSupport[$portal] = 'NO_I18N_FILE';
    }
}

echo "Portal i18n support status:\n";
foreach ($i18nSupport as $p => $st) {
    echo "  - Portal '$p': $st\n";
}

// 4. PRINT & EXPORT LAYOUT AUDIT
echo "\n--- 4. PRINT LAYOUTS & REPORT TEMPLATES ---\n";
$printFiles = [
    'school/fee-receipt.php',
    'accountant/fee-receipt.php',
    'student/fee-receipts.php',
    'school/report-card.php',
    'principal/report-card.php',
    'teacher/report-cards.php'
];

foreach ($printFiles as $pf) {
    $full = __DIR__ . '/../' . $pf;
    if (file_exists($full)) {
        $c = file_get_contents($full);
        $hasPrintCss = (strpos($c, '@media print') !== false || strpos($c, 'window.print') !== false || strpos($c, 'print:') !== false);
        echo sprintf("  %-30s : %s\n", $pf, $hasPrintCss ? 'PRINT OPTIMIZED' : 'STANDARD HTML');
    } else {
        echo sprintf("  %-30s : NOT FOUND\n", $pf);
    }
}

$uiReport = [
    'broken_links' => $brokenLinks,
    'viewport_issues' => $viewportIssues,
    'i18n_support' => $i18nSupport
];

file_put_contents(__DIR__ . '/ui_audit_report.json', json_encode($uiReport, JSON_PRETTY_PRINT));
echo "\nUI & Navigation Audit Completed. Saved to scripts/ui_audit_report.json\n";
