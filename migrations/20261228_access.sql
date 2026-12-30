-- Use with MariaDB 10.4+, on a verified backup first.
ALTER TABLE registration
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  MODIFY nm VARCHAR(60) NOT NULL, MODIFY surnm VARCHAR(60) NOT NULL,
  MODIFY email VARCHAR(190) NOT NULL, MODIFY adrs VARCHAR(255) NOT NULL,
  ADD COLUMN IF NOT EXISTS active BOOLEAN NOT NULL DEFAULT 1;
-- Preserve unclaimed history. Never allocate a new identity with a historical reference.
SET @next_customer = (SELECT GREATEST(
 COALESCE((SELECT MAX(id) FROM registration),0),
 COALESCE((SELECT MAX(customer_id) FROM booking),0),
 COALESCE((SELECT MAX(customer_id) FROM catalogue_favourites),0),
 COALESCE((SELECT AUTO_INCREMENT - 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='registration'),0)) + 1);
SET @advance_customer = CONCAT('ALTER TABLE registration AUTO_INCREMENT=',@next_customer);
PREPARE advance_customer FROM @advance_customer;
EXECUTE advance_customer;
DEALLOCATE PREPARE advance_customer;

CREATE TABLE IF NOT EXISTS ce_rate_limits (
  bucket BINARY(32) PRIMARY KEY,
  started_at DATETIME NOT NULL,
  attempts INT UNSIGNED NOT NULL,
  INDEX ce_rate_age(started_at)
) ENGINE=InnoDB;
