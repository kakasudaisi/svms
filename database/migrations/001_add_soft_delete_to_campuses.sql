-- Migration: Add soft delete functionality to Campuses table
-- Created: 2024-12-19
-- Description: Adds soft delete fields and additional campus information to the Campuses table

-- Add new columns to Campuses table
ALTER TABLE Campuses 
ADD COLUMN description TEXT COMMENT 'Detailed description of the campus',
ADD COLUMN contact_email VARCHAR(150) COMMENT 'Primary contact email for the campus',
ADD COLUMN contact_phone VARCHAR(20) COMMENT 'Primary contact phone for the campus',
ADD COLUMN address TEXT COMMENT 'Full physical address of the campus',
ADD COLUMN established_date DATE COMMENT 'Date when the campus was established',
ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Whether the campus is currently active',
ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When the campus record was created',
ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'When the campus record was last updated',
ADD COLUMN deleted_at TIMESTAMP NULL COMMENT 'Soft delete timestamp - NULL means not deleted',
ADD COLUMN deleted_by VARCHAR(50) COMMENT 'User ID who performed the soft delete',
ADD COLUMN created_by VARCHAR(50) COMMENT 'User ID who created the campus',
ADD COLUMN updated_by VARCHAR(50) COMMENT 'User ID who last updated the campus';

-- Update existing records with default values
UPDATE Campuses SET 
    created_by = 'ADMIN001',
    updated_by = 'ADMIN001',
    is_active = TRUE
WHERE created_by IS NULL;

-- Add indexes for better performance
CREATE INDEX idx_campuses_deleted_at ON Campuses(deleted_at);
CREATE INDEX idx_campuses_is_active ON Campuses(is_active);
CREATE INDEX idx_campuses_created_at ON Campuses(created_at);
