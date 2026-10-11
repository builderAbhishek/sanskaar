-- Migration to add extra contact and address fields to schools table for UI consistency

ALTER TABLE schools
ADD COLUMN address VARCHAR(255) DEFAULT NULL AFTER city,
ADD COLUMN email VARCHAR(255) DEFAULT NULL AFTER phone,
ADD COLUMN finance_contact VARCHAR(255) DEFAULT NULL AFTER email,
ADD COLUMN finance_phone VARCHAR(50) DEFAULT NULL AFTER finance_contact,
ADD COLUMN finance_email VARCHAR(255) DEFAULT NULL AFTER finance_phone,
ADD COLUMN it_contact VARCHAR(255) DEFAULT NULL AFTER finance_email,
ADD COLUMN it_phone VARCHAR(50) DEFAULT NULL AFTER it_contact,
ADD COLUMN it_email VARCHAR(255) DEFAULT NULL AFTER it_phone;
