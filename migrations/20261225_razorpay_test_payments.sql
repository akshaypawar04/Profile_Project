-- Apply this migration only after backing up the live database.
-- Existing bookings remain Pay Later with no reservation expiry.

ALTER TABLE booking
    ADD COLUMN payment_method VARCHAR(20) NOT NULL DEFAULT 'Pay Later' AFTER payment_status,
    ADD COLUMN reservation_expires_at DATETIME NULL AFTER payment_method,
    ADD KEY idx_booking_payment_reservation (payment_method, payment_status, reservation_expires_at);

CREATE TABLE ce_payment_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id INT(11) NOT NULL,
    provider_order_id VARCHAR(190) NOT NULL,
    amount_paise BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    status ENUM('Created','Paid','Expired') NOT NULL DEFAULT 'Created',
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ce_payment_order (provider_order_id),
    KEY idx_ce_payment_booking_status (booking_id, status, created_at),
    CONSTRAINT fk_ce_payment_booking
        FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ce_payment_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_order_id BIGINT UNSIGNED NOT NULL,
    provider_payment_id VARCHAR(190) NOT NULL,
    amount_paise BIGINT UNSIGNED NOT NULL,
    captured_amount_paise BIGINT UNSIGNED NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    status ENUM('Created','Authorized','Captured','Failed','Expired') NOT NULL,
    reconciliation_status ENUM('None','Refund Required') NOT NULL DEFAULT 'None',
    method VARCHAR(40) NULL,
    transaction_reference VARCHAR(190) NULL,
    failure_code VARCHAR(100) NULL,
    captured_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ce_payment_provider_payment (provider_payment_id),
    KEY idx_ce_payment_attempt_order_status (payment_order_id, status),
    KEY idx_ce_payment_attempt_status_created (status, created_at),
    KEY idx_ce_payment_attempt_reconciliation (reconciliation_status, created_at),
    CONSTRAINT fk_ce_payment_attempt_order
        FOREIGN KEY (payment_order_id) REFERENCES ce_payment_orders(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ce_payment_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_order_id BIGINT UNSIGNED NOT NULL,
    payment_attempt_id BIGINT UNSIGNED NULL,
    idempotency_key CHAR(64) NOT NULL,
    provider_event_id VARCHAR(190) NULL,
    event_type VARCHAR(100) NOT NULL,
    status VARCHAR(40) NOT NULL,
    amount_paise BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ce_payment_event_key (idempotency_key),
    KEY idx_ce_payment_event_timeline (payment_order_id, created_at),
    CONSTRAINT fk_ce_payment_event_order
        FOREIGN KEY (payment_order_id) REFERENCES ce_payment_orders(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ce_payment_event_attempt
        FOREIGN KEY (payment_attempt_id) REFERENCES ce_payment_attempts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ce_payment_webhook_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    provider VARCHAR(40) NOT NULL DEFAULT 'Razorpay',
    event_id VARCHAR(190) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    payload_hash CHAR(64) NOT NULL,
    processing_status ENUM('Received','Processed','Failed','Ignored') NOT NULL DEFAULT 'Received',
    processing_error VARCHAR(255) NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ce_webhook_provider_event (provider, event_id),
    KEY idx_ce_webhook_status_received (processing_status, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
