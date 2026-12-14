-- 005 - align the schema with the production database
--
-- The canonical schema had drifted from the production database:
--   * maintenance_area_mininumreqs was missing "relevance_definition"
--   * maintenance_area_indicators had an extra "relevance_def" column
--   * notifications was missing "file_link"
--
-- Apply to an existing deployment with:
--   mysql -u<user> -p mabisa2.0 < database/migrations/005_align_schema_with_production.sql

ALTER TABLE `maintenance_area_mininumreqs`
  ADD COLUMN IF NOT EXISTS `relevance_definition` text NOT NULL;

ALTER TABLE `maintenance_area_indicators`
  DROP COLUMN IF EXISTS `relevance_def`;

ALTER TABLE `notifications`
  ADD COLUMN IF NOT EXISTS `file_link` varchar(500) DEFAULT NULL;
