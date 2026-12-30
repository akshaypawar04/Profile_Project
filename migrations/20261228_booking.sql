-- MariaDB 10.4+ | run after catalogue, service totals and payment migrations.
-- Refuse invalid date coercions. Verify legacy rows before applying.
SET @ce_previous_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4;
ALTER TABLE booking
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  MODIFY nm VARCHAR(210) CHARACTER SET utf8mb4 NOT NULL,
  MODIFY email VARCHAR(254) CHARACTER SET utf8mb4 NOT NULL,
  MODIFY thm_nm VARCHAR(300) CHARACTER SET utf8mb4 NOT NULL,
  MODIFY event_type VARCHAR(80) CHARACTER SET utf8mb4 NULL,
  MODIFY date DATE NOT NULL,
  ADD COLUMN IF NOT EXISTS venue VARCHAR(180) CHARACTER SET utf8mb4 NULL,
  ADD COLUMN IF NOT EXISTS location VARCHAR(240) CHARACTER SET utf8mb4 NULL,
  ADD COLUMN IF NOT EXISTS guest_count INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS requirements TEXT CHARACTER SET utf8mb4 NULL,
  ADD COLUMN IF NOT EXISTS package_source ENUM('legacy','catalogue') NULL,
  MODIFY active_key VARCHAR(136) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
    GENERATED ALWAYS AS (
      CASE WHEN status IN ('Pending','Confirmed','Completed') THEN CONCAT(
        CASE WHEN package_source='catalogue' THEN 'C' ELSE CONCAT('L',COALESCE(event_type,'')) END,
        '|', COALESCE(package_id,0), '|', COALESCE(date,'')
      ) ELSE NULL END
    ) PERSISTENT,
  ADD INDEX IF NOT EXISTS idx_booking_package_date (package_id,date,package_source,status),
  ADD INDEX IF NOT EXISTS idx_booking_date_status (date,status);

ALTER TABLE booking_catalogue_addons
  ADD UNIQUE KEY IF NOT EXISTS uq_booking_service (booking_id,item_id);

-- These are editable demo offerings, using existing categories and licensed project photos.
-- A repeat application preserves changes and deactivations made in the catalogue editor.
START TRANSACTION;
INSERT INTO catalogue_items
 (unique_code,category_id,name,slug,short_description,detailed_description,included_services,excluded_services,
  starting_price,pricing_unit,suitable_event,guest_capacity,image,image_alt,featured,demo_catalogue)
SELECT code_new, cc.id, title, slug_new, summary, details, inclusions, exclusions, price, 'per event',
       'All event types', NULL, photo, photo_alt, 1, 1
FROM catalogue_categories cc CROSS JOIN (
 SELECT 'CE-ADDITIONAL-16' code_new, 'Venue Booking' title, 'venue-booking' slug_new,
        'Find an event space and organise your venue booking.' summary,
        'We shortlist venues for your group size, arrange a site visit and coordinate the reservation. Venue hire is quoted separately.' details,
        'Venue shortlist, Site visit, Booking coordination' inclusions, 'Venue rent and security deposit' exclusions, 8500 price,
        'banquet.webp' photo, 'Tables set for an evening reception' photo_alt
 UNION ALL
 SELECT 'CE-ADDITIONAL-17','Makeup Artist','makeup-artist',
        'A personal makeup session for your celebration.',
        'Plan a look with a professional artist, then enjoy an on-site makeup session and finishing touches for one guest.',
        'Look consultation, On-site makeup, Final touch-up','Hair styling and travel outside the city',6500,
        'ceremony.webp','Couple in traditional wedding attire'
 UNION ALL
 SELECT 'CE-ADDITIONAL-18','Event Coordination','event-coordination',
        'On-site coordination from vendor arrival to the last departure.',
        'A dedicated coordinator confirms vendor arrival times, prepares a running order and manages the event programme for up to eight hours.',
        'Planning call, Running order, On-site coordinator','Vendor charges and additional hours',12000,
        'aisle.webp','Decorated aisle ready for a wedding'
) services
WHERE cc.code='ADDITIONAL'
ON DUPLICATE KEY UPDATE id=catalogue_items.id;

INSERT INTO catalogue_items
 (unique_code,category_id,name,slug,short_description,detailed_description,included_services,excluded_services,
  starting_price,pricing_unit,suitable_event,guest_capacity,image,image_alt,featured,demo_catalogue)
SELECT 'CE-OTHER-26',id,'Custom Event','custom-event','Plan an original occasion around your own brief.',
       'Bring your idea, venue and dates. We design a running order, coordinate suppliers and prepare the space around your priorities.',
       'Planning consultation, Schedule, Styling plan','Venue hire, catering and additional services',
       25000,'starting package','Custom events',500,'evening.webp','Evening reception beneath string lights',1,1
FROM catalogue_categories WHERE code='OTHER'
ON DUPLICATE KEY UPDATE id=catalogue_items.id;

INSERT INTO catalogue_packages (item_id,tier,name,description,inclusions,decoration_options,price)
SELECT ci.id, tier_new, title, summary, inclusions_new, styling, price_new FROM catalogue_items ci CROSS JOIN (
 SELECT 'BASIC' tier_new, 'Essentials' title, 'A personal plan for a simple gathering.' summary,
        'Planning call, running order and setup guidance' inclusions_new,'Coordinated table accents' styling, 25000 price_new
 UNION ALL SELECT 'STANDARD','Signature','A hosted occasion with a styled arrival.','Supplier coordination, welcome desk and lighting','Entrance installation and table accents',37500
 UNION ALL SELECT 'PREMIUM','Grand','A custom setting with an on-site team.','Event coordinator, stage layout and lighting','Styled stage and fresh flowers',56250
 UNION ALL SELECT 'LUXURY','Bespoke','Full production for an individual celebration.','Site visit, two coordinators, stage and lighting','Custom installations and floral canopy',87500
) tiers
WHERE ci.unique_code='CE-OTHER-26' AND ci.slug='custom-event'
ON DUPLICATE KEY UPDATE id=catalogue_packages.id;
COMMIT;
SET SESSION sql_mode = @ce_previous_mode;
