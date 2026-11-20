-- Migration 06: Phase 4 RBAC Financial Permissions, Separation of Duties & Mirror Integrity
-- Applied: 2026-11-20

-- 1. Financial Vouchers: Default status to Pending, add approval date and rejection reason
ALTER TABLE accounting_vouchers
  MODIFY COLUMN status ENUM('Approved','Pending','Rejected') NOT NULL DEFAULT 'Pending',
  ADD COLUMN approval_date DATETIME NULL AFTER status,
  ADD COLUMN rejection_reason VARCHAR(255) NULL AFTER approval_date;

-- 2. Staff Salaries / Payroll: Add lifecycle states (Submitted, Approved, Rejected) and audit trails
ALTER TABLE staff_salaries
  MODIFY COLUMN status ENUM('Pending','Submitted','Approved','Paid','Rejected','Processing') NOT NULL DEFAULT 'Pending',
  ADD COLUMN approved_by VARCHAR(150) NULL AFTER status,
  ADD COLUMN approval_date DATETIME NULL AFTER approved_by,
  ADD COLUMN rejection_reason VARCHAR(255) NULL AFTER approval_date;

-- 3. Employee Mirror Integrity: Enforce unique constraint on (school_id, staff_code)
ALTER TABLE staff_members
  ADD UNIQUE KEY uq_staff_members_school_code (school_id, staff_code);
