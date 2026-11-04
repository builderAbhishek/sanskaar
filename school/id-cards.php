<?php
// school/id-cards.php - Student & Staff ID Card Studio
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'id-cards';
$pageTitle = 'Student & Staff ID Card Studio';
$breadcrumb = 'Documents & Cards';

// Filter
$classFilter = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? (int)$_GET['class_id'] : 13;
$search = trim($_GET['search'] ?? '');

// Classes
$classes = $pdo->prepare("SELECT id, name FROM classes WHERE school_id = ? ORDER BY numeric_order ASC");
$classes->execute([$schoolId]);
$classList = $classes->fetchAll();

$sql = "SELECT * FROM students WHERE school_id = ? AND status = 'Active'";
$params = [$schoolId];

if ($classFilter) {
    $sql .= " AND class_id = ?";
    $params[] = $classFilter;
}
if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR student_code LIKE ? OR neb_symbol_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY roll_no ASC LIMIT 18";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_id_cards">Student & Staff ID Card Studio</h1>
          <p class="text-xs text-slate-500 mt-1">Kathmandu Valley Secondary School • Standard PVC Format with QR Code & NEB Symbol</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="window.print()" class="px-4 py-2 text-xs font-bold bg-[#E8752F] text-white rounded-xl hover:bg-[#D46320] transition-colors shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Print ID Cards Sheet</span>
          </button>
        </div>
      </div>

      <!-- Filters (no-print) -->
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 no-print">
        <form method="GET" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative flex-1 w-full">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search student name, roll, or symbol..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
          </div>
          <div class="w-full sm:w-64">
            <select name="class_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-[#E8752F]">
              <option value="">All Cohorts</option>
              <?php foreach ($classList as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $classFilter === (int)$c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if (!empty($search) || $classFilter !== 13): ?>
            <a href="id-cards.php" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- ID Cards Grid (Printable Layout) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 printable-area">
        <?php if (empty($students)): ?>
          <div class="col-span-3 bg-white p-12 rounded-2xl border border-slate-200/80 text-center text-slate-400">
            <i data-lucide="contact-2" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
            <p>No active students found for this class.</p>
          </div>
        <?php else: ?>
          <?php foreach ($students as $st): ?>
            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-lg flex flex-col justify-between h-[360px] max-w-[280px] mx-auto w-full relative">
              <!-- Header Band -->
              <div class="bg-gradient-to-r from-[#E8752F] to-[#F97316] text-white p-3 text-center shrink-0">
                <div class="text-[9px] font-black uppercase tracking-wider text-orange-100">Sanskaar Digital Identity</div>
                <div class="text-xs font-black tracking-tight leading-tight mt-0.5">KATHMANDU VALLEY SEC. SCHOOL</div>
                <div class="text-[8px] text-orange-100">Maharajgunj-3, Kathmandu • NEB: 27014</div>
              </div>

              <!-- Card Body -->
              <div class="p-4 text-center flex-1 flex flex-col items-center justify-center">
                <div class="relative mb-2">
                  <img src="<?php echo htmlspecialchars($st['photo'] ?? 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=200'); ?>" class="w-20 h-20 rounded-2xl object-cover ring-2 ring-orange-200 shadow-sm">
                  <span class="absolute -bottom-1 -right-1 px-1.5 py-0.5 rounded bg-emerald-600 text-white font-black text-[9px]"><?php echo htmlspecialchars($st['blood_group'] ?? 'O+'); ?></span>
                </div>

                <h3 class="font-black text-slate-900 text-sm tracking-tight"><?php echo strtoupper(htmlspecialchars($st['name'])); ?></h3>
                <span class="px-2 py-0.5 rounded-full bg-orange-50 text-[#E8752F] font-bold text-[10px] border border-orange-200 mt-0.5">
                  <?php echo htmlspecialchars($st['class_name'] . ' - Sec ' . $st['section_name']); ?>
                </span>

                <div class="mt-3 w-full grid grid-cols-2 gap-1 text-[10px] text-left border-t border-slate-100 pt-2 text-slate-600">
                  <div>Roll No: <strong class="text-slate-900">#<?php echo htmlspecialchars($st['roll_no']); ?></strong></div>
                  <div>Blood: <strong class="text-rose-600"><?php echo htmlspecialchars($st['blood_group'] ?? 'B+'); ?></strong></div>
                  <div class="col-span-2">NEB Symbol: <strong class="font-mono text-slate-900"><?php echo htmlspecialchars($st['neb_symbol_no']); ?></strong></div>
                  <div class="col-span-2">Emergency: <strong class="font-mono text-slate-900"><?php echo htmlspecialchars($st['parent_phone']); ?></strong></div>
                </div>
              </div>

              <!-- Card Footer Bar with QR -->
              <div class="bg-slate-50 border-t border-slate-200 p-2.5 flex items-center justify-between shrink-0 text-[9px] text-slate-500">
                <div class="flex items-center gap-1.5">
                  <div class="w-6 h-6 rounded bg-slate-900 text-white flex items-center justify-center font-mono font-bold text-[8px]">QR</div>
                  <span>Session: <strong>2083-84</strong></span>
                </div>
                <span class="font-bold text-slate-800">Principal Signature</span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>

<?php require_once 'includes/footer.php'; ?>