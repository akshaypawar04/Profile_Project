CREATE TABLE ce_payment_refunds (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_attempt_id BIGINT UNSIGNED NOT NULL,
    provider_refund_id VARCHAR(190) NULL,
    receipt VARCHAR(40) NOT NULL,
    request_key CHAR(64) NOT NULL,
    amount_paise BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    status ENUM('Pending','Processed','Failed') NOT NULL DEFAULT 'Pending',
    reason VARCHAR(255) NOT NULL,
    failure_code VARCHAR(100) NULL,
    requested_by_admin_id INT(11) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    processed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ce_payment_refund_provider (provider_refund_id),
    UNIQUE KEY uq_ce_payment_refund_receipt (receipt),
    UNIQUE KEY uq_ce_payment_refund_request (request_key),
    KEY idx_ce_payment_refund_attempt_status (payment_attempt_id,status,created_at),
    CONSTRAINT fk_ce_payment_refund_attempt
        FOREIGN KEY (payment_attempt_id) REFERENCES ce_payment_attempts(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ce_payment_refund_admin
        FOREIGN KEY (requested_by_admin_id) REFERENCES admin(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
