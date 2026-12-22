-- SU_Hackathon 2.0: the whole database in one file.
--
-- Every table, index and link between tables, plus the starting tracks and problem
-- statements. The website, Admin and the judging panel all use these tables.
--
-- You do not have to import it: the site creates and updates its tables from this file
-- (backend/schema.php). To import it by hand, select your database in phpMyAdmin first.
-- It is safe to import again. It never deletes or overwrites anything.
--
-- To change the database, edit this file. Keep one column, index or CONSTRAINT per line.
-- New tables, columns and indexes reach existing databases on the next visit. A changed
-- or removed column does not: do that by hand, after a backup.

SET NAMES utf8mb4;

-- ---------- Teams ----------

CREATE TABLE IF NOT EXISTS `registrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` VARCHAR(32) DEFAULT NULL,

  -- Team & Leader
  `team_name` VARCHAR(150) NOT NULL,
  `college` VARCHAR(200) NOT NULL,
  `leader_name` VARCHAR(150) NOT NULL,
  `leader_email` VARCHAR(190) NOT NULL,
  `leader_phone` VARCHAR(25) NOT NULL,
  `mentor_name` VARCHAR(150) DEFAULT NULL,
  `category` VARCHAR(20) NOT NULL DEFAULT 'Software',
  `theme` VARCHAR(120) NOT NULL,
  `member_index` TINYINT UNSIGNED NOT NULL DEFAULT 4,

  -- Team Members (a1 - a6)
  `a1_name` VARCHAR(150) DEFAULT NULL,
  `a1_phone` VARCHAR(25) DEFAULT NULL,
  `a2_name` VARCHAR(150) DEFAULT NULL,
  `a2_phone` VARCHAR(25) DEFAULT NULL,
  `a3_name` VARCHAR(150) DEFAULT NULL,
  `a3_phone` VARCHAR(25) DEFAULT NULL,
  `a4_name` VARCHAR(150) DEFAULT NULL,
  `a4_phone` VARCHAR(25) DEFAULT NULL,
  `a5_name` VARCHAR(150) DEFAULT NULL,
  `a5_phone` VARCHAR(25) DEFAULT NULL,
  `a6_name` VARCHAR(150) DEFAULT NULL,
  `a6_phone` VARCHAR(25) DEFAULT NULL,

  -- Problem Statement & Links
  `ps_no` VARCHAR(50) NOT NULL,
  `ps_name` VARCHAR(255) NOT NULL,
  `github` VARCHAR(255) DEFAULT NULL,
  `linkedin` VARCHAR(255) DEFAULT NULL,
  `solution_document` LONGBLOB DEFAULT NULL,
  `solution_document_name` VARCHAR(255) DEFAULT NULL,
  `solution_document_mime` VARCHAR(120) DEFAULT NULL,

  -- Payment & Verification (Initial + Final)
  `payment_id` VARCHAR(120) DEFAULT NULL,
  `initial_amount_paid` DECIMAL(10, 2) NOT NULL DEFAULT 500.00,
  `initial_transaction_id` VARCHAR(120) DEFAULT NULL,
  `initial_payment_screenshot` LONGBLOB DEFAULT NULL,
  `initial_payment_screenshot_mime` VARCHAR(80) DEFAULT NULL,
  `pending_amount` DECIMAL(10, 2) NOT NULL DEFAULT 1500.00,
  `final_amount_paid` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `final_transaction_id` VARCHAR(120) DEFAULT NULL,
  `final_payment_screenshot` LONGBLOB DEFAULT NULL,
  `final_payment_screenshot_mime` VARCHAR(80) DEFAULT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 2000.00,
  `payment_status` VARCHAR(50) NOT NULL DEFAULT 'pending',

  -- Admin Flags & Tracking
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `is_selected` TINYINT(1) NOT NULL DEFAULT 0,
  `final_payment_done` TINYINT(1) NOT NULL DEFAULT 0,
  `is_confirmed` TINYINT(1) NOT NULL DEFAULT 0,
  `final_submission_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) DEFAULT NULL,

  -- DPDP Act consent: when the leader agreed, and to which version of privacy.php
  `privacy_consent_at` DATETIME DEFAULT NULL,
  `privacy_notice_version` VARCHAR(20) DEFAULT NULL,
  `whatsapp_opt_in_at` DATETIME DEFAULT NULL,

  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_public_id` (`public_id`),
  INDEX `idx_leader_email` (`leader_email`),
  INDEX `idx_initial_transaction` (`initial_transaction_id`),
  INDEX `idx_judging_teams` (`is_selected`, `is_verified`, `team_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Tracks and problem statements ----------

CREATE TABLE IF NOT EXISTS `tracks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(80) NOT NULL,
  `category` VARCHAR(20) NOT NULL DEFAULT 'Software',
  `name` VARCHAR(150) NOT NULL,
  `icon` VARCHAR(60) NOT NULL DEFAULT 'cpu',
  `tint` VARCHAR(20) NOT NULL DEFAULT '#DCEAFB',
  `ps_count` TINYINT UNSIGNED NOT NULL DEFAULT 6,
  `summary` TEXT NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_track_slug` (`slug`),
  INDEX `idx_tracks_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `problem_statements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `track_slug` VARCHAR(80) NOT NULL,
  `ps_no` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ps_track_no` (`track_slug`, `ps_no`),
  INDEX `idx_ps_track_sort` (`track_slug`, `is_active`, `sort_order`),
  INDEX `idx_ps_no` (`ps_no`),
  CONSTRAINT `fk_problem_track` FOREIGN KEY (`track_slug`) REFERENCES `tracks` (`slug`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Sign-in and form limits ----------

CREATE TABLE IF NOT EXISTS `rate_limits` (
  `ip_address` VARCHAR(45) NOT NULL,
  `endpoint` VARCHAR(40) NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ip_address`, `endpoint`),
  INDEX `idx_rate_window` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Email and WhatsApp messages ----------

CREATE TABLE IF NOT EXISTS `message_queue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registration_id` INT UNSIGNED NOT NULL,
  `channel` VARCHAR(10) NOT NULL,
  `template` VARCHAR(40) NOT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'queued',
  `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  -- Times are Unix seconds
  `next_attempt_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  `sent_at` INT UNSIGNED DEFAULT NULL,
  `provider_id` VARCHAR(190) DEFAULT NULL,
  `last_error` VARCHAR(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_message` (`registration_id`, `channel`, `template`),
  INDEX `idx_message_due` (`channel`, `status`, `next_attempt_at`),
  INDEX `idx_message_sent` (`channel`, `status`, `sent_at`),
  INDEX `idx_message_status` (`status`),
  CONSTRAINT `fk_message_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- When the scheduled message job last ran (Unix seconds)
CREATE TABLE IF NOT EXISTS `job_runs` (
  `name` VARCHAR(40) NOT NULL,
  `ran_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Judging (table names kept from the 2026 panel) ----------

-- Passwords are stored hashed. Add judges in Admin > Judging > Judges, not here.
CREATE TABLE IF NOT EXISTS `hj_judges` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judge_code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `expertise` VARCHAR(255) DEFAULT NULL,
  `type` VARCHAR(10) NOT NULL DEFAULT 'judge',
  `password` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_judge_code` (`judge_code`),
  INDEX `idx_judge_active` (`type`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per judge and team
CREATE TABLE IF NOT EXISTS `hj_scores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judge_id` INT UNSIGNED NOT NULL,
  `registration_id` INT UNSIGNED NOT NULL,
  `score_problem` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_innovation` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_technical` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_feasibility` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_ui` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_impact` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_presentation` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `score_qa` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `total_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `remarks` TEXT DEFAULT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_judge_team` (`judge_id`, `registration_id`),
  INDEX `idx_registration` (`registration_id`),
  INDEX `idx_score_status` (`status`, `judge_id`),
  CONSTRAINT `fk_score_judge` FOREIGN KEY (`judge_id`) REFERENCES `hj_judges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_score_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- For one team, for one problem (no team), or for every team (neither)
CREATE TABLE IF NOT EXISTS `hj_tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_name` VARCHAR(255) DEFAULT NULL,
  `description` TEXT NOT NULL,
  `is_default` TINYINT(1) DEFAULT 0,
  `ps_no` VARCHAR(50) DEFAULT NULL,
  `assigned_registration_id` INT UNSIGNED DEFAULT NULL,
  `created_by_name` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_task_team` (`assigned_registration_id`),
  CONSTRAINT `fk_task_team` FOREIGN KEY (`assigned_registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which judge marked a task as done for a team
CREATE TABLE IF NOT EXISTS `hj_task_completions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judge_name` VARCHAR(255) NOT NULL,
  `registration_id` INT UNSIGNED NOT NULL,
  `task_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(50) DEFAULT 'completed',
  `completed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_completion` (`judge_name`, `registration_id`, `task_id`),
  INDEX `idx_completion_team` (`registration_id`),
  INDEX `idx_completion_task` (`task_id`),
  CONSTRAINT `fk_completion_team` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_completion_task` FOREIGN KEY (`task_id`) REFERENCES `hj_tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Setup ----------

-- Which version of this file the database matches
CREATE TABLE IF NOT EXISTS `schema_info` (
  `name` VARCHAR(40) NOT NULL,
  `value` VARCHAR(190) NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Starting data: 6 tracks and 18 problem statements ----------
-- Edit these in Admin > Tracks. The site only adds them to an empty database.

INSERT IGNORE INTO `tracks` (`slug`, `category`, `name`, `icon`, `tint`, `ps_count`, `summary`, `sort_order`, `is_active`) VALUES
('ai-ml', 'Software', 'AI & Machine Learning', 'brain-circuit', '#DCEAFB', 3, 'Applied LLMs, computer vision, and vernacular intelligence for real workflows.', 1, 1),
('web3', 'Software', 'Web3 & Digital Trust', 'blocks', '#E4F4D6', 3, 'Verifiable credentials, supply-chain provenance, and decentralized identity.', 2, 1),
('fintech', 'Software', 'FinTech & Digital Payments', 'landmark', '#D6F0E0', 3, 'UPI-native tools, micro-credit scoring, and student personal finance.', 3, 1),
('healthtech', 'Hardware', 'HealthTech & BioTech', 'heart-pulse', '#E3E9F8', 3, 'Preventive diagnostics, maternal care, and connected medical devices.', 4, 1),
('smart-campus', 'Hardware', 'Smart Campus & IoT', 'cpu', '#CDE8F5', 3, 'Energy monitoring, smart mobility, and connected university infrastructure.', 5, 1),
('open-innovation', 'Software', 'Open Innovation', 'lightbulb', '#DCEAFB', 3, 'Wildcard ideas across EdTech, AgriTech, Climate, and developer tooling.', 6, 1);

INSERT IGNORE INTO `problem_statements` (`track_slug`, `ps_no`, `title`, `description`, `sort_order`, `is_active`) VALUES
('ai-ml', 'AI-01', 'Multilingual Voice Assistant for Rural Healthcare Triage', 'Build a Hindi/Mewari voice-first triage assistant that maps symptoms to nearby PHC guidance offline.', 1, 1),
('ai-ml', 'AI-02', 'Automated Lab Report & Assignment Feedback Engine', 'Create an AI rubric evaluator that gives instant code & lab report feedback to university students.', 2, 1),
('ai-ml', 'AI-03', 'Visual Defect Detection for Bhilwara Textile Looms', 'Use lightweight computer vision to detect fabric weaving defects in real time on low-cost cameras.', 3, 1),

('web3', 'WEB3-01', 'Tamper-Proof Academic Transcript & Degree Verification', 'Issue and verify university mark sheets and hackathon certificates using verifiable credentials.', 1, 1),
('web3', 'WEB3-02', 'Transparent Textile & Craft Origin Tracking for MSMEs', 'Track raw yarn to finished garment provenance with QR-scannable on-chain checkpoints.', 2, 1),
('web3', 'WEB3-03', 'Decentralized Campus Lost & Found Escrow', 'Zero-trust bounty & return verification protocol for campus IDs, laptops, and accessories.', 3, 1),

('fintech', 'FIN-01', 'Cash-Flow & GST Assistant for Tier-2/3 Merchants', 'Automate daily UPI ledger reconciliation and monthly GST filing reminders for small shopkeepers.', 1, 1),
('fintech', 'FIN-02', 'Fraud-Aware UPI Split & Hostel Expense Ledger', 'Smart group expense splitter with anomaly alerts for duplicate or suspicious payment requests.', 2, 1),
('fintech', 'FIN-03', 'Micro-Scholarship & Milestone Grant Disburser', 'Transparent milestone-based student project funding with automated receipt verification.', 3, 1),

('healthtech', 'HLT-01', 'Offline-First Vitals Sync for Primary Health Centres', 'Record BP, SpO2, and maternal health checkups offline and sync automatically over 2G/3G.', 1, 1),
('healthtech', 'HLT-02', 'Medication Adherence Tracker for Elderly Patients', 'Voice reminders, pill-strip photo verification, and family caregiver alerts in regional languages.', 2, 1),
('healthtech', 'HLT-03', 'Campus Mental Wellness & Early Burnout Companion', 'Private mood check-ins, guided breathing, and anonymous counsellor slot booking for students.', 3, 1),

('smart-campus', 'IOT-01', 'Solar Microgrid & Hostel Power Anomaly Dashboard', 'Monitor hostel energy load, detect idle AC/lab waste, and forecast solar generation.', 1, 1),
('smart-campus', 'IOT-02', 'Real-Time Campus Shuttle & Lab Equipment Booking', 'Live GPS shuttle ETA and QR-based reservation for 3D printers, oscilloscopes, and robotics kits.', 2, 1),
('smart-campus', 'IOT-03', 'Smart Water Tank & Borewell Level Telemetry', 'Ultrasonic level sensing with leak alerts and automated pump scheduling across campus blocks.', 3, 1),

('open-innovation', 'OPEN-01', 'Water-Table & Soil Moisture Advisor for Mewar Farmers', 'Combine satellite weather data and soil inputs to recommend irrigation and crop cycles.', 1, 1),
('open-innovation', 'OPEN-02', 'Accessible Sign-Language to Speech Classroom Bridge', 'Real-time gesture-to-text/speech translator to make university lectures inclusive.', 2, 1),
('open-innovation', 'OPEN-03', 'Open Wildcard — Pitch Your Own High-Impact Prototype', 'Propose and build an original software or hardware solution solving a verified real-world problem.', 3, 1);
