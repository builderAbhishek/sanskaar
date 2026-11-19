<?php
// school/sections.php - Sections & Classroom Allotments
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'sections';
$pageTitle = 'Sections & Classrooms';
$breadcrumb = 'Academics';

// POST: Add Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_section') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch. Please try again.');
        school_redirect('sections.php');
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
            school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Added new section: $name for Class #$classId", 'Academics');
            school_flash('success', "Section '$name' created successfully.");
        } catch (\Exception $e) {
            school_flash('error', 'Error creating section: ' . $e->getMessage());
        }
    } else {
        school_flash('error', 'Please fill in all required fields.');
    }
    school_redirect('sections.php');
}

// POST: Delete Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_section') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        school_flash('error', 'Security token mismatch.');
        school_redirect('sections.php');
    }
    $secId = (int)($_POST['section_id'] ?? 0);
    if ($secId) {
        $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ? AND school_id = ?");
        $stmt->execute([$secId, $schoolId]);
        school_log($pdo, $schoolId, (int)$_SESSION['staff_id'], "Deleted section #$secId", 'Academics');
        school_flash('success', 'Section removed successfully.');
    }
    school_redirect('sections.php');
}

// Query classes for dropdown filter
$classes = $pdo->prepare("SELECT id, name, wing FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

// Query teachers for dropdown from V2 teachers table (with legacy fallback)
$teachers = $pdo->prepare("SELECT id, name, designation FROM teachers WHERE school_id = ? AND status IN ('ACTIVE', 'Active') ORDER BY name ASC");
$teachers->execute([$schoolId]);
$teacherList = $teachers->fetchAll();
if (empty($teacherList)) {
    $teachers2 = $pdo->prepare("SELECT id, name, designation FROM staff_members WHERE school_id = ? AND role IN ('Teacher', 'Principal') ORDER BY name ASC");
    $teachers2->execute([$schoolId]);
    $teacherList = $teachers2->fetchAll();
}

// Filter
$selectedClass = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? (int)$_GET['class_id'] : null;
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT s.*, c.name as class_name, c.wing as class_wing, 
           COALESCE(t.name, sm.name) as teacher_name, 
           COALESCE(t.designation, sm.designation) as teacher_designation,
           (SELECT COUNT(st.id) FROM students st WHERE st.school_id = s.school_id AND st.section_id = s.id AND st.status IN ('Active', 'ACTIVE')) as enrolled_count
    FROM sections s
    JOIN classes c ON s.class_id = c.id
    LEFT JOIN teachers t ON s.class_teacher_id = t.id AND t.school_id = s.school_id
    LEFT JOIN staff_members sm ON s.class_teacher_id = sm.id AND sm.school_id = s.school_id
    WHERE s.school_id = ?
";
$params = [$schoolId];

if ($selectedClass) {
    $sql .= " AND s.class_id = ?";
    $params[] = $selectedClass;
}
if (!empty($search)) {
    $sql .= " AND (s.name LIKE ? OR s.room_no LIKE ? OR sm.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY c.numeric_order ASC, s.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sections = $stmt->fetchAll();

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
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_sections">Sections & Classrooms</h1>
          <p class="text-xs text-slate-500 mt-1">Classroom allotments, class teacher assignments, and seating capacity</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="document.getElementById('addSectionModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Add New Section</span>
          </button>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search section, room, or class teacher..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-64">
            <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Classes & Wings</option>
              <?php foreach ($classList as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $selectedClass === (int)$c['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['wing']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if (!empty($search) || $selectedClass): ?>
            <a href="sections.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Sections Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
              <tr>
                <th class="py-3 px-4 font-semibold">Class & Section</th>
                <th class="py-3 px-3 font-semibold">Wing</th>
                <th class="py-3 px-3 font-semibold">Room No. & Block</th>
                <th class="py-3 px-3 font-semibold">Class Teacher</th>
                <th class="py-3 px-3 font-semibold">Enrolled / Capacity</th>
                <th class="py-3 px-3 font-semibold">Status</th>
                <th class="py-3 px-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($sections)): ?>
                <tr>
                  <td colspan="7" class="py-8 text-center text-slate-400">No sections found matching your search.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($sections as $sec): 
                  $enrolled = (int)$sec['enrolled_count'];
                  $cap = (int)$sec['capacity'];
                  $seatsLeft = max(0, $cap - $enrolled);
                ?>
                  <tr class="hover:bg-slate-50/70">
                    <td class="py-3 px-4">
                      <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($sec['class_name'] . ' - ' . $sec['name']); ?></div>
                      <div class="text-[11px] text-slate-400">Section ID: SEC-<?php echo str_pad((string)$sec['id'], 3, '0', STR_PAD_LEFT); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded bg-orange-50 text-[#E8752F] font-bold text-[10px]">
                        <?php echo htmlspecialchars($sec['class_wing']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 font-medium text-slate-800">
                      <?php echo htmlspecialchars($sec['room_no']); ?>
                    </td>
                    <td class="py-3 px-3">
                      <div class="font-bold text-slate-900"><?php echo htmlspecialchars($sec['teacher_name'] ?? 'Not Assigned'); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($sec['teacher_designation'] ?? 'Faculty'); ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900"><?php echo $enrolled; ?> / <?php echo $cap; ?></span>
                        <span class="text-[10px] <?php echo $seatsLeft <= 2 ? 'text-amber-600' : 'text-emerald-600'; ?> font-semibold">
                          (<?php echo $seatsLeft; ?> Seats Left)
                        </span>
                      </div>
                    </td>
                    <td class="py-3 px-3">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700">
                        <?php echo htmlspecialchars($sec['status']); ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <a href="attendance.php?class_id=<?php echo $sec['class_id']; ?>" class="text-xs font-bold text-[#E8752F] hover:underline">Roll Call</a>
                        <form method="POST" onsubmit="return confirm('Delete this section?');" class="inline">
                          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                          <input type="hidden" name="action" value="delete_section">
                          <input type="hidden" name="section_id" value="<?php echo $sec['id']; ?>">
                          <button type="submit" class="text-slate-400 hover:text-rose-600 p-1">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

<!-- Add Section Modal -->
<div id="addSectionModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs hidden p-4">
  <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <h3 class="font-black text-slate-900 text-base">Add New Section Allotment</h3>
      <button onclick="document.getElementById('addSectionModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form method="POST" class="mt-4 space-y-4">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <input type="hidden" name="action" value="add_section">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Target Class *</label>
        <select name="class_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <?php foreach ($classList as $c): ?>
            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['wing']); ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Section Name * (e.g. Section A, Section Science-B)</label>
        <input type="text" name="name" required placeholder="Section A" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Room No. / Block</label>
          <input type="text" name="room_no" value="Room 401" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Seating Capacity</label>
          <input type="number" name="capacity" value="45" min="1" max="100" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Assigned Class Teacher</label>
        <select name="class_teacher_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          <option value="">-- Select Class Teacher --</option>
          <?php foreach ($teacherList as $t): ?>
            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?> (<?php echo htmlspecialchars($t['designation']); ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('addSectionModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Cancel</button>
        <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320]">Create Section</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>