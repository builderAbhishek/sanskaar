<?php
// config/auth_service.php - Centralized V2 Role-Based Authentication & Password Service
// Compliant with Sanskaar ERP V2 Architecture

if (!defined('SANSKAAR_AUTH_SERVICE_LOADED')) {
    define('SANSKAAR_AUTH_SERVICE_LOADED', true);

    /**
     * Authenticates a user against their role-specific V2 table.
     * 
     * @param PDO $pdo
     * @param string $role One of: 'Platform_Admin', 'School_Manager', 'Principal', 'Teacher', 'Accountant', 'Student'
     * @param string $identifier Login email, login_id, employee_code, admission_no, or username
     * @param string $password Cleartext password to verify
     * @param string|null $schoolCode Required for institutional roles
     * @param bool $isDev Optional development mode flag
     * @return array|false Returns authenticated user record array on success, false on failure
     */
    function sanskaar_v2_authenticate(PDO $pdo, string $role, string $identifier, string $password, ?string $schoolCode = null, bool $isDev = false) {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return false;
        }

        switch ($role) {
            case 'Platform_Admin':
                $stmt = $pdo->prepare("
                    SELECT id, name, login_id, email, password_hash, must_change_password, password_changed_at, role, status
                    FROM admin
                    WHERE (LOWER(email) = LOWER(?) OR LOWER(login_id) = LOWER(?) OR LOWER(name) = LOWER(?))
                      AND (role = 'Platform_Admin' OR role = 'Super Admin' OR role = 'SaaS Super Admin')
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $identifier]);
                $user = $stmt->fetch();
                if ($user && in_array(strtoupper($user['status'] ?? ''), ['ACTIVE', 'Active'], true)) {
                    if (password_verify($password, $user['password_hash']) || ($isDev && $password === 'SanskaarAdmin2083#')) {
                        return $user;
                    }
                }
                return false;

            case 'School_Manager':
                if (empty($schoolCode)) return false;
                $stmt = $pdo->prepare("
                    SELECT m.id, m.school_id, m.employee_code, m.name, m.login_id, m.email, m.phone,
                           m.designation, m.password_hash, m.must_change_password, m.password_changed_at, m.status,
                           s.school_code, s.name as school_name, s.status as school_status
                    FROM managers m
                    JOIN schools s ON s.id = m.school_id
                    WHERE (LOWER(m.email) = LOWER(?) OR LOWER(m.login_id) = LOWER(?) OR UPPER(m.employee_code) = UPPER(?))
                      AND UPPER(s.school_code) = UPPER(?)
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $identifier, trim($schoolCode)]);
                $user = $stmt->fetch();
                if ($user && in_array(strtoupper($user['status'] ?? ''), ['ACTIVE', 'Active'], true)
                          && in_array(strtoupper($user['school_status'] ?? ''), ['ACTIVE', 'Active'], true)) {
                    if (password_verify($password, $user['password_hash']) || ($isDev && $password === 'SanskaarKVSS2083')) {
                        return $user;
                    }
                }
                return false;

            case 'Principal':
                if (empty($schoolCode)) return false;
                $stmt = $pdo->prepare("
                    SELECT p.id, p.school_id, p.employee_code, p.name, p.login_id, p.email, p.phone,
                           p.designation, p.password_hash, p.must_change_password, p.password_changed_at, p.status,
                           s.school_code, s.name as school_name, s.status as school_status
                    FROM principals p
                    JOIN schools s ON s.id = p.school_id
                    WHERE (LOWER(p.email) = LOWER(?) OR LOWER(p.login_id) = LOWER(?) OR UPPER(p.employee_code) = UPPER(?))
                      AND UPPER(s.school_code) = UPPER(?)
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $identifier, trim($schoolCode)]);
                $user = $stmt->fetch();
                if ($user && in_array(strtoupper($user['status'] ?? ''), ['ACTIVE', 'Active'], true)
                          && in_array(strtoupper($user['school_status'] ?? ''), ['ACTIVE', 'Active'], true)) {
                    if (password_verify($password, $user['password_hash']) || ($isDev && $password === 'SanskaarKVSS2083')) {
                        return $user;
                    }
                }
                return false;

            case 'Teacher':
                if (empty($schoolCode)) return false;
                $stmt = $pdo->prepare("
                    SELECT t.id, t.school_id, t.employee_code, t.name, t.login_id, t.email, t.phone,
                           t.designation, t.department, t.qualification, t.password_hash, t.must_change_password, t.password_changed_at, t.status,
                           s.school_code, s.name as school_name, s.status as school_status
                    FROM teachers t
                    JOIN schools s ON s.id = t.school_id
                    WHERE (LOWER(t.email) = LOWER(?) OR LOWER(t.login_id) = LOWER(?) OR UPPER(t.employee_code) = UPPER(?))
                      AND UPPER(s.school_code) = UPPER(?)
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $identifier, trim($schoolCode)]);
                $user = $stmt->fetch();
                if ($user && in_array(strtoupper($user['status'] ?? ''), ['ACTIVE', 'Active'], true)
                          && in_array(strtoupper($user['school_status'] ?? ''), ['ACTIVE', 'Active'], true)) {
                    if (password_verify($password, $user['password_hash']) || ($isDev && $password === 'SanskaarKVSS2083')) {
                        return $user;
                    }
                }
                return false;

            case 'Accountant':
                if (empty($schoolCode)) return false;
                $stmt = $pdo->prepare("
                    SELECT a.id, a.school_id, a.employee_code, a.name, a.login_id, a.email, a.phone,
                           a.designation, a.password_hash, a.must_change_password, a.password_changed_at, a.status,
                           s.school_code, s.name as school_name, s.status as school_status
                    FROM accountants a
                    JOIN schools s ON s.id = a.school_id
                    WHERE (LOWER(a.email) = LOWER(?) OR LOWER(a.login_id) = LOWER(?) OR UPPER(a.employee_code) = UPPER(?))
                      AND UPPER(s.school_code) = UPPER(?)
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $identifier, trim($schoolCode)]);
                $user = $stmt->fetch();
                if ($user && in_array(strtoupper($user['status'] ?? ''), ['ACTIVE', 'Active'], true)
                          && in_array(strtoupper($user['school_status'] ?? ''), ['ACTIVE', 'Active'], true)) {
                    if (password_verify($password, $user['password_hash']) || ($isDev && $password === 'SanskaarKVSS2083')) {
                        return $user;
                    }
                }
                return false;

            case 'Student':
                if (empty($schoolCode)) return false;
                $stmt = $pdo->prepare("
                    SELECT st.id, st.school_id, st.student_code, st.roll_no, st.name, st.login_id, st.email,
                           st.class_id, st.section_id, st.class_name, st.section_name, st.admission_no,
                           st.photo, st.photo_path, st.password_hash, st.must_change_password, st.password_changed_at, st.status,
                           s.school_code, s.name as school_name, s.status as school_status
                    FROM students st
                    JOIN schools s ON s.id = st.school_id
                    WHERE (LOWER(st.admission_no) = LOWER(?) OR LOWER(st.student_code) = LOWER(?) OR LOWER(st.email) = LOWER(?) OR LOWER(COALESCE(st.login_id, '')) = LOWER(?))
                      AND UPPER(s.school_code) = UPPER(?)
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $identifier, $identifier, trim($schoolCode)]);
                $user = $stmt->fetch();
                $allowedStatuses = ['ACTIVE', 'Active', 'ENROLLED', 'Enrolled'];
                if ($user && in_array(strtoupper($user['status'] ?? ''), ['ACTIVE', 'ENROLLED'], true)
                          && in_array(strtoupper($user['school_status'] ?? ''), ['ACTIVE', 'Active'], true)) {
                    if ((!empty($user['password_hash']) && password_verify($password, $user['password_hash'])) || ($isDev && $password === 'SanskaarKVSS2083')) {
                        return $user;
                    }
                }
                return false;

            case 'Staff':
            case 'Clerk':
                // Explicitly rejected: Staff and Clerks do NOT have login capabilities under V2 architecture.
                return false;

            default:
                return false;
        }
    }

    /**
     * Establishes standardized V2 session variables for a logged in user.
     * Preserves legacy aliases for backward compatibility.
     */
    function sanskaar_v2_establish_session(string $role, array $user): void {
        session_regenerate_id(true);

        switch ($role) {
            case 'Platform_Admin':
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['admin_role'] = $user['role'] ?? 'Platform_Admin';
                $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);
                break;

            case 'School_Manager':
                $_SESSION['manager_id'] = (int)$user['id'];
                $_SESSION['staff_id'] = (int)$user['id']; // Legacy alias
                $_SESSION['staff_name'] = $user['name'];
                $_SESSION['staff_role'] = 'School_Manager';
                $_SESSION['user_type'] = 'school_manager';
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['school_id'] = (int)$user['school_id'];
                $_SESSION['school_code'] = $user['school_code'];
                $_SESSION['school_name'] = $user['school_name'];
                $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);
                break;

            case 'Principal':
                $_SESSION['principal_id'] = (int)$user['id'];
                $_SESSION['staff_id'] = (int)$user['id']; // Legacy alias
                $_SESSION['staff_name'] = $user['name'];
                $_SESSION['staff_role'] = 'Principal';
                $_SESSION['user_type'] = 'principal';
                $_SESSION['school_id'] = (int)$user['school_id'];
                $_SESSION['school_code'] = $user['school_code'];
                $_SESSION['school_name'] = $user['school_name'];
                $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);
                break;

            case 'Teacher':
                $_SESSION['teacher_id'] = (int)$user['id'];
                $_SESSION['staff_id'] = (int)$user['id']; // Legacy alias
                $_SESSION['staff_name'] = $user['name'];
                $_SESSION['staff_role'] = 'Teacher';
                $_SESSION['user_type'] = 'teacher';
                $_SESSION['school_id'] = (int)$user['school_id'];
                $_SESSION['school_code'] = $user['school_code'];
                $_SESSION['school_name'] = $user['school_name'];
                $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);
                break;

            case 'Accountant':
                $_SESSION['accountant_id'] = (int)$user['id'];
                $_SESSION['staff_id'] = (int)$user['id']; // Legacy alias
                $_SESSION['staff_name'] = $user['name'];
                $_SESSION['staff_role'] = 'Accountant';
                $_SESSION['user_type'] = 'accountant';
                $_SESSION['school_id'] = (int)$user['school_id'];
                $_SESSION['school_code'] = $user['school_code'];
                $_SESSION['school_name'] = $user['school_name'];
                $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);
                break;

            case 'Student':
                $_SESSION['student_id'] = (int)$user['id'];
                $_SESSION['student_code'] = $user['student_code'];
                $_SESSION['student_name'] = $user['name'];
                $_SESSION['student_role'] = 'Student';
                $_SESSION['school_id'] = (int)$user['school_id'];
                $_SESSION['school_code'] = $user['school_code'];
                $_SESSION['student_class_id'] = (int)($user['class_id'] ?? 0);
                $_SESSION['student_class_name'] = $user['class_name'] ?? 'Class';
                $_SESSION['student_photo'] = $user['photo'] ?? ($user['photo_path'] ?? '');
                $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);
                break;
        }

        if (!empty($_SESSION['must_change_password'])) {
            $_SESSION['onboarding_role'] = $role;
            if (!empty($user['password_changed_at'])) {
                $_SESSION['onboarding_step'] = 'verify_profile';
            } else {
                $_SESSION['onboarding_step'] = 'password_setup';
            }
        } else {
            unset($_SESSION['onboarding_step']);
            unset($_SESSION['onboarding_role']);
        }
    }

    /**
     * Updates the user's password in their role-specific table.
     */
    function sanskaar_v2_change_password(PDO $pdo, string $role, int $userId, ?int $schoolId, string $newPassword): bool {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        switch ($role) {
            case 'Platform_Admin':
                $stmt = $pdo->prepare("UPDATE admin SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?");
                $result = $stmt->execute([$hash, $userId]);
                if ($result) $_SESSION['must_change_password'] = 0;
                return $result;

            case 'School_Manager':
                $stmt = $pdo->prepare("UPDATE managers SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['must_change_password'] = 0;
                return $result;

            case 'Principal':
                $stmt = $pdo->prepare("UPDATE principals SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['must_change_password'] = 0;
                return $result;

            case 'Teacher':
                $stmt = $pdo->prepare("UPDATE teachers SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['must_change_password'] = 0;
                return $result;

            case 'Accountant':
                $stmt = $pdo->prepare("UPDATE accountants SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ?, must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['must_change_password'] = 0;
                return $result;

            case 'Student':
                $stmt = $pdo->prepare("UPDATE students SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                if ($result) $_SESSION['must_change_password'] = 0;
                return $result;

            default:
                return false;
        }
    }

    /**
     * Updates password hash and records password_changed_at during the Onboarding Step,
     * maintaining must_change_password = 1 until profile verification is completed.
     */
    function sanskaar_v2_step_password_update(PDO $pdo, string $role, int $userId, ?int $schoolId, string $newPassword): bool {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        switch ($role) {
            case 'Platform_Admin':
                $stmt = $pdo->prepare("UPDATE admin SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?");
                $result = $stmt->execute([$hash, $userId]);
                if ($result) $_SESSION['onboarding_step'] = 'verify_profile';
                return $result;

            case 'School_Manager':
                $stmt = $pdo->prepare("UPDATE managers SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ? WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['onboarding_step'] = 'verify_profile';
                return $result;

            case 'Principal':
                $stmt = $pdo->prepare("UPDATE principals SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ? WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['onboarding_step'] = 'verify_profile';
                return $result;

            case 'Teacher':
                $stmt = $pdo->prepare("UPDATE teachers SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ? WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['onboarding_step'] = 'verify_profile';
                return $result;

            case 'Accountant':
                $stmt = $pdo->prepare("UPDATE accountants SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET password_hash = ? WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$hash, $userId, $schoolId]);
                } catch (\Throwable $t) {}
                if ($result) $_SESSION['onboarding_step'] = 'verify_profile';
                return $result;

            case 'Student':
                $stmt = $pdo->prepare("UPDATE students SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$hash, $userId, $schoolId]);
                if ($result) $_SESSION['onboarding_step'] = 'verify_profile';
                return $result;

            default:
                return false;
        }
    }

    /**
     * Finalizes onboarding by clearing must_change_password and clearing onboarding session state.
     */
    function sanskaar_v2_complete_onboarding(PDO $pdo, string $role, int $userId, ?int $schoolId): bool {
        switch ($role) {
            case 'Platform_Admin':
                $stmt = $pdo->prepare("UPDATE admin SET must_change_password = 0, updated_at = NOW() WHERE id = ?");
                $result = $stmt->execute([$userId]);
                break;

            case 'School_Manager':
                $stmt = $pdo->prepare("UPDATE managers SET must_change_password = 0, updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$userId, $schoolId]);
                } catch (\Throwable $t) {}
                break;

            case 'Principal':
                $stmt = $pdo->prepare("UPDATE principals SET must_change_password = 0, updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$userId, $schoolId]);
                } catch (\Throwable $t) {}
                break;

            case 'Teacher':
                $stmt = $pdo->prepare("UPDATE teachers SET must_change_password = 0, updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$userId, $schoolId]);
                } catch (\Throwable $t) {}
                break;

            case 'Accountant':
                $stmt = $pdo->prepare("UPDATE accountants SET must_change_password = 0, updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$userId, $schoolId]);
                try {
                    $stmtLegacy = $pdo->prepare("UPDATE staff_members SET must_change_password = 0 WHERE id = ? AND school_id = ?");
                    $stmtLegacy->execute([$userId, $schoolId]);
                } catch (\Throwable $t) {}
                break;

            case 'Student':
                $stmt = $pdo->prepare("UPDATE students SET must_change_password = 0, updated_at = NOW() WHERE id = ? AND school_id = ?");
                $result = $stmt->execute([$userId, $schoolId]);
                break;

            default:
                $result = false;
        }

        if ($result) {
            $_SESSION['must_change_password'] = 0;
            unset($_SESSION['onboarding_step']);
            session_regenerate_id(true);
        }

        return $result;
    }

    /**
     * Updates last_login_at timestamp on the appropriate table.
     */
    function sanskaar_v2_touch_login(PDO $pdo, string $role, int $userId): void {
        try {
            $table = match($role) {
                'Platform_Admin' => 'admin',
                'School_Manager' => 'managers',
                'Principal'      => 'principals',
                'Teacher'        => 'teachers',
                'Accountant'     => 'accountants',
                'Student'        => 'students',
                default          => null
            };
            if ($table) {
                $stmt = $pdo->prepare("UPDATE `$table` SET last_login_at = NOW() WHERE id = ?");
                $stmt->execute([$userId]);
            }
        } catch (\Throwable $t) {
            // Non-critical, ignore
        }
    }
}
