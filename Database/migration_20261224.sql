ALTER TABLE registration MODIFY pswd VARCHAR(255) NOT NULL;
ALTER TABLE login MODIFY pswd VARCHAR(255) NOT NULL;
ALTER TABLE admin MODIFY pswd VARCHAR(255) NOT NULL;

ALTER TABLE registration
  ADD UNIQUE INDEX uq_registration_email (email),
  ADD UNIQUE INDEX uq_registration_username (unm);

ALTER TABLE login
  ADD UNIQUE INDEX uq_login_username (unm);

ALTER TABLE booking
  ADD COLUMN customer_id INT NULL AFTER id,
  ADD COLUMN event_type VARCHAR(30) NULL AFTER thm_nm,
  ADD COLUMN package_id INT NULL AFTER event_type,
  ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Pending' AFTER date,
  ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'Pay Later' AFTER status,
  ADD COLUMN source_token VARCHAR(64) NULL AFTER payment_status,
  ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER source_token,
  ADD UNIQUE INDEX uq_booking_source_token (source_token),
  ADD INDEX idx_booking_customer (customer_id),
  ADD INDEX idx_booking_availability (event_type, package_id, date, status);

ALTER TABLE registration MODIFY mo VARCHAR(20) NOT NULL;
ALTER TABLE booking MODIFY mo VARCHAR(20) NOT NULL;

ALTER TABLE booking
  ADD COLUMN active_key VARCHAR(80)
  GENERATED ALWAYS AS (
    CASE WHEN status IN ('Pending','Confirmed','Completed')
      THEN CONCAT(COALESCE(event_type,''),'|',COALESCE(package_id,0),'|',COALESCE(date,''))
      ELSE NULL
    END
  ) PERSISTENT;

ALTER TABLE booking ADD UNIQUE INDEX uq_booking_active_reservation (active_key);
