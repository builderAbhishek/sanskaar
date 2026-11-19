# SANSKAAR ERP — SYSTEM DOCUMENTATION AUDIT
## Document 13: Authentication, Security Foundation & Access Control

---

### 1. Authentication Lifecycle Across Portals

Sanskaar ERP features six isolated authentication entry points. Each portal authenticates against its specific credential table, validates active status, establishes hardened session variables, and enforces a mandatory first-login credential change gate.

```mermaid
sequenceDiagram
    autonumber
    actor User as User (Any Role)
    participant Login as [portal]/login.php
    participant Security as config/auth_security.php
    participant DB as MySQL Database
    participant Guard as [portal]/includes/db.php
    participant App as Protected Pages

    User->>Login: Enters Identifier & Password (POST)
    Login->>Security: sanskaar_throttle_check(portal)
    alt Rate Limit Exceeded
        Security-->>Login: Lockout Error (Wait N seconds)
        Login-->>User: "Too many failed attempts"
    else Throttling OK
        Login->>DB: Query user by email/code + status='Active'
        alt User Not Found or Password Incorrect
            DB-->>Login: No match or verify fails
            Login->>Security: sanskaar_throttle_record_failure(portal)
            Login-->>User: "Invalid login credentials"
        else Credentials Verified
            Login->>Security: sanskaar_throttle_reset(portal)
            Login->>Login: session_regenerate_id(true)
            Login->>Login: Store session variables (user_id, role, school_id, must_change_password)
            Login-->>User: Redirect to index.php or change-password.php
        end
    end

    User->>App: Requests protected page (e.g. students.php)
    App->>Guard: Auth check
    alt No Active Session
        Guard-->>User: Redirect to login.php
    else must_change_password == 1
        Guard-->>User: Intercepted -> Redirect to change-password.php
    else Session Valid & Clean
        Guard-->>App: Allow request execution
    end
```

---

### 2. Password Hashing & Verification Standards

1. **Algorithm:**
   All user passwords across `admin`, `staff_members`, and `students` are hashed using PHP's native `password_hash()` function with `PASSWORD_DEFAULT`:
   ```php
   $hash = password_hash($plainTextPassword, PASSWORD_DEFAULT);
   ```
   In PHP 8.2+, this defaults to the **Bcrypt** algorithm (`$2y$10$...`) with an algorithmic work factor of 10.
2. **Verification:**
   Authentication verification uses constant-time string hashing via `password_verify()`:
   ```php
   if (password_verify($password, $user['password_hash'])) {
       // Authentication successful
   }
   ```
3. **No Plaintext Passwords:**
   Plaintext passwords are never stored in the database. When credentials are automatically generated during onboarding (e.g. `Mgr!ab12#456`), the plaintext is flashed once to the administrator's session memory (`$_SESSION['new_school_credentials']`) for physical handover, and immediately hashed before database insertion.

---

### 3. First-Login Password Change Interceptor

To prevent the persistent use of default or auto-generated passwords, every credential table carries a boolean flag:
- `admin.must_change_password` (tinyint(1))
- `staff_members.must_change_password` (tinyint(1))
- `students.must_change_password` (tinyint(1))

When an account is provisioned, `must_change_password` is initialized to `1`.

#### Server-Side Guard Logic:
In each portal's `includes/db.php`, the following auth guard executes at the top of every functional page request:
```php
if (!empty($_SESSION['must_change_password'])) {
    $currentScript = basename($_SERVER['PHP_SELF']);
    if ($currentScript !== 'change-password.php' && $currentScript !== 'logout.php') {
        header("Location: change-password.php");
        exit;
    }
}
```
**Effect:** A user with `must_change_password == 1` cannot view, edit, or interact with any portal module until they supply a new password meeting complexity criteria (minimum 8 characters, confirmation match). Once changed, `must_change_password` is set to `0`.

---

### 4. Session Security & Cookie Hardening

All session parameters are centralized in `config/auth_security.php` and initialized prior to session startup:

```php
$isHttps = (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] == 1)) 
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

session_set_cookie_params([
    'lifetime' => 0,          // Expires immediately upon browser close
    'path'     => '/',
    'domain'   => '',
    'secure'   => $isHttps,   // Enabled automatically over HTTPS
    'httponly' => true,       // JavaScript cannot access document.cookie (Mitigates XSS cookie theft)
    'samesite' => 'Lax'       // Defends against cross-site request forgery
]);

ini_set('session.use_only_cookies', '1');  // Disallows session IDs passed via URL parameters
ini_set('session.use_trans_sid', '0');     // Disables transparent session ID rewriting
ini_set('session.cookie_httponly', '1');
```

---

### 5. Multi-Tenant Data Isolation & IDOR Guards

Sanskaar ERP is a multi-tenant application where multiple schools share the same database schema. To prevent **Insecure Direct Object References (IDOR)** and cross-tenant data leakage:

1. **Session-Bound Tenant Scoping:**
   During institutional login (`school`, `principal`, `accountant`, `teacher`, `student`), the user's validated `school_id` is written into the session:
   ```php
   $_SESSION['school_id'] = (int)$user['school_id'];
   ```
2. **Server-Side Enforcement Helper:**
   All queries retrieve the tenant ID using `get_school_id()`, which reads directly from session storage. Untrusted client query parameters (e.g. `?school_id=5`) are strictly ignored.
3. **Mandatory Query Scoping:**
   All SQL statements querying tenant-owned tables enforce `WHERE school_id = ?`:
   ```sql
   SELECT * FROM students WHERE id = ? AND school_id = ?;
   UPDATE fee_invoices SET status = ? WHERE id = ? AND school_id = ?;
   ```
4. **Independent Audit Verification:**
   Automated multi-tenant isolation tests (`scripts/audit_database_integrity.php`) confirmed that zero cross-tenant leakage exists between separate school tenants.

---

### 6. CSRF (Cross-Site Request Forgery) Protection

CSRF mitigation is powered by helper routines in `config/auth_security.php`:

```php
function sanskaar_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function sanskaar_verify_csrf(): bool {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }
    $submitted = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    return (!empty($submitted) && !empty($stored) && hash_equals($stored, $submitted));
}
```

- Forms inject hidden CSRF inputs:
  ```html
  <input type="hidden" name="csrf_token" value="<?php echo sanskaar_csrf_token(); ?>">
  ```
- POST request handlers verify tokens before executing database updates:
  ```php
  if (!sanskaar_verify_csrf()) {
      flash('error', 'Security validation failed (Invalid CSRF token).');
      redirect('schools.php');
  }
  ```

---

### 7. SQL Injection & XSS Prevention

1. **SQL Injection Defense:**
   - Database operations use **PDO Prepared Statements** with parameterized inputs:
     ```php
     $stmt = $pdo->prepare("SELECT * FROM staff_members WHERE email = ? AND school_id = ?");
     $stmt->execute([$email, $schoolId]);
     ```
   - Emulation is explicitly disabled (`PDO::ATTR_EMULATE_PREPARES => false`), forcing true server-side prepared statements in MySQL.
2. **Cross-Site Scripting (XSS) Defense:**
   - Dynamic user-supplied data rendered into HTML attributes or text nodes is escaped via:
     ```php
     htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
     ```
   - JSON responses encode payloads using `json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)`.

---

### 8. Brute-Force Rate Limiting & Throttling

To mitigate automated credential brute-forcing against login portals, `config/auth_security.php` implements progressive delays and session lockouts:
- **Attempts 2–3:** Injects progressive micro-sleeps (`usleep(300000)` to `usleep(600000)` - 300ms to 600ms) to throttle rapid automated dictionary attacks.
- **Attempts >= 5:** Imposes a mandatory 30-second backoff lockout on the session.
- **Successful Login:** Resets the throttle counter (`sanskaar_throttle_reset()`).

---

### 9. File Upload Security & Streaming Authorization

Student coursework and profile images are uploaded via the application:

1. **MIME-Type & Extension Whitelisting:**
   Upload handlers inspect both the client-provided file extension and server-side MIME type, accepting only approved formats: `application/pdf`, `application/vnd.openxmlformats-officedocument.wordprocessingml.document`, `image/jpeg`, `image/png`.
2. **Cryptographic Renaming:**
   Uploaded files are never stored under user-supplied names. They are renamed using non-colliding hashes:
   `sub_{student_id}_{md5_timestamp_random}.pdf`.
3. **Execution Prevention (`uploads/.htaccess`):**
   The upload directory contains an `.htaccess` configuration preventing PHP execution:
   ```apache
   <FilesMatch "\.(php|phtml|php3|php4|php5|php7|phps)$">
       Order Deny,Allow
       Deny from all
   </FilesMatch>
   php_flag engine off
   ```
4. **Authorized Streaming Handlers:**
   Coursework submissions cannot be accessed directly via static web URLs. Files are accessed via authenticated streaming controllers (`teacher/download-submission.php` and `student/download-submission.php`), verifying the caller's role and enrollment before streaming binary bytes.

---

### 10. Environment Detection & Error Handling

- Handled in `config/auth_security.php`:
  - **Development Mode (`localhost` / `127.0.0.1`):** `display_errors = 1`, `error_reporting = E_ALL`.
  - **Production Mode:** `display_errors = 0`, `display_startup_errors = 0`. Unhandled exceptions are logged to web server error logs rather than exposing stack traces to end users.
