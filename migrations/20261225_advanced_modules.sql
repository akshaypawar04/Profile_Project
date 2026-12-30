-- Classic Events advanced modules migration
-- Apply only to an isolated QA database first.

CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin','vendor') NOT NULL DEFAULT 'customer',
    active BOOLEAN NOT NULL DEFAULT 1,
    session_version INT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users
    MODIFY role ENUM('customer','admin','vendor') NOT NULL DEFAULT 'customer';

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX reset_lookup (user_id, expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(40) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    package_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    event_title VARCHAR(120) NOT NULL,
    package_name VARCHAR(100) NOT NULL,
    resource VARCHAR(80) NOT NULL,
    event_date DATE NOT NULL,
    event_time TIME NOT NULL,
    venue VARCHAR(255) NOT NULL,
    guests INT NOT NULL,
    requirements TEXT NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    status ENUM('Pending','Approved','Rejected','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
    payment_method VARCHAR(40) NOT NULL DEFAULT 'Pay later',
    payment_status VARCHAR(40) NOT NULL DEFAULT 'Unpaid',
    request_key CHAR(64) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    provider VARCHAR(40) NOT NULL DEFAULT 'Razorpay',
    provider_order_id VARCHAR(190) NULL,
    provider_payment_id VARCHAR(190) NULL,
    amount DECIMAL(14,2) NOT NULL CHECK (amount >= 0),
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    status ENUM('Pending','Authorized','Paid','Failed','Refunded','Partially_Refunded') NOT NULL DEFAULT 'Pending',
    method VARCHAR(40) NULL,
    transaction_reference VARCHAR(190) NULL,
    captured_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY provider_payment (provider_payment_id),
    UNIQUE KEY booking_provider_order (booking_id, provider_order_id),
    INDEX payment_status (status, created_at),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    kind ENUM('Order','Authorization','Capture','Failure','Refund','Manual') NOT NULL,
    provider_event_id VARCHAR(190) NULL,
    amount DECIMAL(14,2) NOT NULL CHECK (amount >= 0),
    status VARCHAR(40) NOT NULL,
    raw_payload JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY provider_event (provider_event_id),
    INDEX payment_history (payment_id, created_at),
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_webhook_events (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    provider VARCHAR(40) NOT NULL DEFAULT 'Razorpay',
    event_id VARCHAR(190) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    payload_hash CHAR(64) NOT NULL,
    processed_at DATETIME NULL,
    processing_error TEXT NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY webhook_event (provider, event_id),
    INDEX webhook_pending (processed_at, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refunds (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    provider_refund_id VARCHAR(190) NULL,
    amount DECIMAL(14,2) NOT NULL CHECK (amount >= 0),
    reason VARCHAR(255) NOT NULL,
    status ENUM('Pending','Processed','Failed') NOT NULL DEFAULT 'Pending',
    authorized_by INT NULL,
    processed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY provider_refund (provider_refund_id),
    FOREIGN KEY (payment_id) REFERENCES payments(id),
    FOREIGN KEY (authorized_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_preferences (
    user_id INT NOT NULL PRIMARY KEY,
    whatsapp_opt_in BOOLEAN NOT NULL DEFAULT 0,
    sms_opt_in BOOLEAN NOT NULL DEFAULT 0,
    email_opt_in BOOLEAN NOT NULL DEFAULT 1,
    booking_updates BOOLEAN NOT NULL DEFAULT 1,
    payment_updates BOOLEAN NOT NULL DEFAULT 1,
    event_reminders BOOLEAN NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    channel ENUM('email','whatsapp','sms') NOT NULL,
    template_name VARCHAR(80) NOT NULL,
    recipient VARCHAR(190) NOT NULL,
    subject VARCHAR(190) NULL,
    body TEXT NOT NULL,
    provider VARCHAR(40) NOT NULL DEFAULT 'mock',
    provider_message_id VARCHAR(190) NULL,
    status ENUM('Pending','Sent','Delivered','Failed','Cancelled') NOT NULL DEFAULT 'Pending',
    attempts INT NOT NULL DEFAULT 0,
    next_attempt_at DATETIME NULL,
    sent_at DATETIME NULL,
    error_message TEXT NULL,
    idempotency_key CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY notification_idempotency (idempotency_key),
    INDEX notification_queue (channel,status,next_attempt_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catering_packages (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    menu_type ENUM('Vegetarian','Non-Veg','Mixed') NOT NULL,
    description TEXT NOT NULL,
    price_per_plate DECIMAL(10,2) NOT NULL CHECK (price_per_plate >= 0),
    min_guests INT NOT NULL DEFAULT 1 CHECK (min_guests > 0),
    max_guests INT NULL,
    image VARCHAR(255) NOT NULL DEFAULT 'light.jpg',
    active BOOLEAN NOT NULL DEFAULT 1,
    UNIQUE KEY catering_name (name),
    INDEX catering_available (active, menu_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catering_menu_items (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    package_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    dietary_type ENUM('Vegetarian','Non-Veg','Vegan','Other') NOT NULL DEFAULT 'Vegetarian',
    description TEXT NOT NULL,
    active BOOLEAN NOT NULL DEFAULT 1,
    INDEX menu_package (package_id, active),
    FOREIGN KEY (package_id) REFERENCES catering_packages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photography_packages (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    package_type ENUM('Traditional','Candid','Videography','Pre-Wedding','Album','Combined') NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL CHECK (price >= 0),
    coverage_hours INT NOT NULL DEFAULT 1 CHECK (coverage_hours > 0),
    image VARCHAR(255) NOT NULL DEFAULT 'light.jpg',
    active BOOLEAN NOT NULL DEFAULT 1,
    UNIQUE KEY photography_name (name),
    INDEX photography_available (active, package_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_addons (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    service_type ENUM('Catering','Photography','Other') NOT NULL,
    service_id INT NOT NULL,
    service_name VARCHAR(120) NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    unit_price_snapshot DECIMAL(12,2) NOT NULL CHECK (unit_price_snapshot >= 0),
    line_total DECIMAL(14,2) NOT NULL CHECK (line_total >= 0),
    special_requirements TEXT NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX booking_services (booking_id, service_type),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendors (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    category ENUM('Catering','Photography','Decoration','DJ and Music','Venue Management','Lighting','Other') NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL DEFAULT '',
    pricing_notes TEXT NOT NULL,
    active BOOLEAN NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX vendor_category (category, active),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendor_availability (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    available_date DATE NOT NULL,
    available BOOLEAN NOT NULL DEFAULT 1,
    note VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY vendor_day (vendor_id, available_date),
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendor_assignments (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    vendor_id INT NOT NULL,
    status ENUM('Pending','Accepted','Rejected','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    agreed_cost DECIMAL(14,2) NOT NULL DEFAULT 0 CHECK (agreed_cost >= 0),
    payment_status ENUM('Pending','Partially Paid','Paid','Cancelled') NOT NULL DEFAULT 'Pending',
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME NULL,
    completed_at DATETIME NULL,
    UNIQUE KEY booking_vendor (booking_id, vendor_id),
    INDEX assignment_status (vendor_id, status, assigned_at),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (vendor_id) REFERENCES vendors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendor_payment_records (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    amount DECIMAL(14,2) NOT NULL CHECK (amount >= 0),
    status ENUM('Pending','Paid','Reversed') NOT NULL DEFAULT 'Pending',
    reference VARCHAR(190) NULL,
    paid_at DATETIME NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES vendor_assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id VARCHAR(80) NULL,
    details TEXT NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX audit_entity (entity_type, entity_id),
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
