<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'activity-logs';
$pageTitle = 'Platform Audit Logs';
$breadcrumb = 'Settings';

// -------------------------------------------------------------
// Parameters & Filters
// -------------------------------------------------------------
$search = trim($_GET['search'] ?? '');
$moduleFilter = trim($_GET['module'] ?? '');
$stateFilter = trim($_GET['state'] ?? '');
$dateFilter = trim($_GET['date'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Validate date filter
if ($dateFilter !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $dateFilter = '';
}

// Build query conditions
$whereClauses = ["1=1"];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(al.actor_user LIKE ? OR al.action_performed LIKE ? OR al.ip_address LIKE ? OR al.target_tenant LIKE ? OR s.name LIKE ? OR s.school_code LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($moduleFilter !== '' && $moduleFilter !== 'All Event Types') {
    $whereClauses[] = "al.module = ?";
    $params[] = $moduleFilter;
}

if ($stateFilter !== '' && $stateFilter !== 'All States') {
    $whereClauses[] = "al.security_state = ?";
    $params[] = $stateFilter;
}

if ($dateFilter !== '') {
    $whereClauses[] = "DATE(al.created_at) = ?";
    $params[] = $dateFilter;
}

$whereSql = implode(" AND ", $whereClauses);

// -------------------------------------------------------------
// 1. CSV EXPORT HANDLER
// -------------------------------------------------------------
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "sanskaar_audit_logs_" . date('Y-m-d') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    // Output UTF-8 BOM for Microsoft Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($output, ['Sanskaar ERP - Platform Audit Trail & Security Logs']);
    fputcsv($output, ['Generated On', date('Y-m-d H:i:s'), 'Admin ID', (string)$_SESSION['admin_id']]);
    fputcsv($output, ['Filter: Search', $search ?: 'None', 'Filter: Module', $moduleFilter ?: 'All Event Types', 'Filter: State', $stateFilter ?: 'All States']);
    fputcsv($output, []);
    fputcsv($output, ['Log ID', 'Timestamp (NPT)', 'Actor / User', 'Action Performed', 'Module / Category', 'Target Tenant', 'Client IP', 'Security State']);

    try {
        $exportSql = "SELECT al.*, s.name AS school_name, s.school_code
                      FROM activity_logs al
                      LEFT JOIN schools s ON (al.target_tenant REGEXP '^[0-9]+$' AND CAST(al.target_tenant AS UNSIGNED) = s.id)
                      WHERE $whereSql
                      ORDER BY al.id DESC";
        $exportStmt = $pdo->prepare($exportSql);
        $exportStmt->execute($params);

        while ($row = $exportStmt->fetch(PDO::FETCH_ASSOC)) {
            $tenantName = !empty($row['school_name']) ? $row['school_name'] : (!empty($row['target_tenant']) ? $row['target_tenant'] : 'Global Platform');
            fputcsv($output, [
                $row['id'],
                $row['created_at'],
                $row['actor_user'] ?: 'System',
                $row['action_performed'],
                $row['module'] ?: 'System',
                $tenantName,
                $row['ip_address'] ?: '127.0.0.1',
                strtoupper($row['security_state'] ?: 'SUCCESS')
            ]);
        }
    } catch (Exception $e) {
        fputcsv($output, ['Error generating export', $e->getMessage()]);
    }

    fclose($output);
    exit;
}

// -------------------------------------------------------------
// 2. FETCH LOGS & PAGINATION
// -------------------------------------------------------------
$totalLogs = 0;
$logs = [];

try {
    // Total count for pagination
    $countSql = "SELECT COUNT(*) 
                 FROM activity_logs al 
                 LEFT JOIN schools s ON (al.target_tenant REGEXP '^[0-9]+$' AND CAST(al.target_tenant AS UNSIGNED) = s.id) 
                 WHERE $whereSql";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalLogs = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalLogs / $perPage));
    if ($page > $totalPages && $totalLogs > 0) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Paginated records
    $dataSql = "SELECT al.*, s.name AS school_name, s.school_code, s.city AS school_city
                FROM activity_logs al
                LEFT JOIN schools s ON (al.target_tenant REGEXP '^[0-9]+$' AND CAST(al.target_tenant AS UNSIGNED) = s.id)
                WHERE $whereSql
                ORDER BY al.id DESC
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    $stmt = $pdo->prepare($dataSql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Activity logs query error: " . $e->getMessage());
    $logs = [];
    $totalLogs = 0;
    $totalPages = 1;
}

// Available modules for filter dropdown
$availableModules = ['Authentication', 'Schools', 'Subscriptions', 'Payments', 'Settings', 'Support'];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_activity_logs"><?php echo t('admin_activity_logs', 'Platform Audit Trail & Security Logs'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="logs_subtitle"><?php echo t('logs_subtitle', 'Real-time immutable security logs, administrative events, and tenant access'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <!-- Genuine Export CSV Button -->
          <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="px-3.5 py-2 text-xs font-bold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs flex items-center gap-1.5">
            <i data-lucide="download" class="w-4 h-4 text-slate-400"></i>
            <span data-i18n="btn_export"><?php echo t('btn_export', 'Export CSV'); ?></span>
          </a>
        </div>
      </div>

      <!-- Logs Filter Bar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" action="activity-logs.php" class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          <!-- Search box -->
          <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo t('search_placeholder', 'Filter by user, action or IP address (e.g. 103.104.x.x, Login, eSewa)...'); ?>" class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <!-- Filters -->
          <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
            <!-- Event Type / Module Dropdown -->
            <select name="module" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-[#E8752F]">
              <option value="All Event Types" <?php echo ($moduleFilter === '' || $moduleFilter === 'All Event Types') ? 'selected' : ''; ?>><?php echo t('status_all', 'All Event Types'); ?></option>
              <?php foreach ($availableModules as $mod): ?>
                <option value="<?php echo htmlspecialchars($mod); ?>" <?php echo $moduleFilter === $mod ? 'selected' : ''; ?>><?php echo htmlspecialchars($mod); ?></option>
              <?php endforeach; ?>
            </select>

            <!-- Security State Dropdown -->
            <select name="state" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-[#E8752F]">
              <option value="All States" <?php echo ($stateFilter === '' || $stateFilter === 'All States') ? 'selected' : ''; ?>><?php echo t('status_all', 'All States'); ?></option>
              <option value="SUCCESS" <?php echo $stateFilter === 'SUCCESS' ? 'selected' : ''; ?>>SUCCESS / VERIFIED</option>
              <option value="ADMIN OPS" <?php echo $stateFilter === 'ADMIN OPS' ? 'selected' : ''; ?>>ADMIN OPS</option>
              <option value="FAILED" <?php echo $stateFilter === 'FAILED' ? 'selected' : ''; ?>>FAILED</option>
            </select>

            <!-- Date Filter -->
            <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:outline-none focus:border-[#E8752F]">

            <!-- Submit Button -->
            <button type="submit" class="px-3 py-1.5 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-2xs flex items-center gap-1" data-i18n="btn_filter">
              <i data-lucide="filter" class="w-3.5 h-3.5"></i>
              <span><?php echo t('btn_filter', 'Filter'); ?></span>
            </button>

            <!-- Reset Button -->
            <?php if ($search !== '' || ($moduleFilter !== '' && $moduleFilter !== 'All Event Types') || ($stateFilter !== '' && $stateFilter !== 'All States') || $dateFilter !== ''): ?>
              <a href="activity-logs.php" class="px-2.5 py-1.5 text-xs font-semibold bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors flex items-center justify-center" title="<?php echo t('btn_reset', 'Reset Filters'); ?>" data-i18n="btn_reset">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
              </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Logs Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold" data-i18n="log_time"><?php echo t('log_time', 'Timestamp (NPT)'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="log_actor"><?php echo t('log_actor', 'Actor / User'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="log_action"><?php echo t('log_action', 'Action Performed'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="school_name"><?php echo t('school_name', 'Target Institution'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="log_ip"><?php echo t('log_ip', 'Client IP & ISP'); ?></th>
                <th class="py-3 px-3 font-semibold" data-i18n="log_security_state"><?php echo t('log_security_state', 'Security State'); ?></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
              <?php if (empty($logs)): ?>
                <tr>
                  <td colspan="6" class="py-12 text-center text-slate-400 font-sans">
                    <div class="flex flex-col items-center justify-center gap-2">
                      <i data-lucide="shield-alert" class="w-8 h-8 text-slate-300"></i>
                      <span class="font-semibold text-slate-600">No activity logs recorded matching the selected criteria.</span>
                      <span class="text-xs text-slate-400">Try adjusting your search keywords or clearing the active filters.</span>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($logs as $log): 
                    $cleanState = strtoupper($log['security_state'] ?? 'SUCCESS');
                    $stateColorClasses = match($cleanState) {
                        'SUCCESS', 'VERIFIED' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                        'ADMIN OPS'           => 'bg-purple-50 text-purple-700 border border-purple-200',
                        'BATCH RUN', 'INFO'   => 'bg-blue-50 text-blue-700 border border-blue-200',
                        'WARNING'             => 'bg-amber-50 text-amber-700 border border-amber-200',
                        'FAILED', 'ERROR'     => 'bg-rose-50 text-rose-700 border border-rose-200',
                        default               => 'bg-slate-100 text-slate-700 border border-slate-200'
                    };

                    // Format Client IP & ISP
                    $ip = $log['ip_address'] ?? '';
                    $ipDisplay = match(true) {
                        empty($ip) || $ip === '127.0.0.1' || $ip === '::1' => '127.0.0.1 (Localhost / Internal)',
                        default => htmlspecialchars($ip)
                    };

                    // Format Target Tenant
                    $hasSchoolName = !empty($log['school_name']);
                    $rawTenant = $log['target_tenant'] ?? '';
                ?>
                <tr class="hover:bg-slate-50 transition-colors">
                  <td class="py-3 px-4 text-slate-500 whitespace-nowrap"><?php echo htmlspecialchars($log['created_at']); ?></td>
                  <td class="py-3 px-3 font-sans font-bold text-slate-900"><?php echo htmlspecialchars($log['actor_user'] ?? 'System'); ?></td>
                  <td class="py-3 px-3 font-sans font-medium text-slate-800">
                    <div class="flex items-center gap-2">
                      <?php if (!empty($log['module'])): ?>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 shrink-0 font-mono">
                          <?php echo htmlspecialchars($log['module']); ?>
                        </span>
                      <?php endif; ?>
                      <span><?php echo htmlspecialchars($log['action_performed']); ?></span>
                    </div>
                  </td>
                  <td class="py-3 px-3 font-sans text-slate-700">
                    <?php if ($hasSchoolName): ?>
                      <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($log['school_name']); ?></div>
                      <?php if (!empty($log['school_code'])): ?>
                        <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($log['school_code']); ?></div>
                      <?php endif; ?>
                    <?php else: ?>
                      <span class="text-slate-600"><?php echo htmlspecialchars(!empty($rawTenant) ? $rawTenant : 'Global Platform'); ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3 text-slate-500 whitespace-nowrap"><?php echo $ipDisplay; ?></td>
                  <td class="py-3 px-3 font-sans">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $stateColorClasses; ?>">
                      <?php echo htmlspecialchars($cleanState); ?>
                    </span>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalLogs > 0): 
            $startRecord = $offset + 1;
            $endRecord = min($offset + $perPage, $totalLogs);
        ?>
        <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
          <div>
            Showing <span class="font-bold text-slate-700"><?php echo $startRecord; ?></span> to <span class="font-bold text-slate-700"><?php echo $endRecord; ?></span> of <span class="font-bold text-slate-700"><?php echo $totalLogs; ?></span> audit entries
          </div>
          <div class="flex items-center gap-1.5">
            <?php if ($page > 1): ?>
              <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold transition-colors flex items-center gap-1">
                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                <span>Previous</span>
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-100 bg-slate-50 text-slate-300 font-semibold cursor-not-allowed flex items-center gap-1">
                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                <span>Previous</span>
              </span>
            <?php endif; ?>

            <span class="px-3 py-1.5 font-bold text-slate-700">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>

            <?php if ($page < $totalPages): ?>
              <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold transition-colors flex items-center gap-1">
                <span>Next</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-100 bg-slate-50 text-slate-300 font-semibold cursor-not-allowed flex items-center gap-1">
                <span>Next</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
              </span>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) {
    lucide.createIcons();
  }
});
</script>
