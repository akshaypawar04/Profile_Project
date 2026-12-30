-- Removes only the ownership guards added on 29 December. No records are changed.
-- Keep the additive session_version column so old sessions cannot be resurrected.
DROP TRIGGER IF EXISTS ce_registration_no_reuse;
DROP TRIGGER IF EXISTS ce_registration_history;
DROP TRIGGER IF EXISTS ce_registration_preserve_id;
DROP TRIGGER IF EXISTS ce_booking_owner_update;
DROP TRIGGER IF EXISTS ce_booking_owner_insert;
