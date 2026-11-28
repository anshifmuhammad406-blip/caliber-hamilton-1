-- Run this once against the existing db1.contact table.
ALTER TABLE db1.contact
    ADD COLUMN last_login_at DATETIME NULL;
