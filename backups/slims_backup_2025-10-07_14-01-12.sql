-- SLIMS Database Backup
-- Generated: 2025-10-07 14:01:13

SET FOREIGN_KEY_CHECKS=0;


-- Table: activity_logs
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for table: activity_logs
INSERT INTO `activity_logs` VALUES ('1', '1', 'Login', 'User logged in successfully', '::1', '2025-10-06 21:02:52');
INSERT INTO `activity_logs` VALUES ('2', '1', 'Update Profile Picture', 'User uploaded new profile picture', '::1', '2025-10-06 21:03:35');
INSERT INTO `activity_logs` VALUES ('3', '1', 'Update Profile', 'User updated profile information', '::1', '2025-10-06 21:03:54');
INSERT INTO `activity_logs` VALUES ('4', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-06 21:12:50');
INSERT INTO `activity_logs` VALUES ('5', '1', 'Login', 'User logged in successfully', '::1', '2025-10-06 21:13:36');
INSERT INTO `activity_logs` VALUES ('6', '1', 'Add User', 'Added new user: biolec', '::1', '2025-10-06 21:15:52');
INSERT INTO `activity_logs` VALUES ('7', '1', 'Delete User', 'Deleted user ID: 14', '::1', '2025-10-06 21:17:36');
INSERT INTO `activity_logs` VALUES ('8', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-06 21:26:08');
INSERT INTO `activity_logs` VALUES ('9', '1', 'Login', 'User logged in successfully', '::1', '2025-10-06 22:03:56');
INSERT INTO `activity_logs` VALUES ('10', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-06 22:14:04');
INSERT INTO `activity_logs` VALUES ('11', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 09:17:24');
INSERT INTO `activity_logs` VALUES ('12', '1', 'Add Inventory Item', 'Added item: Pendulum Bob', '::1', '2025-10-07 09:40:58');
INSERT INTO `activity_logs` VALUES ('13', '1', 'Move User to Trash', 'Moved user to trash: Dr. Patrick Musoke (ID: 5)', '::1', '2025-10-07 09:47:48');
INSERT INTO `activity_logs` VALUES ('14', '1', 'Restore User', 'Restored user ID: 5 from trash', '::1', '2025-10-07 09:48:02');
INSERT INTO `activity_logs` VALUES ('15', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 10:09:08');
INSERT INTO `activity_logs` VALUES ('16', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 10:09:18');
INSERT INTO `activity_logs` VALUES ('17', '1', 'Update Inventory Item', 'Updated item: Agar Powder', '::1', '2025-10-07 10:30:09');
INSERT INTO `activity_logs` VALUES ('18', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 10:32:28');
INSERT INTO `activity_logs` VALUES ('19', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 10:32:44');
INSERT INTO `activity_logs` VALUES ('20', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 10:58:35');
INSERT INTO `activity_logs` VALUES ('21', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 10:58:43');
INSERT INTO `activity_logs` VALUES ('22', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 12:57:23');
INSERT INTO `activity_logs` VALUES ('23', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 13:05:18');
INSERT INTO `activity_logs` VALUES ('24', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 14:04:28');
INSERT INTO `activity_logs` VALUES ('25', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 14:04:41');
INSERT INTO `activity_logs` VALUES ('26', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 14:10:46');
INSERT INTO `activity_logs` VALUES ('27', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 14:10:55');
INSERT INTO `activity_logs` VALUES ('28', '1', 'Update Settings', 'System settings updated', '::1', '2025-10-07 14:12:42');
INSERT INTO `activity_logs` VALUES ('29', '1', 'Update Settings', 'System settings updated', '::1', '2025-10-07 14:13:56');
INSERT INTO `activity_logs` VALUES ('30', '1', 'Update System Logo', 'System logo updated', '::1', '2025-10-07 14:15:43');
INSERT INTO `activity_logs` VALUES ('31', '1', 'Update System Logo', 'System logo updated', '::1', '2025-10-07 14:16:15');
INSERT INTO `activity_logs` VALUES ('32', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 14:16:25');
INSERT INTO `activity_logs` VALUES ('33', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 14:16:37');
INSERT INTO `activity_logs` VALUES ('34', '1', 'Update Settings', 'System settings updated', '::1', '2025-10-07 14:18:05');
INSERT INTO `activity_logs` VALUES ('35', '1', 'Update System Logo', 'System logo updated to: system-logo-1759836429.png', '::1', '2025-10-07 14:27:09');
INSERT INTO `activity_logs` VALUES ('36', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 14:27:17');
INSERT INTO `activity_logs` VALUES ('37', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 14:28:06');
INSERT INTO `activity_logs` VALUES ('38', '1', 'Logout', 'User logged out successfully', '::1', '2025-10-07 14:34:45');
INSERT INTO `activity_logs` VALUES ('39', '1', 'Login', 'User logged in successfully', '::1', '2025-10-07 14:38:30');
INSERT INTO `activity_logs` VALUES ('40', '1', 'Update System Logo', 'System logo updated to: system-logo-1759838392.png', '::1', '2025-10-07 14:59:52');
INSERT INTO `activity_logs` VALUES ('41', '1', 'Update Settings', 'System settings updated', '::1', '2025-10-07 15:00:06');


-- Table: inventory_items
DROP TABLE IF EXISTS `inventory_items`;
CREATE TABLE `inventory_items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `item_name` varchar(150) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `category` enum('Equipment','Chemicals','Glassware','Consumables','Other') NOT NULL,
  `department` enum('Biology','Chemistry','Agriculture','Physics','General') NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(20) NOT NULL,
  `minimum_quantity` int(11) DEFAULT 10,
  `location` varchar(100) DEFAULT NULL,
  `condition_status` enum('Good','Fair','Poor','Damaged') DEFAULT 'Good',
  `purchase_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `purchase_price` decimal(10,2) DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `item_code` (`item_code`),
  KEY `created_by` (`created_by`),
  KEY `idx_expiry_date` (`expiry_date`),
  CONSTRAINT `inventory_items_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for table: inventory_items
INSERT INTO `inventory_items` VALUES ('1', 'Microscope (Compound)', 'BIO-EQ-001', 'Equipment', 'Biology', '15', 'Units', '10', 'Biology Lab - Room 101', 'Good', '2023-01-15', NULL, '450000.00', 'Scientific Supplies Ltd', 'High-quality compound microscope for cellular studies', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('2', 'Petri Dishes (Glass)', 'BIO-GL-001', 'Glassware', 'Biology', '200', 'Pieces', '50', 'Biology Lab - Storage A', 'Good', '2023-02-20', NULL, '50000.00', 'Lab Equipment Co.', 'Standard glass petri dishes', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('3', 'Agar Powder', 'BIO-CH-001', 'Chemicals', 'Biology', '5', 'Kg', '2', 'Biology Lab - Chemical Store', 'Good', '0000-00-00', '2026-02-07', '75000.00', 'Bio Chemicals Ltd', 'Bacteriological grade agar', NULL, NULL, '2025-10-06 21:01:28', '2025-10-07 10:30:09', NULL);
INSERT INTO `inventory_items` VALUES ('4', 'Dissection Kit', 'BIO-EQ-002', 'Equipment', 'Biology', '25', 'Sets', '15', 'Biology Lab - Room 101', 'Good', '2023-01-20', NULL, '125000.00', 'Scientific Supplies Ltd', 'Complete dissection kit with scissors, forceps, and scalpel', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('5', 'Bunsen Burner', 'CHEM-EQ-001', 'Equipment', 'Chemistry', '20', 'Units', '15', 'Chemistry Lab - Room 201', 'Good', '2023-01-25', NULL, '80000.00', 'Lab Equipment Co.', 'Standard laboratory bunsen burner', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('6', 'Beakers (250ml)', 'CHEM-GL-001', 'Glassware', 'Chemistry', '100', 'Pieces', '30', 'Chemistry Lab - Storage B', 'Good', '2023-02-15', NULL, '150000.00', 'Glassware Suppliers', 'Borosilicate glass beakers', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('7', 'Hydrochloric Acid (Conc.)', 'CHEM-CH-001', 'Chemicals', 'Chemistry', '10', 'Liters', '3', 'Chemistry Lab - Acid Cabinet', 'Good', '2023-03-05', NULL, '120000.00', 'Chemical Industries', 'Concentrated HCl - Handle with care', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('8', 'pH Meter (Digital)', 'CHEM-EQ-002', 'Equipment', 'Chemistry', '8', 'Units', '5', 'Chemistry Lab - Room 201', 'Good', '2023-04-10', NULL, '350000.00', 'Scientific Instruments', 'Digital pH meter with calibration solutions', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('9', 'Soil Testing Kit', 'AGR-EQ-001', 'Equipment', 'Agriculture', '10', 'Kits', '5', 'Agriculture Lab - Room 301', 'Good', '2023-02-01', NULL, '200000.00', 'Agro Supplies Ltd', 'Complete soil analysis kit', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('10', 'Plant Growth Chamber', 'AGR-EQ-002', 'Equipment', 'Agriculture', '3', 'Units', '2', 'Agriculture Lab - Growth Room', 'Good', '2023-01-10', NULL, '2500000.00', 'Scientific Equipment Ltd', 'Controlled environment chamber', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('11', 'Fertilizer Samples', 'AGR-CH-001', 'Chemicals', 'Agriculture', '50', 'Kg', '20', 'Agriculture Lab - Storage', 'Good', '2023-03-15', NULL, '100000.00', 'Agro Chemicals', 'Various NPK fertilizer samples', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('12', 'Seed Germination Trays', 'AGR-EQ-003', 'Equipment', 'Agriculture', '30', 'Units', '15', 'Agriculture Lab - Room 301', 'Good', '2023-02-20', NULL, '75000.00', 'Agro Supplies Ltd', 'Plastic germination trays', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('13', 'Oscilloscope', 'PHY-EQ-001', 'Equipment', 'Physics', '5', 'Units', '3', 'Physics Lab - Room 401', 'Good', '2023-01-30', NULL, '800000.00', 'Electronics Suppliers', 'Digital storage oscilloscope', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('14', 'Multimeter (Digital)', 'PHY-EQ-002', 'Equipment', 'Physics', '20', 'Units', '10', 'Physics Lab - Room 401', 'Good', '2023-02-10', NULL, '400000.00', 'Electronics Suppliers', 'Digital multimeter for electrical measurements', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('15', 'Vernier Calipers', 'PHY-EQ-003', 'Equipment', 'Physics', '30', 'Units', '20', 'Physics Lab - Room 401', 'Good', '2023-01-15', NULL, '150000.00', 'Precision Tools Ltd', 'Digital vernier calipers', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('16', 'Power Supply Unit', 'PHY-EQ-004', 'Equipment', 'Physics', '15', 'Units', '10', 'Physics Lab - Room 401', 'Good', '2023-03-01', NULL, '450000.00', 'Electronics Suppliers', 'Variable DC power supply', NULL, NULL, '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `inventory_items` VALUES ('17', 'Pendulum Bob', 'PHY EQ-005', 'Equipment', 'Physics', '50', 'Pieces', '3', 'Physics Lab Store', 'Good', '2025-10-07', NULL, '5000.00', 'Lab Stores (U) LTD', 'For only physics mechanics practicals', NULL, NULL, '2025-10-07 09:40:58', '2025-10-07 09:40:58', NULL);


-- Table: inventory_transactions
DROP TABLE IF EXISTS `inventory_transactions`;
CREATE TABLE `inventory_transactions` (
  `transaction_id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `transaction_type` enum('In','Out','Adjustment','Return','Damage') NOT NULL,
  `quantity` int(11) NOT NULL,
  `previous_quantity` int(11) NOT NULL,
  `new_quantity` int(11) NOT NULL,
  `reference_type` enum('Request','Purchase','Donation','Manual','Return') NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `performed_by` int(11) NOT NULL,
  `remarks` text DEFAULT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`transaction_id`),
  KEY `item_id` (`item_id`),
  KEY `performed_by` (`performed_by`),
  CONSTRAINT `inventory_transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`item_id`),
  CONSTRAINT `inventory_transactions_ibfk_2` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: lab_requests
DROP TABLE IF EXISTS `lab_requests`;
CREATE TABLE `lab_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_code` varchar(50) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `department` enum('Biology','Chemistry','Agriculture','Physics') NOT NULL,
  `request_type` enum('Equipment','Chemicals','Maintenance','New Item') NOT NULL,
  `purpose` text NOT NULL,
  `request_date` date NOT NULL,
  `required_date` date NOT NULL,
  `status` enum('Pending','Approved by Technician','Approved by HOD','Rejected','Completed','Cancelled') DEFAULT 'Pending',
  `technician_remarks` text DEFAULT NULL,
  `hod_remarks` text DEFAULT NULL,
  `approved_by_technician` int(11) DEFAULT NULL,
  `approved_by_hod` int(11) DEFAULT NULL,
  `technician_approval_date` datetime DEFAULT NULL,
  `hod_approval_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `request_code` (`request_code`),
  KEY `requester_id` (`requester_id`),
  KEY `approved_by_technician` (`approved_by_technician`),
  KEY `approved_by_hod` (`approved_by_hod`),
  CONSTRAINT `lab_requests_ibfk_1` FOREIGN KEY (`requester_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `lab_requests_ibfk_2` FOREIGN KEY (`approved_by_technician`) REFERENCES `users` (`user_id`),
  CONSTRAINT `lab_requests_ibfk_3` FOREIGN KEY (`approved_by_hod`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: maintenance_records
DROP TABLE IF EXISTS `maintenance_records`;
CREATE TABLE `maintenance_records` (
  `maintenance_id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `maintenance_type` enum('Routine','Repair','Calibration','Inspection') NOT NULL,
  `description` text NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `performed_by` varchar(100) DEFAULT NULL,
  `maintenance_date` date NOT NULL,
  `next_maintenance_date` date DEFAULT NULL,
  `status` enum('Scheduled','In Progress','Completed','Cancelled') DEFAULT 'Scheduled',
  `recorded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`maintenance_id`),
  KEY `item_id` (`item_id`),
  KEY `recorded_by` (`recorded_by`),
  CONSTRAINT `maintenance_records_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`item_id`),
  CONSTRAINT `maintenance_records_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: notifications
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('Request','Approval','Rejection','Low Stock','Maintenance','General') NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: request_items
DROP TABLE IF EXISTS `request_items`;
CREATE TABLE `request_items` (
  `request_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity_requested` int(11) NOT NULL,
  `quantity_approved` int(11) DEFAULT NULL,
  `quantity_issued` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  PRIMARY KEY (`request_item_id`),
  KEY `request_id` (`request_id`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `request_items_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `lab_requests` (`request_id`) ON DELETE CASCADE,
  CONSTRAINT `request_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: system_settings
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','email') DEFAULT 'text',
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `updated_by` (`updated_by`),
  KEY `idx_setting_key` (`setting_key`),
  CONSTRAINT `system_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for table: system_settings
INSERT INTO `system_settings` VALUES ('1', 'smtp_host', '', 'text', 'SMTP server host', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('2', 'smtp_port', '587', 'number', 'SMTP server port', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('3', 'smtp_encryption', 'tls', 'text', 'SMTP encryption type (tls/ssl)', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('4', 'smtp_username', '', 'email', 'SMTP username/email', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('5', 'smtp_password', '', 'text', 'SMTP password', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('6', 'from_email', '', 'email', 'System from email address', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('7', 'email_notifications', '1', 'boolean', 'Enable email notifications', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('8', 'low_stock_alerts', '1', 'boolean', 'Enable low stock alerts', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('9', 'request_notifications', '1', 'boolean', 'Enable request status notifications', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('10', 'maintenance_reminders', '1', 'boolean', 'Enable maintenance reminders', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('11', 'session_timeout', '30', 'number', 'Session timeout in minutes', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('12', 'password_min_length', '6', 'number', 'Minimum password length', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('13', 'force_password_change', '0', 'boolean', 'Force password change on first login', '2025-10-07 14:12:42', '1');
INSERT INTO `system_settings` VALUES ('14', 'enable_2fa', '0', 'boolean', 'Enable two-factor authentication', '2025-10-07 14:18:05', '1');
INSERT INTO `system_settings` VALUES ('57', 'system_logo', 'system-logo-1759838392.png', 'text', NULL, '2025-10-07 14:59:52', '1');


-- Table: trash
DROP TABLE IF EXISTS `trash`;
CREATE TABLE `trash` (
  `trash_id` int(11) NOT NULL AUTO_INCREMENT,
  `item_type` enum('user','inventory','request','maintenance') NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`item_data`)),
  `deleted_by` int(11) NOT NULL,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`trash_id`),
  KEY `deleted_by` (`deleted_by`),
  KEY `idx_trash_type` (`item_type`),
  KEY `idx_trash_deleted_at` (`deleted_at`),
  CONSTRAINT `trash_ibfk_1` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `role` enum('admin','hod','lecturer','technician') NOT NULL,
  `department` enum('Biology','Chemistry','Agriculture','Physics','General') NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for table: users
INSERT INTO `users` VALUES ('1', 'admin', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Chosen-Venn Tech Solutions', 'admin@busitema.ac.ug', '+256 762051816', 'uploads/profile_pictures/user_1_1759773815.jpg', 'admin', 'General', 'active', '2025-10-06 21:01:28', '2025-10-06 21:03:54', NULL);
INSERT INTO `users` VALUES ('2', 'hod_biology', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Dr. Sarah Namukasa', 'hod.biology@busitema.ac.ug', '+256700123456', NULL, 'hod', 'Biology', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('3', 'hod_chemistry', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Dr. John Okello', 'hod.chemistry@busitema.ac.ug', '+256700123457', NULL, 'hod', 'Chemistry', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('4', 'hod_agriculture', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Dr. Grace Auma', 'hod.agriculture@busitema.ac.ug', '+256700123458', NULL, 'hod', 'Agriculture', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('5', 'hod_physics', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Dr. Patrick Musoke', 'hod.physics@busitema.ac.ug', '+256700123459', NULL, 'hod', 'Physics', 'active', '2025-10-06 21:01:28', '2025-10-07 09:48:02', NULL);
INSERT INTO `users` VALUES ('6', 'tech_biology', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'James Wafula', 'tech.biology@busitema.ac.ug', '+256700234567', NULL, 'technician', 'Biology', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('7', 'tech_chemistry', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Mary Nakato', 'tech.chemistry@busitema.ac.ug', '+256700234568', NULL, 'technician', 'Chemistry', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('8', 'tech_agriculture', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'David Opio', 'tech.agriculture@busitema.ac.ug', '+256700234569', NULL, 'technician', 'Agriculture', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('9', 'tech_physics', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Susan Akello', 'tech.physics@busitema.ac.ug', '+256700234570', NULL, 'technician', 'Physics', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('10', 'lecturer1', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Dr. Robert Mugisha', 'r.mugisha@busitema.ac.ug', '+256700345678', NULL, 'lecturer', 'Biology', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('11', 'lecturer2', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Dr. Alice Nabirye', 'a.nabirye@busitema.ac.ug', '+256700345679', NULL, 'lecturer', 'Chemistry', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('12', 'lecturer3', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Mr. Peter Ssemakula', 'p.ssemakula@busitema.ac.ug', '+256700345680', NULL, 'lecturer', 'Agriculture', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);
INSERT INTO `users` VALUES ('13', 'lecturer4', '$2y$10$zavbUkpMbECHA5SzOZpUYeJED1PolcnEyIN3JQpMUcLdR93O2eNz2', 'Ms. Rebecca Atim', 'r.atim@busitema.ac.ug', '+256700345681', NULL, 'lecturer', 'Physics', 'active', '2025-10-06 21:01:28', '2025-10-06 21:01:28', NULL);

SET FOREIGN_KEY_CHECKS=1;
