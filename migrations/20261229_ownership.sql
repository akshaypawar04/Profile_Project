-- MariaDB 10.4+. Apply after 20261228_access.sql. Does not rewrite any booking.
-- Legacy customer IDs may refer to missing registrations. A normal foreign key
-- over booking.customer_id would require inventing or changing that history.
ALTER TABLE registration ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 1;
DELIMITER //
CREATE TRIGGER IF NOT EXISTS ce_booking_owner_insert BEFORE INSERT ON booking
FOR EACH ROW
BEGIN
    DECLARE owner_id INT DEFAULT NULL;
    SELECT id INTO owner_id FROM registration WHERE id=NEW.customer_id AND active=1 LOCK IN SHARE MODE;
    IF owner_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='An active customer is required for new bookings';
    END IF;
END//
CREATE TRIGGER IF NOT EXISTS ce_booking_owner_update BEFORE UPDATE ON booking
FOR EACH ROW
BEGIN
    IF NOT (NEW.customer_id <=> OLD.customer_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking ownership cannot be reassigned';
    END IF;
END//
CREATE TRIGGER IF NOT EXISTS ce_registration_preserve_id BEFORE UPDATE ON registration
FOR EACH ROW
BEGIN
    IF NEW.id <> OLD.id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Customer identifiers are permanent';
    END IF;
END//
CREATE TRIGGER IF NOT EXISTS ce_registration_history BEFORE DELETE ON registration
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM booking WHERE customer_id=OLD.id LOCK IN SHARE MODE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Deactivate customers with booking history';
    END IF;
END//
CREATE TRIGGER IF NOT EXISTS ce_registration_no_reuse AFTER INSERT ON registration
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM booking WHERE customer_id=NEW.id LOCK IN SHARE MODE)
       OR EXISTS (SELECT 1 FROM catalogue_favourites WHERE customer_id=NEW.id LOCK IN SHARE MODE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Customer identifier belongs to historical records';
    END IF;
END//
DELIMITER ;

