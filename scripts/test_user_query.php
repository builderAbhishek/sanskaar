<?php
require 'config/database.php';

$sql = "
    SELECT 
        'admin' AS source_table,
        a.id,
        a.name,
        a.email AS login_identifier,
        a.role,
        'Sanskaar ERP Platform' AS organization,
        0 AS school_id,
        '' AS school_code,
        '' AS phone,
        a.status,
        a.must_change_password,
        a.created_at
    FROM admin a
    UNION ALL
    SELECT 
        'staff' AS source_table,
        sm.id,
        sm.name,
        sm.email AS login_identifier,
        sm.role,
        COALESCE(s.name, 'Unassigned School') AS organization,
        sm.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(sm.phone, '') AS phone,
        sm.status,
        sm.must_change_password,
        sm.created_at
    FROM staff_members sm
    LEFT JOIN schools s ON s.id = sm.school_id
    UNION ALL
    SELECT 
        'student' AS source_table,
        st.id,
        st.name,
        COALESCE(st.email, st.student_code) AS login_identifier,
        'Student' AS role,
        COALESCE(s.name, 'Unassigned School') AS organization,
        st.school_id,
        COALESCE(s.school_code, '') AS school_code,
        COALESCE(st.parent_phone, '') AS phone,
        st.status,
        st.must_change_password,
        st.created_at
    FROM students st
    LEFT JOIN schools s ON s.id = st.school_id
    ORDER BY created_at DESC
";

$st = $pdo->query($sql);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($rows) . " users in directory:\n";
foreach ($rows as $r) {
    echo " - [{$r['source_table']}] {$r['name']} ({$r['login_identifier']}) | Role: {$r['role']} | Org: {$r['organization']} | Status: {$r['status']}\n";
}
