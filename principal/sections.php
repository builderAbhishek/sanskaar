<?php
// principal/sections.php - Principal Sections & Classroom Allotments
session_start();
require_once 'includes/db.php';
principal_auth_check();

$schoolId = get_school_id();
$activeNav = 'sections';
$pageTitle = 'Sections & Classrooms';
$breadcrumb = 'Academics';

// POST: Add Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_section') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch. Please try again.');
        principal_redirect('sections.php');
    }

    $classId = (int)($_POST['class_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 45);
    $teacherId = !empty($_POST['class_teacher_id']) ? (int)$_POST['class_teacher_id'] : null;
    $roomNo = trim($_POST['room_no'] ?? 'Room 101');

    if ($classId && !empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO sections (school_id, class_id, name, capacity, class_teacher_id, room_no, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
            $stmt->execute([$schoolId, $classId, $name, $capacity, $teacherId, $roomNo]);
            principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added new section: $name for Class #$classId", 'Academics');
            principal_flash('success', "Section '$name' created successfully.");
        } catch (\Exception $e) {
            principal_flash('error', 'Error creating section: ' . $e->getMessage());
        }
    } else {
        principal_flash('error', 'Please fill in all required fields.');
    }
    principal_redirect('sections.php');
}

// POST: Delete Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_section') {
    if (!verify_csrf()) {
        principal_flash('error', 'Security token mismatch.');
        principal_redirect('sections.php');
    }
    $secId = (int)($_POST['section_id'] ?? 0);
    if ($secId) {
        $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ? AND school_id = ?");
        $stmt->execute([$secId, $schoolId]);
        principal_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deleted section #$secId", 'Academics');
        principal_flash('success', 'Section removed successfully.');
    }
    principal_redirect('sections.php');
}

// Fetch sections joined with class and teacher
$sections = [];
try {
    $stmt = $pdo->prepare("
        SELECT sec.*, c.name as class_name, c.wing, 
               COALESCE(t.name, sm.name) as teacher_name,
               (SELECT COUNT(st.id) FROM students st WHERE st.section_id = sec.id AND st.school_id = sec.school_id AND st.status IN ('Active', 'ACTIVE')) as enrolled_count
        FROM sections sec
        JOIN classes c ON c.id = sec.class_id
        LEFT JOIN teachers t ON t.id = sec.class_teacher_id AND t.school_id = sec.school_id
        LEFT JOIN staff_members sm ON sm.id = sec.class_teacher_id AND sm.school_id = sec.school_id
        WHERE sec.school_id = ?
        ORDER BY c.numeric_order ASC, sec.name ASC
    ");
    $stmt->execute([$schoolId]);
    $sections = $stmt->fetchAll();
} catch (\Exception $e) {}

// Fetch classes and teachers for modal from V2 tables
$classes = [];
$teachers = [];
try {
    $classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? AND status IN ('Active', 'ACTIVE') ORDER BY numeric_order ASC");
    $classes->execute([$schoolId]);
    $classes = $classes->fetchAll();

    $tStmt = $pdo->prepare("SELECT id, name FROM teachers WHERE school_id = ? AND status IN ('Active', 'ACTIVE') ORDER BY name ASC");
    $tStmt->execute([$schoolId]);
    $teachers = $tStmt->fetchAll();
    if (empty($teachers)) {
        $teachers2 = $pdo->prepare("SELECT id, name FROM staff_members WHERE school_id = ? AND role IN ('Teacher', 'Principal') AND status = 'Active' ORDER BY name ASC");
        $teachers2->execute([$schoolId]);
        $teachers = $teachers2->fetchAll();
    }
} catch (\Exception $e) {}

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Sections & Classroom Allotments</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • <?php echo count($sections); ?> Active Class Divisions</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addSectionModal').classList.remove('hidden')" class="px-4 py-2 bg-[#E8752F] hover:bg-[#D46320] text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add New Section</span>
          </button>
        </div>
      </div>

      <!-- Sections Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($sections)): ?>
          <?php foreach ($sections as $sec): 
            $cap = (int)$sec['capacity'];
            $enr = (int)$sec['enrolled_count'];
            $pct = $cap > 0 ? min(100, round(($enr / $cap) * 100)) : 0;
          ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 font-black flex items-center justify-center text-sm">
                      <?php echo htmlspecialchars($sec['name']); ?>
                    </div>
                    <div>
                      <h3 class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($sec['class_name'] . ' - ' . $sec['name']); ?></h3>
                      <span class="text-[11px] text-slate-400"><?php echo htmlspecialchars($sec['wing']); ?></span>
                    </div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                    <?php echo htmlspecialchars($sec['room_no']); ?>
                  </span>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-2 text-xs">
                  <div class="flex justify-between items-center text-slate-600">
                    <span>Class Teacher:</span>
                    <span class="font-bold text-slate-800"><?php echo htmlspecialchars($sec['teacher_name'] ?? 'Not Assigned'); ?></span>
                  </div>
                  <div class="flex justify-between items-center text-slate-600">
                    <span>Enrollment Capacity:</span>
                    <span class="font-bold text-slate-800"><?php echo $enr; ?> / <?php echo $cap; ?> Students</span>
                  </div>
                  <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                    <div class="bg-[#E8752F] h-full" style="width: <?php echo $pct; ?>%"></div>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="students.php?class=<?php echo urlencode($sec['class_name']); ?>&section=<?php echo urlencode($sec['name']); ?>" class="font-semibold text-[#E8752F] hover:underline">
                  Roll List (<?php echo $enr; ?>) →
                </a>
                <form method="POST" action="sections.php" onsubmit="return confirm('Remove section <?php echo htmlspecialchars($sec['name']); ?>?');" class="inline">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete_section">
                  <input type="hidden" name="section_id" value="<?php echo $sec['id']; ?>">
                  <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-[11px]">
                    Remove
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-3 py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
            No sections found. Add your first section using the button above.
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Add Section Modal -->
    <div id="addSectionModal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-sm font-bold text-slate-900">Add New Classroom Section</h3>
          <button type="button" onclick="document.getElementById('addSectionModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form method="POST" action="sections.php" class="space-y-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_section">

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Select Grade Class *</label>
            <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Section Identifier *</label>
              <input type="text" name="name" required placeholder="e.g. A, B, C or Sagarmatha" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Desk Capacity</label>
              <input type="number" name="capacity" value="45" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Class Teacher (Incharge)</label>
            <select name="class_teacher_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
              <option value="">-- Unassigned --</option>
              <?php foreach ($teachers as $t): ?>
                <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Room Assignment</label>
            <input type="text" name="room_no" value="Room 401" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F]">
          </div>

          <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button type="button" onclick="document.getElementById('addSectionModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#E8752F] hover:bg-[#D46320] text-white font-bold shadow-sm">Save Section</button>
          </div>
        </form>
      </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
