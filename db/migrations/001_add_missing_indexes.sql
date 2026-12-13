USE ChuyZ_FindIt;

-- Add missing indexes to items table
ALTER TABLE items
    ADD INDEX IF NOT EXISTS idx_items_status (status),
    ADD INDEX IF NOT EXISTS idx_items_report_type (report_type);


-- Add missing index to claims table
ALTER TABLE claims
    ADD INDEX IF NOT EXISTS idx_claims_status (claim_status);