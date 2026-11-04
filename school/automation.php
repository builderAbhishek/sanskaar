<?php
// school/automation.php - Automation & Event Triggers
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'automation';
$pageTitle = 'Automation & Event Triggers';
$breadcrumb = 'Administration & System';

// POST: Toggle Rule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_rule') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('automation.php');
    }

    $ruleId = (int)($_POST['rule_id'] ?? 0);
    $isActive = (int)($_POST['is_active'] ?? 0);
    if ($ruleId) {
        $stmt = $pdo->prepare("UPDATE school_automation_rules SET is_active = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$isActive, $ruleId, $schoolId]);
        school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Updated automation rule #$ruleId status to $isActive", 'Automation');
        school_flash('success', 'Automation rule updated.');
    }
    school_redirect('automation.php');
}

// POST: Add Rule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_rule') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('automation.php');
    }

    $ruleName = trim($_POST['rule_name'] ?? '');
    $triggerEvent = trim($_POST['trigger_event'] ?? '');
    $actionType = trim($_POST['action_type'] ?? '');

    if (!empty($ruleName)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO school_automation_rules (school_id, rule_name, trigger_event, action_type, is_active, last_run)
                VALUES (?, ?, ?, ?, 1, 'Scheduled')
            ");
            $stmt->execute([$schoolId, $ruleName, $triggerEvent, $actionType]);
            school_flash('success', "Automation rule '$ruleName' created successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error adding rule: ' . $e->getMessage());
        }
    }
    school_redirect('automation.php');
}

// Fetch rules
$rules = $pdo->prepare("SELECT * FROM school_automation_rules WHERE school_id = ? ORDER BY id ASC");
$rules->execute([$schoolId]);
$ruleList = $rules->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_automation">Automation & Event Triggers</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Real-time SMS Triggers, Nightly Crons & Scheduled Dispatches</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addRuleModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add Trigger Rule</span>
          </button>
        </div>
      </div>

      <!-- Automation Workflows Grid -->
      <div class="space-y-4 text-xs">
        <?php foreach ($ruleList as $r): ?>
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-xl bg-orange-100 text-[#E8752F] flex items-center justify-center shrink-0 mt-0.5">
                <i data-lucide="cpu" class="w-5 h-5"></i>
              </div>
              <div>
                <div class="flex items-center gap-2">
                  <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($r['rule_name']); ?></h3>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $r['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'; ?>">
                    <?php echo $r['is_active'] ? 'Active Trigger' : 'Paused'; ?>
                  </span>
                </div>
                <p class="text-slate-500 mt-1 leading-relaxed">
                  <strong>Trigger:</strong> <?php echo htmlspecialchars($r['trigger_event']); ?> • <strong>Action:</strong> <?php echo htmlspecialchars($r['action_type']); ?>
                </p>
                <div class="text-[10px] text-slate-400 mt-1">Last Run: <?php echo htmlspecialchars($r['last_run']); ?></div>
              </div>
            </div>
            
            <form method="POST" class="shrink-0">
              <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
              <input type="hidden" name="action" value="toggle_rule">
              <input type="hidden" name="rule_id" value="<?php echo $r['id']; ?>">
              <input type="hidden" name="is_active" value="<?php echo $r['is_active'] ? '0' : '1'; ?>">
              <button type="submit" class="px-3 py-1.5 rounded-xl font-bold text-xs <?php echo $r['is_active'] ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'; ?>">
                <?php echo $r['is_active'] ? 'Pause Rule' : 'Activate Rule'; ?>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

    </div>

<!-- Add Rule Modal -->
<div id="addRuleModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Create Automation Rule</h3>
      <button onclick="document.getElementById('addRuleModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_rule">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Rule Name *</label>
        <input type="text" name="rule_name" required placeholder="e.g. Nightly Database Encryption Backup" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Trigger Event *</label>
        <input type="text" name="trigger_event" required placeholder="Every day at 02:00 AM NPT" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Automated Action *</label>
        <input type="text" name="action_type" required placeholder="Generate encrypted MySQL dump and send checksum log" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addRuleModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Create Rule</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>