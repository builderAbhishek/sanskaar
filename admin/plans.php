<?php
session_start();
require_once 'includes/db.php';

admin_auth_check();

$activeNav = 'plans';
$pageTitle = 'Subscription Plans';
$breadcrumb = 'Finance';

// Basic CRUD Operations structure for plans
// CSRF Token Initialization
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Basic CRUD Operations structure for plans
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedCsrf = $_POST['csrf_token'] ?? '';
    if (empty($postedCsrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid or missing CSRF token). Please try again.');
        admin_redirect('plans.php');
    }

    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price_npr'] ?? 0);
        $max_students = (int)($_POST['max_students'] ?? 0);
        if ($max_students === 0) $max_students = null; // null means unlimited
        
        // Features processing
        $features = $_POST['features'] ?? '';
        $status = $_POST['status'] ?? 'Active';
        
        try {
            $stmt = $pdo->prepare("INSERT INTO subscription_plans (name, price_npr, max_students, features, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $price, $max_students, $features, $status]);
            admin_flash('success', 'Subscription plan created successfully.');
        } catch(PDOException $e) {
            admin_flash('error', 'Database error: Could not create plan.');
        }
        admin_redirect('plans.php');
        
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price_npr'] ?? 0);
        $max_students = (int)($_POST['max_students'] ?? 0);
        if ($max_students === 0) $max_students = null;
        
        $features = $_POST['features'] ?? '';
        $status = $_POST['status'] ?? 'Active';
        
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE subscription_plans SET name=?, price_npr=?, max_students=?, features=?, status=? WHERE id=?");
                $stmt->execute([$name, $price, $max_students, $features, $status, $id]);
                admin_flash('success', 'Plan updated successfully.');
            } catch(PDOException $e) {
                admin_flash('error', 'Database error: Could not update plan.');
            }
        }
        admin_redirect('plans.php');
        
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            // Check if plan is assigned to any active schools
            $chk = $pdo->prepare("SELECT COUNT(*) FROM schools WHERE plan_id = ? AND status = 'Active'");
            $chk->execute([$id]);
            $count = $chk->fetchColumn();
            
            if ($count > 0) {
                admin_flash('error', "Cannot deactivate: This plan is assigned to {$count} active school(s).");
            } else {
                // Soft delete / Deactivate
                $stmt = $pdo->prepare("UPDATE subscription_plans SET status='Inactive' WHERE id=?");
                $stmt->execute([$id]);
                admin_flash('success', 'Plan deactivated successfully.');
            }
        }
        admin_redirect('plans.php');
    }
}

// Fetch plans for display
$plans = [];
try {
    $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY price_npr ASC");
    $plans = $stmt->fetchAll();
} catch (PDOException $e) {
    // handled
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
      <!-- Header -->
      <div class="text-center max-w-2xl mx-auto mb-10 relative">
          <span class="text-xs font-bold text-[#E8752F] uppercase tracking-wider bg-orange-50 px-3 py-1 rounded-full border border-orange-200" data-i18n="plan_tiers_tag">
            <?php echo t('plan_tiers_tag'); ?>
          </span>
          <h1 class="text-3xl font-black text-slate-900 tracking-tight mt-3" data-i18n="plans_title"><?php echo t('plans_title'); ?></h1>
          <p class="text-xs sm:text-sm text-slate-500 mt-2" data-i18n="plans_subtitle">
            <?php echo t('plans_subtitle'); ?>
          </p>
          <div class="mt-6 flex justify-center gap-4">
            <button onclick="ModalManager.open('plan-modal'); document.getElementById('plan-form').reset(); document.getElementById('plan-action').value = 'create'; document.getElementById('plan-id').value = '';" class="px-5 py-2.5 bg-[#E8752F] text-white rounded-xl text-sm font-bold shadow-sm hover:bg-[#D46320] transition-colors flex items-center gap-2">
              <i data-lucide="plus" class="w-4 h-4"></i> <span data-i18n="btn_create_plan"><?php echo t('btn_create_plan'); ?></span>
            </button>
          </div>
        </div>

      <!-- Pricing Cards (NPR) -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        <?php if(empty($plans)): ?>
            <div class="col-span-3 text-center text-slate-500 font-medium py-8">No subscription plans found.</div>
        <?php else: ?>
            <?php foreach($plans as $plan): 
                $isPopular = ($plan['name'] === 'Professional');
                $borderClass = $isPopular ? 'border-2 border-[#E8752F] shadow-xl relative' : 'border border-slate-200 shadow-2xs';
                $titleColor = $isPopular ? 'text-[#E8752F]' : ($plan['name'] === 'Enterprise' ? 'text-purple-600' : 'text-slate-500');
                $badgeBg = $isPopular ? 'bg-orange-50 text-[#E8752F] border border-orange-200' : ($plan['name'] === 'Enterprise' ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-slate-100 text-slate-700');
            ?>
            <div class="bg-white rounded-3xl <?php echo $borderClass; ?> p-6 flex flex-col justify-between">
              <?php if($isPopular): ?>
              <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-[#E8752F] to-[#F97316] text-white text-[10px] font-black uppercase tracking-wider px-3.5 py-1 rounded-full shadow-xs">
                Most Popular in Nepal
              </div>
              <?php endif; ?>

              <div>
                  <div class="flex items-center justify-between">
                    <span class="text-xs font-bold <?php echo $titleColor; ?> uppercase tracking-wider"><?php echo htmlspecialchars($plan['name']); ?> Tier</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $badgeBg; ?>"><?php echo htmlspecialchars($plan['max_students'] ? 'Up to ' . number_format($plan['max_students']) . ' Students' : 'Unlimited Students'); ?></span>
                  </div>
                  <div class="mt-4 flex items-baseline gap-1">
                    <span class="text-3xl font-black text-slate-900">Rs <?php echo number_format((float)$plan['price_npr']); ?></span>
                    <span class="text-xs text-slate-400 font-medium">/ month</span>
                  </div>
                  <p class="text-xs text-slate-500 mt-2"><?php echo htmlspecialchars($plan['description'] ?? ''); ?></p>
                  <div class="mt-6 pt-6 border-t border-slate-100 space-y-3 text-xs">
                  <?php 
                      $features = array_filter(array_map('trim', explode("\n", $plan['features'] ?? '')));
                      foreach($features as $feat):
                  ?>
                    <div class="flex items-center gap-2.5 text-slate-700">
                      <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0"></i>
                      <span><?php echo htmlspecialchars($feat); ?></span>
                    </div>
                  <?php endforeach; ?>
                  </div>
                </div>
  
                <div class="mt-8 flex gap-2">
                  <button onclick="editPlan(<?php echo htmlspecialchars(json_encode($plan)); ?>)" class="flex-1 py-2.5 px-4 rounded-xl <?php echo $isPopular ? 'bg-[#E8752F] text-white hover:bg-[#D46320] shadow-sm' : 'border border-slate-200 text-slate-700 hover:bg-slate-50'; ?> text-xs font-bold transition-colors">
                    Edit <?php echo htmlspecialchars($plan['name']); ?>
                  </button>
                  <form method="POST" class="m-0" onsubmit="return confirm('Deactivate this plan?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $plan['id']; ?>">
                    <button type="submit" class="px-3 py-2.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold transition-colors" title="Deactivate">
                      <i data-lucide="power-off" class="w-4 h-4"></i>
                    </button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
<!-- Plan Modal -->
      <div id="plan-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('plan-modal')"></div>
        <div class="modal-dialog relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20 rounded-t-2xl">
            <h3 class="font-bold text-slate-900 text-sm">Subscription Plan Details</h3>
            <button onclick="ModalManager.close('plan-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form id="plan-form" method="post" action="plans.php" class="p-5 space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" id="plan-action" value="create">
            <input type="hidden" name="id" id="plan-id" value="">
            
            <div class="grid grid-cols-2 gap-4">
              <div class="col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Plan Name</label>
                <input type="text" name="name" id="plan-name" required placeholder="e.g. Basic" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Price (NPR / Month)</label>
                <input type="number" step="0.01" name="price_npr" id="plan-price" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>
              
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Max Students</label>
                <input type="number" name="max_students" id="plan-students" placeholder="0 for Unlimited" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <p class="text-[10px] text-slate-400 mt-0.5">Leave 0 for unlimited students</p>
              </div>

              <div class="col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Features (One per line)</label>
                <textarea name="features" id="plan-features" rows="5" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
              </div>
              
              <div class="col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Status</label>
                <select name="status" id="plan-status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>

            <div class="pt-3 mt-2 flex justify-end gap-2">
              <button type="button" onclick="ModalManager.close('plan-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50" data-i18n="btn_cancel"><?php echo t('btn_cancel'); ?></button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]" data-i18n="btn_save"><?php echo t('btn_save'); ?></button>
            </div>
          </form>
        </div>
      </div>
      
      <script>
      function editPlan(plan) {
          document.getElementById('plan-action').value = 'update';
          document.getElementById('plan-id').value = plan.id;
          document.getElementById('plan-name').value = plan.name;
          document.getElementById('plan-price').value = plan.price_npr;
          document.getElementById('plan-students').value = plan.max_students || 0;
          document.getElementById('plan-features').value = plan.features || '';
          document.getElementById('plan-status').value = plan.status;
          ModalManager.open('plan-modal');
      }
      </script>
<?php require_once 'includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
      
    });
</script>



