-- Database Schema for Society Management System (Multi-Society, API-First, Hostinger & MySQL Compatible)

-- Users table (Supports both Admin Login via Email and Regular User Login via Mobile Number)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NULL UNIQUE,
    `mobile_number` VARCHAR(15) NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `is_admin` TINYINT(1) DEFAULT 0,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Societies table (Registered by System Admin)
CREATE TABLE IF NOT EXISTS `societies` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL UNIQUE,
    `registration_number` VARCHAR(100) NULL,
    `registration_date` DATE NULL,
    `registered_address` TEXT NOT NULL,
    `pan_number` VARCHAR(10) NOT NULL,
    `gstin` VARCHAR(15) NULL,
    `total_wings` INT DEFAULT 4,
    `total_flats` INT DEFAULT 84,
    `total_members` INT DEFAULT 84,
    `bank_balance` DECIMAL(15,2) DEFAULT 0.00,
    `cash_in_hand` DECIMAL(15,2) DEFAULT 0.00,
    `bank_name` VARCHAR(100) NULL,
    `account_number` VARCHAR(50) NULL,
    `created_by_admin_id` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Members table (Links users to flats and specific societies with per-society committee roles)
CREATE TABLE IF NOT EXISTS `members` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `user_id` INT NULL,
    `flat_number` VARCHAR(20) NOT NULL,
    `area_sqft` INT DEFAULT 0,
    `owner_name` VARCHAR(100) NOT NULL,
    `owner_phone` VARCHAR(15) NOT NULL,
    `owner_email` VARCHAR(100) NULL,
    `is_rented` TINYINT(1) DEFAULT 0,
    `tenant_name` VARCHAR(100) NULL,
    `tenant_phone` VARCHAR(15) NULL,
    `agreement_start` DATE NULL,
    `agreement_end` DATE NULL,
    `id_proof` VARCHAR(50) NULL,
    `committee_role` ENUM('Resident', 'Chairman', 'Secretary', 'Treasurer', 'Committee Member') DEFAULT 'Resident',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`),
    INDEX (`owner_phone`),
    INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Complaints table (Registered by residents, tracked by committee)
CREATE TABLE IF NOT EXISTS `complaints` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `member_id` INT NOT NULL,
    `flat_number` VARCHAR(20) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `category` VARCHAR(50) DEFAULT 'General',
    `description` TEXT NOT NULL,
    `images_json` TEXT NULL,
    `status` ENUM('Open', 'In Progress', 'Resolved', 'Closed') DEFAULT 'Open',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (`society_id`),
    INDEX (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notices table (Created BY CHAIRMAN ONLY or Admin)
CREATE TABLE IF NOT EXISTS `notices` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `created_by_user_id` INT NULL,
    `notice_date` DATE NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `category` VARCHAR(50) DEFAULT 'General',
    `is_urgent` TINYINT(1) DEFAULT 0,
    `content` TEXT NOT NULL,
    `pdf_path` VARCHAR(255) NULL,
    `pdf_name` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Vehicles table
CREATE TABLE IF NOT EXISTS `vehicles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `flat_number` VARCHAR(20) NOT NULL,
    `vehicle_number` VARCHAR(30) NOT NULL,
    `make_model` VARCHAR(100) NULL,
    `vehicle_type` ENUM('Car', 'Two-wheeler') DEFAULT 'Car',
    `colour` VARCHAR(30) NULL,
    `parking_slot` VARCHAR(30) NULL,
    `status` ENUM('Active', 'Guest') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Opening Dues table
CREATE TABLE IF NOT EXISTS `opening_dues` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `flat_number` VARCHAR(20) NOT NULL,
    `member_name` VARCHAR(100) NOT NULL,
    `pending_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Maintenance Bills table
CREATE TABLE IF NOT EXISTS `maintenance_bills` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `flat_number` VARCHAR(20) NOT NULL,
    `billing_cycle` VARCHAR(20) NOT NULL,
    `charge_basis` VARCHAR(50) DEFAULT 'Fixed',
    `amount` DECIMAL(12,2) NOT NULL,
    `due_date` DATE NOT NULL,
    `late_fee_rule` VARCHAR(100) NULL,
    `status` ENUM('Paid', 'Overdue', 'Pending') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments table (Supports Cash, Cheque, UPI & Bank Transfer with Chairman/Secretary/Treasurer Approval)
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `bill_id` INT NULL,
    `user_id` INT NULL,
    `receipt_number` VARCHAR(50) NOT NULL UNIQUE,
    `flat_number` VARCHAR(20) NOT NULL,
    `owner_name` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `payment_mode` VARCHAR(50) DEFAULT 'UPI',
    `payment_date` DATE NOT NULL,
    `reference_no` VARCHAR(100) NULL,
    `cheque_number` VARCHAR(50) NULL,
    `cheque_bank` VARCHAR(100) NULL,
    `upi_id` VARCHAR(100) NULL,
    `proof_image_path` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `status` ENUM('Pending', 'Paid', 'Rejected', 'Failed') DEFAULT 'Pending',
    `approved_by_user_id` INT NULL,
    `approved_by_name` VARCHAR(100) NULL,
    `approved_by_role` VARCHAR(80) NULL,
    `approved_at` DATETIME NULL,
    `rejection_reason` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`),
    INDEX (`bill_id`),
    INDEX (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Expenses table
CREATE TABLE IF NOT EXISTS `expenses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `expense_date` DATE NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `vendor_name` VARCHAR(100) NOT NULL,
    `bill_number` VARCHAR(50) NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `gst_pct` DECIMAL(5,2) DEFAULT 18.00,
    `payment_mode` VARCHAR(50) DEFAULT 'Bank transfer',
    `notes` TEXT NULL,
    `status` ENUM('Paid', 'Pending') DEFAULT 'Paid',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Parking Allocations table (Maps parking numbers to flats)
CREATE TABLE IF NOT EXISTS `parking_allocations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `flat_number` VARCHAR(20) NOT NULL,
    `parking_number` VARCHAR(30) NOT NULL,
    `slot_type` VARCHAR(30) DEFAULT 'Covered',
    `vehicle_type` VARCHAR(30) DEFAULT 'Car',
    `allocated_to` VARCHAR(100) NULL,
    `status` ENUM('Allocated', 'Reserved', 'Vacant') DEFAULT 'Allocated',
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (`society_id`),
    INDEX (`flat_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Vouchers table (Generated by Secretary / Chairman / Treasurer / Admin with attached Bill PDF)
CREATE TABLE IF NOT EXISTS `vouchers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `society_id` INT NOT NULL DEFAULT 1,
    `voucher_number` VARCHAR(50) NOT NULL,
    `voucher_date` DATE NOT NULL,
    `company_name` VARCHAR(150) NOT NULL,
    `bill_number` VARCHAR(80) NULL,
    `bill_date` DATE NULL,
    `category` VARCHAR(80) DEFAULT 'General',
    `items_json` TEXT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `payment_mode` VARCHAR(50) DEFAULT 'Bank Transfer',
    `payment_ref` VARCHAR(100) NULL,
    `notes` TEXT NULL,
    `bill_pdf_path` VARCHAR(255) NOT NULL,
    `bill_pdf_name` VARCHAR(255) NULL,
    `created_by_user_id` INT NULL,
    `created_by_name` VARCHAR(100) NULL,
    `created_by_role` VARCHAR(80) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`society_id`),
    INDEX (`voucher_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Admin Account Seed (email: admin@society.com / password: AdminPassword123!)
INSERT INTO `users` (`name`, `email`, `mobile_number`, `password_hash`, `is_admin`, `status`)
VALUES ('System Admin', 'admin@society.com', '9999999999', '$2y$10$wN9a/f.H5B.K8x8gL8K8n.mY8X8z8z8z8z8z8z8z8z8z8z8z8z8z8', 1, 'active')
ON DUPLICATE KEY UPDATE `is_admin` = 1;

