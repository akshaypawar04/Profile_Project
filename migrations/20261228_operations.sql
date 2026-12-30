-- Preserve existing staff, catalogue and event records. See rollback notes before use.
CREATE TABLE IF NOT EXISTS ce_settings (
    id TINYINT NOT NULL PRIMARY KEY CHECK(id=1),
    contact_email VARCHAR(190) NOT NULL DEFAULT '',
    contact_phone VARCHAR(30) NOT NULL DEFAULT '',
    office_hours VARCHAR(100) NOT NULL DEFAULT '',
    office_address VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO ce_settings (id) VALUES (1);

CREATE TABLE IF NOT EXISTS ce_booking_log (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    status VARCHAR(24) NOT NULL,
    payment_status VARCHAR(24) NOT NULL,
    updated_by_admin_id INT NULL,
    notes VARCHAR(500) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX ce_log_booking (booking_id, created_at),
    FOREIGN KEY (booking_id) REFERENCES booking(id),
    FOREIGN KEY (updated_by_admin_id) REFERENCES admin(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The older vendor_assignments table is tied to bookings (plural). Keep that history intact.
CREATE TABLE IF NOT EXISTS ce_vendor_services (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(500) NOT NULL,
    price DECIMAL(12,2) NOT NULL CHECK(price >= 0),
    active BOOLEAN NOT NULL DEFAULT 1,
    UNIQUE KEY vendor_service (vendor_id, name),
    FOREIGN KEY (vendor_id) REFERENCES vendors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ce_vendor_jobs (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    vendor_id INT NOT NULL,
    service_name VARCHAR(120) NOT NULL,
    event_date DATE NOT NULL,
    status ENUM('Pending','Accepted','Rejected','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    agreed_cost DECIMAL(12,2) NOT NULL CHECK(agreed_cost >= 0),
    payout_reference VARCHAR(100) NULL,
    paid_at DATETIME NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    active_date DATE GENERATED ALWAYS AS (CASE WHEN status IN ('Rejected','Cancelled') THEN NULL ELSE event_date END) PERSISTENT,
    UNIQUE KEY vendor_schedule (vendor_id, active_date),
    UNIQUE KEY payout_ref (payout_reference),
    INDEX vendor_booking (booking_id, status),
    FOREIGN KEY (booking_id) REFERENCES booking(id),
    FOREIGN KEY (vendor_id) REFERENCES vendors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE feedback ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL;
ALTER TABLE wedding ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL;
ALTER TABLE otherevent ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL;
ALTER TABLE birthday ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL;
ALTER TABLE anniversary ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL;
ALTER TABLE vendors
 ADD COLUMN IF NOT EXISTS listed BOOLEAN NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS featured BOOLEAN NOT NULL DEFAULT 0,
 ADD UNIQUE INDEX IF NOT EXISTS ce_vendor_account(user_id);
ALTER TABLE wedding CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE otherevent CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE birthday CONVERT TO CHARACTER SET utf8mb4, MODIFY nm VARCHAR(200) NOT NULL;
ALTER TABLE anniversary CONVERT TO CHARACTER SET utf8mb4, MODIFY nm VARCHAR(200) NOT NULL;
