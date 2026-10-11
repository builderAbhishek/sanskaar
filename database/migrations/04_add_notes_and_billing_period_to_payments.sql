-- Migration 04: Add billing_period and notes to payments table
ALTER TABLE payments 
ADD COLUMN billing_period VARCHAR(50) DEFAULT NULL AFTER status,
ADD COLUMN notes TEXT DEFAULT NULL AFTER invoice_url;
