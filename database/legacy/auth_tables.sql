-- Additional tables for user authentication system

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `registration_id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `middle_name` VARCHAR(50) DEFAULT NULL,
  `family_name` VARCHAR(50) NOT NULL,
  `extension` VARCHAR(10) DEFAULT NULL,
  `birthdate` DATE NOT NULL,
  `age` INT NOT NULL,
  `purok_street` VARCHAR(100) NOT NULL,
  `barangay` VARCHAR(100) NOT NULL,
  `municipal_city` VARCHAR(100) NOT NULL,
  `province` VARCHAR(100) NOT NULL,
  `country` VARCHAR(100) NOT NULL,
  `zip_code` VARCHAR(10) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `security_questions`
--

CREATE TABLE `security_questions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `registration_id` VARCHAR(50) NOT NULL,
  `question1` TEXT NOT NULL,
  `answer1` VARCHAR(255) NOT NULL,
  `question2` TEXT NOT NULL,
  `answer2` VARCHAR(255) NOT NULL,
  `question3` TEXT NOT NULL,
  `answer3` VARCHAR(255) NOT NULL,
  FOREIGN KEY (`registration_id`) REFERENCES `users`(`registration_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL,
  `attempt_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) NOT NULL,
  `success` BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add indexes for better performance
ALTER TABLE `login_attempts` ADD INDEX `idx_username` (`username`);
ALTER TABLE `login_attempts` ADD INDEX `idx_attempt_time` (`attempt_time`);
