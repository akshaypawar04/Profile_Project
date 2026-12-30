-- Run once on the selected Classic Events schema, after backing it up.
-- Widen feedback for UTF-8 names and current registration fields.
ALTER TABLE feedback
    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    MODIFY unm VARCHAR(130) NOT NULL,
    MODIFY email VARCHAR(190) NOT NULL,
    ADD COLUMN IF NOT EXISTS booking_id INT NULL,
    ADD COLUMN IF NOT EXISTS rating TINYINT UNSIGNED NULL CHECK (rating BETWEEN 1 AND 5),
    ADD UNIQUE INDEX IF NOT EXISTS uq_feedback_booking (booking_id),
    ADD CONSTRAINT fk_ce_feedback_booking FOREIGN KEY IF NOT EXISTS (booking_id) REFERENCES booking(id) ON DELETE RESTRICT;

ALTER TABLE booking
    ADD COLUMN IF NOT EXISTS cancel_requested_at DATETIME NULL,
    ADD INDEX IF NOT EXISTS idx_ce_customer_dates (customer_id, date, status);

ALTER TABLE registration ADD COLUMN IF NOT EXISTS notifications_read_at DATETIME NULL;