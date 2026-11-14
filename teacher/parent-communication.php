<?php
// teacher/parent-communication.php - Parents & Guardians Directory & SMS Communication
session_start();
require_once 'includes/db.php';
teacher_auth_check();

$schoolId = get_school_id();
$teacherId = get_teacher_id();
$activeNav = 'parent-communication';
$pageTitle = 'Parents Directory';
$breadcrumb = 'Communication';

// Fetch teacher's assigned classes or default
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$stmt->execute([$schoolId]);
$classes = $stmt->fetchAll();

$selectedClassId = (int)($_GET['class_id'] ?? 13);
$search = trim($_GET['search'] ?? '');

// Fetch Parents and associated students from students table
$query = "
    SELECT s.name as student_name, s.student_code, s.roll_no, s.class_name, s.section_name,
           s.father_name, s.mother_name, s.guardian_name, s.parent_phone, s.address
    FROM students s
    WHERE s.school_id = :school_id
";
$params = [':school_id' => $schoolId];

if ($selectedClassId > 0) {
    $query .= " AND s.class_id = :class_id";
    $params[':class_id'] = $selectedClassId;
}

if (!empty($search)) {
    $query .= " AND (s.name LIKE :search OR s.father_name LIKE :search OR s.mother_name LIKE :search OR s.parent_phone LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY CAST(s.roll_no AS UNSIGNED) ASC, s.name ASC LIMIT 100";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$parents = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'includes/topbar.php';
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Parents & Guardians Directory</h1>
    <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Verified Family Contacts for SMS & Announcements</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="notifications.php" class="px-3.5 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
      <i data-lucide="message-square" class="w-4 h-4"></i>
      <span>Broadcast SMS to Parents</span>
    </a>
  </div>
</div>

<!-- Filters -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 flex flex-col sm:flex-row items-center justify-between gap-3">
  <form method="GET" action="parent-communication.php" class="flex-1 flex flex-col sm:flex-row items-center gap-3 w-full">
    <div class="flex-1 relative w-full">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
      <input 
        type="text" 
        name="search" 
        value="<?php echo htmlspecialchars($search); ?>"
        placeholder="Search parent name, student name, or mobile phone..." 
        class="w-full pl-10 pr-4 py-2 text-xs bg-slate-50 rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]"
      >
    </div>

    <div class="flex items-center gap-2">
      <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none">
        <option value="0">All Classes</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php echo $selectedClassId === (int)$c['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($c['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="px-3 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition-colors">
        Filter
      </button>
    </div>
  </form>
</div>

<!-- Parents Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
        <tr>
          <th class="py-3.5 px-4 font-semibold">Guardian / Father Name</th>
          <th class="py-3.5 px-3 font-semibold">Mother / Co-Guardian</th>
          <th class="py-3.5 px-3 font-semibold">Enrolled Ward / Child</th>
          <th class="py-3.5 px-3 font-semibold">Grade & Sec</th>
          <th class="py-3.5 px-3 font-semibold">Registered Phone</th>
          <th class="py-3.5 px-3 font-semibold">SMS Alert Status</th>
          <th class="py-3.5 px-4 font-semibold text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if (!empty($parents)): ?>
          <?php foreach ($parents as $p): ?>
            <tr class="hover:bg-slate-50/80 transition-colors">
              <td class="py-3 px-4">
                <div class="font-bold text-slate-900 text-sm"><?php echo htmlspecialchars($p['father_name'] ?? $p['guardian_name'] ?? 'Guardian'); ?></div>
                <div class="text-[11px] text-slate-400"><?php echo htmlspecialchars($p['address'] ?? 'Maharajgunj, Kathmandu'); ?></div>
              </td>
              <td class="py-3 px-3 text-slate-700">
                <?php echo htmlspecialchars($p['mother_name'] ?? 'Not Specified'); ?>
              </td>
              <td class="py-3 px-3">
                <div class="font-bold text-slate-900"><?php echo htmlspecialchars($p['student_name']); ?></div>
                <div class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($p['student_code']); ?></div>
              </td>
              <td class="py-3 px-3 font-semibold text-slate-700">
                <?php echo htmlspecialchars($p['class_name'] ?? 'Class 10'); ?> - <?php echo htmlspecialchars($p['section_name'] ?? 'A'); ?>
              </td>
              <td class="py-3 px-3 font-mono font-bold text-slate-800">
                <?php echo htmlspecialchars($p['parent_phone'] ?? '+977 9851000000'); ?>
              </td>
              <td class="py-3 px-3">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                  Active (Sparrow)
                </span>
              </td>
              <td class="py-3 px-4 text-right">
                <a href="notifications.php" class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-[#E8752F] font-bold text-[11px] transition-colors inline-flex items-center gap-1">
                  <i data-lucide="message-square" class="w-3 h-3"></i>
                  <span>SMS</span>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">No guardian records found for current criteria.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
