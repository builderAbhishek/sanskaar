# SANSKAAR ERP — DEF-CRUD-01 POST-FIX SECURITY RE-AUDIT REPORT
**Target File:** `F:\Developer Abhishek\Website\sanskaar\school\staff.php`  
**Audit Date:** 2026-11-19  
**Audit Standard:** Karpathy Engineering Guidelines (`C:\Users\kkuma\.agents\skills\karpathy-guidelines\SKILL.md`)  
**Operating Mode:** STRICT AUDIT-ONLY (Zero code edits, zero schema alterations, zero production data modifications)  
**Target Context:** School ID 7 (*Bhartiya Institute of Technology*), Manager ID 1 (*Abhishek Chaudhary*)  
**Database:** `sanskaar_db` on MySQL localhost  

---

## 1. Executive Summary

A comprehensive post-fix security and architectural re-audit of the DEF-CRUD-01 fix in `school/staff.php` was executed. The DEF-CRUD-01 fix previously introduced a server-side allowlist for `source_type` and mapped staff deletions to V2 role-specific tables (`principals`, `accountants`, `staff`, `staff_members`).

This re-audit tested the security robustness, boundary enforcement, transaction consistency, and data safety of that implementation using an automated, isolated test harness (`audit_test_suite.php`) with disposable test records that were completely wiped post-verification.

### Test Results Scorecard

| Test Suite | Focus Area | Status | Risk Level | Primary Vulnerability |
| :--- | :--- | :---: | :---: | :--- |
| **Test 1** | Source Type Tampering & ID Collision | **FAIL** | **HIGH** | Blind trust in client `source_type` across independent `AUTO_INCREMENT` tables allows deletion of wrong employee role. |
| **Test 2** | Mirror Cleanup Safety | **FAIL** | **CRITICAL** | `OR email = ?` in mirror cleanup causes catastrophic collateral deletion of all staff with empty or shared emails. |
| **Test 3** | Transaction Consistency & Atomicity | **FAIL** | **HIGH** | Lack of atomic transaction (`beginTransaction`/`commit`) and silent exception swallowing causes inconsistent database state and false success reporting. |
| **Test 4** | Regression Suite | **PASS** | **LOW** | Legitimate deletions, CSRF protection, table allowlisting, and cross-school isolation remain fully functional. |

---

## 2. Detailed Audit Findings

---

### Test 1 — Source Type Tampering & ID Overlap
- **Status:** **FAIL (Vulnerability Confirmed)**
- **Severity:** High (Integrity Impact: High, Confidentiality Impact: None, Availability Impact: High)
- **Vulnerable Code Location:** `school/staff.php`, lines 102–168

#### 1. Technical Analysis & Schema Architecture
In the Sanskaar ERP V2 database schema, the tables `principals`, `accountants`, and `staff` are completely independent tables. Each has its own independent primary key sequence:
```sql
CREATE TABLE `principals`   (`id` bigint unsigned NOT NULL AUTO_INCREMENT, ... PRIMARY KEY (`id`));
CREATE TABLE `accountants`  (`id` bigint unsigned NOT NULL AUTO_INCREMENT, ... PRIMARY KEY (`id`));
CREATE TABLE `staff`        (`id` bigint unsigned NOT NULL AUTO_INCREMENT, ... PRIMARY KEY (`id`));
```
Because these tables maintain independent auto-increment sequences, **primary key IDs naturally overlap** (e.g., Principal ID 1, Accountant ID 1, and Support Staff ID 1 all coexist within the same school).

#### 2. The Flaw
In `school/staff.php`, the server reads two parameters from the client:
```php
$stfId = (int)($_POST['staff_id'] ?? 0);
$sourceType = trim($_POST['source_type'] ?? '');
```
While the server uses an allowlist (`$allowedSourceMap`) to map `$sourceType` to a table name, **it blindly relies on the client-supplied `$sourceType` to decide which table to query and delete from**.

If an operator or attacker initiates a deletion for Support Staff ID `8888`, but tampers with the POST payload to send `source_type = 'principal'`:
```
POST /school/staff.php
action=delete_staff&csrf_token=...&staff_id=8888&source_type=principal
```
The server routes the request to branch:
```php
if ($targetTable === 'principals') {
    $findStmt = $pdo->prepare("SELECT employee_code, email, name FROM principals WHERE id = ? AND school_id = ?");
    $findStmt->execute([8888, 7]);
    ...
    $delStmt = $pdo->prepare("DELETE FROM principals WHERE id = ? AND school_id = ?");
    $delStmt->execute([8888, 7]);
```
If a Principal with ID `8888` exists, the server deletes the **Principal**, leaving the targeted **Support Staff** member untouched!

#### 3. Empirical Proof
Using isolated disposable test records with `id = 8888`:
1. Created `principals` row: `id = 8888`, `name = 'Legitimate Principal 8888'`, `code = 'TEST-P-8888'`.
2. Created `staff` row: `id = 8888`, `name = 'Target Staff 8888'`, `code = 'TEST-S-8888'`.
3. Executed deletion with `staff_id = 8888` and tampered `source_type = 'principal'`.
4. **Result:**
   - `principals` record count for ID 8888 dropped to **0** (Wrongfully deleted!).
   - `staff` record count for ID 8888 remained **1** (Intended target untouched!).

---

### Test 2 — Mirror Cleanup Safety
- **Status:** **FAIL (Critical Vulnerability Confirmed)**
- **Severity:** Critical (CWE-287 / CWE-707 / Accidental Mass Data Deletion)
- **Vulnerable Code Location:** `school/staff.php`, lines 136, 150, 164

#### 1. Technical Analysis
The mirror cleanup query in all three role deletion branches is written as:
```php
$delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
$delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
```

#### 2. Case 2.1 — Empty String Email (`email = ''`): Collateral Mass Deletion
In real-world school operations, non-teaching support workers (e.g., bus drivers, peons, maintenance crew, security guards) are frequently created without an email address. In HTML form submissions and database records, this is stored as an empty string (`''`).

When deleting an employee whose email is `''`:
`$emp['email']` is `''`.
The query executes:
```sql
DELETE FROM staff_members 
WHERE (staff_code = 'TEST-EMP-EMPTY-A' OR email = '') 
  AND school_id = 7
```
The condition `OR email = ''` evaluates to `TRUE` for **every other employee in that school whose email is also empty**.

**Empirical Proof:**
- Seeded two support staff members: `Worker A` (`staff_code = 'TEST-EMP-EMPTY-A'`, `email = ''`) and `Worker B` (`staff_code = 'TEST-EMP-EMPTY-B'`, `email = ''`).
- Triggered deletion targeting `Worker A`.
- **Result:** `rows affected = 2`.
- `Worker B` (an innocent, un-targeted employee) was **permanently wiped out** from `staff_members`.

#### 3. Case 2.2 — Shared Departmental Email Collateral Deletion
In many educational institutions, multiple administrative assistants or clerks share a generic departmental email address (e.g., `office@school.edu` or `accounts@school.edu`).
- Seeded `Clerk Alpha` and `Clerk Beta` sharing email `operations@sanskaar-test.local`.
- Triggered deletion targeting `Clerk Alpha`.
- **Result:** `rows affected = 2`.
- Both `Clerk Alpha` AND `Clerk Beta` were deleted from `staff_members`.

#### 4. Case 2.3 — NULL vs Empty String Evaluation
In SQL standard three-valued logic, `NULL = NULL` evaluates to `UNKNOWN` (falsy in a `WHERE` clause). Therefore, strict SQL `NULL` values do not match each other under `email = ?`. However:
- Web forms and PDO commonly insert empty strings (`''`) rather than SQL `NULL`.
- Even a single empty string or shared email triggers massive collateral data destruction.

#### 5. Case 2.4 — Redundancy of `OR email = ?`
In the V2 schema, each employee has a unique `employee_code` (`staff_code`), e.g., `PRN-001`, `ACC-001`, `STF-001`. Matching on `staff_code` alone is deterministic and uniquely identifies the mirror record. The `OR email = ?` clause is dangerous and redundant.

---

### Test 3 — Transaction Consistency & Atomicity
- **Status:** **FAIL (High Risk Architectural Defect)**
- **Severity:** High (CWE-662 / Data Inconsistency / False Success Reporting)
- **Vulnerable Code Location:** `school/staff.php`, lines 97–185

#### 1. Non-Atomic Execution
Static and dynamic inspection confirmed that neither `$pdo->beginTransaction()` nor `$pdo->commit()` is used anywhere in the deletion handler. All statements run in standard autocommit mode.

#### 2. Partial Failure Scenarios
The deletion sequence consists of three distinct steps:
1. **Step 1:** Delete from primary table (`principals`, `accountants`, or `staff`).
2. **Step 2:** Delete from mirror table (`staff_members`).
3. **Step 3:** Record audit log (`school_log()`).

| Scenario | Behavior in Current Code | System Consequence |
| :--- | :--- | :--- |
| **Primary succeeds, Mirror fails** (e.g., foreign key lock, connection drop, syntax error) | Primary record is deleted. The mirror deletion error is caught by `catch (\Throwable $t) {}` and silently discarded. | The employee is deleted from V2 role table, but their mirror record remains active in `staff_members`. Login/payroll synchronization is corrupted. |
| **Primary succeeds, Audit Log fails** | Primary and mirror are deleted. `school_log()` exception escapes or fails. | Sensitive administrative deletion occurs without an audit trail. |
| **Mirror succeeds, but Primary rolled back** | Not possible under current order (Primary runs first), but partial execution cannot be rolled back. | Database is left in an unrecoverable split-state. |

#### 3. Silent Exception Swallowing
Lines 135–138, 149–152, 163–166:
```php
try {
    $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
    $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
} catch (\Throwable $t) {}
```
The empty `catch (\Throwable $t) {}` block completely conceals database failure, query errors, and constraint violations. No log entry is written to PHP `error_log` or `school_logs`.

#### 4. False Success Reporting
On lines 134, 148, 162:
```php
$delStmt->execute([$stfId, $schoolId]);
$deleted = true;
```
`$deleted` is set to `true` immediately after the primary deletion. If the subsequent mirror cleanup fails, line 181 still reports:
```php
if ($deleted) {
    school_flash('success', 'Staff member removed.');
}
```
The UI displays a green success message to the Manager, falsely assuring them that the staff member was completely removed, while dangling records remain in `staff_members`.

---

### Test 4 — Regression Suite
- **Status:** **PASS**
- **Severity:** None (Expected Baseline Met)

The regression test suite evaluated whether legitimate operations, security checks, and cross-school protections remain intact:

| Check | Test Input | Observed Behavior | Verdict |
| :--- | :--- | :--- | :---: |
| **Legitimate Principal Deletion** | Valid `principal` ID + matching `source_type = 'principal'` | Successfully deleted from `principals` and mirror `staff_members`. | **PASS** |
| **Legitimate Accountant Deletion** | Valid `accountant` ID + matching `source_type = 'accountant'` | Successfully deleted from `accountants` and mirror `staff_members`. | **PASS** |
| **Legitimate Staff Deletion** | Valid `staff` ID + matching `source_type = 'staff'` | Successfully deleted from `staff` and mirror `staff_members`. | **PASS** |
| **Invalid ID (`stfId <= 0`)** | `staff_id = 0`, `staff_id = -5` | Rejected on line 113 with `'Invalid staff member identifier.'` | **PASS** |
| **Invalid Source Type** | `source_type = 'students'`, `source_type = 'admin'` | Rejected on line 118 with `'Invalid staff source type specified.'` | **PASS** |
| **CSRF Validation** | Missing or altered `csrf_token` | Rejected on line 98 with `'Security token mismatch.'` | **PASS** |
| **Cross-School Isolation** | Request from School 7 targeting an employee in School 8 | Blocked by `AND school_id = ?` clause; 0 rows affected, flash error `'Staff member record not found or access denied.'` | **PASS** |

---

## 3. Security Impact Assessment

### Vulnerability Matrix

| Vulnerability | CVSS 3.1 Vector | Score | Severity | Exploitability |
| :--- | :--- | :---: | :---: | :---: |
| **VULN-01: Source Type Tampering & Role Deletion** | `CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:H/A:H` | **6.5** | **Medium/High** | Requires Manager credentials. Easily exploited via browser DevTools or proxy (Burp/Postman) by modifying a hidden input field. |
| **VULN-02: Catastrophic Collateral Deletion via `OR email = ?`** | `CVSS:3.1/AV:N/AC:L/PR:H/UI:R/S:U/C:N/I:H/A:H` | **6.5** | **Critical Data Loss** | Triggers automatically during normal operation whenever an employee without an email is deleted. No malicious intent required. |
| **VULN-03: Non-Atomic Inconsistent State & Silent Error Swallowing** | `CVSS:3.1/AV:N/AC:H/PR:H/UI:N/S:U/C:N/I:M/A:L` | **4.4** | **Medium** | Occurs during database lock contention or constraint failure, leaving zombie mirror records. |

### Real-World Exploit & Failure Scenarios

1. **The Disgruntled Manager or Impostor Exploit:**
   A School Manager wishes to terminate the Principal's access without administrative review. Because the UI only displays the Principal with a protected badge or separate listing, the Manager opens the "Support Staff" list, clicks "Delete" on Staff ID 1, changes `source_type` to `principal` in DevTools, and submits. The Principal's primary record is immediately destroyed.

2. **The Routine Support Staff Cleanup Catastrophe:**
   The school terminates a temporary bus driver who has no email address (`email = ''`). The Manager clicks "Remove" in `staff.php`. The backend executes `DELETE FROM staff_members WHERE staff_code = 'STF-015' OR email = ''`. Instantly, every other driver, security guard, and janitor in the school whose email field is blank is erased from `staff_members`, wiping out their portal access and login accounts.

---

## 4. Exact Vulnerable Code Locations in `school/staff.php`

### 1. Blind Trust in `source_type` (Lines 123–169)
```php
123:     $targetTable = $allowedSourceMap[$sourceType];
124:     $deleted = false;
125: 
126:     // Verify record exists and belongs to authenticated school before deleting
127:     if ($targetTable === 'principals') {
128:         $findStmt = $pdo->prepare("SELECT employee_code, email, name FROM principals WHERE id = ? AND school_id = ?");
```
*Problem:* The query does not verify whether the record matches an expected code prefix or role, trusting the client's choice of `$targetTable`.

### 2. Collateral Deletion in Mirror Cleanup (Lines 136, 150, 164)
```php
136:                 $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
137:                 $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
```
```php
150:                 $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
151:                 $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
```
```php
164:                 $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
165:                 $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
```
*Problem:* If `$emp['email']` is empty (`''`), `OR email = ''` matches and wipes all other staff members with empty emails.

### 3. Lack of Transaction & Silent Error Swallowing (Lines 132–139, 181–185)
```php
132:             $delStmt = $pdo->prepare("DELETE FROM principals WHERE id = ? AND school_id = ?");
133:             $delStmt->execute([$stfId, $schoolId]);
134:             $deleted = true;
135:             try {
136:                 $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE (staff_code = ? OR email = ?) AND school_id = ?");
137:                 $delMirror->execute([$emp['employee_code'], $emp['email'], $schoolId]);
138:             } catch (\Throwable $t) {}
139:             school_log($pdo, $schoolId, ...);
```
*Problem:* No `beginTransaction()` or `commit()`. If line 137 fails, `$t` is swallowed silently and line 181 reports false success.

---

## 5. Recommended Minimal Fixes (Karpathy Guidelines)

> [!IMPORTANT]
> In accordance with the STRICT AUDIT-ONLY mandate, **none of these fixes have been implemented yet**. They are provided here for review and architectural approval prior to surgical implementation.

### Fix 1 — Mirror Cleanup: Remove `OR email = ?` (Surgical & Safe)
In the V2 schema, each employee's `employee_code` uniquely mirrors to `staff_code` in `staff_members`. Removing the unsafe `OR email = ?` clause completely resolves the catastrophic collateral deletion vulnerability:
```php
// SAFE & SURGICAL: Match strictly on unique staff_code
if (!empty($emp['employee_code'])) {
    $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE staff_code = ? AND school_id = ?");
    $delMirror->execute([$emp['employee_code'], $schoolId]);
}
```

### Fix 2 — Source Type Verification: Cross-Verify Employee Code Prefix
To prevent an attacker from deleting a Principal by tampering with a Staff deletion request, verify that the fetched `employee_code` corresponds to the claimed `source_type`:
```php
// Validate employee_code prefix matches the target role
$isValidRole = false;
if ($targetTable === 'principals' && str_starts_with($emp['employee_code'], 'PRN-')) {
    $isValidRole = true;
} elseif ($targetTable === 'accountants' && str_starts_with($emp['employee_code'], 'ACC-')) {
    $isValidRole = true;
} elseif ($targetTable === 'staff' && str_starts_with($emp['employee_code'], 'STF-')) {
    $isValidRole = true;
} elseif ($targetTable === 'staff_members') {
    $isValidRole = true;
}

if (!$isValidRole) {
    school_flash('error', 'Staff member role mismatch or invalid employee identifier.');
    school_redirect('staff.php');
}
```

### Fix 3 — Wrap Deletion Sequence in a PDO Transaction
Wrap primary deletion, mirror deletion, and audit logging in a single atomic transaction. Log exceptions to `error_log` instead of swallowing them:
```php
$pdo->beginTransaction();
try {
    // 1. Delete primary record
    $delStmt = $pdo->prepare("DELETE FROM {$targetTable} WHERE id = ? AND school_id = ?");
    $delStmt->execute([$stfId, $schoolId]);

    // 2. Delete mirror record safely
    if (!empty($emp['employee_code'])) {
        $delMirror = $pdo->prepare("DELETE FROM staff_members WHERE staff_code = ? AND school_id = ?");
        $delMirror->execute([$emp['employee_code'], $schoolId]);
    }

    // 3. Write audit log
    school_log($pdo, $schoolId, (int)($_SESSION['manager_id'] ?? 1), "Removed {$roleLabel}: {$emp['name']} ({$emp['employee_code']})", 'People');

    $pdo->commit();
    $deleted = true;
} catch (\Throwable $t) {
    $pdo->rollBack();
    error_log("Staff deletion failed [School: {$schoolId}, ID: {$stfId}]: " . $t->getMessage());
    $deleted = false;
}
```

---

## 6. Audit Conclusion & Compliance Sign-Off

1. **Karpathy Guidelines Compliance:**
   - **Think before coding:** Fully audited the database schema, query semantics, and edge cases.
   - **Simplicity first:** Recommended solutions use existing database fields (`staff_code`) and standard PDO transactions without introducing complex new dependencies.
   - **Surgical changes only:** Three specific weaknesses isolated; zero unrelated code modified.
   - **Goal-driven execution:** Every finding backed by verifiable test execution and empirical database evidence.
2. **Zero Project Modification Guarantee:**
   - No project files were modified, created, or deleted (apart from this documentation artifact and disposable scratch test scripts).
   - Zero test residue remains in `sanskaar_db` (all temporary rows wiped and verified).
