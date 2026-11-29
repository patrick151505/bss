/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `eb_accountable_officers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_accountable_officers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `fidelity_bond_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `subject_type` varchar(50) DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_activity_logs_action_created_at_index` (`action`,`created_at`),
  KEY `eb_activity_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `eb_activity_logs_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_address`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_address` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(250) NOT NULL,
  `is_subd` int(11) NOT NULL DEFAULT 0,
  `rules_required` varchar(250) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_approval_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_approval_status` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(250) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_backups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `files_count` int(10) unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'running',
  `drive_status` varchar(20) DEFAULT NULL,
  `drive_file_id` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `triggered_by` bigint(20) unsigned DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `deleted_local_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_backups_status_started_at_index` (`status`,`started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_blotter_action_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_blotter_action_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `action_id` int(11) NOT NULL,
  `blotter_id` int(11) NOT NULL,
  `outcome` varchar(30) NOT NULL,
  `complainant_attendance` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`complainant_attendance`)),
  `respondent_attendance` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`respondent_attendance`)),
  `notes` longtext DEFAULT NULL,
  `photos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`photos`)),
  `saved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `eb_blotter_action_versions_action_id_index` (`action_id`),
  KEY `eb_blotter_action_versions_blotter_id_index` (`blotter_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_blotter_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_blotter_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `blotter_id` bigint(20) unsigned NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `scheduled_date` date NOT NULL,
  `scheduled_time` time DEFAULT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `conducted_by` varchar(255) DEFAULT NULL,
  `outcome` varchar(30) NOT NULL DEFAULT 'pending',
  `complainant_attendance` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`complainant_attendance`)),
  `respondent_attendance` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`respondent_attendance`)),
  `notes` text DEFAULT NULL,
  `photos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`photos`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_blotter_actions_blotter_id_scheduled_date_index` (`blotter_id`,`scheduled_date`),
  CONSTRAINT `eb_blotter_actions_blotter_id_foreign` FOREIGN KEY (`blotter_id`) REFERENCES `eb_blotters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_blotter_parties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_blotter_parties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `blotter_id` bigint(20) unsigned NOT NULL,
  `role` enum('complainant','respondent') NOT NULL,
  `citizen_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `contact` varchar(30) DEFAULT NULL,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_blotter_parties_blotter_id_role_index` (`blotter_id`,`role`),
  KEY `eb_blotter_parties_citizen_id_index` (`citizen_id`),
  CONSTRAINT `eb_blotter_parties_blotter_id_foreign` FOREIGN KEY (`blotter_id`) REFERENCES `eb_blotters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_blotters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_blotters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `blotter_no` varchar(20) NOT NULL,
  `filed_date` date NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time DEFAULT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'complaint',
  `incident_location` varchar(255) DEFAULT NULL,
  `complainant_name` varchar(255) NOT NULL,
  `complainant_address` varchar(255) DEFAULT NULL,
  `complainant_contact` varchar(30) DEFAULT NULL,
  `complainant_citizen_id` bigint(20) unsigned DEFAULT NULL,
  `respondent_name` varchar(255) NOT NULL,
  `respondent_address` varchar(255) DEFAULT NULL,
  `respondent_contact` varchar(30) DEFAULT NULL,
  `respondent_citizen_id` bigint(20) unsigned DEFAULT NULL,
  `narrative` text NOT NULL,
  `witnesses` text DEFAULT NULL,
  `attending_officer` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'filed',
  `action_taken` text DEFAULT NULL,
  `settled_date` date DEFAULT NULL,
  `referred_to` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `photos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`photos`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_blotters_blotter_no_unique` (`blotter_no`),
  KEY `eb_blotters_status_filed_date_index` (`status`,`filed_date`),
  KEY `eb_blotters_incident_date_index` (`incident_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` bigint(20) unsigned NOT NULL,
  `allocation_id` bigint(20) unsigned NOT NULL,
  `type` enum('supplemental','realignment_in','realignment_out') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `reference_no` varchar(255) DEFAULT NULL,
  `effectivity_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_budget_adjustments_fiscal_year_id_foreign` (`fiscal_year_id`),
  KEY `eb_budget_adjustments_allocation_id_foreign` (`allocation_id`),
  KEY `eb_budget_adjustments_created_by_foreign` (`created_by`),
  CONSTRAINT `eb_budget_adjustments_allocation_id_foreign` FOREIGN KEY (`allocation_id`) REFERENCES `eb_budget_allocations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_budget_adjustments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_budget_adjustments_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `eb_fiscal_years` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` bigint(20) unsigned NOT NULL,
  `program_id` bigint(20) unsigned NOT NULL,
  `object_class` enum('PS','MOOE','FE','CO') NOT NULL,
  `appropriation` decimal(15,2) NOT NULL DEFAULT 0.00,
  `computed_amount` decimal(15,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alloc_fy_prog_obj_unique` (`fiscal_year_id`,`program_id`,`object_class`),
  KEY `eb_budget_allocations_program_id_foreign` (`program_id`),
  CONSTRAINT `eb_budget_allocations_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `eb_fiscal_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_budget_allocations_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `eb_budget_programs` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_line_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_line_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` bigint(20) unsigned NOT NULL,
  `program_id` bigint(20) unsigned NOT NULL,
  `object_class` enum('PS','MOOE','FE','CO') NOT NULL,
  `name` varchar(255) NOT NULL,
  `object_code` varchar(20) DEFAULT NULL,
  `aip_code` varchar(20) DEFAULT NULL,
  `appropriation` decimal(15,2) DEFAULT NULL,
  `expected_result` text DEFAULT NULL,
  `performance_indicator` text DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `line_items_fy_aip_unique` (`fiscal_year_id`,`aip_code`),
  KEY `eb_budget_line_items_program_id_foreign` (`program_id`),
  KEY `eb_budget_line_items_aip_code_index` (`aip_code`),
  CONSTRAINT `eb_budget_line_items_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `eb_fiscal_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_budget_line_items_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `eb_budget_programs` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `module` varchar(50) NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `eb_budget_logs_module_created_at_index` (`module`,`created_at`),
  KEY `eb_budget_logs_action_created_at_index` (`action`,`created_at`),
  KEY `eb_budget_logs_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_programs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `section_label` varchar(8) DEFAULT NULL,
  `special_fund` enum('dev_fund','sk_fund','calamity','gad') DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_budget_programs_parent_id_foreign` (`parent_id`),
  CONSTRAINT `eb_budget_programs_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `eb_budget_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `barangay_name` varchar(255) DEFAULT NULL,
  `municipality` varchar(255) DEFAULT NULL,
  `province` varchar(255) DEFAULT NULL,
  `treasurer_name` varchar(255) DEFAULT NULL,
  `treasurer_position` varchar(255) DEFAULT 'Barangay Treasurer',
  `appropriation_chairman` varchar(255) DEFAULT NULL,
  `appropriation_chairman_position` varchar(255) DEFAULT NULL,
  `punong_barangay` varchar(255) DEFAULT NULL,
  `fund_account_no` varchar(255) DEFAULT NULL,
  `dev_fund_rate` decimal(5,2) NOT NULL DEFAULT 20.00,
  `dev_fund_base` varchar(30) NOT NULL DEFAULT 'nta',
  `sk_fund_rate` decimal(5,2) NOT NULL DEFAULT 10.00,
  `sk_fund_base` varchar(30) NOT NULL DEFAULT 'general_fund',
  `calamity_rate` decimal(5,2) NOT NULL DEFAULT 5.00,
  `calamity_base` varchar(30) NOT NULL DEFAULT 'regular_sources',
  `gad_rate` decimal(5,2) NOT NULL DEFAULT 5.00,
  `gad_base` varchar(30) NOT NULL DEFAULT 'total_budget',
  `petty_cash_fund_limit` decimal(15,2) NOT NULL DEFAULT 5000.00,
  `ca_deadline_days_local` tinyint(3) unsigned NOT NULL DEFAULT 60,
  `ca_deadline_days_travel` tinyint(3) unsigned NOT NULL DEFAULT 90,
  `voucher_prefix_dv` varchar(20) NOT NULL DEFAULT 'DV',
  `voucher_prefix_pcv` varchar(20) NOT NULL DEFAULT 'PCV',
  `voucher_prefix_payroll` varchar(20) NOT NULL DEFAULT 'PAY',
  `voucher_seq_padding` tinyint(3) unsigned NOT NULL DEFAULT 3,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `tin` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `line_of_business` varchar(255) DEFAULT NULL,
  `business_type` enum('individual','corporation','na') NOT NULL DEFAULT 'na',
  `vat_type` enum('vat','non_vat','exempt') NOT NULL DEFAULT 'non_vat',
  `provides` enum('goods','services','both') NOT NULL DEFAULT 'goods',
  `contact_person` varchar(255) DEFAULT NULL,
  `contact_no` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_budget_suppliers_tin_unique` (`tin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_template_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_template_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `template_id` bigint(20) unsigned NOT NULL,
  `program_id` bigint(20) unsigned NOT NULL,
  `object_class` enum('PS','MOOE','FE','CO') NOT NULL,
  `name` varchar(255) NOT NULL,
  `object_code` varchar(20) DEFAULT NULL,
  `aip_code` varchar(20) DEFAULT NULL,
  `expected_result` text DEFAULT NULL,
  `performance_indicator` text DEFAULT NULL,
  `group_label` varchar(255) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_budget_template_items_program_id_foreign` (`program_id`),
  KEY `eb_budget_template_items_object_code_foreign` (`object_code`),
  KEY `tpl_items_tpl_prog_cls_idx` (`template_id`,`program_id`,`object_class`),
  CONSTRAINT `eb_budget_template_items_object_code_foreign` FOREIGN KEY (`object_code`) REFERENCES `eb_coa_accounts` (`code`) ON DELETE SET NULL,
  CONSTRAINT `eb_budget_template_items_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `eb_budget_programs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_budget_template_items_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `eb_budget_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_transaction_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_transaction_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) unsigned NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_budget_transaction_attachments_transaction_id_foreign` (`transaction_id`),
  KEY `eb_budget_transaction_attachments_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `eb_budget_transaction_attachments_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `eb_budget_transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_budget_transaction_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_transaction_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_transaction_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) unsigned NOT NULL,
  `line_item_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_budget_transaction_lines_transaction_id_foreign` (`transaction_id`),
  KEY `eb_budget_transaction_lines_line_item_id_foreign` (`line_item_id`),
  CONSTRAINT `eb_budget_transaction_lines_line_item_id_foreign` FOREIGN KEY (`line_item_id`) REFERENCES `eb_budget_line_items` (`id`),
  CONSTRAINT `eb_budget_transaction_lines_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `eb_budget_transactions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_budget_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_budget_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` bigint(20) unsigned NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `voucher_type` enum('DV','PCV','Payroll') DEFAULT NULL,
  `voucher_no` varchar(50) DEFAULT NULL,
  `status` enum('draft','approved','paid','cancelled') NOT NULL DEFAULT 'draft',
  `fund_cluster` varchar(50) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `tax_withheld` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tax_type` varchar(30) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `payee` varchar(255) DEFAULT NULL,
  `payee_tin` varchar(50) DEFAULT NULL,
  `payee_address` text DEFAULT NULL,
  `payee_zip_code` varchar(10) DEFAULT NULL,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `mode_of_payment` enum('cash','check','bank_transfer') DEFAULT NULL,
  `check_no` varchar(100) DEFAULT NULL,
  `check_date` date DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `or_number` varchar(50) DEFAULT NULL,
  `or_date` date DEFAULT NULL,
  `approved_by` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `allocation_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_budget_transactions_recorded_by_foreign` (`recorded_by`),
  KEY `ebt_fy_type_date_idx` (`fiscal_year_id`,`type`,`transaction_date`),
  KEY `ebt_fy_cat_idx` (`fiscal_year_id`),
  KEY `eb_budget_transactions_allocation_id_foreign` (`allocation_id`),
  KEY `eb_budget_transactions_supplier_id_foreign` (`supplier_id`),
  CONSTRAINT `eb_budget_transactions_allocation_id_foreign` FOREIGN KEY (`allocation_id`) REFERENCES `eb_budget_allocations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_budget_transactions_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `eb_fiscal_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_budget_transactions_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_budget_transactions_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `eb_budget_suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_cash_advances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_cash_advances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ca_no` varchar(255) NOT NULL,
  `fiscal_year_id` bigint(20) unsigned NOT NULL,
  `officer_id` bigint(20) unsigned NOT NULL,
  `allocation_id` bigint(20) unsigned DEFAULT NULL,
  `purpose` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `date_granted` date NOT NULL,
  `deadline_date` date NOT NULL,
  `status` enum('open','liquidated','cancelled') NOT NULL DEFAULT 'open',
  `approved_by` varchar(255) DEFAULT NULL,
  `reference_no` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_cash_advances_ca_no_unique` (`ca_no`),
  KEY `eb_cash_advances_fiscal_year_id_foreign` (`fiscal_year_id`),
  KEY `eb_cash_advances_officer_id_foreign` (`officer_id`),
  KEY `eb_cash_advances_allocation_id_foreign` (`allocation_id`),
  KEY `eb_cash_advances_created_by_foreign` (`created_by`),
  CONSTRAINT `eb_cash_advances_allocation_id_foreign` FOREIGN KEY (`allocation_id`) REFERENCES `eb_budget_allocations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_cash_advances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_cash_advances_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `eb_fiscal_years` (`id`),
  CONSTRAINT `eb_cash_advances_officer_id_foreign` FOREIGN KEY (`officer_id`) REFERENCES `eb_accountable_officers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `qrcode` text NOT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` text DEFAULT NULL,
  `lname` varchar(100) NOT NULL,
  `suffix` varchar(250) DEFAULT '',
  `bday` date NOT NULL,
  `bplace` text NOT NULL,
  `contact` text DEFAULT NULL,
  `email` varchar(250) DEFAULT NULL,
  `gender` tinyint(1) NOT NULL DEFAULT 1,
  `civil_status` int(11) NOT NULL,
  `is_soloparents` int(11) DEFAULT NULL,
  `address` int(11) DEFAULT NULL,
  `no` varchar(50) DEFAULT NULL,
  `street` varchar(250) DEFAULT NULL,
  `blk` int(11) DEFAULT NULL,
  `lot` int(11) DEFAULT NULL,
  `phase` int(11) DEFAULT NULL,
  `year_stay` date DEFAULT NULL,
  `date_created` datetime NOT NULL,
  `date_approved` datetime DEFAULT NULL,
  `approval_status` int(11) NOT NULL DEFAULT 2,
  `date_last_updated` datetime NOT NULL,
  `user_id_approved` int(11) DEFAULT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `archive_reason` text DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `owner_status` tinyint(1) NOT NULL,
  `house_owner_name` varchar(150) DEFAULT NULL,
  `complete_address` text DEFAULT NULL,
  `voters` tinyint(1) NOT NULL DEFAULT 0,
  `is_notify` tinyint(1) DEFAULT 0,
  `is_id_release` tinyint(1) DEFAULT 0,
  `pricinct_no` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `is_download` int(11) NOT NULL DEFAULT 0,
  `is_verify` int(11) DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `ic_email` text DEFAULT NULL,
  `ic_fullname` text DEFAULT NULL,
  `ic_contact` text DEFAULT NULL,
  `ic_address` text DEFAULT NULL,
  `ic_relationship` text DEFAULT NULL,
  `is_pwd` int(11) NOT NULL,
  `citizenship` varchar(250) DEFAULT NULL,
  `occupation` varchar(250) DEFAULT NULL,
  `profile` varchar(250) DEFAULT NULL,
  `familyId` int(11) DEFAULT NULL,
  `isHead` tinyint(4) NOT NULL DEFAULT 0,
  `relationId` int(11) DEFAULT NULL,
  `is_walkin` tinyint(1) NOT NULL DEFAULT 0,
  `walkin_id_type` varchar(60) DEFAULT NULL,
  `walkin_id_number` varchar(60) DEFAULT NULL,
  `walkin_consent_at` datetime DEFAULT NULL,
  `bday_month` tinyint(3) unsigned GENERATED ALWAYS AS (month(`bday`)) STORED,
  `bday_day` tinyint(3) unsigned GENERATED ALWAYS AS (dayofmonth(`bday`)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id` (`id`),
  KEY `eb_citizen_qrcode_index` (`qrcode`(768)),
  KEY `eb_citizen_is_active_index` (`is_active`),
  KEY `eb_citizen_lname_fname_index` (`lname`,`fname`),
  KEY `eb_citizen_family_head_active_index` (`familyId`,`isHead`,`is_active`),
  KEY `eb_citizen_active_approval_index` (`is_active`,`approval_status`),
  KEY `eb_citizen_is_walkin_index` (`is_walkin`),
  KEY `eb_citizen_bday_md_index` (`bday_month`,`bday_day`,`is_active`,`is_walkin`,`voters`,`gender`,`address`,`bday`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen_holds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen_holds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `blotter_id` bigint(20) unsigned DEFAULT NULL,
  `placed_by` bigint(20) unsigned DEFAULT NULL,
  `placed_at` datetime NOT NULL,
  `lifted_by` bigint(20) unsigned DEFAULT NULL,
  `lifted_at` datetime DEFAULT NULL,
  `lift_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_citizen_holds_citizen_id_lifted_at_index` (`citizen_id`,`lifted_at`),
  KEY `eb_citizen_holds_blotter_id_index` (`blotter_id`),
  CONSTRAINT `eb_citizen_holds_citizen_id_foreign` FOREIGN KEY (`citizen_id`) REFERENCES `eb_citizen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen_id_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen_id_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `orientation_front` enum('landscape','portrait') NOT NULL DEFAULT 'landscape',
  `bg_front` varchar(255) DEFAULT NULL,
  `html_front` longtext DEFAULT NULL,
  `layout_front` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`layout_front`)),
  `css_front` longtext DEFAULT NULL,
  `js_front` longtext DEFAULT NULL,
  `orientation_back` enum('landscape','portrait') NOT NULL DEFAULT 'landscape',
  `bg_back` varchar(255) DEFAULT NULL,
  `html_back` longtext DEFAULT NULL,
  `layout_back` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`layout_back`)),
  `css_back` longtext DEFAULT NULL,
  `css_shared` longtext DEFAULT NULL,
  `js_shared` longtext DEFAULT NULL,
  `js_back` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen_ids`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen_ids` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(11) NOT NULL,
  `generated_by` bigint(20) unsigned DEFAULT NULL,
  `valid_until` date NOT NULL,
  `sig_front` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen_registrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `token_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `fname` varchar(250) NOT NULL,
  `mname` varchar(250) DEFAULT NULL,
  `lname` varchar(250) NOT NULL,
  `suffix` varchar(50) DEFAULT NULL,
  `bday` date NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`data`)),
  `photo` varchar(255) DEFAULT NULL,
  `citizen_id` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `reject_reason` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_citizen_registrations_token_id_index` (`token_id`),
  KEY `eb_citizen_registrations_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen_tag` (
  `citizen_id` int(11) NOT NULL,
  `tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`citizen_id`,`tag_id`),
  KEY `eb_citizen_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `eb_citizen_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `eb_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_citizen_update_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_citizen_update_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` bigint(20) unsigned NOT NULL,
  `kiosk_id` bigint(20) unsigned DEFAULT NULL,
  `changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`changes`)),
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reject_reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_citizen_update_requests_citizen_id_index` (`citizen_id`),
  KEY `eb_citizen_update_requests_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_civil`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_civil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(250) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_clearance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_clearance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fname` varchar(50) NOT NULL,
  `mname` varchar(50) DEFAULT NULL,
  `lname` varchar(50) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `address` int(11) NOT NULL,
  `pos` date NOT NULL,
  `bday` date NOT NULL,
  `bplace` varchar(150) NOT NULL,
  `gender` text NOT NULL,
  `purpose` varchar(100) NOT NULL,
  `remarks` varchar(250) DEFAULT NULL,
  `civilstatus` int(11) NOT NULL,
  `ctc` varchar(250) DEFAULT NULL,
  `date_issue` varchar(50) NOT NULL,
  `given_by` int(11) NOT NULL,
  `blk` int(11) DEFAULT NULL,
  `lot` int(11) DEFAULT NULL,
  `phase` int(11) DEFAULT NULL,
  `complete_address` varchar(250) DEFAULT NULL,
  `no` int(11) DEFAULT NULL,
  `street` varchar(250) DEFAULT NULL,
  `citizen_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_coa_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_coa_accounts` (
  `code` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `account_type` enum('Asset','Liability','Equity','Income','Expense') NOT NULL,
  `account_group` varchar(120) DEFAULT NULL,
  `object_class` enum('PS','MOOE','FE','CO') DEFAULT NULL,
  `is_budgetable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`code`),
  KEY `eb_coa_accounts_account_type_index` (`account_type`),
  KEY `eb_coa_accounts_object_class_index` (`object_class`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_deleted_citizens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_deleted_citizens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(10) unsigned NOT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` varchar(255) DEFAULT NULL,
  `lname` varchar(100) NOT NULL,
  `suffix` varchar(50) DEFAULT NULL,
  `bday` date DEFAULT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot`)),
  `reason` text NOT NULL,
  `orphaned` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`orphaned`)),
  `deleted_by` bigint(20) unsigned DEFAULT NULL,
  `deleted_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_deleted_citizens_deleted_by_foreign` (`deleted_by`),
  KEY `eb_deleted_citizens_deleted_at_index` (`deleted_at`),
  KEY `eb_deleted_citizens_citizen_id_index` (`citizen_id`),
  CONSTRAINT `eb_deleted_citizens_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_document_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_document_fields` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_type_id` bigint(20) unsigned NOT NULL,
  `field_key` varchar(255) NOT NULL,
  `field_label` varchar(255) NOT NULL,
  `field_type` varchar(255) NOT NULL DEFAULT 'text',
  `column_width` tinyint(3) unsigned NOT NULL DEFAULT 12,
  `field_options` text DEFAULT NULL,
  `default_value` varchar(255) DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_document_fields_document_type_id_foreign` (`document_type_id`),
  CONSTRAINT `eb_document_fields_document_type_id_foreign` FOREIGN KEY (`document_type_id`) REFERENCES `eb_document_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_document_purposes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_document_purposes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_document_purposes_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_document_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_document_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_type_id` bigint(20) unsigned NOT NULL,
  `doc_number` int(10) unsigned DEFAULT NULL,
  `citizen_id` bigint(20) unsigned NOT NULL,
  `care_of_citizen_id` int(11) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `source` varchar(20) NOT NULL DEFAULT 'counter',
  `kiosk_id` bigint(20) unsigned DEFAULT NULL,
  `queue_no` varchar(10) DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `custom_fields` text DEFAULT NULL,
  `body_override` longtext DEFAULT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fee_paid` tinyint(1) NOT NULL DEFAULT 0,
  `amount_paid` decimal(10,2) DEFAULT NULL,
  `or_number` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `voided_by` bigint(20) unsigned DEFAULT NULL,
  `template_version_id` bigint(20) unsigned DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `print_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_document_requests_document_type_id_foreign` (`document_type_id`),
  KEY `eb_document_requests_template_version_id_foreign` (`template_version_id`),
  KEY `eb_document_requests_source_index` (`source`),
  KEY `eb_document_requests_care_of_citizen_id_index` (`care_of_citizen_id`),
  CONSTRAINT `eb_document_requests_document_type_id_foreign` FOREIGN KEY (`document_type_id`) REFERENCES `eb_document_types` (`id`),
  CONSTRAINT `eb_document_requests_template_version_id_foreign` FOREIGN KEY (`template_version_id`) REFERENCES `eb_document_template_versions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_document_template_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_document_template_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_template_id` bigint(20) unsigned NOT NULL,
  `version` smallint(5) unsigned NOT NULL DEFAULT 1,
  `paper_bg` varchar(255) DEFAULT NULL,
  `paper_size` varchar(255) NOT NULL DEFAULT 'a4',
  `orientation` varchar(255) NOT NULL DEFAULT 'portrait',
  `padding_top` smallint(5) unsigned NOT NULL DEFAULT 160,
  `padding_bottom` smallint(5) unsigned NOT NULL DEFAULT 72,
  `padding_left` smallint(5) unsigned NOT NULL DEFAULT 72,
  `padding_right` smallint(5) unsigned NOT NULL DEFAULT 72,
  `change_note` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_document_template_versions_document_template_id_foreign` (`document_template_id`),
  KEY `eb_document_template_versions_created_by_foreign` (`created_by`),
  CONSTRAINT `eb_document_template_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_document_template_versions_document_template_id_foreign` FOREIGN KEY (`document_template_id`) REFERENCES `eb_document_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_document_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_document_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `paper_bg` varchar(255) DEFAULT NULL,
  `paper_size` varchar(255) NOT NULL DEFAULT 'a4',
  `orientation` varchar(255) NOT NULL DEFAULT 'portrait',
  `padding_top` smallint(5) unsigned NOT NULL DEFAULT 160,
  `padding_bottom` smallint(5) unsigned NOT NULL DEFAULT 72,
  `padding_left` smallint(5) unsigned NOT NULL DEFAULT 72,
  `padding_right` smallint(5) unsigned NOT NULL DEFAULT 72,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `current_version_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_document_templates_current_version_id_foreign` (`current_version_id`),
  CONSTRAINT `eb_document_templates_current_version_id_foreign` FOREIGN KEY (`current_version_id`) REFERENCES `eb_document_template_versions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_document_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_document_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_template_id` bigint(20) unsigned DEFAULT NULL,
  `document_template_version_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `short_name` varchar(255) DEFAULT NULL,
  `prefix` varchar(20) NOT NULL,
  `color` varchar(7) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `template_body` longtext DEFAULT NULL,
  `allow_body_edit` tinyint(1) NOT NULL DEFAULT 0,
  `header_style` varchar(255) NOT NULL DEFAULT 'classic',
  `paper_bg` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `allow_walkin` tinyint(1) NOT NULL DEFAULT 1,
  `allow_kiosk` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_document_types_prefix_unique` (`prefix`),
  UNIQUE KEY `eb_document_types_color_unique` (`color`),
  KEY `eb_document_types_document_template_id_foreign` (`document_template_id`),
  KEY `eb_document_types_document_template_version_id_foreign` (`document_template_version_id`),
  CONSTRAINT `eb_document_types_document_template_id_foreign` FOREIGN KEY (`document_template_id`) REFERENCES `eb_document_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_document_types_document_template_version_id_foreign` FOREIGN KEY (`document_template_version_id`) REFERENCES `eb_document_template_versions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_event`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_event` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `venue` varchar(200) DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_start` time DEFAULT NULL,
  `event_end` time DEFAULT NULL,
  `cover_photo` varchar(255) DEFAULT NULL,
  `raffle_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `allow_winner_repeat` tinyint(4) NOT NULL DEFAULT 0,
  `allow_kiosk` tinyint(1) NOT NULL DEFAULT 0,
  `allowed_addresses` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allowed_addresses`)),
  `eligibility` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`eligibility`)),
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `reopened_at` datetime DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `date_created` datetime NOT NULL,
  `date_updated` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_event_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_event_attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `eventId` int(11) NOT NULL,
  `citizenId` int(11) NOT NULL,
  `time_in` datetime NOT NULL,
  `method` enum('qr','manual','bulk','kiosk') NOT NULL DEFAULT 'manual',
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_event_attendance_eventid_citizenid_unique` (`eventId`,`citizenId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_event_winner`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_event_winner` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `eventId` int(11) NOT NULL,
  `citizenId` int(11) NOT NULL,
  `round` int(11) NOT NULL,
  `prize_label` varchar(200) DEFAULT NULL,
  `drawn_at` datetime NOT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `claimed_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_family`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_family` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `householdId` int(11) NOT NULL,
  `citizenId` int(11) NOT NULL,
  `monthly_income` decimal(12,2) DEFAULT NULL,
  `income_class` varchar(20) DEFAULT NULL,
  `income_updated_at` datetime DEFAULT NULL,
  `income_updated_by` bigint(20) unsigned DEFAULT NULL,
  `date_created` datetime NOT NULL,
  `date_last_updated` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_fiscal_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_fiscal_years` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `year` smallint(6) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `beginning_cash_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_fiscal_years_year_unique` (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_health_checkup_medicines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_health_checkup_medicines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checkup_id` bigint(20) unsigned NOT NULL,
  `item_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `instructions` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_health_checkup_medicines_checkup_id_foreign` (`checkup_id`),
  CONSTRAINT `eb_health_checkup_medicines_checkup_id_foreign` FOREIGN KEY (`checkup_id`) REFERENCES `eb_health_checkups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_health_checkup_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_health_checkup_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_health_checkup_types_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_health_checkups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_health_checkups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(11) DEFAULT NULL,
  `patient_name` varchar(255) DEFAULT NULL,
  `patient_age` tinyint(3) unsigned DEFAULT NULL,
  `patient_sex` varchar(1) DEFAULT NULL,
  `checked_at` datetime NOT NULL,
  `checkup_type` varchar(100) DEFAULT NULL,
  `attended_by` varchar(255) DEFAULT NULL,
  `prescriber_license` varchar(50) DEFAULT NULL,
  `prescriber_ptr` varchar(50) DEFAULT NULL,
  `bp_systolic` smallint(5) unsigned DEFAULT NULL,
  `bp_diastolic` smallint(5) unsigned DEFAULT NULL,
  `pulse` smallint(5) unsigned DEFAULT NULL,
  `resp_rate` smallint(5) unsigned DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `o2_sat` tinyint(3) unsigned DEFAULT NULL,
  `weight_kg` decimal(5,1) DEFAULT NULL,
  `height_cm` decimal(5,1) DEFAULT NULL,
  `blood_sugar` decimal(5,1) DEFAULT NULL,
  `sugar_fasting` tinyint(1) NOT NULL DEFAULT 0,
  `complaint` text DEFAULT NULL,
  `findings` text DEFAULT NULL,
  `advice` text DEFAULT NULL,
  `referred_to` varchar(255) DEFAULT NULL,
  `follow_up_on` date DEFAULT NULL,
  `release_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_health_checkups_created_by_foreign` (`created_by`),
  KEY `eb_health_checkups_updated_by_foreign` (`updated_by`),
  KEY `eb_health_checkups_checked_at_index` (`checked_at`),
  KEY `eb_health_checkups_follow_up_on_index` (`follow_up_on`),
  KEY `eb_health_checkups_citizen_id_index` (`citizen_id`),
  KEY `eb_health_checkups_checkup_type_index` (`checkup_type`),
  CONSTRAINT `eb_health_checkups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_health_checkups_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_health_prescriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_health_prescriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checkup_id` bigint(20) unsigned NOT NULL,
  `medicine` varchar(255) NOT NULL,
  `quantity` varchar(50) DEFAULT NULL,
  `sig` varchar(255) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_health_prescriptions_checkup_id_foreign` (`checkup_id`),
  CONSTRAINT `eb_health_prescriptions_checkup_id_foreign` FOREIGN KEY (`checkup_id`) REFERENCES `eb_health_checkups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_household`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_household` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `addressId` int(11) NOT NULL,
  `blk` int(11) DEFAULT NULL,
  `lot` int(11) DEFAULT NULL,
  `phaseStreet` varchar(100) DEFAULT NULL,
  `no` varchar(100) DEFAULT NULL,
  `internal` varchar(99) DEFAULT NULL,
  `completeAdress` text DEFAULT NULL,
  `citizenHeadId` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `archived_at` timestamp NULL DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `date_created` datetime NOT NULL,
  `date_lastupdated` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_household_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_income_estimates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_income_estimates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` bigint(20) unsigned NOT NULL,
  `source_type` enum('nta','rpt','clearance','other') NOT NULL DEFAULT 'other',
  `source_label` varchar(255) NOT NULL,
  `estimated_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `two_years_ago_actual` decimal(15,2) DEFAULT NULL,
  `prior_year_actual` decimal(15,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_income_estimates_fiscal_year_id_source_label_unique` (`fiscal_year_id`,`source_label`),
  CONSTRAINT `eb_income_estimates_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `eb_fiscal_years` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(255) DEFAULT 'mgc_box_line',
  `color` varchar(255) DEFAULT 'primary',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_medicine` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_inventory_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `sku` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `unit` varchar(255) NOT NULL DEFAULT 'pcs',
  `description` text DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `low_stock_threshold` int(11) NOT NULL DEFAULT 10,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 0,
  `is_rentable` tinyint(1) NOT NULL DEFAULT 0,
  `is_schedulable` tinyint(1) NOT NULL DEFAULT 0,
  `schedule_color` varchar(7) DEFAULT NULL,
  `schedule_buffer_days` smallint(5) unsigned NOT NULL DEFAULT 3,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_inventory_items_sku_unique` (`sku`),
  KEY `eb_inventory_items_category_id_foreign` (`category_id`),
  CONSTRAINT `eb_inventory_items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `eb_inventory_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_release_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_release_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `release_id` bigint(20) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_inventory_release_items_release_id_foreign` (`release_id`),
  KEY `eb_inventory_release_items_item_id_foreign` (`item_id`),
  CONSTRAINT `eb_inventory_release_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `eb_inventory_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_inventory_release_items_release_id_foreign` FOREIGN KEY (`release_id`) REFERENCES `eb_inventory_releases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_releases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_releases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(11) NOT NULL,
  `released_by` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `purpose` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_inventory_releases_citizen_id_foreign` (`citizen_id`),
  KEY `eb_inventory_releases_released_by_foreign` (`released_by`),
  KEY `eb_inventory_releases_approved_by_foreign` (`approved_by`),
  CONSTRAINT `eb_inventory_releases_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_inventory_releases_citizen_id_foreign` FOREIGN KEY (`citizen_id`) REFERENCES `eb_citizen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_inventory_releases_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_rental_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_rental_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rental_id` bigint(20) unsigned NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `quantity_returned` int(10) unsigned NOT NULL DEFAULT 0,
  `condition_out` enum('good','fair','damaged') NOT NULL DEFAULT 'good',
  `condition_in` enum('good','fair','damaged','lost') DEFAULT NULL,
  `condition_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_inventory_rental_items_item_id_foreign` (`item_id`),
  KEY `eb_inventory_rental_items_rental_id_item_id_index` (`rental_id`,`item_id`),
  CONSTRAINT `eb_inventory_rental_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `eb_inventory_items` (`id`),
  CONSTRAINT `eb_inventory_rental_items_rental_id_foreign` FOREIGN KEY (`rental_id`) REFERENCES `eb_inventory_rentals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_rentals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_rentals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(10) unsigned NOT NULL,
  `released_by` bigint(20) unsigned NOT NULL,
  `status` enum('scheduled','out','returned','cancelled') NOT NULL DEFAULT 'scheduled',
  `borrowed_on` date NOT NULL,
  `due_on` date NOT NULL,
  `returned_on` date DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `rental_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deposit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fee_paid` tinyint(1) NOT NULL DEFAULT 0,
  `deposit_refunded` tinyint(1) NOT NULL DEFAULT 0,
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_inventory_rentals_released_by_foreign` (`released_by`),
  KEY `eb_inventory_rentals_received_by_foreign` (`received_by`),
  KEY `eb_inventory_rentals_citizen_id_index` (`citizen_id`),
  KEY `eb_inventory_rentals_status_due_on_index` (`status`,`due_on`),
  CONSTRAINT `eb_inventory_rentals_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_inventory_rentals_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `citizen_id` bigint(20) unsigned DEFAULT NULL,
  `requester_name` varchar(150) DEFAULT NULL,
  `contact` varchar(30) DEFAULT NULL,
  `purpose` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'reserved',
  `cancel_reason` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_inventory_schedules_item_id_status_start_at_end_at_index` (`item_id`,`status`,`start_at`,`end_at`),
  KEY `eb_inventory_schedules_citizen_id_index` (`citizen_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_inventory_stock_ins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_inventory_stock_ins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL DEFAULT 'stock_in',
  `item_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `quantity_before` int(11) DEFAULT NULL,
  `source` varchar(255) DEFAULT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_inventory_stock_ins_item_id_foreign` (`item_id`),
  KEY `eb_inventory_stock_ins_created_by_foreign` (`created_by`),
  CONSTRAINT `eb_inventory_stock_ins_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_inventory_stock_ins_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `eb_inventory_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_kiosk_slides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_kiosk_slides` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `image` varchar(255) NOT NULL,
  `caption` varchar(200) DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_kiosks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_kiosks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `secret` varchar(64) DEFAULT NULL,
  `pair_code` varchar(64) DEFAULT NULL,
  `pair_expires_at` timestamp NULL DEFAULT NULL,
  `paired_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `registration_token_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_kiosks_pair_code_unique` (`pair_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_legislation_authors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_legislation_authors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legislation_id` bigint(20) unsigned NOT NULL,
  `official_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'author',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_legislation_authors_legislation_id_foreign` (`legislation_id`),
  KEY `eb_legislation_authors_official_id_foreign` (`official_id`),
  CONSTRAINT `eb_legislation_authors_legislation_id_foreign` FOREIGN KEY (`legislation_id`) REFERENCES `eb_legislations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_legislation_authors_official_id_foreign` FOREIGN KEY (`official_id`) REFERENCES `eb_officials` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_legislation_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_legislation_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legislation_id` bigint(20) unsigned NOT NULL,
  `event` varchar(30) NOT NULL,
  `event_date` date NOT NULL,
  `remarks` text DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_legislation_events_legislation_id_foreign` (`legislation_id`),
  KEY `eb_legislation_events_user_id_foreign` (`user_id`),
  CONSTRAINT `eb_legislation_events_legislation_id_foreign` FOREIGN KEY (`legislation_id`) REFERENCES `eb_legislations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_legislation_events_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_legislations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_legislations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL,
  `number` varchar(50) NOT NULL,
  `series_year` smallint(5) unsigned NOT NULL,
  `title` varchar(500) NOT NULL,
  `summary` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `date_introduced` date DEFAULT NULL,
  `date_approved` date DEFAULT NULL,
  `date_effective` date DEFAULT NULL,
  `votes_yes` smallint(5) unsigned DEFAULT NULL,
  `votes_no` smallint(5) unsigned DEFAULT NULL,
  `votes_abstain` smallint(5) unsigned DEFAULT NULL,
  `amends_id` bigint(20) unsigned DEFAULT NULL,
  `repealed_by_id` bigint(20) unsigned DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_legislations_type_number_unique` (`type`,`number`),
  KEY `eb_legislations_amends_id_foreign` (`amends_id`),
  KEY `eb_legislations_repealed_by_id_foreign` (`repealed_by_id`),
  KEY `eb_legislations_created_by_foreign` (`created_by`),
  KEY `eb_legislations_updated_by_foreign` (`updated_by`),
  KEY `eb_legislations_status_series_year_index` (`status`,`series_year`),
  CONSTRAINT `eb_legislations_amends_id_foreign` FOREIGN KEY (`amends_id`) REFERENCES `eb_legislations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_legislations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_legislations_repealed_by_id_foreign` FOREIGN KEY (`repealed_by_id`) REFERENCES `eb_legislations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_legislations_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_liquidation_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_liquidation_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `liquidation_report_id` bigint(20) unsigned NOT NULL,
  `or_no` varchar(255) DEFAULT NULL,
  `receipt_date` date DEFAULT NULL,
  `particulars` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_liquidation_lines_liquidation_report_id_foreign` (`liquidation_report_id`),
  CONSTRAINT `eb_liquidation_lines_liquidation_report_id_foreign` FOREIGN KEY (`liquidation_report_id`) REFERENCES `eb_liquidation_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_liquidation_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_liquidation_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cash_advance_id` bigint(20) unsigned NOT NULL,
  `liquidation_date` date NOT NULL,
  `total_expenses` decimal(15,2) NOT NULL DEFAULT 0.00,
  `refund_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `refund_or_no` varchar(255) DEFAULT NULL,
  `status` enum('draft','closed') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_liquidation_reports_cash_advance_id_unique` (`cash_advance_id`),
  KEY `eb_liquidation_reports_created_by_foreign` (`created_by`),
  CONSTRAINT `eb_liquidation_reports_cash_advance_id_foreign` FOREIGN KEY (`cash_advance_id`) REFERENCES `eb_cash_advances` (`id`),
  CONSTRAINT `eb_liquidation_reports_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_login_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `event` varchar(20) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `eb_login_logs_user_id_foreign` (`user_id`),
  KEY `eb_login_logs_event_created_at_index` (`event`,`created_at`),
  KEY `eb_login_logs_created_at_index` (`created_at`),
  KEY `eb_login_logs_email_index` (`email`),
  CONSTRAINT `eb_login_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `citizen_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `dateTime` datetime NOT NULL,
  `type` int(11) NOT NULL,
  `table_id` int(11) NOT NULL,
  `table_name` varchar(250) NOT NULL,
  `fields` text NOT NULL,
  `action` varchar(250) NOT NULL,
  `note` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_officials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_officials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_pet_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_pet_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_pet_categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_pets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_pets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `citizen_id` int(11) NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `breed` varchar(100) DEFAULT NULL,
  `sex` varchar(10) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `is_neutered` tinyint(1) NOT NULL DEFAULT 0,
  `last_vaccinated_on` date DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_pets_category_id_foreign` (`category_id`),
  KEY `eb_pets_created_by_foreign` (`created_by`),
  KEY `eb_pets_updated_by_foreign` (`updated_by`),
  KEY `eb_pets_citizen_id_foreign` (`citizen_id`),
  KEY `eb_pets_status_category_id_index` (`status`,`category_id`),
  CONSTRAINT `eb_pets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `eb_pet_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_pets_citizen_id_foreign` FOREIGN KEY (`citizen_id`) REFERENCES `eb_citizen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_pets_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eb_pets_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_purpose`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_purpose` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_date` datetime NOT NULL,
  `user_created` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_registration_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_registration_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(64) NOT NULL,
  `label` varchar(150) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `max_uses` int(10) unsigned DEFAULT NULL,
  `uses` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eb_registration_tokens_token_unique` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_relation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_relation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_saved_filters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_saved_filters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `module` varchar(40) NOT NULL DEFAULT 'citizens',
  `name` varchar(80) NOT NULL,
  `query` text NOT NULL,
  `is_shared` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eb_saved_filters_module_is_shared_index` (`module`,`is_shared`),
  KEY `eb_saved_filters_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `barangay_name` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `municipality` varchar(255) DEFAULT NULL,
  `province` varchar(255) DEFAULT NULL,
  `contact` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `municipal_logo` varchar(500) DEFAULT NULL,
  `captain_name` varchar(255) DEFAULT NULL,
  `captain_position` varchar(100) NOT NULL DEFAULT 'Barangay Captain',
  `captain_signature` varchar(255) DEFAULT NULL,
  `citizen_id_prefix` varchar(20) NOT NULL DEFAULT 'EBT',
  `citizen_id_digits` tinyint(4) NOT NULL DEFAULT 6,
  `id_validity` varchar(4) NOT NULL DEFAULT '2y',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `blotter_paper_template_id` bigint(20) unsigned DEFAULT NULL,
  `blotter_paper_version_id` bigint(20) unsigned DEFAULT NULL,
  `inventory_paper_template_id` bigint(20) unsigned DEFAULT NULL,
  `inventory_paper_version_id` bigint(20) unsigned DEFAULT NULL,
  `fees_paper_template_id` bigint(20) unsigned DEFAULT NULL,
  `fees_paper_version_id` bigint(20) unsigned DEFAULT NULL,
  `health_paper_template_id` bigint(20) unsigned DEFAULT NULL,
  `health_paper_version_id` bigint(20) unsigned DEFAULT NULL,
  `income_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `poverty_threshold` decimal(10,2) DEFAULT NULL,
  `citizen_field_rules` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`citizen_field_rules`)),
  `backup_google` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `color` varchar(7) NOT NULL DEFAULT '#6366f1',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eb_user_zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eb_user_zones` (
  `user_id` bigint(20) unsigned NOT NULL,
  `address_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`address_id`),
  KEY `eb_user_zones_address_id_index` (`address_id`),
  CONSTRAINT `eb_user_zones_address_id_foreign` FOREIGN KEY (`address_id`) REFERENCES `eb_address` (`id`) ON DELETE CASCADE,
  CONSTRAINT `eb_user_zones_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `landing_route` varchar(255) DEFAULT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2014_10_12_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2014_10_12_100000_create_password_reset_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2014_10_12_200000_add_two_factor_columns_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2019_08_19_000000_create_failed_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2026_05_24_000001_create_eb_civil_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2026_05_24_000002_create_eb_approval_status_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2026_05_24_000003_create_eb_address_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2026_05_24_000004_create_eb_citizen_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2026_05_24_051423_create_permission_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2026_06_11_000001_create_eb_activity_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2026_06_11_000002_create_eb_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2026_06_11_000003_create_eb_officials_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2026_06_11_000004_add_municipal_logo_to_eb_settings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2026_06_11_000005_create_eb_fiscal_years_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2026_06_11_000006_create_eb_budget_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2026_06_11_000007_create_eb_budget_allocations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2026_06_11_000008_create_eb_budget_transactions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2026_06_11_000009_refactor_budget_transactions_add_line_items',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2026_06_11_000010_add_dv_fields_to_eb_budget_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2026_06_11_000011_create_eb_units_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2026_06_11_000012_create_eb_fund_clusters_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2026_06_11_000013_create_eb_budget_transaction_attachments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2026_06_11_000014_create_eb_budget_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2026_06_11_000015_create_eb_compliance_deadlines_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2026_06_12_000001_create_eb_blotters_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2026_06_12_000002_add_citizen_ids_to_eb_blotters',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2026_06_12_000003_create_eb_budget_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2026_06_12_000004_simplify_eb_budget_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2026_06_12_000005_create_eb_budget_fund_rules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2026_06_12_000006_add_type_to_eb_budget_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2026_06_12_000007_create_eb_budget_item_collections_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2026_06_14_000001_create_eb_document_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2026_06_14_000002_create_eb_document_fields_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2026_06_14_000003_create_eb_document_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2026_06_14_000004_add_header_style_to_eb_document_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2026_06_14_000005_add_paper_bg_to_eb_document_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2026_06_14_000006_create_eb_document_templates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2026_06_14_000007_add_paper_snapshot_to_eb_document_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2026_06_14_000008_create_eb_document_template_versions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2026_06_14_000009_add_template_version_to_eb_document_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2026_06_15_045932_create_eb_inventory_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2026_06_15_055058_add_sku_to_eb_inventory_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2026_06_15_055455_add_image_to_eb_inventory_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2026_06_15_060654_add_type_to_eb_inventory_stock_ins_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2026_06_15_074055_create_eb_blotter_actions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2026_06_15_074645_add_attendance_to_eb_blotter_actions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2026_06_15_081634_create_eb_blotter_parties_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2026_06_15_084105_change_attendance_columns_to_json_in_eb_blotter_actions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2026_06_15_084113_add_photos_to_eb_blotter_actions_and_eb_blotters',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2026_06_15_124002_create_eb_blotter_action_versions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2026_06_15_221415_create_household_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2026_06_16_105449_create_event_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2026_06_17_000001_add_raffle_pin_to_eb_event',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2026_06_18_125348_create_eb_citizen_ids_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2026_06_18_130725_create_eb_citizen_id_templates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2026_06_18_135941_create_eb_tags_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2026_06_18_140613_add_description_to_eb_tags_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2026_06_18_160941_add_citizen_id_format_to_eb_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2026_06_18_163803_add_is_active_to_eb_address_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2026_06_18_165853_add_is_active_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2026_06_19_000001_create_eb_budget_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2026_06_19_000002_add_phase_to_eb_fiscal_years_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2026_06_19_000003_create_eb_fiscal_year_phase_log_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2026_06_19_000004_create_eb_budget_income_estimates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2026_06_19_000005_create_eb_budget_messages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2026_06_19_000006_create_eb_appropriations_ordinances_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2026_06_19_000007_create_eb_ordinance_votes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2026_06_19_000008_create_eb_ordinance_reviews_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2026_06_19_000009_create_eb_cafs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2026_06_19_000010_create_eb_obligations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2026_06_19_000011_create_eb_calamity_declarations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2026_06_19_000012_add_obligation_id_to_eb_budget_transactions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2026_06_19_100001_simplify_eb_fiscal_years_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2026_06_19_100002_add_object_class_to_eb_budget_allocations',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2026_06_19_100003_create_eb_budget_adjustments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2026_06_19_100004_create_eb_accountable_officers_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2026_06_19_100005_create_eb_cash_advances_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2026_06_19_100006_create_eb_liquidation_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2026_06_19_100007_add_voucher_fields_to_eb_budget_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2026_06_19_100008_drop_unused_budget_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2026_06_19_100009_rebuild_eb_budget_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (83,'2026_06_20_000001_cleanup_leftover_columns',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (84,'2026_06_20_000002_final_column_fixes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (85,'2026_06_20_100001_add_mandatory_fund_config_to_budget_settings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (86,'2026_06_20_100002_create_eb_income_estimates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (87,'2026_06_20_100003_create_eb_budget_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (88,'2026_06_20_100004_rebuild_eb_budget_allocations_for_matrix',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (89,'2026_06_20_100005_add_two_years_ago_actual_to_income_estimates',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (90,'2026_06_21_000001_create_eb_budget_line_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (91,'2026_06_21_000002_add_object_code_to_budget_line_items',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (92,'2026_06_22_000001_create_eb_budget_transaction_lines_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (93,'2026_06_22_000002_add_voucher_prefix_to_budget_settings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (94,'2026_06_22_100001_create_eb_budget_suppliers_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (95,'2026_06_22_100002_add_fields_to_eb_budget_suppliers_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (96,'2026_06_22_100003_add_unique_tin_to_eb_budget_suppliers',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (97,'2026_06_22_100004_add_supplier_snapshot_to_eb_budget_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (98,'2026_06_22_100005_add_tax_type_to_eb_budget_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (99,'2026_06_22_100006_add_payment_details_to_eb_budget_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (100,'2026_06_22_100007_add_committee_chairman_to_eb_budget_settings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (101,'2026_06_22_100008_add_js_to_eb_citizen_id_templates',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (102,'2026_06_22_100009_shared_css_js_on_citizen_id_templates',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (103,'2026_06_22_100010_add_signature_to_eb_citizen_ids',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (104,'2026_07_09_143041_add_column_width_and_default_value_to_eb_document_fields_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (105,'2026_07_09_225719_add_photo_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (106,'2026_07_19_000001_add_doc_number_prefix_to_documents',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (107,'2026_07_19_000002_create_document_purposes_and_add_purpose_to_requests',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (108,'2026_07_20_000002_add_captain_signature_to_eb_settings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (109,'2026_07_21_000001_add_amount_paid_to_eb_document_requests',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (110,'2026_07_21_000002_add_allow_body_edit_and_body_override',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (111,'2026_07_21_000003_add_search_indexes_to_eb_citizen',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (112,'2026_07_21_000004_add_print_count_to_eb_document_requests',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (113,'2026_07_23_000001_add_created_by_to_eb_document_requests',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (114,'2026_07_24_000001_add_landing_route_to_users',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (115,'2026_07_26_000001_add_layout_json_to_citizen_id_templates',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (116,'2026_07_26_000002_add_id_validity_to_eb_settings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2026_08_20_100001_create_eb_coa_accounts_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2026_08_20_100002_add_financial_expenses_object_class',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2026_08_20_100003_add_parent_id_to_eb_budget_programs',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2026_08_20_100004_add_bbpf02_fields_to_budget_line_items',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2026_08_20_100005_create_eb_budget_template_tables',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2026_08_20_100006_relax_line_item_name_unique_constraint',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2026_08_20_100007_add_is_rentable_to_eb_inventory_items_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2026_08_20_100008_create_eb_inventory_rentals_tables',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2026_08_20_100009_add_scheduled_status_to_rentals',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2026_09_14_100001_decrypt_eb_citizen_fields',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (127,'2026_09_14_100002_add_verified_at_to_eb_citizen',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (128,'2026_09_14_100003_create_eb_deleted_citizens_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2026_09_14_100004_add_orphaned_to_eb_deleted_citizens',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2026_09_14_100005_add_archive_reason_to_eb_citizen',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2026_09_22_195823_add_is_active_to_eb_household_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2026_09_22_204024_add_family_indexes_to_eb_citizen_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2026_10_26_100001_create_eb_citizen_holds_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (136,'2026_10_26_100002_add_color_to_eb_document_types',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2026_10_26_100003_add_void_to_eb_document_requests',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (138,'2026_10_26_100004_add_print_paper_to_eb_settings',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2026_10_26_100005_add_print_paper_version_to_eb_settings',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2026_10_27_100001_add_claimed_to_eb_event_winner',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2026_10_27_100002_add_allowed_addresses_to_eb_event',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2026_10_27_100003_add_raffle_live_to_eb_event',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2026_10_27_100004_add_reopened_at_to_eb_event',22);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2026_10_27_100005_add_income_classification',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2026_10_27_100006_add_walkins',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (146,'2026_11_13_100001_create_inventory_schedules',25);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (147,'2026_11_13_100002_add_eligibility_to_eb_event',26);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (148,'2026_11_13_100003_add_schedule_settings_to_inventory_items',27);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (149,'2026_11_13_100004_split_inventory_permissions',28);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (150,'2026_11_13_100005_split_citizen_permissions',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (151,'2026_11_13_100006_create_eb_legislations_tables',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (152,'2026_11_13_100007_add_legislation_permissions',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (153,'2026_11_13_100008_create_eb_health_checkups_tables',31);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (154,'2026_11_15_100001_add_documents_fees_permission',32);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (155,'2026_11_15_100002_add_fees_print_paper_to_eb_settings',33);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (156,'2026_11_15_100003_add_is_medicine_to_eb_inventory_categories',34);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (157,'2026_11_19_100001_drop_raffle_pin_and_live_from_eb_event',35);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (158,'2026_11_19_100002_add_health_print_paper_to_eb_settings',36);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (159,'2026_11_19_100003_normalize_legislation_activity_log_type',37);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (160,'2026_11_19_100004_create_eb_health_prescriptions_table',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (161,'2026_11_19_100001_create_eb_registration_tables',39);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (162,'2026_11_19_160601_create_notifications_table',40);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (163,'2026_11_20_100001_create_eb_kiosk_tables',41);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (164,'2026_11_20_100002_add_kiosk_permission_and_role',42);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (165,'2026_11_20_100003_create_eb_citizen_update_requests_table',43);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (167,'2026_11_20_100004_add_allow_kiosk_to_eb_event',44);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (168,'2026_11_20_100005_add_users_reset_permission',45);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (169,'2026_11_21_100001_add_blotter_id_to_eb_citizen_holds',46);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (170,'2026_11_22_100001_optimize_existing_kiosk_slides',47);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (171,'2026_11_22_100002_add_auto_increment_to_legacy_lookup_ids',48);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (172,'2026_11_22_100003_create_eb_login_logs_table',49);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (173,'2026_11_23_100001_create_eb_user_zones_table',50);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (174,'2026_11_23_100002_add_house_owner_name_to_eb_citizen',51);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (175,'2026_11_23_100003_add_checkup_types_to_health',52);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (176,'2026_11_23_100004_create_pets_tables',53);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (179,'2026_11_24_100001_add_birthday_index_to_eb_citizen',54);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (180,'2026_11_25_100001_add_citizen_field_rules_to_eb_settings',55);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (181,'2026_11_25_100002_create_eb_saved_filters_table',56);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (182,'2026_11_26_100001_add_issue_all_document_types_permission',57);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (183,'2026_11_26_100002_add_care_of_to_eb_document_requests',58);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (184,'2026_11_26_100003_create_eb_backups_table',59);
