<?php
/**
 * Database connection + automatic schema setup.
 * Secrets come from includes/app_config.php (which loads the external config).
 */
require_once __DIR__ . '/app_config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;');
    $pdo->exec('USE `' . DB_NAME . '`;');
    $pdo->exec("SET time_zone = '+08:00'");

    /* ---------------------------------------------------------- core tables */

    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
      `registration_id` VARCHAR(50) NOT NULL PRIMARY KEY,
      `username` VARCHAR(100) NOT NULL UNIQUE,
      `password` VARCHAR(255) NOT NULL,
      `first_name` VARCHAR(50) NOT NULL,
      `middle_name` VARCHAR(50) DEFAULT NULL,
      `family_name` VARCHAR(50) NOT NULL,
      `extension` VARCHAR(10) DEFAULT NULL,
      `birthdate` DATE DEFAULT NULL,
      `age` INT DEFAULT NULL,
      `sex` VARCHAR(20) DEFAULT NULL,
      `purok_street` VARCHAR(100) DEFAULT NULL,
      `barangay` VARCHAR(100) DEFAULT NULL,
      `municipal_city` VARCHAR(100) DEFAULT NULL,
      `province` VARCHAR(100) DEFAULT NULL,
      `country` VARCHAR(100) DEFAULT 'Philippines',
      `zip_code` VARCHAR(20) DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `security_questions` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `registration_id` VARCHAR(50) NOT NULL,
      `question1` TEXT NOT NULL,
      `answer1` VARCHAR(255) NOT NULL,
      `question2` TEXT NOT NULL,
      `answer2` VARCHAR(255) NOT NULL,
      `question3` TEXT NOT NULL,
      `answer3` VARCHAR(255) NOT NULL,
      FOREIGN KEY (`registration_id`) REFERENCES `users`(`registration_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `reservations` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `user_id` VARCHAR(50) DEFAULT NULL,
      `customer_name` VARCHAR(100) NOT NULL,
      `phone_number` VARCHAR(20) NOT NULL,
      `reservation_date` DATE NOT NULL,
      `time_slot` VARCHAR(50) NOT NULL,
      `court_type` VARCHAR(50) NOT NULL,
      `status` ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY `idx_res_user` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    /* ------------------------------------------- security columns on users */

    $user_columns = [
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `email` VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `role` VARCHAR(20) NOT NULL DEFAULT 'user'",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `email_verified` TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `consent_at` DATETIME DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `failed_logins` INT NOT NULL DEFAULT 0",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `lockout_until` DATETIME DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `last_login` DATETIME DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `jersey_number` VARCHAR(2) DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `skill_level` VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `emergency_contact` VARCHAR(11) DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `gov_id_enc` TEXT DEFAULT NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `age` INT DEFAULT NULL",
    ];
    foreach ($user_columns as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // Column already exists or this MariaDB build lacks IF NOT EXISTS.
        }
    }

    // A booking belongs to the account that made it, so a player's dashboard
    // can never show another player's row just because the names are similar.
    try {
        $pdo->exec('ALTER TABLE `reservations` ADD COLUMN IF NOT EXISTS `user_id` VARCHAR(50) DEFAULT NULL');
    } catch (Throwable $e) {
        // Already present.
    }
    try {
        $pdo->exec('ALTER TABLE `reservations` ADD INDEX `idx_res_user` (`user_id`)');
    } catch (Throwable $e) {
        // Index already present.
    }

    /* ----------------------------------------------------- security tables */

    $pdo->exec("CREATE TABLE IF NOT EXISTS `otp_codes` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `user_id` VARCHAR(50) NOT NULL,
      `purpose` VARCHAR(20) NOT NULL,
      `code_hash` VARCHAR(255) NOT NULL,
      `attempts` INT NOT NULL DEFAULT 0,
      `used` TINYINT(1) NOT NULL DEFAULT 0,
      `expires_at` DATETIME NOT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY `idx_otp_user` (`user_id`, `purpose`),
      KEY `idx_otp_expires` (`expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `activity_log` (
      `id` BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `event_type` VARCHAR(40) NOT NULL,
      `username_typed` VARCHAR(100) NOT NULL DEFAULT '',
      `user_id` VARCHAR(50) DEFAULT NULL,
      `ip_address` VARCHAR(45) NOT NULL,
      `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
      `details` TEXT DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY `idx_log_event` (`event_type`),
      KEY `idx_log_ip` (`ip_address`),
      KEY `idx_log_user` (`username_typed`),
      KEY `idx_log_created` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `security_flags` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `flag_type` VARCHAR(40) NOT NULL,
      `target` VARCHAR(100) NOT NULL,
      `severity` ENUM('LOW','MEDIUM','HIGH') NOT NULL DEFAULT 'MEDIUM',
      `details` TEXT DEFAULT NULL,
      `flag_date` DATE NOT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY `uniq_flag` (`flag_type`, `target`, `flag_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `password_history` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `user_id` VARCHAR(50) NOT NULL,
      `password_hash` VARCHAR(255) NOT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY `idx_history_user` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `ip_blocks` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `ip_address` VARCHAR(45) NOT NULL,
      `reason` VARCHAR(100) NOT NULL DEFAULT '',
      `blocked_until` DATETIME NOT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY `idx_block_ip` (`ip_address`),
      KEY `idx_block_until` (`blocked_until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    http_response_code(500);
    exit('A system error occurred. Please try again later.');
}
