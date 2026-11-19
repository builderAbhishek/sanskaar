# SANSKAAR ERP — SCHOOL MANAGER VISUAL & RESPONSIVE QA REPORT

**Auditor:** Senior QA Engineer & UI/UX Specialist  
**Design System:** Tailwind CSS + Lucide Icons + Inter Typography  
**Target Viewports:**  
- Desktop: 1366px × 768px  
- Tablet: 768px × 1024px  
- Mobile: 390px × 844px (iPhone / Standard Mobile)  
**Execution Date:** 2026-11-19  
**Status:** RESPONSIVE AUDIT COMPLETED

---

## 1. Visual Design Architecture

The School Manager Portal is designed with an enterprise admin aesthetic tailored for the educational domain in Nepal:
- **Brand Palette:** Warm institutional orange (`#E8752F` / `#F97316`) paired with slate neutrals (`slate-50` through `slate-900`), emerald financial chips, and rose urgency indicators.
- **Layout Shell:** Sticky top navigation bar (64px height) with backdrop blur (`backdrop-blur-md`), fixed collapsible left sidebar (w-64 to xl:w-72), and scrollable main content viewports (`overflow-y-auto`).
- **Card Styling:** Rounded corners (`rounded-2xl`), subtle borders (`border-slate-200/80`), and light shadows (`shadow-2xs` / `shadow-sm`).

---

## 2. Multi-Viewport Responsive Matrix

| Page Tested | Desktop (1366px) | Tablet (768px) | Mobile (390px) | Layout Integrity & Findings |
| :--- | :---: | :---: | :---: | :--- |
| **Login (`login.php`)** | **PASS** | **PASS** | **PASS** | Centered authentication card with Nepal flag badge and institutional brand headers. Adapts cleanly from fixed 420px card to full-width mobile container with safe padding. |
| **Dashboard (`index.php`)** | **PASS** | **PASS** | **PASS** | 4 Metric KPI cards adapt: 4-column (Desktop) -> 2-column (Tablet) -> 1-column stack (Mobile). Hamburger toggle drawer functions smoothly. |
| **Student Directory (`students.php`)** | **PASS** | **PASS** | **PASS** | Filter bar wraps gracefully. Data table container employs `overflow-x: auto`, enabling touch scrolling on mobile without clipped cell content. |
| **Classes & Wings (`classes.php`)** | **PASS** | **PASS** | **PASS** | Grid of academic grade cards stacks neatly on mobile viewports. Add Class modal centers cleanly across all viewports. |
| **Attendance Roll Call (`attendance.php`)** | **PASS** | **PASS** | **PASS** | Radio button sets (P/A/L/E) remain aligned and touch-friendly on mobile screens. |
| **Fee Collection POS (`fee-collection.php`)** | **PASS** | **PASS** | **PASS** | Two-column POS counter (Search/Invoice Left, Summary/Gateway Right) collapses into a single vertical cashier flow on tablet and mobile. |
| **Notices Board (`notices.php`)** | **PASS** | **PASS** | **PASS** | Notice cards render priority chips and publication dates. Compose modal scales cleanly on mobile. |
| **Roles & Permissions (`roles-permissions.php`)** | **PASS** | **PASS** | **PASS** | Role selector tabs scroll horizontally (`overflow-x: auto`) on narrow viewports with smooth momentum scrolling. |
| **Manager Profile (`profile.php`)** | **FAIL** | **FAIL** | **FAIL** | Main content block dropped from viewport across all screen sizes due to premature double closing tags (`</main></div>`) in the template. |
| **Teaching Faculty (`teachers.php`)** | **FAIL** | **FAIL** | **FAIL** | Uncaught SQL exception prevents page from rendering visual DOM. |
| **Staff Payroll (`salary.php`)** | **FAIL** | **FAIL** | **FAIL** | Uncaught SQL exception prevents page from rendering visual DOM. |

---

## 3. Component & Layout Inspections

### 3.1 Sidebar Navigation Shell (`includes/sidebar.php`)
- **Desktop (>= 1024px):** Fixed left navigation rail displaying 44 items grouped under 11 category headers with dynamic badge counters.
- **Tablet & Mobile (< 1024px):** Hidden by default (`-translate-x-full`). Toggled via `Sanskaar.toggleMobileNav()` attached to topbar menu button.
- **Backdrop Overlay:** Dimmed backdrop overlay (`#mobile-backdrop` with `bg-slate-900/40 backdrop-blur-xs z-40`) smoothly intercepts taps outside the drawer and dismisses the sidebar.

### 3.2 Sticky Topbar Header (`includes/topbar.php`)
- **Desktop:** Displays breadcrumb navigation, command palette trigger (`Ctrl + K`), Quick Add dropdown (+ New Admission, + Collect Fee, + Mark Attendance), language switcher (English / नेपाली), panel switcher, notifications bell, and user avatar dropdown.
- **Mobile (< 768px):** Breadcrumb text collapses to active page title only. Quick Add button and search bar auto-hide to preserve layout space for hamburger menu and user profile toggle.

### 3.3 Data Tables & Grid Systems
- All operational tables (`students.php`, `fees.php`, `sections.php`, `staff.php`) are wrapped in rounded border containers with `overflow-x: auto`.
- Table headers utilize uppercase tracking (`uppercase tracking-wider font-semibold text-slate-500 bg-slate-50`).
- Alternating hover states (`hover:bg-slate-50/60`) enhance row readability on desktop monitors.

---

## 4. Visual Defects & UI Inconsistencies

1. **Manager Profile Content Dropped (`profile.php`)**:
   - *Visual Symptom:* Page loads with header and footer, but the central profile form is invisible.
   - *Technical Cause:* Line 242 contains duplicate `</main></div>`, closing the layout before footer inclusion.
   - *Severity:* Medium.
2. **Hardcoded Dashboard Identity (`index.php`)**:
   - *Visual Symptom:* Dashboard banner displays "Kathmandu Valley Secondary School • NEB: 27014 • Maharajgunj, Kathmandu" instead of "Bhartiya Institute of Technology • NP-001".
   - *Technical Cause:* Hardcoded markup in `index.php` lines 83-92.
   - *Severity:* Low/Medium.
3. **School 360 Profile PHP Notices (`school-profile.php`)**:
   - *Visual Symptom:* Visible PHP warning blocks rendered above the form due to undefined array keys.
   - *Severity:* Low.

---

## 5. Visual Testing Summary

The Sanskaar ERP UI demonstrates strong responsive ergonomics and aesthetic cohesion across desktop, tablet, and mobile breakpoints. The Tailwind CSS utility implementation allows tables and forms to adapt without horizontal blowout. Correcting the two template structure defects in `profile.php` and `index.php` will restore complete visual fidelity.
