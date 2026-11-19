# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 16: UI/UX Design System, Component Library & i18n Architecture

---

### 1. Overall Design Philosophy

Sanskaar ERP is designed as a modern, clean, high-density enterprise SaaS interface. It is built using **Tailwind CSS v3**, **Google Fonts**, and **Vanilla JavaScript** without heavy front-end frameworks (like React or Vue), ensuring instantaneous page rendering and maximum accessibility even on lower-bandwidth school networks.

All six operational panels adhere to an identical layout grid, creating visual cohesion and predictability across administrative, academic, and student interfaces.

---

### 2. Typography & Fonts

The system imports Google Fonts in `includes/header.php`:
```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
```

- **Headings & KPI Counters:** `Plus Jakarta Sans` (font weights: 600 SemiBold, 700 Bold, 800 ExtraBold).
- **Body Prose & Form Inputs:** `Inter` (font weights: 400 Regular, 500 Medium, 600 SemiBold).
- **Nepali Localization (Devanagari):** `Noto Sans Devanagari` (applied automatically when rendering Devanagari script).

---

### 3. Color Tokens & Role Accent Hierarchy

The design system uses a neutral **Slate** background palette (`bg-slate-50` body, `bg-white` cards, `border-slate-200`) with distinct brand accent colors assigned to each operational portal to prevent role confusion:

| Portal | Primary Accent | Accent Hex | Tailwind Classes | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | Indigo / Violet | `#4f46e5` | `bg-indigo-600`, `text-indigo-600` | SaaS Platform Authority |
| **School Manager**| Sky / Blue | `#0284c7` | `bg-sky-600`, `text-sky-600` | Executive Institutional Operations |
| **Principal** | Emerald / Teal | `#059669` | `bg-emerald-600`, `text-emerald-600` | Academic Leadership & Evaluation |
| **Accountant** | Amber / Orange | `#d97706` | `bg-amber-600`, `text-amber-600` | Financial Billings & Cashier |
| **Teacher** | Purple / Violet | `#7c3aed` | `bg-purple-600`, `text-purple-600` | Pedagogical Classroom Tools |
| **Student** | Blue / Cyan | `#2563eb` | `bg-blue-600`, `text-blue-600` | Student Learning & Records |

#### Semantic Status Tokens:
- **Success / Active / Paid / Present:** `Emerald` (`bg-emerald-50 text-emerald-700 border-emerald-200`)
- **Warning / Partial / Late / Pending:** `Amber` (`bg-amber-50 text-amber-700 border-amber-200`)
- **Danger / Overdue / Absent / Suspended:** `Rose` (`bg-rose-50 text-rose-700 border-rose-200`)
- **Informational / Excused / Draft:** `Blue` (`bg-blue-50 text-blue-700 border-blue-200`)

---

### 4. Layout Architecture & Viewport Anatomy

The UI follows a three-part flex layout:

```
+-------------------------------------------------------------------------------+
| Top Navigation Bar (includes/topbar.php)                                      |
| [Mobile Hamburger] [Breadcrumb] [Global Search] [i18n EN/NP] [User Profile]   |
+-------------------+-----------------------------------------------------------+
| Sidebar Drawer    | Main Scrollable Viewport (main class="overflow-y-auto")   |
| (includes/        |                                                           |
|  sidebar.php)     |   Page Header (Title + Breadcrumbs + Primary Action CTA)  |
|                   |   -----------------------------------------------------   |
|   Brand Logo      |   KPI Metric Stat Cards (Grid: 1 col -> 2 col -> 4 col)   |
|   Role Pill       |   -----------------------------------------------------   |
|   Categorized     |   Filter & Search Toolbar                                 |
|   Navigation      |   -----------------------------------------------------   |
|   Badges          |   Data Table / Content Cards Grid                         |
|   User Footer     |                                                           |
+-------------------+-----------------------------------------------------------+
| Modal / Dialog Layer (Hidden fixed z-50 overlays)                             |
+-------------------------------------------------------------------------------+
```

#### Breakpoints:
- **Mobile (<1024px):** Sidebar is hidden off-screen (`-translate-x-full`). Accessible via the hamburger menu button in the topbar, which slides in the sidebar over a darkened backdrop overlay (`id="mobile-backdrop"`).
- **Desktop (>=1024px):** Fixed width sidebar (`w-64 lg:flex`), main content area expands fluidly (`flex-1 min-w-0`).

---

### 5. Reusable Component Catalog

#### 5.1 KPI Metric Cards
```html
<div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-sm transition-all">
  <div class="flex items-center justify-between">
    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Students</span>
    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
      <!-- Icon SVG -->
    </div>
  </div>
  <div class="mt-4 flex items-baseline gap-2">
    <span class="text-3xl font-bold tracking-tight text-slate-900 font-heading">1,248</span>
    <span class="text-xs font-semibold text-emerald-600">+4.2%</span>
  </div>
</div>
```

#### 5.2 Responsive Data Tables
- Wrapped in `overflow-x-auto rounded-2xl border border-slate-200 bg-white`.
- Header: `bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500`.
- Rows: Hover states (`hover:bg-slate-50/50 transition-colors`), subtle dividers (`divide-y divide-slate-100`).
- Badges: Pill shaped with colored dots (`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium`).

#### 5.3 Floating Form Inputs & Controls
- Styled with `rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/10 focus:outline-none transition-all`.
- Select dropdowns feature custom SVG downward carets.

#### 5.4 Modals & Slide-Over Drawers
- Backdrops use backdrop blur: `fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4`.
- Dialog cards feature smooth entrance animation and close buttons (`onclick="closeModal('modal-id')"`).

#### 5.5 Toast / Alert Notifications
- Flash messages injected at the top of main viewports:
  - Success: `bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center gap-3`.
  - Error: `bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-center gap-3`.

---

### 6. Bilingual Localization (i18n) Engine

Sanskaar ERP features a synchronized client-and-server bilingual engine supporting **English** and **Nepali (नेपाली)**:

#### Server-Side (`includes/i18n.php`):
- Contains nested associative arrays mapping translation keys to English and Devanagari text.
- Provides helper function:
  ```php
  function __($key, $default = '') {
      global $langDictionary, $currentLang;
      return $langDictionary[$currentLang][$key] ?? ($default ?: $key);
  }
  ```

#### Client-Side (`assets/js/language.js`):
- HTML elements define translation keys using `data-i18n` attributes:
  ```html
  <span data-i18n="nav.students">Students</span>
  ```
- When the user toggles the language pill in the topbar (`EN` <-> `नेपाली`):
  1. Sends asynchronous request or GET redirect to `set-language.php?lang=np`.
  2. Updates `$_SESSION['sanskaar_lang']` and cookie `sanskaar_lang`.
  3. `language.js` iterates all `[data-i18n]` DOM elements and swaps text contents instantly without full-page reloads.
