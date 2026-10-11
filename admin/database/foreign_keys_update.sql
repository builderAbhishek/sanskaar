-- Update Script for Foreign Keys (Final Step)

-- Fix invalid admin IDs in support_tickets before applying the constraint
UPDATE support_tickets 
SET assigned_to = NULL 
WHERE assigned_to NOT IN (SELECT id FROM admin);

-- Add the final constraint (the other two were already added successfully)
ALTER TABLE support_tickets 
  ADD CONSTRAINT fk_support_tickets_admin FOREIGN KEY (assigned_to) REFERENCES admin(id) ON DELETE SET NULL;

