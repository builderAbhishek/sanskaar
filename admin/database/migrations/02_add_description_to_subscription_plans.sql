-- Add description column to subscription_plans
ALTER TABLE subscription_plans
ADD COLUMN description VARCHAR(255) DEFAULT NULL AFTER price_npr;

-- Migrate demo features and descriptions based on HTML mockups
UPDATE subscription_plans 
SET 
  description = 'Core ERP operations with basic fee management and student data.',
  features = 'Student Admissions & Bio Data\nDaily Roll Call Attendance\nOffline Fee Receipts (NPR)\nBasic Terminal Report Cards'
WHERE name = 'Basic';

UPDATE subscription_plans 
SET 
  description = 'Comprehensive operations with online fees, NEB grading, and automated parent SMS.',
  features = 'Everything in Basic Plan\neSewa & Khalti Online Fee Gateway\nNEB-Compliant SEE Grade Sheets & GPA\n10,000 Bulk Nepal SMS Credits / month\nMobile Student & Parent Web App'
WHERE name = 'Professional';

UPDATE subscription_plans 
SET 
  description = 'Full AI features, biometric device sync, multi-branch support, and 24/7 dedicated engineer.',
  features = 'Everything in Professional Plan\nAI Question Paper & Worksheet Studio\nBiometric Hardware Live Sync API\nConnectIPS Direct Interbank Clearing\nUnlimited SMS & WhatsApp Notifications\nCustom Domain & Dedicated Database'
WHERE name = 'Enterprise';
