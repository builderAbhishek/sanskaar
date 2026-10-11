<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'school-details';
$pageTitle = 'School Management';
$breadcrumb = 'Admin SaaS';

// Handle CRUD operations for School
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    if ($action === 'update' && $id > 0) {
        // Validate CSRF / Inputs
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
        // Soft delete / deactivation logic or actual delete.
        // The prompt says "prefer soft-delete/deactivation approach for schools with existing operational or financial records."
        // We will just change status to Inactive for soft delete.
        $stmt = $pdo->prepare("UPDATE schools SET status = 'Inactive' WHERE id = ?");
        $stmt->execute([$id]);
        admin_flash('success', 'School deactivated successfully.');
        admin_redirect('schools.php');
    }
}

// Fetch school details
$schoolId = (int)($_GET['id'] ?? 0);
if (!$schoolId) {
    admin_redirect('schools.php');
}
try {
    $stmt = $pdo->prepare("SELECT s.*, p.name AS plan_name, p.price_npr AS plan_price FROM schools s LEFT JOIN subscription_plans p ON s.plan_id = p.id WHERE s.id = ?");
    $stmt->execute([$schoolId]);
    $school = $stmt->fetch();
    if (!$school) {
        admin_redirect('schools.php');
    }
} catch (PDOException $e) {
    admin_redirect('schools.php');
}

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
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="admin_total_students_platform"><?php echo t('admin_total_students_platform', 'Total Enrolled Students'); ?></span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($school['student_count']); ?></div>
          <span class="text-[11px] text-emerald-600 font-bold">100% Student Data Digitized</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="school_stats_staff"><?php echo t('school_stats_staff', 'Faculty & Staff Members'); ?></span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo number_format($school['teacher_count']); ?> Teachers</div>
          <span class="text-[11px] text-slate-500">Biometric Devices Active</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="school_subscription"><?php echo t('school_subscription', 'SaaS Plan & Billing'); ?></span>
          <div class="text-2xl font-black text-[#E8752F] mt-1">रू <?php echo number_format((float)$school['monthly_billing_npr']); ?> / mo</div>
          <span class="text-[11px] text-slate-500 font-medium"><?php echo htmlspecialchars($school['plan_name'] ?: 'No Plan'); ?></span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="school_joined"><?php echo t('school_joined', 'Joined Date'); ?></span>
          <div class="text-2xl font-black text-slate-900 mt-1"><?php echo htmlspecialchars($school['joined_date']); ?></div>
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
                  <div class="text-[11px] text-slate-400">Sparrow SMS integration (25k credits)</div>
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

          <!-- Billing Invoices History -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="receipt" class="w-4 h-4 text-emerald-600"></i>
                <span>SaaS Subscription Payment History (NPR)</span>
              </h3>
              <span class="text-xs text-slate-400 font-medium">All invoices cleared</span>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                  <tr>
                    <th class="py-2.5 px-3">Invoice #</th>
                    <th class="py-2.5 px-3">Billing Period</th>
                    <th class="py-2.5 px-3">Amount (NPR)</th>
                    <th class="py-2.5 px-3">Payment Mode</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Receipt</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr>
                    <td class="py-2.5 px-3 font-mono font-bold text-slate-800">INV-2083-08</td>
                    <td class="py-2.5 px-3">Mangsir 2083</td>
                    <td class="py-2.5 px-3 font-bold text-slate-900">रू 65,000</td>
                    <td class="py-2.5 px-3">NCHL ConnectIPS</td>
                    <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Paid</span></td>
                    <td class="py-2.5 px-3 text-right"><button onclick="Toast.info('Downloading', 'SaaS invoice downloaded')" class="text-[#E8752F] font-bold hover:underline">Download</button></td>
                  </tr>
                  <tr>
                    <td class="py-2.5 px-3 font-mono font-bold text-slate-800">INV-2083-07</td>
                    <td class="py-2.5 px-3">Kartik 2083</td>
                    <td class="py-2.5 px-3 font-bold text-slate-900">रू 65,000</td>
                    <td class="py-2.5 px-3">eSewa Merchant</td>
                    <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Paid</span></td>
                    <td class="py-2.5 px-3 text-right"><button onclick="Toast.info('Downloading', 'SaaS invoice downloaded')" class="text-[#E8752F] font-bold hover:underline">Download</button></td>
                  </tr>
                  <tr>
                    <td class="py-2.5 px-3 font-mono font-bold text-slate-800">INV-2083-06</td>
                    <td class="py-2.5 px-3">Ashwin 2083</td>
                    <td class="py-2.5 px-3 font-bold text-slate-900">रू 65,000</td>
                    <td class="py-2.5 px-3">Bank Transfer (Nabil)</td>
                    <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Paid</span></td>
                    <td class="py-2.5 px-3 text-right"><button onclick="Toast.info('Downloading', 'SaaS invoice downloaded')" class="text-[#E8752F] font-bold hover:underline">Download</button></td>
                  </tr>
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
              <div>
                <div class="text-[11px] text-slate-400">Head of Institution / Principal</div>
                <div class="font-bold text-slate-900"><?php echo !empty($school['contact_person']) ? htmlspecialchars($school['contact_person']) : '<span class="text-slate-400 italic">Not configured</span>'; ?></div>
                <div class="text-slate-500">
                  <?php echo !empty($school['phone']) ? htmlspecialchars($school['phone']) : '-'; ?> &bull; 
                  <?php echo !empty($school['email']) ? htmlspecialchars($school['email']) : '-'; ?>
                </div>
              </div>
              <div class="pt-2 border-t border-slate-100">
                <div class="text-[11px] text-slate-400">Finance Director / Bursar</div>
                <div class="font-bold text-slate-900"><?php echo !empty($school['finance_contact']) ? htmlspecialchars($school['finance_contact']) : '<span class="text-slate-400 italic">Not configured</span>'; ?></div>
                <div class="text-slate-500">
                  <?php echo !empty($school['finance_phone']) ? htmlspecialchars($school['finance_phone']) : '-'; ?> &bull; 
                  <?php echo !empty($school['finance_email']) ? htmlspecialchars($school['finance_email']) : '-'; ?>
                </div>
              </div>
              <div class="pt-2 border-t border-slate-100">
                <div class="text-[11px] text-slate-400">IT Administrator</div>
                <div class="font-bold text-slate-900"><?php echo !empty($school['it_contact']) ? htmlspecialchars($school['it_contact']) : '<span class="text-slate-400 italic">Not configured</span>'; ?></div>
                <div class="text-slate-500">
                  <?php echo !empty($school['it_phone']) ? htmlspecialchars($school['it_phone']) : '-'; ?> &bull; 
                  <?php echo !empty($school['it_email']) ? htmlspecialchars($school['it_email']) : '-'; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- Tenant Infrastructure Card -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs text-xs">
            <h4 class="font-bold text-slate-900 mb-3 flex items-center gap-2">
              <i data-lucide="database" class="w-4 h-4 text-purple-600"></i>
              <span>Tenant Infrastructure Info</span>
            </h4>
            <div class="space-y-2 text-slate-600">
              <div class="flex justify-between py-1 border-b border-slate-100">
                <span class="text-slate-400">Tenant ID</span>
                <span class="font-mono font-bold text-slate-800">ten_kvss_27014</span>
              </div>
              <div class="flex justify-between py-1 border-b border-slate-100">
                <span class="text-slate-400">Database Schema</span>
                <span class="font-mono text-slate-800">isolated_v3</span>
              </div>
              <div class="flex justify-between py-1 border-b border-slate-100">
                <span class="text-slate-400">Assigned Domain</span>
                <span class="font-bold text-slate-800">kvss.sanskaar.edu.np</span>
              </div>
              <div class="flex justify-between py-1">
                <span class="text-slate-400">SSL Certificate</span>
                <span class="font-bold text-emerald-600">Valid (Let's Encrypt)</span>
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
<script>
document.addEventListener('DOMContentLoaded', () => {
      
    });
</script>



