-- Use only on an isolated recovery copy with the pre-upgrade code.
-- Preserve new data for reconciliation, including all consent/archival fields and widened columns.
-- Rollback does not delete operational records or reinstate archived listings.
RENAME TABLE ce_vendor_jobs TO rollback_ce_vendor_jobs,
             ce_vendor_services TO rollback_ce_vendor_services,
             ce_booking_log TO rollback_ce_booking_log,
             ce_settings TO rollback_ce_settings;
-- To reverse this rename before reapplying, swap the names on both sides.
-- For exact original schema and data, restore the pre-upgrade backup in a separate database.
