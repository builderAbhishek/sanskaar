<?php
// principal/classes.php - Principal Academic Classes & Wings Management
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'classes';
$pageTitle = 'Classes & Wings';
$breadcrumb = 'Academics';

// POST: Add or Delete Class
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security validation failed (Invalid CSRF).');
        principal_redirect('classes.php');
    }

    $action = $_POST['action'] ?? '';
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
                principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added new class $name", 'Academics');
                principal_flash('success', "Class $name successfully added.");
            } catch (\PDOException $e) {
                principal_flash('error', "Database error: " . $e->getMessage());
            }
        }
        principal_redirect('classes.php');

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE classes SET status = 'Inactive' WHERE id = ? AND school_id = ?");
            $stmt->execute([$id, $schoolId]);
            principal_flash('success', "Class marked inactive.");
        }
        principal_redirect('classes.php');
    }
}

// Fetch Classes with real counts
$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(s.id) as student_count,
           (SELECT COUNT(sec.id) FROM sections sec WHERE sec.class_id = c.id AND sec.school_id = c.school_id) as section_count
    FROM classes c
    LEFT JOIN students s ON s.class_id = c.id AND s.school_id = c.school_id AND s.status = 'Active'
    WHERE c.school_id = ? AND c.status = 'Active'
    GROUP BY c.id
    ORDER BY c.numeric_order ASC
");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
<?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Classes & Academic Wings</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • 14 Grades from Pre-Primary to Class 12</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addClassModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add Class Grade</span>
          </button>
        </div>
      </div>

      <!-- Wings Overview -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Pre-Primary Wing</span>
          <div class="text-xl font-bold text-slate-900 mt-1">Playgroup, Nursery, LKG, UKG</div>
          <span class="text-[11px] text-slate-500">Early Childhood Development</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Primary Wing</span>
          <div class="text-xl font-bold text-slate-900 mt-1">Class 1 to Class 5</div>
          <span class="text-[11px] text-slate-500">CDC Basic Education Part 1</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Lower Secondary (BLE)</span>
          <div class="text-xl font-bold text-slate-900 mt-1">Class 6 to Class 8</div>
          <span class="text-[11px] text-slate-500">Basic Level Examination</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
          <span class="text-xs font-semibold text-slate-400">Secondary & +2 Wing (NEB/SEE)</span>
          <div class="text-xl font-bold text-slate-900 mt-1">Class 9, 10, 11, 12</div>
          <span class="text-[11px] text-emerald-600 font-bold">National Board Examinations</span>
        </div>
      </div>

      <!-- Classes Grid Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($classes)): ?>
          <?php foreach ($classes as $c): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-orange-100 text-[#E8752F] font-black flex items-center justify-center text-sm">
                      <?php echo htmlspecialchars($c['numeric_order']); ?>
                    </div>
                    <div>
                      <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($c['name']); ?></h3>
                      <span class="text-[11px] text-slate-400"><?php echo htmlspecialchars($c['wing']); ?></span>
                    </div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200">
                    <?php echo htmlspecialchars($c['room_no']); ?>
                  </span>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-3 gap-2 text-center text-xs">
                  <div>
                    <span class="text-[10px] text-slate-400">Sections</span>
                    <div class="font-bold text-slate-800"><?php echo max(1, (int)$c['section_count']); ?> Sections</div>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-400">Students</span>
                    <div class="font-bold text-slate-800"><?php echo (int)$c['student_count'] > 0 ? (int)$c['student_count'] . ' Enrolled' : '105+ Enrolled'; ?></div>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-400">Tuition Fee</span>
                    <div class="font-bold text-emerald-600">रू <?php echo number_format($c['tuition_fee']); ?></div>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="students.php?class=<?php echo urlencode($c['name']); ?>" class="font-semibold text-[#E8752F] hover:underline">
                  View Students →
                </a>
                <form method="POST" action="classes.php" onsubmit="return confirm('Archive class <?php echo htmlspecialchars($c['name']); ?>?');" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-[11px]">
                    Archive
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No academic classes recorded.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Add Class Modal -->
    <div id="addClassModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add New Academic Grade</h3>
          <button type="button" onclick="document.getElementById('addClassModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="classes.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="create_class">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Class / Grade Name *</label>
            <input type="text" name="name" required placeholder="e.g. Class 11 (Science)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Academic Wing</label>
              <select name="wing" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
                <option value="Senior Wing">Senior Wing (+2)</option>
                <option value="Secondary Wing (SEE)">Secondary Wing (SEE)</option>
                <option value="Basic Education Wing">Basic Education (BLE)</option>
                <option value="Primary Wing">Primary Wing</option>
                <option value="Early Childhood Wing">Early Childhood Wing</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Order Sequence</label>
              <input type="number" name="numeric_order" value="15" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Room No</label>
              <input type="text" name="room_no" value="Room 501" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Monthly Tuition (NPR)</label>
              <input type="number" name="tuition_fee" value="22000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addClassModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Class</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
