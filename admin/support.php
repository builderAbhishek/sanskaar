<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$activeNav = 'support';
$pageTitle = 'Support Tickets';
$breadcrumb = 'Helpdesk';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// -------------------------------------------------------------
// POST Request Handlers: Support Operations
// -------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    // CSRF Verification
    if (!hash_equals($_SESSION['csrf_token'], $postedCsrf)) {
        admin_flash('error', 'Security validation failed (Invalid CSRF token). Please try again.');
        admin_redirect('support.php');
    }

    // 1. CREATE SUPPORT INCIDENT
    if ($action === 'create') {
        $schoolId = (int)($_POST['school_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = trim($_POST['priority'] ?? 'Normal');
        $reportedBy = trim($_POST['reported_by'] ?? 'School Admin');
        $assignedTo = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;

        if (!$schoolId || $subject === '') {
            admin_flash('error', 'Please select a school institution and enter an incident subject.');
            admin_redirect('support.php');
        }

        // Generate unique ticket number
        $ticketNo = 'TKT-' . rand(8000, 8999);
        while ($pdo->query("SELECT id FROM support_tickets WHERE ticket_number = '$ticketNo'")->fetch()) {
            $ticketNo = 'TKT-' . rand(8000, 9999);
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO support_tickets (
                school_id, ticket_number, subject, description, priority, status, reported_by, assigned_to
            ) VALUES (?, ?, ?, ?, ?, 'Open', ?, ?)");
            $stmt->execute([$schoolId, $ticketNo, $subject, $description, $priority, $reportedBy, $assignedTo]);
            $newId = $pdo->lastInsertId();

            admin_log($pdo, (int)$_SESSION['admin_id'], $schoolId, "Created Support Incident #$ticketNo ($subject)", "Support");
            admin_flash('success', "Support incident #$ticketNo created successfully.");
        } catch (Exception $e) {
            error_log("Support creation error: " . $e->getMessage());
            admin_flash('error', 'Database error creating incident: ' . $e->getMessage());
        }
        admin_redirect('support.php');
    }

    // 2. UPDATE TICKET DETAILS
    elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = trim($_POST['priority'] ?? 'Normal');
        $status = trim($_POST['status'] ?? 'Open');
        $assignedTo = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;

        if (!$id || $subject === '') {
            admin_flash('error', 'Invalid ticket parameters.');
            admin_redirect('support.php');
        }

        try {
            $stmt = $pdo->prepare("UPDATE support_tickets SET 
                subject = ?, description = ?, priority = ?, status = ?, assigned_to = ?, updated_at = NOW()
                WHERE id = ?");
            $stmt->execute([$subject, $description, $priority, $status, $assignedTo, $id]);

            admin_log($pdo, (int)$_SESSION['admin_id'], null, "Updated Support Ticket #$id ($status, Priority: $priority)", "Support");
            admin_flash('success', "Ticket details updated successfully.");
        } catch (Exception $e) {
            error_log("Support update error: " . $e->getMessage());
            admin_flash('error', 'Database error updating ticket: ' . $e->getMessage());
        }
        admin_redirect('support.php');
    }

    // 3. REPLY / COMMUNICATION THREAD
    elseif ($action === 'reply') {
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $newStatus = trim($_POST['new_status'] ?? '');
        $adminId = (int)$_SESSION['admin_id'];
        $senderName = $_SESSION['admin_name'] ?? 'Support Admin';

        if (!$ticketId || $message === '') {
            admin_flash('error', 'Please enter a response message.');
            admin_redirect('support.php');
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO support_ticket_replies (
                ticket_id, admin_id, sender_name, sender_role, message
            ) VALUES (?, ?, ?, 'Platform Support', ?)");
            $stmt->execute([$ticketId, $adminId, $senderName, $message]);

            // Update ticket status if specified
            if (!empty($newStatus)) {
                $statusStmt = $pdo->prepare("UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE id = ?");
                $statusStmt->execute([$newStatus, $ticketId]);
            }

            $pdo->commit();

            admin_log($pdo, $adminId, null, "Posted reply on Ticket #$ticketId", "Support");
            admin_flash('success', "Response added to ticket resolution thread.");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Support reply error: " . $e->getMessage());
            admin_flash('error', 'Error posting reply: ' . $e->getMessage());
        }
        admin_redirect('support.php');
    }

    // 4. QUICK STATUS CHANGE (CLOSE / REOPEN / RESOLVE)
    elseif ($action === 'status_change') {
        $id = (int)($_POST['id'] ?? 0);
        $targetStatus = trim($_POST['target_status'] ?? '');
        $allowed = ['Open', 'In Progress', 'Investigating', 'Resolved', 'Closed'];

        if (!$id || !in_array($targetStatus, $allowed, true)) {
            admin_flash('error', 'Invalid status request.');
            admin_redirect('support.php');
        }

        try {
            $stmt = $pdo->prepare("UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$targetStatus, $id]);

            admin_log($pdo, (int)$_SESSION['admin_id'], null, "Changed status of Ticket #$id to $targetStatus", "Support");
            admin_flash('success', "Ticket marked as $targetStatus.");
        } catch (Exception $e) {
            error_log("Status change error: " . $e->getMessage());
            admin_flash('error', 'Status update error: ' . $e->getMessage());
        }
        admin_redirect('support.php');
    }

    // 5. DELETE TICKET
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        if (!$id) {
            admin_flash('error', 'Invalid ticket identifier.');
            admin_redirect('support.php');
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM support_tickets WHERE id = ?");
            $stmt->execute([$id]);

            admin_log($pdo, (int)$_SESSION['admin_id'], null, "Deleted Support Ticket #$id", "Support");
            admin_flash('success', "Ticket #$id deleted successfully.");
        } catch (Exception $e) {
            error_log("Support delete error: " . $e->getMessage());
            admin_flash('error', 'Error deleting ticket: ' . $e->getMessage());
        }
        admin_redirect('support.php');
    }
}

// -------------------------------------------------------------
// READ / LIST TICKETS & METRICS
// -------------------------------------------------------------
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$priorityFilter = trim($_GET['priority'] ?? '');

$query = "SELECT t.*, 
                 s.name AS school_name, 
                 s.school_code, 
                 s.city, 
                 a.name AS assigned_admin_name
          FROM support_tickets t
          LEFT JOIN schools s ON t.school_id = s.id
          LEFT JOIN admin a ON t.assigned_to = a.id
          WHERE 1=1";

$params = [];

if ($search !== '') {
    $query .= " AND (t.ticket_number LIKE ? OR t.subject LIKE ? OR t.description LIKE ? OR s.name LIKE ? OR t.reported_by LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($statusFilter !== '' && $statusFilter !== 'All Statuses') {
    $query .= " AND t.status = ?";
    $params[] = $statusFilter;
}

if ($priorityFilter !== '' && $priorityFilter !== 'All Priorities') {
    $query .= " AND t.priority = ?";
    $params[] = $priorityFilter;
}

$query .= " ORDER BY CASE t.priority WHEN 'Critical' THEN 1 WHEN 'High' THEN 2 WHEN 'Medium' THEN 3 ELSE 4 END ASC, t.created_at DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Support tickets query error: " . $e->getMessage());
    $tickets = [];
}

// Fetch all ticket replies for conversation thread rendering
try {
    $repStmt = $pdo->query("SELECT r.*, a.name AS admin_name FROM support_ticket_replies r LEFT JOIN admin a ON a.id = r.admin_id ORDER BY r.created_at ASC");
    $allReplies = $repStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Replies query error: " . $e->getMessage());
    $allReplies = [];
}

$repliesByTicket = [];
foreach ($allReplies as $rep) {
    $repliesByTicket[$rep['ticket_id']][] = $rep;
}

// Attach replies to tickets array
foreach ($tickets as &$tk) {
    $tk['replies'] = $repliesByTicket[$tk['id']] ?? [];
}
unset($tk);

// Real Metrics from Database
try {
    $openCount = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('Open', 'In Progress', 'Investigating')")->fetchColumn();
    $criticalCount = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('Open', 'In Progress', 'Investigating') AND priority = 'Critical'")->fetchColumn();
    $normalCount = max(0, $openCount - $criticalCount);
    
    $resolvedThisMonth = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('Resolved', 'Closed') AND MONTH(updated_at) = MONTH(CURRENT_DATE()) AND YEAR(updated_at) = YEAR(CURRENT_DATE())")->fetchColumn();
    $totalCount = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets")->fetchColumn();
} catch (PDOException $e) {
    error_log("Support metrics error: " . $e->getMessage());
    $openCount = 0;
    $criticalCount = 0;
    $normalCount = 0;
    $resolvedThisMonth = 0;
    $totalCount = 0;
}

// Fetch schools and admin staff for modals
$availableSchools = $pdo->query("SELECT id, name, school_code, city FROM schools ORDER BY name ASC")->fetchAll();
$availableStaff = $pdo->query("SELECT id, name, role FROM admin WHERE status = 'Active' ORDER BY name ASC")->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<!-- Main Viewport Area -->
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>

  <!-- Flash Message Banner -->
  <?php if (!empty($_SESSION['admin_flash'])): 
      $flash = $_SESSION['admin_flash'];
      unset($_SESSION['admin_flash']);
      $isSuccess = ($flash['type'] === 'success');
  ?>
  <div class="px-4 sm:px-6 lg:px-8 pt-4">
    <div class="p-3.5 rounded-xl border flex items-center justify-between <?php echo $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
      <div class="flex items-center gap-2.5 text-xs font-semibold">
        <i data-lucide="<?php echo $isSuccess ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4 shrink-0"></i>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
      </div>
      <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
  </div>
  <?php endif; ?>

  <!-- Main Viewport Page Content -->
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">
      
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="admin_support"><?php echo t('admin_support', 'Tenant Support & Helpdesk'); ?></h1>
          <p class="text-xs text-slate-500 mt-1" data-i18n="support_subtitle"><?php echo t('support_subtitle', 'Direct support requests and technical escalation from school administrators'); ?></p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="ModalManager.open('create-ticket-modal')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span data-i18n="ticket_create_modal"><?php echo t('ticket_create_modal', 'Create Support Incident'); ?></span>
          </button>
        </div>
      </div>

      <!-- Support Metrics -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="ticket_open_count"><?php echo t('ticket_open_count', 'Open Tickets'); ?></span>
          <div class="text-2xl font-black text-rose-600 mt-1"><?php echo $openCount; ?></div>
          <span class="text-[11px] text-slate-500"><?php echo $criticalCount; ?> Critical • <?php echo $normalCount; ?> Normal</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Avg First Response</span>
          <div class="text-2xl font-black text-slate-900 mt-1">11 Mins</div>
          <span class="text-[11px] text-emerald-600 font-bold">Target &lt; 30 Mins</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400" data-i18n="ticket_resolved_count"><?php echo t('ticket_resolved_count', 'Resolved This Month'); ?></span>
          <div class="text-2xl font-black text-emerald-600 mt-1"><?php echo $resolvedThisMonth; ?></div>
          <span class="text-[11px] text-slate-500">98.2% Satisfaction</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Escalation Status</span>
          <div class="text-2xl font-black <?php echo $criticalCount > 0 ? 'text-amber-600' : 'text-slate-900'; ?> mt-1">
            <?php echo $criticalCount > 0 ? 'High Priority' : 'Normal'; ?>
          </div>
          <span class="text-[11px] text-emerald-600 font-bold">All SLA thresholds met</span>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" action="support.php" class="flex flex-col md:flex-row items-center justify-between gap-3 text-xs">
          <div class="flex-1 w-full md:w-auto flex items-center gap-2">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
              <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo t('search_placeholder', 'Search ticket #, subject, school, reported by...'); ?>" class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            
            <select name="status" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="All Statuses" <?php echo ($statusFilter === 'All Statuses' || $statusFilter === '') ? 'selected' : ''; ?> data-i18n="status_all"><?php echo t('status_all', 'All Statuses'); ?></option>
              <option value="Open" <?php echo ($statusFilter === 'Open') ? 'selected' : ''; ?> data-i18n="status_open"><?php echo t('status_open', 'Open'); ?></option>
              <option value="In Progress" <?php echo ($statusFilter === 'In Progress') ? 'selected' : ''; ?> data-i18n="status_in_progress"><?php echo t('status_in_progress', 'In Progress'); ?></option>
              <option value="Investigating" <?php echo ($statusFilter === 'Investigating') ? 'selected' : ''; ?>><?php echo t('status_in_progress', 'Investigating'); ?></option>
              <option value="Resolved" <?php echo ($statusFilter === 'Resolved') ? 'selected' : ''; ?> data-i18n="status_resolved"><?php echo t('status_resolved', 'Resolved'); ?></option>
              <option value="Closed" <?php echo ($statusFilter === 'Closed') ? 'selected' : ''; ?> data-i18n="status_closed"><?php echo t('status_closed', 'Closed'); ?></option>
            </select>

            <select name="priority" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="All Priorities" <?php echo ($priorityFilter === 'All Priorities' || $priorityFilter === '') ? 'selected' : ''; ?>><?php echo t('ticket_priority', 'All Priorities'); ?></option>
              <option value="Critical" <?php echo ($priorityFilter === 'Critical') ? 'selected' : ''; ?>>Critical</option>
              <option value="High" <?php echo ($priorityFilter === 'High') ? 'selected' : ''; ?>>High</option>
              <option value="Medium" <?php echo ($priorityFilter === 'Medium') ? 'selected' : ''; ?>>Medium</option>
              <option value="Normal" <?php echo ($priorityFilter === 'Normal') ? 'selected' : ''; ?>>Normal</option>
            </select>
          </div>

          <div class="flex items-center gap-2 w-full md:w-auto justify-end">
            <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320] transition-colors" data-i18n="btn_filter">
              <?php echo t('btn_filter', 'Filter'); ?>
            </button>
            <?php if($search !== '' || ($statusFilter !== '' && $statusFilter !== 'All Statuses') || ($priorityFilter !== '' && $priorityFilter !== 'All Priorities')): ?>
            <a href="support.php" class="px-3 py-2 border border-slate-200 rounded-xl text-slate-500 hover:bg-slate-50" data-i18n="btn_reset">
              <?php echo t('btn_reset', 'Clear'); ?>
            </a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Tickets List -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-sm"><?php echo t('support_title', 'Active School Inquiries'); ?> (<?php echo count($tickets); ?>)</h3>
          <span class="text-xs text-slate-500">Live Helpdesk Queue</span>
        </div>

        <div class="divide-y divide-slate-100 text-xs">
          <?php if (empty($tickets)): ?>
          <div class="p-12 text-center text-slate-400 font-medium">
            <div class="flex flex-col items-center gap-3">
              <div class="w-12 h-12 rounded-2xl bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="help-circle" class="w-6 h-6"></i>
              </div>
              <div>
                <div class="text-sm font-bold text-slate-700">No Support Tickets Found</div>
                <p class="text-xs text-slate-400 mt-0.5">There are no active or matching support incidents in the queue.</p>
              </div>
              <button type="button" onclick="ModalManager.open('create-ticket-modal')" class="mt-2 px-4 py-2 bg-[#E8752F] text-white rounded-xl text-xs font-bold hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-1.5">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Create Support Incident</span>
              </button>
            </div>
          </div>
          <?php else: ?>
          <?php foreach ($tickets as $t): 
              $priorityBadge = match($t['priority'] ?? 'Normal') {
                  'Critical' => 'bg-rose-50 text-rose-600 border border-rose-200',
                  'High' => 'bg-orange-50 text-[#E8752F] border border-orange-200',
                  'Medium' => 'bg-amber-50 text-amber-600 border border-amber-200',
                  default => 'bg-blue-50 text-blue-600 border border-blue-200'
              };

              $priorityIcon = match($t['priority'] ?? 'Normal') {
                  'Critical' => 'alert-circle',
                  'High' => 'alert-triangle',
                  'Medium' => 'help-circle',
                  default => 'message-square'
              };

              $statusBadge = match($t['status'] ?? 'Open') {
                  'Open' => 'bg-rose-50 text-rose-700 border border-rose-200',
                  'In Progress' => 'bg-amber-50 text-amber-700 border border-amber-200',
                  'Investigating' => 'bg-blue-50 text-blue-700 border border-blue-200',
                  'Resolved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                  'Closed' => 'bg-slate-100 text-slate-600 border border-slate-200',
                  default => 'bg-slate-50 text-slate-700'
              };

              $assignedName = $t['assigned_admin_name'] ?: 'Unassigned';
          ?>
          <div class="p-4 hover:bg-slate-50/80 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer group" onclick='openResolutionModal(<?php echo htmlspecialchars(json_encode($t), ENT_QUOTES); ?>)'>
            <div class="flex items-start gap-3">
              <span class="p-2 rounded-xl mt-0.5 <?php echo ($t['priority'] === 'Critical') ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500'; ?>">
                <i data-lucide="<?php echo $priorityIcon; ?>" class="w-4 h-4"></i>
              </span>
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-mono font-bold text-slate-500 text-[11px]">#<?php echo htmlspecialchars($t['ticket_number'] ?: ('TKT-' . $t['id'])); ?></span>
                  <span class="font-bold text-slate-900 text-sm group-hover:text-[#E8752F] transition-colors"><?php echo htmlspecialchars($t['subject']); ?></span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $priorityBadge; ?>"><?php echo htmlspecialchars($t['priority']); ?></span>
                </div>
                <div class="text-slate-500 mt-1">
                  <?php echo htmlspecialchars($t['school_name'] ?? 'Affiliated School'); ?> • Reported by <?php echo htmlspecialchars($t['reported_by'] ?? 'Staff'); ?>
                </div>
                <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-2">
                  <span>Opened <?php echo date('M d, H:i', strtotime($t['created_at'])); ?></span>
                  <span>•</span>
                  <span>Assigned to: <strong class="text-slate-600"><?php echo htmlspecialchars($assignedName); ?></strong></span>
                  <?php if (!empty($t['replies'])): ?>
                  <span>•</span>
                  <span class="text-emerald-600 font-semibold flex items-center gap-1">
                    <i data-lucide="message-circle" class="w-3 h-3"></i> <?php echo count($t['replies']); ?> <?php echo count($t['replies']) === 1 ? 'reply' : 'replies'; ?>
                  </span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            
            <div class="sm:text-right shrink-0 flex sm:flex-col items-center sm:items-end justify-between gap-2">
              <span class="px-2.5 py-1 rounded-lg font-bold text-[11px] <?php echo $statusBadge; ?>">
                <?php echo htmlspecialchars($t['status']); ?>
              </span>
              <span class="text-[10px] text-slate-400 group-hover:text-[#E8752F] flex items-center gap-1">
                <span>View Thread</span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
              </span>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- ============================================================= -->
      <!-- MODAL: CREATE SUPPORT INCIDENT -->
      <!-- ============================================================= -->
      <div id="create-ticket-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('create-ticket-modal')"></div>
        <div class="modal-dialog relative w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
              </div>
              <h3 class="font-bold text-slate-900 text-sm">Create Support Incident</h3>
            </div>
            <button onclick="ModalManager.close('create-ticket-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <form method="POST" action="support.php" class="p-5 space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="create">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <!-- School Selection -->
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Affected Institution *</label>
                <select name="school_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="">-- Select School Tenant --</option>
                  <?php foreach($availableSchools as $sc): ?>
                  <option value="<?php echo $sc['id']; ?>"><?php echo htmlspecialchars($sc['name'] . ' (' . $sc['school_code'] . ') - ' . $sc['city']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Subject -->
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Incident Subject *</label>
                <input type="text" name="subject" required placeholder="e.g. Biometric attendance sync failing on Port 8080" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <!-- Priority -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Priority Level</label>
                <select name="priority" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="Normal">Normal</option>
                  <option value="Medium">Medium</option>
                  <option value="High">High</option>
                  <option value="Critical">Critical</option>
                </select>
              </div>

              <!-- Reported By -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Reported By</label>
                <input type="text" name="reported_by" value="Dr. Ram Bahadur Thapa" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              </div>

              <!-- Assignee Staff -->
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Assign Support Engineer</label>
                <select name="assigned_to" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                  <option value="">-- Unassigned (General Queue) --</option>
                  <?php foreach($availableStaff as $st): ?>
                  <option value="<?php echo $st['id']; ?>" <?php echo ($st['id'] == $_SESSION['admin_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($st['name'] . ' (' . $st['role'] . ')'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Description -->
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Issue Details & Technical Logs</label>
                <textarea name="description" rows="3" placeholder="Provide symptoms, error codes, affected school grade, or steps to reproduce..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
              <button type="button" onclick="ModalManager.close('create-ticket-modal')" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Cancel</button>
              <button type="submit" class="px-4 py-2 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Create Incident</button>
            </div>
          </form>
        </div>
      </div>

      <!-- ============================================================= -->
      <!-- MODAL: RESOLUTION THREAD & TICKET DETAIL -->
      <!-- ============================================================= -->
      <div id="resolution-ticket-modal" class="modal-container fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="modal-backdrop fixed inset-0 bg-slate-900/50 backdrop-blur-xs opacity-0 transition-opacity" onclick="ModalManager.close('resolution-ticket-modal')"></div>
        <div class="modal-dialog relative w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200 transform scale-95 opacity-0 transition-all z-10">
          <div class="p-5 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-20">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-orange-50 text-[#E8752F] flex items-center justify-center">
                <i data-lucide="message-square" class="w-4 h-4"></i>
              </div>
              <div>
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                  <span id="res-ticket-number">#TKT-0000</span>
                  <span id="res-priority-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">Critical</span>
                </h3>
              </div>
            </div>
            <button onclick="ModalManager.close('resolution-ticket-modal')" class="text-slate-400 hover:text-slate-600">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <div class="p-5 space-y-5 text-xs">
            <!-- Ticket Info Card -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
              <h4 class="font-bold text-slate-900 text-sm" id="res-subject">-</h4>
              <div class="text-slate-500 flex flex-wrap gap-x-4 gap-y-1">
                <span>School: <strong class="text-slate-700" id="res-school">-</strong></span>
                <span>Reported by: <strong class="text-slate-700" id="res-reported-by">-</strong></span>
                <span>Assigned: <strong class="text-slate-700" id="res-assigned">-</strong></span>
                <span>Current Status: <strong class="text-slate-700" id="res-status">-</strong></span>
              </div>
              <div class="pt-2 text-slate-700 leading-relaxed text-xs border-t border-slate-200" id="res-description">
                -
              </div>
            </div>

            <!-- Quick Status Change Form -->
            <form method="POST" action="support.php" class="p-3 bg-white border border-slate-200 rounded-xl flex items-center justify-between gap-3 flex-wrap">
              <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
              <input type="hidden" name="action" value="status_change">
              <input type="hidden" name="id" id="res-status-ticket-id">

              <span class="font-semibold text-slate-700">Update Ticket Lifecycle:</span>
              <div class="flex items-center gap-2">
                <select name="target_status" id="res-target-status" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-slate-700 text-xs">
                  <option value="Open">Open</option>
                  <option value="In Progress">In Progress</option>
                  <option value="Investigating">Investigating</option>
                  <option value="Resolved">Resolved</option>
                  <option value="Closed">Closed</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-lg font-bold hover:bg-slate-700">
                  Update Status
                </button>
              </div>
            </form>

            <!-- Thread Conversation History -->
            <div>
              <h5 class="font-bold text-slate-800 mb-3 flex items-center gap-1.5 text-xs">
                <i data-lucide="messages-square" class="w-4 h-4 text-[#E8752F]"></i>
                <span>Resolution & Communication Thread</span>
              </h5>
              
              <div id="res-thread-container" class="space-y-3 max-h-60 overflow-y-auto pr-1">
                <!-- Injected dynamically via JS -->
              </div>
            </div>

            <!-- Reply Box -->
            <form method="POST" action="support.php" class="pt-3 border-t border-slate-100 space-y-3">
              <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
              <input type="hidden" name="action" value="reply">
              <input type="hidden" name="ticket_id" id="res-reply-ticket-id">

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Post Response / Technical Note</label>
                <textarea name="message" required rows="3" placeholder="Type instructions or resolution details sent to the school..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]"></textarea>
              </div>

              <div class="flex items-center justify-between gap-2 flex-wrap">
                <div class="flex items-center gap-2">
                  <span class="text-slate-500 text-[11px]">Next State:</span>
                  <select name="new_status" class="px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-slate-700 text-xs">
                    <option value="">Keep Current Status</option>
                    <option value="In Progress">Mark In Progress</option>
                    <option value="Investigating">Mark Investigating</option>
                    <option value="Resolved">Mark Resolved</option>
                    <option value="Closed">Mark Closed</option>
                  </select>
                </div>

                <div class="flex items-center gap-2">
                  <button type="button" onclick="ModalManager.close('resolution-ticket-modal')" class="px-3 py-1.5 border border-slate-200 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">Close</button>
                  <button type="submit" class="px-4 py-1.5 bg-[#E8752F] text-white rounded-xl font-bold hover:bg-[#D46320]">Post Response</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
<?php require_once 'includes/footer.php'; ?>

<script>
// Open Resolution Thread Modal
function openResolutionModal(t) {
  document.getElementById('res-ticket-number').textContent = '#' + (t.ticket_number || ('TKT-' + t.id));
  document.getElementById('res-subject').textContent = t.subject;
  document.getElementById('res-school').textContent = t.school_name || 'Affiliated Institution';
  document.getElementById('res-reported-by').textContent = t.reported_by || 'School Staff';
  document.getElementById('res-assigned').textContent = t.assigned_admin_name || 'Unassigned';
  document.getElementById('res-status').textContent = t.status;
  document.getElementById('res-description').textContent = t.description || 'No detailed technical description provided.';
  
  document.getElementById('res-status-ticket-id').value = t.id;
  document.getElementById('res-reply-ticket-id').value = t.id;
  document.getElementById('res-target-status').value = t.status;

  // Priority Badge styling
  const pBadge = document.getElementById('res-priority-badge');
  pBadge.textContent = t.priority;
  pBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold ' + 
    (t.priority === 'Critical' ? 'bg-rose-50 text-rose-600 border border-rose-200' : 
    (t.priority === 'High' ? 'bg-orange-50 text-[#E8752F] border border-orange-200' : 'bg-blue-50 text-blue-600 border border-blue-200'));

  // Render replies thread
  const threadContainer = document.getElementById('res-thread-container');
  threadContainer.innerHTML = '';

  if (!t.replies || t.replies.length === 0) {
    threadContainer.innerHTML = '<div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-slate-400 italic text-center">No replies posted yet. Be the first to provide a resolution note.</div>';
  } else {
    t.replies.forEach(r => {
      const replyDiv = document.createElement('div');
      replyDiv.className = 'p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1';
      replyDiv.innerHTML = `
        <div class="flex items-center justify-between text-[11px]">
          <span class="font-bold text-slate-900">${escapeHtml(r.sender_name)} <span class="text-slate-400 font-normal">(${escapeHtml(r.sender_role || 'Staff')})</span></span>
          <span class="text-slate-400">${r.created_at}</span>
        </div>
        <p class="text-slate-700 text-xs whitespace-pre-wrap">${escapeHtml(r.message)}</p>
      `;
      threadContainer.appendChild(replyDiv);
    });
  }

  ModalManager.open('resolution-ticket-modal');
}

function escapeHtml(text) {
  if (!text) return '';
  const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
  return text.replace(/[&<>"']/g, m => map[m]);
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
});
</script>
