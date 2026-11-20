<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';

admin_auth_check();

$activeNav = 'schools';
$pageTitle = 'School Management';
$breadcrumb = 'Admin SaaS';

// -----------------------------------------------------------------------------
// Handle CRUD operations for School
// -----------------------------------------------------------------------------
// CSRF Token Initialization
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Handle CRUD operations for School
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedCsrf = $_POST['csrf_token'] ?? '';
    if (empty($postedCsrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid or missing CSRF token). Please try again.');
        $id = (int)($_POST['id'] ?? 0);
        admin_redirect($id > 0 ? "school-details.php?id=$id" : "schools.php");
    }

    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    if ($action === 'update' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE schools SET name=?, school_code=?, province=?, city=?, address=?, contact_person=?, phone=?, email=?, finance_contact=?, finance_phone=?, finance_email=?, it_contact=?, it_phone=?, it_email=?, status=? WHERE id=?");
        $stmt->execute([
            trim($_POST['name'] ?? ''),
            trim($_POST['school_code'] ?? ''),
            trim($_POST['province'] ?? ''),
            trim($_POST['city'] ?? ''),
            trim($_POST['address'] ?? ''),
            trim($_POST['contact_person'] ?? ''),
            trim($_POST['phone'] ?? ''),
            trim($_POST['email'] ?? ''),
            trim($_POST['finance_contact'] ?? ''),
            trim($_POST['finance_phone'] ?? ''),
            trim($_POST['finance_email'] ?? ''),
            trim($_POST['it_contact'] ?? ''),
            trim($_POST['it_phone'] ?? ''),
            trim($_POST['it_email'] ?? ''),
            trim($_POST['status'] ?? 'Active'),
            $id
        ]);
        admin_flash('success', 'School details updated successfully.');
        admin_redirect("school-details.php?id=$id");
    } elseif ($action === 'delete' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE schools SET status = 'Inactive' WHERE id = ?");
        $stmt->execute([$id]);
        admin_flash('success', 'School deactivated successfully.');
        admin_redirect('schools.php');
    }
}

// -----------------------------------------------------------------------------
// Fetch school details with strict 404 validation
// -----------------------------------------------------------------------------
$schoolId = (int)($_GET['id'] ?? 0);
$school = null;

if ($schoolId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT s.*, p.name AS plan_name, p.price_npr AS plan_price FROM schools s LEFT JOIN subscription_plans p ON s.plan_id = p.id WHERE s.id = ?");
        $stmt->execute([$schoolId]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $school = null;
    }
}

// If school not found or invalid ID, render HTTP 404 error page (never silent redirect)
if (!$school) {
    @http_response_code(404);
    $pageTitle = 'School Not Found';
    require_once 'includes/header.php';
    require_once 'includes/sidebar.php';
    ?>
    <div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
      <?php require_once 'includes/topbar.php'; ?>
      <main class="flex-1 overflow-y-auto bg-slate-50/70 p-4 sm:p-6 lg:p-8 flex flex-col items-center justify-between">
        <div class="my-auto max-w-md w-full bg-white p-8 rounded-3xl border border-slate-200/80 shadow-xl text-center">
          <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4">
            <i data-lucide="alert-octagon" class="w-8 h-8"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100/70 text-rose-700 uppercase tracking-wider">Error 404</span>
          <h2 class="text-xl font-black text-slate-900 mt-3">School Not Found</h2>
          <p class="text-xs text-slate-500 mt-2">
            The institution identifier <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded text-rose-600 font-bold"><?php echo htmlspecialchars((string)($_GET['id'] ?? 'none')); ?></code> does not match any registered school tenant in the database.
          </p>
          <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="schools.php" class="w-full sm:w-auto px-5 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white text-xs font-bold rounded-xl transition-colors shadow-sm inline-flex items-center justify-center gap-2">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>
              <span>Back to Schools Directory</span>
            </a>
            <a href="index.php" class="w-full sm:w-auto px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors inline-flex items-center justify-center">
              <span>Admin Dashboard</span>
            </a>
          </div>
        </div>
    <?php
    require_once 'includes/footer.php';
    exit;
}

// -----------------------------------------------------------------------------
// Real Data Queries for School Details
// -----------------------------------------------------------------------------
// 1. Enrolled Students
$enrolledStudentsCount = 0;
$activeStudentsCount = 0;
try {
    $stuCountStmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active FROM students WHERE school_id = ?");
    $stuCountStmt->execute([$schoolId]);
    if ($stRow = $stuCountStmt->fetch(PDO::FETCH_ASSOC)) {
        $enrolledStudentsCount = (int)($stRow['total'] ?? 0);
        $activeStudentsCount = (int)($stRow['active'] ?? 0);
    }
} catch (PDOException $e) {}

// 2. Faculty & Staff Members (V2 Role Architecture with legacy fallback)
$totalStaffCount = 0;
$teacherCount = 0;
try {
    $tStmt = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE school_id = ?");
    $tStmt->execute([$schoolId]);
    $teacherCount = (int)$tStmt->fetchColumn();

    $totStmt = $pdo->prepare("SELECT 
        (SELECT COUNT(*) FROM teachers WHERE school_id = ?) +
        (SELECT COUNT(*) FROM staff WHERE school_id = ?) +
        (SELECT COUNT(*) FROM accountants WHERE school_id = ?) +
        (SELECT COUNT(*) FROM principals WHERE school_id = ?) AS total");
    $totStmt->execute([$schoolId, $schoolId, $schoolId, $schoolId]);
    $totalStaffCount = (int)$totStmt->fetchColumn();

    if ($totalStaffCount === 0) {
        // Legacy fallback
        $staffCountStmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN role = 'Teacher' THEN 1 ELSE 0 END) as teachers FROM staff_members WHERE school_id = ?");
        $staffCountStmt->execute([$schoolId]);
        if ($sfRow = $staffCountStmt->fetch(PDO::FETCH_ASSOC)) {
            $totalStaffCount = (int)($sfRow['total'] ?? 0);
            $teacherCount = (int)($sfRow['teachers'] ?? 0);
        }
    }
} catch (PDOException $e) {}

// 3. Principal Record from V2 principals table (with legacy fallback)
$principalRecord = null;
try {
    $prStmt = $pdo->prepare("SELECT name, email, phone FROM principals WHERE school_id = ? ORDER BY id ASC LIMIT 1");
    $prStmt->execute([$schoolId]);
    $principalRecord = $prStmt->fetch(PDO::FETCH_ASSOC);
    if (!$principalRecord) {
        $prStmt2 = $pdo->prepare("SELECT name, email, phone FROM staff_members WHERE school_id = ? AND (role = 'Principal' OR designation LIKE '%Principal%') ORDER BY id ASC LIMIT 1");
        $prStmt2->execute([$schoolId]);
        $principalRecord = $prStmt2->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {}

// 4. Accountant Record from V2 accountants table (with legacy fallback)
$accountantRecord = null;
try {
    $accStmt = $pdo->prepare("SELECT name, email, phone FROM accountants WHERE school_id = ? ORDER BY id ASC LIMIT 1");
    $accStmt->execute([$schoolId]);
    $accountantRecord = $accStmt->fetch(PDO::FETCH_ASSOC);
    if (!$accountantRecord) {
        $accStmt2 = $pdo->prepare("SELECT name, email, phone FROM staff_members WHERE school_id = ? AND (role = 'Accountant' OR designation LIKE '%Accountant%' OR department LIKE '%Finance%') ORDER BY id ASC LIMIT 1");
        $accStmt2->execute([$schoolId]);
        $accountantRecord = $accStmt2->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {}

// 5. IT Admin / School Manager Record from V2 managers table (with legacy fallback)
$itAdminRecord = null;
try {
    $itStmt = $pdo->prepare("SELECT name, email, phone, employee_code as staff_code FROM managers WHERE school_id = ? ORDER BY id ASC LIMIT 1");
    $itStmt->execute([$schoolId]);
    $itAdminRecord = $itStmt->fetch(PDO::FETCH_ASSOC);
    if (!$itAdminRecord) {
        $itStmt2 = $pdo->prepare("SELECT name, email, phone, staff_code FROM staff_members WHERE school_id = ? AND (role = 'School_Manager' OR designation LIKE '%IT%') ORDER BY id ASC LIMIT 1");
        $itStmt2->execute([$schoolId]);
        $itAdminRecord = $itStmt2->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {}

// 6. Real Subscription Payment History
$payments = [];
try {
    $payStmt = $pdo->prepare("SELECT * FROM payments WHERE school_id = ? ORDER BY payment_date DESC, id DESC LIMIT 20");
    $payStmt->execute([$schoolId]);
    $payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $payments = [];
}

// 7. Dynamic Tenant Infrastructure Strings (Never hardcoded)
$sanitizedCode = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $school['school_code'] ?: 'sch' . $school['id']));
$tenantId = 'ten_' . $sanitizedCode . '_' . $school['id'];
$assignedDomain = $sanitizedCode . '.sanskaar.edu.np';

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      <!-- Back Navigation & Actions -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
          <a href="schools.php" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors shadow-2xs">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
          <div>
            <div class="flex items-center gap-2">
              <h1 class="text-xl font-black text-slate-900 tracking-tight"><?php echo htmlspecialchars($school['name']); ?></h1>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $school['status'] == 'Active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'; ?> border"><?php echo htmlspecialchars($school['status']); ?> Tenant</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Code: <?php echo htmlspecialchars($school['school_code']); ?> &bull; <?php echo htmlspecialchars($school['city'] . ', ' . $school['province']); ?></p>
          </div>
        </div>
        
        <div class="flex items-center gap-2">
          <button onclick="ModalManager.open('edit-school-modal')" class="px-4 py-2 text-xs font-bold bg-white text-slate-700 border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="edit" class="w-4 h-4"></i>
            <span data-i18n="btn_edit"><?php echo t('btn_edit', 'Edit Details'); ?></span>
          </button>
          
          <form method="POST" action="school-details.php?id=<?php echo $schoolId; ?>" onsubmit="return confirm('Are you sure you want to deactivate this school?');" class="m-0">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?php echo $schoolId; ?>">
            <button type="submit" class="px-4 py-2 text-xs font-bold bg-white text-rose-600 border border-rose-200 rounded-xl hover:bg-rose-50 transition-colors shadow-sm flex items-center gap-2">
              <i data-lucide="power-off" class="w-4 h-4"></i>
              <span data-i18n="btn_deactivate"><?php echo t('btn_deactivate', 'Deactivate'); ?></span>
            </button>
          </form>
        </div>
      </div>

      <!-- Overview Header Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Enrolled Students (Actual DB count) -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="admin_total_students_platform"><?php echo t('admin_total_students_platform', 'Total Enrolled Students'); ?></span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($enrolledStudentsCount); ?></div>
          <span class="text-[11px] text-emerald-600 font-bold"><?php echo $activeStudentsCount; ?> Active Profiles</span>
        </div>

        <!-- Faculty & Staff Members (Actual DB count) -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="school_stats_staff"><?php echo t('school_stats_staff', 'Faculty & Staff Members'); ?></span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($totalStaffCount); ?> Staff</div>
          <span class="text-[11px] text-slate-500"><?php echo $teacherCount; ?> Active Teachers</span>
        </div>

        <!-- SaaS Plan & Billing -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="school_subscription"><?php echo t('school_subscription', 'SaaS Plan & Billing'); ?></span>
          <div class="text-2xl font-black text-[#E8752F] mt-1">रू <?php echo number_format((float)$school['monthly_billing_npr']); ?> / mo</div>
          <span class="text-[11px] text-slate-500 font-medium"><?php echo htmlspecialchars($school['plan_name'] ?: $school['plan_tier'] ?: 'Standard'); ?></span>
        </div>

        <!-- Joined Date -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="school_joined"><?php echo t('school_joined', 'Joined Date'); ?></span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo htmlspecialchars($school['joined_date'] ?: 'Active'); ?></div>
          <span class="text-[11px] text-slate-400">Renewal: <?php echo htmlspecialchars($school['renewal_date'] ?: 'Open'); ?></span>
        </div>
      </div>

      <!-- Main Columns -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left 2 Cols: Institutional Details & Modules -->
        <div class="lg:col-span-2 space-y-6">
          
          <!-- Module Licenses -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
              <i data-lucide="layers" class="w-4 h-4 text-[#E8752F]"></i>
              <span>Active ERP Modules & Feature Entitlements</span>
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                <div>
                  <div class="font-bold text-slate-900 text-xs">Student Admissions & EMIS</div>
                  <div class="text-[11px] text-slate-400">NEB-compliant profiles & documents</div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Enabled</span>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                <div>
                  <div class="font-bold text-slate-900 text-xs">Fee Collection & Online Gateways</div>
                  <div class="text-[11px] text-slate-400">eSewa, Khalti, ConnectIPS live</div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Enabled</span>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                <div>
                  <div class="font-bold text-slate-900 text-xs">Examination & NEB Grading</div>
                  <div class="text-[11px] text-slate-400">SEE GPA calculation & Grade Sheets</div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Enabled</span>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                <div>
                  <div class="font-bold text-slate-900 text-xs">AI Pedagogy & Question Paper</div>
                  <div class="text-[11px] text-slate-400">AI worksheet & question generator</div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Enabled</span>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                <div>
                  <div class="font-bold text-slate-900 text-xs">Bulk Nepal SMS & WhatsApp</div>
                  <div class="text-[11px] text-slate-400">Sparrow SMS integration</div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Enabled</span>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                <div>
                  <div class="font-bold text-slate-900 text-xs">Mobile Student/Parent Portal</div>
                  <div class="text-[11px] text-slate-400">PWA & mobile-optimized dashboard</div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Enabled</span>
              </div>
            </div>
          </div>

          <!-- Genuine Billing Invoices History -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="receipt" class="w-4 h-4 text-emerald-600"></i>
                <span>SaaS Subscription Payment History (NPR)</span>
              </h3>
              <span class="text-xs text-slate-400 font-medium"><?php echo count($payments); ?> records</span>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                  <tr>
                    <th class="py-2.5 px-3">Reference / Inv #</th>
                    <th class="py-2.5 px-3">Billing Period</th>
                    <th class="py-2.5 px-3">Amount (NPR)</th>
                    <th class="py-2.5 px-3">Payment Mode</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Receipt</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <?php if (empty($payments)): ?>
                    <tr>
                      <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                        <div class="flex flex-col items-center justify-center">
                          <i data-lucide="receipt" class="w-6 h-6 text-slate-300 mb-1.5"></i>
                          <span>No subscription payment transactions found for this institution.</span>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($payments as $pay): ?>
                      <tr>
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-800"><?php echo htmlspecialchars($pay['reference_no'] ?: ('TXN-' . $pay['id'])); ?></td>
                        <td class="py-2.5 px-3"><?php echo htmlspecialchars($pay['billing_period'] ?: date('M Y', strtotime($pay['payment_date'] ?? 'now'))); ?></td>
                        <td class="py-2.5 px-3 font-bold text-slate-900">रू <?php echo number_format((float)$pay['amount']); ?></td>
                        <td class="py-2.5 px-3"><?php echo htmlspecialchars($pay['gateway'] ?: 'Bank Transfer'); ?></td>
                        <td class="py-2.5 px-3">
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo in_array($pay['status'], ['Completed', 'Paid']) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                            <?php echo htmlspecialchars($pay['status']); ?>
                          </span>
                        </td>
                        <td class="py-2.5 px-3 text-right">
                          <button onclick="Toast.info('Invoice', 'SaaS invoice reference: <?php echo htmlspecialchars($pay['reference_no'] ?: ('TXN-' . $pay['id'])); ?>')" class="text-[#E8752F] font-bold hover:underline">View</button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>

        <!-- Right Col: Primary Contacts & System Architecture -->
        <div class="space-y-6">
          <!-- Administrator Profile -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
              <i data-lucide="user" class="w-4 h-4 text-[#E8752F]"></i>
              <span>Institution Key Contacts</span>
            </h4>
            <div class="space-y-3.5 text-xs">
              <!-- Principal -->
              <div>
                <div class="text-[11px] text-slate-400">Head of Institution / Principal</div>
                <?php if ($principalRecord): ?>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($principalRecord['name']); ?></div>
                  <div class="text-slate-500">
                    <?php echo htmlspecialchars($principalRecord['phone'] ?: '-'); ?> &bull; <?php echo htmlspecialchars($principalRecord['email'] ?: '-'); ?>
                  </div>
                <?php elseif (!empty($school['contact_person'])): ?>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($school['contact_person']); ?></div>
                  <div class="text-slate-500">
                    <?php echo htmlspecialchars($school['phone'] ?: '-'); ?> &bull; <?php echo htmlspecialchars($school['email'] ?: '-'); ?>
                  </div>
                <?php else: ?>
                  <div class="text-slate-400 italic">Not configured</div>
                <?php endif; ?>
              </div>

              <!-- Finance Director / Accountant -->
              <div class="pt-2 border-t border-slate-100">
                <div class="text-[11px] text-slate-400">Finance Director / Accountant</div>
                <?php if ($accountantRecord): ?>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($accountantRecord['name']); ?></div>
                  <div class="text-slate-500">
                    <?php echo htmlspecialchars($accountantRecord['phone'] ?: '-'); ?> &bull; <?php echo htmlspecialchars($accountantRecord['email'] ?: '-'); ?>
                  </div>
                <?php elseif (!empty($school['finance_contact'])): ?>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($school['finance_contact']); ?></div>
                  <div class="text-slate-500">
                    <?php echo htmlspecialchars($school['finance_phone'] ?: '-'); ?> &bull; <?php echo htmlspecialchars($school['finance_email'] ?: '-'); ?>
                  </div>
                <?php else: ?>
                  <div class="text-slate-400 italic">Not configured</div>
                <?php endif; ?>
              </div>

              <!-- IT Administrator / School Manager -->
              <div class="pt-2 border-t border-slate-100">
                <div class="text-[11px] text-slate-400">IT Administrator / School Manager</div>
                <?php if ($itAdminRecord): ?>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($itAdminRecord['name']); ?></div>
                  <div class="text-slate-500">
                    <?php echo htmlspecialchars($itAdminRecord['phone'] ?: '-'); ?> &bull; <?php echo htmlspecialchars($itAdminRecord['email'] ?: '-'); ?>
                  </div>
                <?php elseif (!empty($school['it_contact'])): ?>
                  <div class="font-bold text-slate-900"><?php echo htmlspecialchars($school['it_contact']); ?></div>
                  <div class="text-slate-500">
                    <?php echo htmlspecialchars($school['it_phone'] ?: '-'); ?> &bull; <?php echo htmlspecialchars($school['it_email'] ?: '-'); ?>
                  </div>
                <?php else: ?>
                  <div class="text-slate-400 italic">Not configured</div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Dynamic Tenant Infrastructure Card -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs text-xs">
            <h4 class="font-bold text-slate-900 mb-3 flex items-center gap-2">
              <i data-lucide="database" class="w-4 h-4 text-purple-600"></i>
              <span>Tenant Infrastructure Info</span>
            </h4>
            <div class="space-y-2 text-slate-600">
              <div class="flex justify-between py-1 border-b border-slate-100">
                <span class="text-slate-400">Tenant ID</span>
                <span class="font-mono font-bold text-slate-800"><?php echo htmlspecialchars($tenantId); ?></span>
              </div>
              <div class="flex justify-between py-1 border-b border-slate-100">
                <span class="text-slate-400">Database Partition</span>
                <span class="font-mono text-slate-800">school_id_<?php echo $schoolId; ?></span>
              </div>
              <div class="flex justify-between py-1 border-b border-slate-100">
                <span class="text-slate-400">Assigned Domain</span>
                <span class="font-bold text-slate-800"><?php echo htmlspecialchars($assignedDomain); ?></span>
              </div>
              <div class="flex justify-between py-1">
                <span class="text-slate-400">Security Certificate</span>
                <span class="font-bold text-emerald-600">Active (TLS 1.3)</span>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

<!-- Edit School Modal -->
<div id="edit-school-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('edit-school-modal')"></div>
  <div class="modal-dialog relative w-full max-w-3xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
          <i data-lucide="edit" class="w-4 h-4"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm">Edit School Details</h3>
      </div>
      <button onclick="ModalManager.close('edit-school-modal')" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <form method="post" action="school-details.php?id=<?php echo $schoolId; ?>" class="p-5 space-y-4 text-xs">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" value="<?php echo $schoolId; ?>">
      
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Institution Name</label>
          <input type="text" name="name" value="<?php echo htmlspecialchars($school['name']); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">School Code (NEB/EMIS)</label>
          <input type="text" name="school_code" value="<?php echo htmlspecialchars($school['school_code']); ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Province</label>
          <input type="text" name="province" value="<?php echo htmlspecialchars($school['province']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">City</label>
          <input type="text" name="city" value="<?php echo htmlspecialchars($school['city']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        
        <div class="md:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">Address</label>
          <input type="text" name="address" value="<?php echo htmlspecialchars($school['address']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>

      <hr class="border-slate-100 my-4">
      
      <h4 class="font-bold text-slate-900 mb-2">Key Contacts</h4>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Principal Name</label>
          <input type="text" name="contact_person" value="<?php echo htmlspecialchars($school['contact_person']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Principal Phone</label>
          <input type="text" name="phone" value="<?php echo htmlspecialchars($school['phone']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Principal Email</label>
          <input type="text" name="email" value="<?php echo htmlspecialchars($school['email']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Finance Admin Name</label>
          <input type="text" name="finance_contact" value="<?php echo htmlspecialchars($school['finance_contact']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Finance Admin Phone</label>
          <input type="text" name="finance_phone" value="<?php echo htmlspecialchars($school['finance_phone']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Finance Admin Email</label>
          <input type="text" name="finance_email" value="<?php echo htmlspecialchars($school['finance_email']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        
        <div>
          <label class="block font-semibold text-slate-700 mb-1">IT Admin Name</label>
          <input type="text" name="it_contact" value="<?php echo htmlspecialchars($school['it_contact']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">IT Admin Phone</label>
          <input type="text" name="it_phone" value="<?php echo htmlspecialchars($school['it_phone']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">IT Admin Email</label>
          <input type="text" name="it_email" value="<?php echo htmlspecialchars($school['it_email']); ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>

      <hr class="border-slate-100 my-4">
      
      <div>
        <label class="block font-semibold text-slate-700 mb-1">Status</label>
        <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          <option value="Active" <?php echo $school['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
          <option value="Inactive" <?php echo $school['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
      </div>

      <div class="pt-3 border-t border-slate-100 flex justify-end gap-2 sticky bottom-0 bg-white z-20">
        <button type="button" onclick="ModalManager.close('edit-school-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
