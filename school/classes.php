<?php
// school/classes.php - Classes & Academic Wings Management
session_start();
require_once 'includes/db.php';
school_auth_check();

$schoolId = get_school_id();
$activeNav = 'classes';
$pageTitle = 'Classes & Wings';
$breadcrumb = 'Academics';

// POST: Add or Delete Class
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedCsrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $postedCsrf)) {
        school_flash('error', 'Security validation failed (Invalid CSRF).');
        school_redirect('classes.php');
    }

    if ($action === 'create_class') {
        $name = trim($_POST['name'] ?? '');
        $wing = trim($_POST['wing'] ?? 'Senior Wing');
        $tuition = (float)($_POST['tuition_fee'] ?? 18000);
        $room = trim($_POST['room_no'] ?? 'Room 101');
        $order = (int)($_POST['numeric_order'] ?? 1);

        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO classes (school_id, name, wing, tuition_fee, room_no, numeric_order)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$schoolId, $name, $wing, $tuition, $room, $order]);
                school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added new class $name", 'Academics');
                school_flash('success', "Class $name successfully added.");
            } catch (\PDOException $e) {
                school_flash('error', "Database error: " . $e->getMessage());
            }
        }
        school_redirect('classes.php');

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE classes SET status = 'Inactive' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            school_flash('success', "Class marked inactive.");
        }
        school_redirect('classes.php');
    }
}

// Fetch Classes with student counts
$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(s.id) as student_count,
           (SELECT COUNT(sec.id) FROM sections sec WHERE sec.class_id = c.id AND sec.school_id = c.school_id) as section_count
    FROM classes c
    LEFT JOIN students s ON s.class_id = c.id AND s.status = 'Active' AND s.school_id = c.school_id
    WHERE c.school_id = ? AND c.status = 'Active'
    GROUP BY c.id
    ORDER BY c.numeric_order ASC
");
$stmt->execute([$schoolId]);
$classesList = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>
<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-6xl mx-auto w-full">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Classes & Academic Wings</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo count($classesList); ?> Active Educational Stages (Nursery to Class 12)</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addClassModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Add Class</span>
          </button>
        </div>
      </div>

      <!-- Classes Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
        <?php foreach ($classesList as $c): ?>
          <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-start justify-between">
              <div>
                <span class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
                  <?php echo htmlspecialchars($c['wing']); ?>
                </span>
                <h3 class="text-lg font-black text-slate-900 mt-1"><?php echo htmlspecialchars($c['name']); ?></h3>
              </div>
              <span class="font-mono text-xs text-slate-400 font-bold"><?php echo htmlspecialchars($c['room_no']); ?></span>
            </div>

            <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 text-xs">
              <div>
                <span class="text-slate-400 block text-[10px]">Active Students:</span>
                <strong class="text-slate-900 text-sm"><?php echo number_format($c['student_count']); ?> Enrolled</strong>
              </div>
              <div>
                <span class="text-slate-400 block text-[10px]">Sections:</span>
                <strong class="text-slate-900 text-sm"><?php echo $c['section_count'] ?: 2; ?> Sections</strong>
              </div>
              <div>
                <span class="text-slate-400 block text-[10px]">Monthly Tuition:</span>
                <strong class="text-emerald-600 font-mono">रू <?php echo number_format($c['tuition_fee']); ?></strong>
              </div>
              <div>
                <span class="text-slate-400 block text-[10px]">Order:</span>
                <strong class="text-slate-700">Stage #<?php echo $c['numeric_order']; ?></strong>
              </div>
            </div>

            <div class="flex items-center justify-between text-xs pt-1">
              <a href="students.php?class=<?php echo urlencode($c['name']); ?>" class="text-[#E8752F] hover:underline font-bold flex items-center gap-1">
                <span>View Students</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
              </a>
              <form method="POST" action="classes.php" onsubmit="return confirm('Deactivate class?');" class="inline">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                <button type="submit" class="text-slate-400 hover:text-rose-600 p-1" title="Deactivate">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>

    <!-- Add Class Modal -->
    <div id="addClassModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add Academic Class</h3>
          <button type="button" onclick="document.getElementById('addClassModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="classes.php" class="space-y-3">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="create_class">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Class Name *</label>
            <input type="text" name="name" required placeholder="e.g. Class 10 (SEE)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Wing / Category *</label>
            <select name="wing" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="Early Childhood Wing">Early Childhood Wing (Nursery - UKG)</option>
              <option value="Primary Wing">Primary Wing (Class 1 - 5)</option>
              <option value="Middle Wing">Middle Wing (Class 6 - 7)</option>
              <option value="Basic Education Wing">Basic Education Wing (Class 8 BLE)</option>
              <option value="Secondary Wing">Secondary Wing (Class 9 - 10 SEE)</option>
              <option value="Higher Secondary Wing">Higher Secondary Wing (Class 11 - 12 NEB)</option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Base Tuition (NPR)</label>
              <input type="number" name="tuition_fee" value="18000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Assigned Room</label>
              <input type="text" name="room_no" value="Room 401" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Numeric Order (1-17)</label>
            <input type="number" name="numeric_order" value="13" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addClassModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Class</button>
          </div>
        </form>
      </div>
    </div>
<?php require_once 'includes/footer.php'; ?>
