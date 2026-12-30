-- Backward-compatible rollback after restoring the previous PHP code.
-- Preserve all widened text and nullable fields, including authenticated reviews,
-- pending cancellation requests and read timestamps. Older PHP ignores them.
-- Leave uq_feedback_booking in place to preserve review integrity.
ALTER TABLE feedback DROP FOREIGN KEY IF EXISTS fk_ce_feedback_booking;
ALTER TABLE booking DROP INDEX IF EXISTS idx_ce_customer_dates;