-- Opaque email/IP hashes and timestamps used to throttle parent OTP requests.
CREATE TABLE `parent_portal_otp_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email_key` CHAR(64) NOT NULL,
    `ip_key` CHAR(64) NOT NULL,
    `requested_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_parent_otp_email_requested` (`email_key`, `requested_at`),
    KEY `idx_parent_otp_ip_requested` (`ip_key`, `requested_at`),
    KEY `idx_parent_otp_requested` (`requested_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
