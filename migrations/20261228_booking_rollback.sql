-- Compatibility rollback. Keep booking details and widened fields to prevent data loss.
-- Restore the previous source version after this script. Restore a pre-upgrade backup in
-- a separate schema if a byte-for-byte structural rollback is required.
START TRANSACTION;
UPDATE catalogue_items SET active=0 WHERE demo_catalogue=1 AND
  (unique_code, slug) IN (('CE-OTHER-26','custom-event'), ('CE-ADDITIONAL-16','venue-booking'),
                          ('CE-ADDITIONAL-17','makeup-artist'), ('CE-ADDITIONAL-18','event-coordination'));
COMMIT;
-- Before restoring old code, check for duplicate event type, package and date combinations.
-- Distinct legacy and catalogue packages can have the same numeric ID. The old code
-- treats these as a conflict. The following ALTER will safely fail if duplicates exist.
ALTER TABLE booking
  MODIFY active_key VARCHAR(136) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
    GENERATED ALWAYS AS (
      CASE WHEN status IN ('Pending','Confirmed','Completed') THEN
      CONCAT(COALESCE(event_type,''),'|',COALESCE(package_id,0),'|',COALESCE(date,'')) ELSE NULL END
    ) PERSISTENT,
  DROP INDEX IF EXISTS idx_booking_package_date,
  DROP INDEX IF EXISTS idx_booking_date_status;
ALTER TABLE booking_catalogue_addons DROP INDEX IF EXISTS uq_booking_service;
